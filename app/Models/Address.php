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
        'pre_merger_address',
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

    public function formattedAddress(): string
    {
        return implode(', ', array_filter([
            $this->line,
            $this->ward,
            $this->district,
            $this->city,
        ], static fn (?string $part): bool => filled($part)));
    }

    public function fullSnapshot(): string
    {
        $primary = $this->formattedAddress();

        if (filled($this->pre_merger_address)) {
            return $primary.' (Trước sáp nhập: '.trim((string) $this->pre_merger_address).')';
        }

        return $primary;
    }
}
