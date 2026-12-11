<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'receiver',
        'phone',
        'line',
        'ward',
        'district',
        'city',
        'legacy_address',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    protected static function booted()
    {
        static::saving(function ($address) {
            $address->default_user_id = $address->is_default ? $address->user_id : null;
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function shippingLine(): string
    {
        return implode(', ', array_filter(
            [$this->line, $this->ward, $this->district, $this->city],
            fn (?string $part): bool => $part !== null && $part !== '',
        ));
    }
}
