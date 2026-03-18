<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LicenseSubscription extends Model
{
    protected $fillable = [
        'customer_id',
        'partner_subscription_id',
        'offer_id',
        'offer_name',
        'quantity',
        'status',
        'raw_data',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'raw_data' => 'array',
            'synced_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
