<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\StudentProfile;
use App\Models\TeacherProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_register(): void
    {
        $response = $this->postJson('/api/teacher/register', [
            'name' => 'Mohammed Ahmed',
            'email' => 'teacher@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.role', 'teacher')
            ->assertJsonPath('user.email', 'teacher@example.com')
            ->assertJsonStructure(['token', 'teacher_profile_id']);

        $this->assertDatabaseHas('users', [
            'email' => 'teacher@example.com',
            'role' => 'teacher',
        ]);

        $this->assertDatabaseHas('teacher_profiles', [
            'user_id' => User::where('email', 'teacher@example.com')->value('id'),
        ]);
    }

    public function test_teacher_can_login(): void
    {
        $user = User::factory()->create([
            'email' => 'teacher@example.com',
            'password' => 'password123',
            'role' => 'teacher',
        ]);

        TeacherProfile::create(['user_id' => $user->id]);

        $response = $this->postJson('/api/teacher/login', [
            'email' => 'teacher@example.com',
            'password' => 'password123',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.role', 'teacher')
            ->assertJsonStructure(['token']);
    }

    public function test_student_can_register(): void
    {
        $response = $this->postJson('/api/student/register', [
            'name' => 'Student Name',
            'email' => 'student@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.role', 'student')
            ->assertJsonPath('user.email', 'student@example.com')
            ->assertJsonStructure(['token', 'student_profile_id']);

        $this->assertDatabaseHas('student_profiles', [
            'user_id' => User::where('email', 'student@example.com')->value('id'),
            'created_by_teacher_id' => null,
        ]);
    }

    public function test_student_can_login(): void
    {
        $user = User::factory()->create([
            'email' => 'student@example.com',
            'password' => 'password123',
            'role' => 'student',
        ]);

        StudentProfile::create(['user_id' => $user->id]);

        $response = $this->postJson('/api/student/login', [
            'email' => 'student@example.com',
            'password' => 'password123',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.role', 'student')
            ->assertJsonStructure(['token']);
    }

    public function test_teacher_can_add_student(): void
    {
        $teacher = User::factory()->create([
            'role' => 'teacher',
            'password' => 'password123',
        ]);

        TeacherProfile::create(['user_id' => $teacher->id]);

        $response = $this->actingAs($teacher)->postJson('/api/teacher/students', [
            'name' => 'Added Student',
            'email' => 'added@example.com',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.email', 'added@example.com')
            ->assertJsonStructure(['temporary_password', 'student_profile_id']);

        $this->assertDatabaseHas('student_profiles', [
            'created_by_teacher_id' => $teacher->id,
        ]);
    }

    public function test_teacher_can_list_created_students(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        TeacherProfile::create(['user_id' => $teacher->id]);

        $studentUser = User::factory()->create([
            'role' => 'student',
            'name' => 'Listed Student',
        ]);

        StudentProfile::create([
            'user_id' => $studentUser->id,
            'created_by_teacher_id' => $teacher->id,
        ]);

        $response = $this->actingAs($teacher)->getJson('/api/teacher/students');

        $response->assertOk()
            ->assertJsonCount(1, 'students')
            ->assertJsonPath('students.0.user.name', 'Listed Student');
    }

    public function test_student_can_enter_exam_with_code(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        TeacherProfile::create(['user_id' => $teacher->id]);

        $exam = Exam::create([
            'teacher_id' => $teacher->id,
            'title' => 'English Quiz',
            'exam_code' => 'ABC123',
            'status' => 'active',
        ]);

        $response = $this->postJson('/api/student/login/exam-code', [
            'name' => 'Guest Student',
            'exam_code' => 'abc123',
        ]);

        $response->assertOk()
            ->assertJsonPath('exam.id', $exam->id)
            ->assertJsonPath('user.is_guest', true)
            ->assertJsonStructure(['token', 'exam_attempt_id']);

        $this->assertDatabaseHas('exam_attempts', [
            'exam_id' => $exam->id,
        ]);
    }

    public function test_exam_code_login_fails_for_inactive_exam(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);

        Exam::create([
            'teacher_id' => $teacher->id,
            'title' => 'Draft Quiz',
            'exam_code' => 'DRAFT1',
            'status' => 'draft',
        ]);

        $response = $this->postJson('/api/student/login/exam-code', [
            'name' => 'Guest Student',
            'exam_code' => 'DRAFT1',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['exam_code']);
    }
}
