<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Label extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'easypost_shipment_id',
        'from_address',
        'to_address',
        'parcel',
        'carrier',
        'service',
        'rate',
        'currency',
        'tracking_code',
        'label_url',
    ];

    protected function casts(): array
    {
        return [
            'from_address' => 'array',
            'to_address' => 'array',
            'parcel' => 'array',
            'rate' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
