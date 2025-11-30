<?php

namespace Tests\Feature;

use App\Models\Bundle;
use App\Models\BundlePurchase;
use App\Models\UssdSession;
use Database\Seeders\BundleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UssdMenuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(BundleSeeder::class);
    }

    public function test_it_displays_main_menu_on_initial_request(): void
    {
        $response = $this->post('/ussd', [
            'sessionId' => '123',
            'phoneNumber' => '+260971234567',
            'text' => '',
        ]);

        $response->assertOk();
        $this->assertStringStartsWith('CON Showmax bundles', $response->getContent());

        $this->assertDatabaseHas('ussd_sessions', [
            'session_id' => '123',
            'state' => UssdSession::STATE_MAIN_MENU,
            'current_page' => 1,
        ]);
    }

    public function test_user_can_complete_bundle_purchase_flow(): void
    {
        $sessionId = 'ABC123';
        $phoneNumber = '+260978000000';

        // Step 1: entry (shows menu)
        $this->post('/ussd', [
            'sessionId' => $sessionId,
            'phoneNumber' => $phoneNumber,
            'text' => '',
        ])->assertOk();

        // Step 2: select first bundle
        $response = $this->post('/ussd', [
            'sessionId' => $sessionId,
            'phoneNumber' => $phoneNumber,
            'text' => '1',
        ]);
        $this->assertStringContainsString('Pay for K20', $response->getContent());

        // Step 3: select payment method (mobile money)
        $response = $this->post('/ussd', [
            'sessionId' => $sessionId,
            'phoneNumber' => $phoneNumber,
            'text' => '1*2',
        ]);
        $this->assertStringContainsString('Confirm K20', $response->getContent());

        // Step 4: confirm purchase
        $response = $this->post('/ussd', [
            'sessionId' => $sessionId,
            'phoneNumber' => $phoneNumber,
            'text' => '1*2*1',
        ]);
        $this->assertStringStartsWith('END', $response->getContent());

        $this->assertDatabaseHas('bundle_purchases', [
            'session_id' => $sessionId,
            'msisdn' => $phoneNumber,
            'payment_method' => 'mobile money',
        ]);

        $session = UssdSession::where('session_id', $sessionId)->first();
        $this->assertEquals(UssdSession::STATE_COMPLETED, $session->state);
    }

    public function test_pagination_navigation(): void
    {
        $sessionId = 'PAG123';
        $phoneNumber = '+260971234567';

        // Get first page
        $response = $this->post('/ussd', [
            'sessionId' => $sessionId,
            'phoneNumber' => $phoneNumber,
            'text' => '',
        ]);
        $content = $response->getContent();
        $this->assertStringContainsString('Showmax bundles', $content);
        
        // Check if Next option appears (if more than 5 bundles)
        $bundleCount = Bundle::active()->count();
        if ($bundleCount > 5) {
            $this->assertStringContainsString('*. Next', $content);
        }

        // Navigate to next page
        $response = $this->post('/ussd', [
            'sessionId' => $sessionId,
            'phoneNumber' => $phoneNumber,
            'text' => '*',
        ]);
        $content = $response->getContent();
        $this->assertStringContainsString('Showmax bundles', $content);
        
        // Should have Back option on page 2
        if ($bundleCount > 5) {
            $this->assertStringContainsString('#. Back', $content);
        }

        // Navigate back
        $response = $this->post('/ussd', [
            'sessionId' => $sessionId,
            'phoneNumber' => $phoneNumber,
            'text' => '*#',
        ]);
        $content = $response->getContent();
        $this->assertStringContainsString('Showmax bundles', $content);
    }

    public function test_bundle_purchase_stores_nact_id(): void
    {
        $sessionId = 'NACT123';
        $phoneNumber = '+260971234567';
        $bundle = Bundle::first();

        // Complete purchase flow
        $this->post('/ussd', [
            'sessionId' => $sessionId,
            'phoneNumber' => $phoneNumber,
            'text' => '',
        ]);

        // Find bundle number (simplified - assumes first bundle is option 1)
        $bundleNumber = 1;
        $this->post('/ussd', [
            'sessionId' => $sessionId,
            'phoneNumber' => $phoneNumber,
            'text' => (string) $bundleNumber,
        ]);

        $this->post('/ussd', [
            'sessionId' => $sessionId,
            'phoneNumber' => $phoneNumber,
            'text' => $bundleNumber . '*2', // Mobile Money
        ]);

        $this->post('/ussd', [
            'sessionId' => $sessionId,
            'phoneNumber' => $phoneNumber,
            'text' => $bundleNumber . '*2*1', // Confirm
        ]);

        $purchase = BundlePurchase::where('session_id', $sessionId)->first();
        $this->assertNotNull($purchase);
        $this->assertEquals($bundle->nact_id, $purchase->bundle_code);
        $this->assertArrayHasKey('nact_id', $purchase->bundle_snapshot);
    }
}

