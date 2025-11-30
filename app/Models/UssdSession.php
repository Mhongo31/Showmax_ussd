<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UssdSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'session_id',
        'msisdn',
        'state',
        'current_page',
        'selected_bundle_code',
        'payment_method',
        'metadata',
        'last_interaction_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'last_interaction_at' => 'datetime',
    ];

    public const STATE_MAIN_MENU = 'main_menu';
    public const STATE_PAYMENT = 'payment_method';
    public const STATE_CONFIRM = 'confirm';
    public const STATE_COMPLETED = 'completed';

    public function scopeForSession($query, string $sessionId)
    {
        return $query->where('session_id', $sessionId);
    }

    public function resetToMainMenu(): void
    {
        $this->state = self::STATE_MAIN_MENU;
        $this->current_page = 1;
        $this->selected_bundle_code = null;
        $this->payment_method = null;
    }
}


