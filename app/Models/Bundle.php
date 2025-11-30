<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Bundle extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'offer_id',
        'pid',
        'price',
        'data',
        'category',
        'validity',
        'da',
        'uc',
        'ut',
        'pam_id',
        'nact_id',
        'display_order',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
        'display_order' => 'integer',
    ];

    /**
     * Get the label for display in USSD menu
     */
    public function getLabelAttribute(): string
    {
        return sprintf(
            'K%d | %s | %s | %s',
            $this->price,
            $this->data,
            $this->category,
            $this->validity
        );
    }

    /**
     * Scope to get only active bundles
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to order by display order
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('display_order')->orderBy('price');
    }
}
