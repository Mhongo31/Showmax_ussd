<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BundlePurchase extends Model
{
    use HasFactory;

    protected $fillable = [
        'reference',
        'session_id',
        'msisdn',
        'bundle_code',
        'bundle_snapshot',
        'payment_method',
        'amount',
        'status',
        'metadata',
    ];

    protected $casts = [
        'bundle_snapshot' => 'array',
        'metadata' => 'array',
    ];
}


