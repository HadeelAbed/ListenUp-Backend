<?php

namespace App\Policies;

use App\Models\Exam;
use App\Models\User;

class ExamPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isTeacher();
    }

    public function view(User $user, Exam $exam): bool
    {
        return $exam->teacher_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isTeacher();
    }

    public function update(User $user, Exam $exam): bool
    {
        return $exam->teacher_id === $user->id;
    }

    public function delete(User $user, Exam $exam): bool
    {
        return $exam->teacher_id === $user->id && $exam->status === 'draft';
    }

    public function generateCode(User $user, Exam $exam): bool
    {
        return $exam->teacher_id === $user->id;
    }

    public function activate(User $user, Exam $exam): bool
    {
        return $exam->teacher_id === $user->id && $exam->exam_code !== null;
    }

    public function close(User $user, Exam $exam): bool
    {
        return $exam->teacher_id === $user->id && $exam->status === 'active';
    }
}
