<?php

namespace App\Services;

use App\Repositories\Contracts\TeacherRepositoryInterface;
use Illuminate\Support\Facades\Hash;

class TeacherService
{
    /**
     * Repository instance (من Dependency Injection)
     */
    protected $teacherRepository;

    /**
     * Constructor - يستقبل الـ Repository تلقائياً من Laravel
     */
    public function __construct(TeacherRepositoryInterface $teacherRepository)
    {
        $this->teacherRepository = $teacherRepository;
    }

    /**
     * Get all teachers
     */
    public function getAll($perPage = 15)
    {
        return $this->teacherRepository->all($perPage);
    }

    /**
     * Get teacher by ID
     */
    public function getById($id)
    {
        return $this->teacherRepository->find($id);
    }

    /**
     * Register new teacher (Business Logic)
     * 
     * هنا نضع البيزنس لوجك المتعلقة بتسجيل معلم جديد
     * مثل تشفير كلمة المرور وأي عمليات أخرى
     */
    public function register(array $data)
    {
        // تشفير كلمة المرور
        $data['password'] = Hash::make($data['password']);
        
        // حفظ المعلم
        $teacher = $this->teacherRepository->create($data);

        // هنا يمكن أن نضيف عمليات إضافية مثل:
        // - إرسال بريد ترحيب
        // - إنشاء إعدادات افتراضية
        // - تسجيل النشاط

        return $teacher;
    }

    /**
     * Update teacher information
     */
    public function update($id, array $data)
    {
        // إذا كانت هناك كلمة مرور جديدة، شفرها
        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }

        return $this->teacherRepository->update($id, $data);
    }

    /**
     * Delete teacher
     */
    public function delete($id)
    {
        return $this->teacherRepository->delete($id);
    }

    /**
     * Get teacher dashboard statistics
     * 
     * هذا مثال على Business Logic معقد
     * يجمع معلومات من عدة جداول
     */
    public function getDashboardStats($teacherId)
    {
        $teacher = $this->teacherRepository->getWithStudents($teacherId);

        return [
            'teacher' => [
                'id' => $teacher->id,
                'name' => $teacher->name,
                'email' => $teacher->email,
            ],
            'statistics' => [
                'total_students' => $teacher->students()->count(),
                'total_exams' => $teacher->exams()->count(),
                'active_exams' => $teacher->exams()->where('status', 'active')->count(),
                'total_posts' => $teacher->posts()->count(),
                'published_posts' => $teacher->posts()->where('is_published', true)->count(),
            ],
        ];
    }

    /**
     * Find teacher by email
     */
    public function getByEmail($email)
    {
        return $this->teacherRepository->findByEmail($email);
    }

    /**
     * Get teacher profile with all relations
     */
    public function getProfile($id)
    {
        $teacher = $this->teacherRepository->getWithStudents($id);
        $teacherWithExams = $this->teacherRepository->getWithExams($id);

        return [
            'teacher' => $teacher,
            'students' => $teacher->students()->paginate(10),
            'exams' => $teacherWithExams->exams()->paginate(10),
            'stats' => $this->getDashboardStats($id),
        ];
    }
}
