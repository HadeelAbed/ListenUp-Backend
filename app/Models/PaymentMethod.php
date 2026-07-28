<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class PaymentMethod extends Model
{
    protected $fillable = [
        'teacher_id',
        'card_last_four',
        'card_type',
        'expiry_month',
        'expiry_year',
        'cardholder_name',
        'payment_token',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    public function teacher()
    {
        return $this->belongsTo(Teacher::class, 'teacher_id');
    }

    public function getDisplayNameAttribute(): string
    {
        return '**** **** **** ' . $this->card_last_four;
    }

    public function getExpiryAttribute(): string
    {
        return $this->expiry_month . '/' . $this->expiry_year;
    }

    public function isExpired(): bool
    {
        $now = now();
        $expiry = Carbon::createFromDate(
            '20' . $this->expiry_year,
            $this->expiry_month,
            date('t')
        );

        return $now->gt($expiry);
    }
}
