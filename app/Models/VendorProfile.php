<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'vendor_name',
    'vendor_address',
    'offers_delivery',
    'delivery_rate_per_km',
])]
class VendorProfile extends Model
{
    protected function casts(): array
    {
        return [
            'offers_delivery' => 'boolean',
            'delivery_rate_per_km' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}