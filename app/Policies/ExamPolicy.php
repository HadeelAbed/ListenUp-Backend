<?php

namespace App\Policies;

use App\Models\Exam;
use App\Models\Teacher;

class ExamPolicy
{
    public function viewAny(Teacher $user): bool
    {
        return $user->isTeacher();
    }

    public function view(Teacher $user, Exam $exam): bool
    {
        return $exam->teacher_id === $user->id;
    }

    public function create(Teacher $user): bool
    {
        return $user->isTeacher();
    }

    public function update(Teacher $user, Exam $exam): bool
    {
        return $exam->teacher_id === $user->id;
    }

    public function delete(Teacher $user, Exam $exam): bool
    {
        return $exam->teacher_id === $user->id && $exam->status === 'draft';
    }

    public function generateCode(Teacher $user, Exam $exam): bool
    {
        return $exam->teacher_id === $user->id;
    }

    public function activate(Teacher $user, Exam $exam): bool
    {
        return $exam->teacher_id === $user->id;
    }

    public function close(Teacher $user, Exam $exam): bool
    {
        return $exam->teacher_id === $user->id && $exam->status === 'active';
    }
}
