<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\TeacherProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamTest extends TestCase
{
    use RefreshDatabase;

    private function createTeacher(): User
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        TeacherProfile::create(['user_id' => $teacher->id]);

        return $teacher;
    }

    public function test_teacher_can_create_draft_exam(): void
    {
        $teacher = $this->createTeacher();

        $response = $this->actingAs($teacher)->postJson('/api/teacher/exams', [
            'title' => 'English Listening Quiz',
        ]);

        $response->assertCreated()
            ->assertJsonPath('exam.title', 'English Listening Quiz')
            ->assertJsonPath('exam.status', 'draft')
            ->assertJsonPath('exam.exam_code', null);

        $this->assertDatabaseHas('exams', [
            'teacher_id' => $teacher->id,
            'title' => 'English Listening Quiz',
            'status' => 'draft',
            'exam_code' => null,
        ]);
    }

    public function test_teacher_can_list_exams_by_status(): void
    {
        $teacher = $this->createTeacher();

        Exam::create([
            'teacher_id' => $teacher->id,
            'title' => 'Draft Exam',
            'status' => 'draft',
        ]);

        Exam::create([
            'teacher_id' => $teacher->id,
            'title' => 'Active Exam',
            'exam_code' => 'ACTIVE1',
            'status' => 'active',
        ]);

        $response = $this->actingAs($teacher)->getJson('/api/teacher/exams?status=draft');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Draft Exam');
    }

    public function test_teacher_can_update_exam(): void
    {
        $teacher = $this->createTeacher();

        $exam = Exam::create([
            'teacher_id' => $teacher->id,
            'title' => 'Old Title',
            'status' => 'draft',
        ]);

        $response = $this->actingAs($teacher)->putJson("/api/teacher/exams/{$exam->id}", [
            'title' => 'Updated Title',
        ]);

        $response->assertOk()
            ->assertJsonPath('exam.title', 'Updated Title');
    }

    public function test_teacher_can_save_and_generate_code(): void
    {
        $teacher = $this->createTeacher();

        $exam = Exam::create([
            'teacher_id' => $teacher->id,
            'title' => 'Quiz',
            'status' => 'draft',
        ]);

        $response = $this->actingAs($teacher)->postJson("/api/teacher/exams/{$exam->id}/save-and-generate-code", [
            'title' => 'Final Quiz Title',
        ]);

        $response->assertOk()
            ->assertJsonPath('exam.title', 'Final Quiz Title')
            ->assertJsonPath('exam.status', 'draft');

        $this->assertNotNull($response->json('exam.exam_code'));
    }

    public function test_teacher_can_activate_exam(): void
    {
        $teacher = $this->createTeacher();

        $exam = Exam::create([
            'teacher_id' => $teacher->id,
            'title' => 'Ready Quiz',
            'exam_code' => 'READY1',
            'status' => 'draft',
        ]);

        $response = $this->actingAs($teacher)->postJson("/api/teacher/exams/{$exam->id}/activate");

        $response->assertOk()
            ->assertJsonPath('exam.status', 'active');
    }

    public function test_teacher_cannot_activate_exam_without_code(): void
    {
        $teacher = $this->createTeacher();

        $exam = Exam::create([
            'teacher_id' => $teacher->id,
            'title' => 'No Code Quiz',
            'status' => 'draft',
        ]);

        $response = $this->actingAs($teacher)->postJson("/api/teacher/exams/{$exam->id}/activate");

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['exam_code']);
    }

    public function test_teacher_can_close_active_exam(): void
    {
        $teacher = $this->createTeacher();

        $exam = Exam::create([
            'teacher_id' => $teacher->id,
            'title' => 'Live Quiz',
            'exam_code' => 'LIVE01',
            'status' => 'active',
        ]);

        $response = $this->actingAs($teacher)->postJson("/api/teacher/exams/{$exam->id}/close");

        $response->assertOk()
            ->assertJsonPath('exam.status', 'closed');
    }

    public function test_teacher_cannot_access_another_teachers_exam(): void
    {
        $teacher = $this->createTeacher();
        $otherTeacher = $this->createTeacher();

        $exam = Exam::create([
            'teacher_id' => $otherTeacher->id,
            'title' => 'Private Exam',
            'status' => 'draft',
        ]);

        $response = $this->actingAs($teacher)->getJson("/api/teacher/exams/{$exam->id}");

        $response->assertForbidden();
    }

    public function test_teacher_can_delete_draft_exam_only(): void
    {
        $teacher = $this->createTeacher();

        $draft = Exam::create([
            'teacher_id' => $teacher->id,
            'title' => 'Draft To Delete',
            'status' => 'draft',
        ]);

        $active = Exam::create([
            'teacher_id' => $teacher->id,
            'title' => 'Active Exam',
            'exam_code' => 'ACTV01',
            'status' => 'active',
        ]);

        $this->actingAs($teacher)->deleteJson("/api/teacher/exams/{$draft->id}")
            ->assertOk();

        $this->actingAs($teacher)->deleteJson("/api/teacher/exams/{$active->id}")
            ->assertForbidden();
    }
}
