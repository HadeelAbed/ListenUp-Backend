<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\Student;
use App\Models\Teacher;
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
            ->assertJsonPath('teacher.role', 'teacher')
            ->assertJsonPath('teacher.email', 'teacher@example.com')
            ->assertJsonStructure(['token', 'teacher']);

        $this->assertDatabaseHas('teachers', [
            'email' => 'teacher@example.com',
        ]);
    }

    public function test_teacher_can_login(): void
    {
        $teacher = Teacher::factory()->create([
            'email' => 'teacher@example.com',
            'password' => 'password123',
        ]);

        $response = $this->postJson('/api/teacher/login', [
            'email' => 'teacher@example.com',
            'password' => 'password123',
        ]);

        $response->assertOk()
            ->assertJsonPath('teacher.role', 'teacher')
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
            ->assertJsonPath('student.role', 'student')
            ->assertJsonPath('student.email', 'student@example.com')
            ->assertJsonPath('student.account_type', 'self_registered')
            ->assertJsonStructure(['token', 'student']);

        $this->assertDatabaseHas('students', [
            'email' => 'student@example.com',
            'created_by_teacher_id' => null,
            'account_type' => 'self_registered',
        ]);
    }

    public function test_student_can_login(): void
    {
        $student = Student::factory()->create([
            'email' => 'student@example.com',
            'password' => 'password123',
        ]);

        $response = $this->postJson('/api/student/login', [
            'email' => 'student@example.com',
            'password' => 'password123',
        ]);

        $response->assertOk()
            ->assertJsonPath('student.role', 'student')
            ->assertJsonStructure(['token']);
    }

    public function test_teacher_can_add_student(): void
    {
        $teacher = Teacher::factory()->create([
            'password' => 'password123',
        ]);

        $response = $this->actingAs($teacher)->postJson('/api/teacher/students', [
            'name' => 'Added Student',
            'email' => 'added@example.com',
        ]);

        $response->assertCreated()
            ->assertJsonPath('student.email', 'added@example.com')
            ->assertJsonPath('student.account_type', 'teacher_created')
            ->assertJsonStructure(['temporary_password', 'student']);

        $this->assertDatabaseHas('students', [
            'email' => 'added@example.com',
            'created_by_teacher_id' => $teacher->id,
            'account_type' => 'teacher_created',
        ]);
    }

    public function test_teacher_can_list_created_students(): void
    {
        $teacher = Teacher::factory()->create();

        Student::factory()->create([
            'created_by_teacher_id' => $teacher->id,
            'name' => 'Listed Student',
        ]);

        $response = $this->actingAs($teacher)->getJson('/api/teacher/students');

        $response->assertOk()
            ->assertJsonCount(1, 'students')
            ->assertJsonPath('students.0.name', 'Listed Student');
    }

    public function test_student_can_enter_exam_with_code(): void
    {
        $teacher = Teacher::factory()->create();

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
            ->assertJsonPath('student.is_guest', true)
            ->assertJsonPath('student.account_type', 'exam_guest')
            ->assertJsonStructure(['token', 'exam_attempt_id']);

        $this->assertDatabaseHas('exam_attempts', [
            'exam_id' => $exam->id,
        ]);
    }

    public function test_exam_code_login_fails_for_inactive_exam(): void
    {
        $teacher = Teacher::factory()->create();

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
