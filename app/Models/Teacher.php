<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Teacher extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function students()
    {
        return $this->hasMany(Student::class, 'created_by_teacher_id');
    }

    public function exams()
    {
        return $this->hasMany(Exam::class, 'teacher_id');
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class, 'teacher_id');
    }

    public function activeSubscription()
    {
        return $this->hasOne(Subscription::class, 'teacher_id')->where('status', 'active');
    }

    public function posts()
    {
        return $this->hasMany(Post::class, 'teacher_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'teacher_id');
    }

    public function paymentMethods()
    {
        return $this->hasMany(PaymentMethod::class, 'teacher_id');
    }

    public function defaultPaymentMethod()
    {
        return $this->hasOne(PaymentMethod::class, 'teacher_id')->where('is_default', true);
    }

    public function getRoleAttribute(): string
    {
        return 'teacher';
    }

    public function isGuest(): bool
    {
        return false;
    }

    public function isTeacher(): bool
    {
        return true;
    }

    public function isStudent(): bool
    {
        return false;
    }
}
