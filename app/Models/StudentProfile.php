<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentProfile extends Model
{
    protected $fillable = [
        'user_id',
        'created_by_teacher_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function createdByTeacher()
    {
        return $this->belongsTo(User::class, 'created_by_teacher_id');
    }

    public function examAttempts()
    {
        return $this->hasMany(ExamAttempt::class);
    }
}