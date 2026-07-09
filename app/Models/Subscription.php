<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    protected $fillable = [
        'teacher_profile_id',
        'plan',
        'price',
        'status',
        'payment_reference',
        'started_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'expires_at' => 'datetime',
            'price' => 'decimal:2',
        ];
    }

    public function teacherProfile()
    {
        return $this->belongsTo(TeacherProfile::class);
    }
}