<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiDataBindingTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_registration_returns_teacher_and_subscription_payload(): void
    {
        $response = $this->postJson('/api/teacher/register', [
            'name' => 'Ahmed Teacher',
            'email' => 'teacher@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertCreated()
            ->assertJsonPath('teacher.id', 1)
            ->assertJsonPath('subscription.plan', 'free')
            ->assertJsonPath('subscription.status', 'active');
    }

    public function test_teacher_can_create_student_with_student_payload(): void
    {
        $teacherResponse = $this->postJson('/api/teacher/register', [
            'name' => 'Ahmed Teacher',
            'email' => 'teacher2@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $token = $teacherResponse->json('token');

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/teacher/students', [
                'name' => 'Student One',
                'email' => 'student.one@example.com',
            ]);

        $response->assertCreated()
            ->assertJsonPath('student.created_by_teacher_id', 1)
            ->assertJsonPath('student.account_type', 'teacher_created')
            ->assertJsonStructure([
                'student' => ['id', 'name', 'email', 'account_type', 'created_by_teacher_id'],
            ]);
    }
}
