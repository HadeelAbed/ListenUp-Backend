<?php

namespace App\Services\Auth;

use App\Models\StudentProfile;
use App\Models\TeacherProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AccountService
{
    public function createTeacher(string $name, string $email, string $password): array
    {
        return DB::transaction(function () use ($name, $email, $password) {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'role' => 'teacher',
            ]);

            $teacherProfile = TeacherProfile::create([
                'user_id' => $user->id,
            ]);

            return [
                'user' => $user,
                'teacher_profile' => $teacherProfile,
            ];
        });
    }

    public function createStudent(
        string $name,
        string $email,
        string $password,
        ?int $createdByTeacherId = null,
    ): array {
        return DB::transaction(function () use ($name, $email, $password, $createdByTeacherId) {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'role' => 'student',
            ]);

            $studentProfile = StudentProfile::create([
                'user_id' => $user->id,
                'created_by_teacher_id' => $createdByTeacherId,
            ]);

            return [
                'user' => $user,
                'student_profile' => $studentProfile,
            ];
        });
    }

    public function createGuestStudentForExam(string $name): array
    {
        $email = 'guest_'.Str::lower(Str::random(12)).'@exam.listenup.local';

        return $this->createStudent(
            name: $name,
            email: $email,
            password: Str::random(32),
        );
    }

    public function issueToken(User $user, string $tokenName): string
    {
        return $user->createToken($tokenName)->plainTextToken;
    }
}
