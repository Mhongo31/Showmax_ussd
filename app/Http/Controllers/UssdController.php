<?php

namespace App\Http\Controllers;

use App\Models\Bundle;
use App\Models\BundlePurchase;
use App\Models\UssdSession;
use App\Services\AirtimePurchaseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class UssdController extends Controller
{
    private const ITEMS_PER_PAGE = 5; // Show 5 bundles per page

    /**
     * Handle all incoming USSD requests.
     */
    public function handle(Request $request)
    {
        try {
            $payload = $request->validate([
                'sessionId' => ['required', 'string'],
                'serviceCode' => ['sometimes', 'string'],
                'phoneNumber' => ['required', 'string'],
                'text' => ['nullable', 'string'],
            ]);

            $session = $this->getOrCreateSession($payload);
            $menuResponse = $this->resolveNextResponse($session, $payload['text'] ?? '');

            return response($menuResponse, 200)
                ->header('Content-Type', 'text/plain');
        } catch (\Exception $e) {
            Log::error('USSD request error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response('END An error occurred. Please try again later.', 200)
                ->header('Content-Type', 'text/plain');
        }
    }

    private function getOrCreateSession(array $payload): UssdSession
    {
        $session = UssdSession::firstOrCreate(
            [
                'session_id' => $payload['sessionId'],
            ],
            [
                'msisdn' => $payload['phoneNumber'],
                'state' => UssdSession::STATE_MAIN_MENU,
                'current_page' => 1,
                'last_interaction_at' => now(),
            ],
        );

        // Reset session if it was completed (new session with same ID)
        if ($session->state === UssdSession::STATE_COMPLETED) {
            $session->resetToMainMenu();
        }

        // Update phone number if different
        if ($session->msisdn !== $payload['phoneNumber']) {
            $session->msisdn = $payload['phoneNumber'];
        }

        $session->last_interaction_at = now();
        $session->save();

        return $session;
    }

    private function resolveNextResponse(UssdSession $session, ?string $rawText): string
    {
        $latestInput = $this->extractLatestInput($rawText);

        if ($latestInput === null && $session->state !== UssdSession::STATE_MAIN_MENU) {
            $session->resetToMainMenu();
            $session->save();
        }

        return match ($session->state) {
            UssdSession::STATE_MAIN_MENU => $this->handleMainMenu($session, $latestInput, $rawText),
            UssdSession::STATE_PAYMENT => $this->handlePaymentSelection($session, $latestInput),
            UssdSession::STATE_CONFIRM => $this->handleConfirmation($session, $latestInput),
            default => $this->handleMainMenu($session, null, ''),
        };
    }

    private function extractLatestInput(?string $text): ?string
    {
        if ($text === null || trim($text) === '') {
            return null;
        }

        // Handle special navigation characters
        if (str_ends_with($text, '*')) {
            return '*'; // Next page
        }

        if (str_ends_with($text, '#')) {
            return '#'; // Previous page
        }

        $parts = array_filter(explode('*', $text), fn ($value) => $value !== '' && $value !== '*');

        return count($parts) ? trim(end($parts)) : null;
    }

    private function handleMainMenu(UssdSession $session, ?string $input, string $rawText): string
    {
        // Handle pagination navigation
        if ($input === '*') {
            // Next page
            $totalPages = $this->getTotalPages();
            if ($session->current_page < $totalPages) {
                $session->current_page++;
                $session->save();
            }
            return $this->mainMenuText($session->current_page);
        }

        if ($input === '#') {
            // Previous page
            if ($session->current_page > 1) {
                $session->current_page--;
                $session->save();
            }
            return $this->mainMenuText($session->current_page);
        }

        // Handle bundle selection
        if ($input !== null && is_numeric($input)) {
            $bundle = $this->bundleFromInput($input, $session->current_page);

            if ($bundle === null) {
                return $this->invalidSelectionResponse($this->mainMenuText($session->current_page));
            }

            $session->selected_bundle_code = $bundle->nact_id; // Store NACT ID for API
            $session->state = UssdSession::STATE_PAYMENT;
            $session->save();

            return $this->paymentMethodPrompt($bundle);
        }

        // Reset to page 1 if no input
        if ($input === null) {
            $session->current_page = 1;
            $session->save();
        }

        return $this->mainMenuText($session->current_page);
    }

    private function handlePaymentSelection(UssdSession $session, ?string $input): string
    {
        if ($session->selected_bundle_code === null) {
            $session->resetToMainMenu();
            $session->save();

            return $this->mainMenuText(1);
        }

        $bundle = Bundle::where('nact_id', $session->selected_bundle_code)->first();

        if ($bundle === null) {
            Log::warning('Missing bundle definition', ['nact_id' => $session->selected_bundle_code]);
            $session->resetToMainMenu();
            $session->save();

            return $this->mainMenuText(1);
        }

        if ($input === null) {
            return $this->paymentMethodPrompt($bundle);
        }

        $paymentMethod = $this->paymentMethodFromInput($input);

        if ($paymentMethod === null) {
            return $this->invalidSelectionResponse($this->paymentMethodPrompt($bundle));
        }

        $session->payment_method = $paymentMethod;
        $session->state = UssdSession::STATE_CONFIRM;
        $session->save();

        return $this->confirmationPrompt($bundle, $paymentMethod);
    }

    private function handleConfirmation(UssdSession $session, ?string $input): string
    {
        $bundle = Bundle::where('nact_id', $session->selected_bundle_code ?? '')->first();
        $paymentMethod = $session->payment_method;

        if ($bundle === null || $paymentMethod === null) {
            $session->resetToMainMenu();
            $session->save();

            return $this->mainMenuText(1);
        }

        if ($input === null) {
            return $this->confirmationPrompt($bundle, $paymentMethod);
        }

        return match ($input) {
            '1' => $this->completePurchase($session, $bundle, $paymentMethod),
            '2' => $this->handleCancellation($session, $bundle),
            default => $this->invalidSelectionResponse($this->confirmationPrompt($bundle, $paymentMethod)),
        };
    }

    private function completePurchase(UssdSession $session, Bundle $bundle, string $paymentMethod): string
    {
        $purchase = BundlePurchase::create([
            'reference' => $this->generateReference(),
            'session_id' => $session->session_id,
            'msisdn' => $session->msisdn,
            'bundle_code' => $bundle->nact_id, // Store NACT ID
            'bundle_snapshot' => [
                'id' => $bundle->id,
                'name' => $bundle->name,
                'offer_id' => $bundle->offer_id,
                'pid' => $bundle->pid,
                'price' => $bundle->price,
                'data' => $bundle->data,
                'category' => $bundle->category,
                'validity' => $bundle->validity,
                'nact_id' => $bundle->nact_id,
            ],
            'payment_method' => $paymentMethod,
            'amount' => $bundle->price,
            'status' => 'initiated',
            'metadata' => [
                'currency_symbol' => config('ussd.currency_symbol', 'K'),
                'offer_id' => $bundle->offer_id,
                'pid' => $bundle->pid,
                'da' => $bundle->da,
                'uc' => $bundle->uc,
                'ut' => $bundle->ut,
                'pam_id' => $bundle->pam_id,
            ],
        ]);

        $session->state = UssdSession::STATE_COMPLETED;
        $session->metadata = array_merge($session->metadata ?? [], ['last_reference' => $purchase->reference]);
        $session->save();

        // If payment method is Airtime, call the activation API
        if ($paymentMethod === 'airtime') {
            $airtimeService = new AirtimePurchaseService();
            $result = $airtimeService->activateBundle($purchase, $session->msisdn);

            if ($result['success']) {
                return sprintf(
                    "END Thank you! Your %s bundle has been activated via Airtime. Ref: %s",
                    $bundle->label,
                    $purchase->reference,
                );
            }

            // API call failed
            return sprintf(
                "END Sorry, we couldn't process your request. Please try again or contact support. Ref: %s",
                $purchase->reference,
            );
        }

        // For Mobile Money, just confirm the purchase (payment processing happens separately)
        return sprintf(
            "END Thank you! Your %s bundle via %s is being processed. Ref: %s",
            $bundle->label,
            ucfirst($paymentMethod),
            $purchase->reference,
        );
    }

    private function handleCancellation(UssdSession $session, Bundle $bundle): string
    {
        $session->state = UssdSession::STATE_PAYMENT;
        $session->payment_method = null;
        $session->save();

        return $this->paymentMethodPrompt($bundle, 'Selection cancelled.');
    }

    private function bundleFromInput(string $input, int $currentPage): ?Bundle
    {
        $selectedNumber = (int) $input;
        
        if ($selectedNumber < 1) {
            return null;
        }

        // Calculate the actual index in the full list
        $offset = ($currentPage - 1) * self::ITEMS_PER_PAGE;
        $index = $offset + $selectedNumber - 1;

        $bundles = Bundle::active()->ordered()->get();

        return $bundles->get($index);
    }

    private function paymentMethodFromInput(string $input): ?string
    {
        return match ($input) {
            '1' => 'airtime',
            '2' => 'mobile money',
            default => null,
        };
    }

    private function mainMenuText(int $page = 1): string
    {
        $bundles = Bundle::active()->ordered()->get();
        $totalBundles = $bundles->count();

        if ($totalBundles === 0) {
            return 'END No bundles available at the moment. Please try again later.';
        }

        $totalPages = $this->getTotalPages();
        $offset = ($page - 1) * self::ITEMS_PER_PAGE;
        $pageBundles = $bundles->slice($offset, self::ITEMS_PER_PAGE);

        $lines = ["CON Showmax bundles"];

        $itemNumber = 1;
        foreach ($pageBundles as $bundle) {
            $lines[] = sprintf(
                '%d. %s',
                $itemNumber++,
                $bundle->label,
            );
        }

        // Add navigation options
        if ($totalPages > 1) {
            $lines[] = '';
            if ($page < $totalPages) {
                $lines[] = '*. Next';
            }
            if ($page > 1) {
                $lines[] = '#. Back';
            }
        }

        return implode("\n", $lines);
    }

    private function getTotalPages(): int
    {
        $totalBundles = Bundle::active()->count();
        return (int) ceil($totalBundles / self::ITEMS_PER_PAGE);
    }

    private function paymentMethodPrompt(Bundle $bundle, ?string $prefix = null): string
    {
        $lines = array_filter([$prefix]);
        $lines[] = sprintf('CON Pay for %s via:', $bundle->label);
        $lines[] = '1. Airtime';
        $lines[] = '2. Mobile Money';

        return implode("\n", $lines);
    }

    private function confirmationPrompt(Bundle $bundle, string $paymentMethod): string
    {
        return implode("\n", [
            sprintf(
                'CON Confirm %s via %s',
                $bundle->label,
                ucfirst($paymentMethod),
            ),
            '1. Confirm',
            '2. Back',
        ]);
    }

    private function invalidSelectionResponse(string $body): string
    {
        return "CON Invalid selection. Try again.\n" . $body;
    }

    private function generateReference(): string
    {
        return 'SHX-' . Str::upper(Str::random(8));
    }
}
