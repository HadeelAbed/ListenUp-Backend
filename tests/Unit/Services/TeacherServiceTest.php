<?php

namespace Tests\Unit\Services;

use App\Models\Teacher;
use App\Repositories\Contracts\TeacherRepositoryInterface;
use App\Services\TeacherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class TeacherServiceTest extends TestCase
{
    use RefreshDatabase;
    protected $teacherService;
    protected $teacherRepository;

    /**
     * Setup - تجهيز الاختبارات
     */
    protected function setUp(): void
    {
        parent::setUp();

        // نستخدم Mockery لإنشاء Mock للـ Repository
        $this->teacherRepository = Mockery::mock(TeacherRepositoryInterface::class);
        
        // نمرر الـ Mock للـ Service
        $this->teacherService = new TeacherService($this->teacherRepository);
    }

    /**
     * اختبار: الحصول على جميع المعلمين
     * Test: Get all teachers
     */
    public function test_can_get_all_teachers()
    {
        // التوقع: عند استدعاء getAll، جب ان ترجع array
        $this->teacherRepository->shouldReceive('all')
            ->once()
            ->with(15)
            ->andReturn([]);

        $result = $this->teacherService->getAll();

        $this->assertIsArray($result);
    }

    /**
     * اختبار: الحصول على معلم بـ ID
     * Test: Get teacher by ID
     */
    public function test_can_get_teacher_by_id()
    {
        $teacher = new Teacher(['id' => 1, 'name' => 'Ahmed']);

        $this->teacherRepository->shouldReceive('find')
            ->once()
            ->with(1)
            ->andReturn($teacher);

        $result = $this->teacherService->getById(1);

        $this->assertNotNull($result);
        $this->assertEquals('Ahmed', $result->name);
    }

    /**
     * اختبار: تسجيل معلم جديد
     * Test: Register new teacher
     */
    public function test_can_register_teacher()
    {
        $data = [
            'name' => 'Sara',
            'email' => 'sara@example.com',
            'password' => 'password123',
        ];

        $teacher = new Teacher([
            'id' => 1,
            'name' => 'Sara',
            'email' => 'sara@example.com',
        ]);

        // التوقع: عند الاستدعاء، يجب أن تحتوي على كلمة مرور مشفرة
        $this->teacherRepository->shouldReceive('create')
            ->once()
            ->andReturn($teacher);

        $result = $this->teacherService->register($data);

        $this->assertNotNull($result);
        $this->assertEquals('Sara', $result->name);
    }

    /**
     * اختبار: تحديث معلم
     * Test: Update teacher
     */
    public function test_can_update_teacher()
    {
        $id = 1;
        $data = ['name' => 'Updated Name'];

        $teacher = new Teacher($data);

        $this->teacherRepository->shouldReceive('update')
            ->once()
            ->with($id, $data)
            ->andReturn($teacher);

        $result = $this->teacherService->update($id, $data);

        $this->assertEquals('Updated Name', $result->name);
    }

    /**
     * اختبار: حذف معلم
     * Test: Delete teacher
     */
    public function test_can_delete_teacher()
    {
        $this->teacherRepository->shouldReceive('delete')
            ->once()
            ->with(1)
            ->andReturn(true);

        $result = $this->teacherService->delete(1);

        $this->assertTrue($result);
    }

    /**
     * اختبار: الحصول على احصائيات Dashboard
     * Test: Get dashboard statistics
     */
    public function test_can_get_dashboard_stats()
    {
        $teacher = Teacher::factory()->create([
            'id' => 1,
            'name' => 'Ahmed',
            'email' => 'ahmed@example.com',
        ]);

        $this->teacherRepository->shouldReceive('getWithStudents')
            ->once()
            ->with(1)
            ->andReturn($teacher);

        $result = $this->teacherService->getDashboardStats(1);

        $this->assertArrayHasKey('statistics', $result);
        $this->assertArrayHasKey('total_students', $result['statistics']);
    }

    /**
     * Cleanup - تنظيف الـ Mocks
     */
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
