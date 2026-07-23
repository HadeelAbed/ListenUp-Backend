<?php

namespace App\Services\Auth;

use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AccountService
{
    public function createTeacher(string $name, string $email, string $password): array
    {
        return DB::transaction(function () use ($name, $email, $password) {
            $teacher = Teacher::create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
            ]);

            return [
                'user' => $teacher,
                'teacher' => $teacher,
                'teacher_profile' => $teacher, // Backward compatibility
            ];
        });
    }

    public function createStudent(
        string $name,
        string $email,
        string $password,
        ?int $createdByTeacherId = null,
        string $accountType = 'self_registered',
    ): array {
        return DB::transaction(function () use ($name, $email, $password, $createdByTeacherId, $accountType) {
            $student = Student::create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'account_type' => $accountType,
                'created_by_teacher_id' => $createdByTeacherId,
            ]);

            return [
                'user' => $student,
                'student' => $student,
                'student_profile' => $student, // Backward compatibility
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
            accountType: 'exam_guest',
        );
    }

    public function issueToken(mixed $user, string $tokenName): string
    {
        return $user->createToken($tokenName)->plainTextToken;
    }
}
