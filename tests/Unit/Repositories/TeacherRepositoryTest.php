<?php

namespace Tests\Unit\Repositories;

use App\Models\Teacher;
use App\Repositories\TeacherRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherRepositoryTest extends TestCase
{
    use RefreshDatabase;

    protected $repository;

    /**
     * Setup - إعداد الاختبارات
     */
    protected function setUp(): void
    {
        parent::setUp();

        // إنشاء instance من الـ Repository
        $this->repository = new TeacherRepository(new Teacher());
    }

    /**
     * اختبار: الحصول على جميع المعلمين
     * Test: Get all teachers with pagination
     */
    public function test_can_get_all_teachers()
    {
        // إنشاء 5 معلمين في قاعدة البيانات
        Teacher::factory()->count(5)->create();

        $result = $this->repository->all(15);

        // التأكد من أن النتيجة لها items
        $this->assertCount(5, $result->items());
    }

    /**
     * اختبار: الحصول على معلم بـ ID
     * Test: Find teacher by ID
     */
    public function test_can_find_teacher_by_id()
    {
        $teacher = Teacher::factory()->create(['name' => 'Ahmed']);

        $result = $this->repository->find($teacher->id);

        $this->assertEquals('Ahmed', $result->name);
    }

    /**
     * اختبار: إنشاء معلم جديد
     * Test: Create new teacher
     */
    public function test_can_create_teacher()
    {
        $data = [
            'name' => 'Sara',
            'email' => 'sara@test.com',
            'password' => 'password123',
        ];

        $teacher = $this->repository->create($data);

        $this->assertNotNull($teacher->id);
        $this->assertEquals('Sara', $teacher->name);

        // التأكد من أن البيانات محفوظة في قاعدة البيانات
        $this->assertDatabaseHas('teachers', ['email' => 'sara@test.com']);
    }

    /**
     * اختبار: تحديث معلم
     * Test: Update teacher
     */
    public function test_can_update_teacher()
    {
        $teacher = Teacher::factory()->create(['name' => 'Old Name']);

        $result = $this->repository->update($teacher->id, ['name' => 'New Name']);

        $this->assertEquals('New Name', $result->name);
    }

    /**
     * اختبار: حذف معلم
     * Test: Delete teacher
     */
    public function test_can_delete_teacher()
    {
        $teacher = Teacher::factory()->create();
        $teacherId = $teacher->id;

        $this->repository->delete($teacherId);

        // التأكد من أن البيانات حُذفت
        $this->assertDatabaseMissing('teachers', ['id' => $teacherId]);
    }

    /**
     * اختبار: البحث عن معلم بـ Email
     * Test: Find teacher by email
     */
    public function test_can_find_teacher_by_email()
    {
        $teacher = Teacher::factory()->create(['email' => 'test@example.com']);

        $result = $this->repository->findByEmail('test@example.com');

        $this->assertNotNull($result);
        $this->assertEquals('test@example.com', $result->email);
    }

    /**
     * اختبار: الحصول على معلم مع الطلاب
     * Test: Get teacher with students
     */
    public function test_can_get_teacher_with_students()
    {
        $teacher = Teacher::factory()->create();

        $result = $this->repository->getWithStudents($teacher->id);

        // التأكد من أن العلاقة محملة
        $this->assertTrue($result->relationLoaded('students'));
    }

    /**
     * اختبار: عدم العثور على معلم برفع Exception
     * Test: Throw exception when teacher not found
     */
    public function test_throws_exception_when_teacher_not_found()
    {
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

        $this->repository->find(999);
    }

    /**
     * اختبار: الحصول على المعلمين النشطين
     * Test: Get active teachers
     */
    public function test_can_get_active_teachers()
    {
        Teacher::factory()->count(3)->create();

        $result = $this->repository->getActive();

        $this->assertCount(3, $result->items());
    }
}
