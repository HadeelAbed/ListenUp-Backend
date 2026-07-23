# تطبيق Design Patterns على مشروع ListenUp

## 🛠️ خطوات التطبيق العملية

### الخطوة 1: إنشاء مجلدات الـ Patterns

```bash
mkdir -p app/Repositories/Contracts
mkdir -p app/Services
mkdir -p app/Factories
mkdir -p app/Builders
mkdir -p app/Decorators
mkdir -p app/Adapters
mkdir -p app/Traits
mkdir -p app/Events/Listeners
```

---

## 📝 تطبيق Repository Pattern

### Step 1: إنشاء Interface

```php
// app/Repositories/Contracts/TeacherRepositoryInterface.php
<?php

namespace App\Repositories\Contracts;

interface TeacherRepositoryInterface
{
    public function all();
    public function find($id);
    public function create(array $data);
    public function update($id, array $data);
    public function delete($id);
    public function findByEmail($email);
    public function getWithStudents($id);
    public function getWithExams($id);
}
```

### Step 2: إنشاء Implementation

```php
// app/Repositories/TeacherRepository.php
<?php

namespace App\Repositories;

use App\Models\Teacher;
use App\Repositories\Contracts\TeacherRepositoryInterface;

class TeacherRepository implements TeacherRepositoryInterface
{
    protected $model;

    public function __construct(Teacher $teacher)
    {
        $this->model = $teacher;
    }

    public function all()
    {
        return $this->model->paginate(15);
    }

    public function find($id)
    {
        return $this->model->findOrFail($id);
    }

    public function create(array $data)
    {
        return $this->model->create($data);
    }

    public function update($id, array $data)
    {
        $teacher = $this->find($id);
        $teacher->update($data);
        return $teacher;
    }

    public function delete($id)
    {
        return $this->find($id)->delete();
    }

    public function findByEmail($email)
    {
        return $this->model->where('email', $email)->first();
    }

    public function getWithStudents($id)
    {
        return $this->model->with('students')->findOrFail($id);
    }

    public function getWithExams($id)
    {
        return $this->model->with('exams')->findOrFail($id);
    }
}
```

### Step 3: تسجيل في Service Provider

```php
// app/Providers/RepositoryServiceProvider.php
<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Repositories\Contracts\PostRepositoryInterface;
use App\Repositories\PostRepository;
use App\Repositories\Contracts\TeacherRepositoryInterface;
use App\Repositories\TeacherRepository;
use App\Repositories\Contracts\StudentRepositoryInterface;
use App\Repositories\StudentRepository;

class RepositoryServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->bind(PostRepositoryInterface::class, PostRepository::class);
        $this->app->bind(TeacherRepositoryInterface::class, TeacherRepository::class);
        $this->app->bind(StudentRepositoryInterface::class, StudentRepository::class);
    }
}
```

### Step 4: استخدام في Controller

```php
// app/Http/Controllers/Api/TeacherController.php
<?php

namespace App\Http\Controllers\Api;

use App\Repositories\Contracts\TeacherRepositoryInterface;

class TeacherController extends Controller
{
    protected $teacherRepository;

    public function __construct(TeacherRepositoryInterface $teacherRepository)
    {
        $this->teacherRepository = $teacherRepository;
    }

    public function index()
    {
        $teachers = $this->teacherRepository->all();
        return response()->json(['success' => true, 'data' => $teachers]);
    }

    public function show($id)
    {
        $teacher = $this->teacherRepository->getWithStudents($id);
        return response()->json(['success' => true, 'data' => $teacher]);
    }
}
```

---

## 💼 تطبيق Service Layer Pattern

```php
// app/Services/TeacherService.php
<?php

namespace App\Services;

use App\Models\Teacher;
use App\Repositories\Contracts\TeacherRepositoryInterface;
use Illuminate\Support\Facades\Hash;

class TeacherService
{
    protected $teacherRepository;

    public function __construct(TeacherRepositoryInterface $teacherRepository)
    {
        $this->teacherRepository = $teacherRepository;
    }

    /**
     * Register new teacher
     */
    public function registerTeacher(array $data): Teacher
    {
        $data['password'] = Hash::make($data['password']);
        
        return $this->teacherRepository->create($data);
    }

    /**
     * Get teacher dashboard statistics
     */
    public function getDashboardStats(int $teacherId): array
    {
        $teacher = $this->teacherRepository->find($teacherId);

        return [
            'total_students' => $teacher->students()->count(),
            'total_exams' => $teacher->exams()->count(),
            'active_exams' => $teacher->exams()->where('status', 'active')->count(),
            'total_posts' => $teacher->posts()->count(),
            'published_posts' => $teacher->posts()->where('is_published', true)->count(),
        ];
    }

    /**
     * Get teacher profile with all relations
     */
    public function getProfileWithRelations(int $teacherId): array
    {
        $teacher = $this->teacherRepository->find($teacherId);

        return [
            'teacher' => $teacher,
            'students_count' => $teacher->students()->count(),
            'exams_count' => $teacher->exams()->count(),
            'posts_count' => $teacher->posts()->count(),
            'subscriptions' => $teacher->subscriptions()->get(),
        ];
    }

    /**
     * Add student to teacher
     */
    public function addStudent(int $teacherId, array $studentData): array
    {
        $teacher = $this->teacherRepository->find($teacherId);
        
        $studentData['created_by_teacher_id'] = $teacherId;
        $studentData['password'] = Hash::make($studentData['password'] ?? \Illuminate\Support\Str::password());

        $student = \App\Models\Student::create($studentData);

        return [
            'success' => true,
            'student' => $student,
            'message' => 'تم إضافة الطالب بنجاح',
        ];
    }
}
```

---

## 🏭 تطبيق Factory Pattern

```php
// app/Factories/ExamFactory.php
<?php

namespace App\Factories;

use App\Models\Exam;
use Illuminate\Support\Str;

class ExamFactory
{
    /**
     * Create draft exam
     */
    public static function createDraft(
        int $teacherId,
        string $title,
        string $description = ''
    ): Exam {
        return Exam::create([
            'teacher_id' => $teacherId,
            'title' => $title,
            'description' => $description,
            'status' => 'draft',
            'duration_minutes' => 60,
        ]);
    }

    /**
     * Create exam from template
     */
    public static function createFromTemplate(
        int $teacherId,
        Exam $template,
        string $newTitle
    ): Exam {
        $exam = Exam::create([
            'teacher_id' => $teacherId,
            'title' => $newTitle,
            'description' => $template->description,
            'duration_minutes' => $template->duration_minutes,
            'status' => 'draft',
        ]);

        // Copy questions
        foreach ($template->questions as $question) {
            $exam->questions()->create($question->toArray());
        }

        return $exam;
    }

    /**
     * Create quick exam
     */
    public static function createQuick(
        int $teacherId,
        string $title,
        int $questionCount = 5,
        int $durationMinutes = 30
    ): Exam {
        return Exam::create([
            'teacher_id' => $teacherId,
            'title' => $title,
            'description' => 'Quick exam',
            'duration_minutes' => $durationMinutes,
            'is_quick' => true,
            'status' => 'draft',
        ]);
    }
}

// الاستخدام
$exam = ExamFactory::createDraft(auth()->id(), 'Math Test', 'First semester');
$exam = ExamFactory::createFromTemplate(auth()->id(), $template, 'New Exam');
$exam = ExamFactory::createQuick(auth()->id(), 'Quick Quiz', 10, 15);
```

---

## 🔨 تطبيق Builder Pattern

```php
// app/Builders/StudentQueryBuilder.php
<?php

namespace App\Builders;

use App\Models\Student;

class StudentQueryBuilder
{
    protected $query;

    public function __construct()
    {
        $this->query = Student::query();
    }

    public function byTeacher(int $teacherId): self
    {
        $this->query->where('created_by_teacher_id', $teacherId);
        return $this;
    }

    public function active(): self
    {
        $this->query->whereNull('deleted_at');
        return $this;
    }

    public function withExamAttempts(): self
    {
        $this->query->with('examAttempts');
        return $this;
    }

    public function withSubscription(): self
    {
        $this->query->with('subscription');
        return $this;
    }

    public function hasSubscription(): self
    {
        $this->query->whereHas('subscription', function ($q) {
            $q->where('status', 'active');
        });
        return $this;
    }

    public function searchByName(string $name): self
    {
        $this->query->where('name', 'like', "%{$name}%");
        return $this;
    }

    public function sortByName(): self
    {
        $this->query->orderBy('name');
        return $this;
    }

    public function sortByLatest(): self
    {
        $this->query->latest();
        return $this;
    }

    public function paginate(int $perPage = 15)
    {
        return $this->query->paginate($perPage);
    }

    public function get()
    {
        return $this->query->get();
    }
}

// الاستخدام
$students = (new StudentQueryBuilder())
    ->byTeacher(auth()->id())
    ->active()
    ->withSubscription()
    ->hasSubscription()
    ->sortByName()
    ->paginate();

$topStudents = (new StudentQueryBuilder())
    ->byTeacher(auth()->id())
    ->active()
    ->withExamAttempts()
    ->sortByLatest()
    ->get();
```

---

## 🎨 تطبيق Decorator Pattern

```php
// app/Decorators/StudentDecorator.php
<?php

namespace App\Decorators;

interface StudentDecorator
{
    public function decorate(array $student): array;
}

// WithPerformanceDecorator.php
namespace App\Decorators;

class WithPerformanceDecorator implements StudentDecorator
{
    public function decorate(array $student): array
    {
        $attempts = $student['exam_attempts'] ?? [];
        
        $student['performance'] = [
            'total_attempts' => count($attempts),
            'average_score' => count($attempts) > 0 
                ? array_sum(array_column($attempts, 'score')) / count($attempts)
                : 0,
            'highest_score' => count($attempts) > 0 
                ? max(array_column($attempts, 'score'))
                : 0,
        ];

        return $student;
    }
}

// WithProgressDecorator.php
namespace App\Decorators;

class WithProgressDecorator implements StudentDecorator
{
    public function decorate(array $student): array
    {
        $student['progress'] = [
            'exams_completed' => 0,
            'completion_percentage' => 0,
            'next_milestone' => 50,
        ];

        return $student;
    }
}

// StudentDecoratorService.php
namespace App\Services;

class StudentDecoratorService
{
    protected $decorators = [];

    public function addDecorator($decorator): self
    {
        $this->decorators[] = $decorator;
        return $this;
    }

    public function decorate(array $student): array
    {
        foreach ($this->decorators as $decorator) {
            $student = $decorator->decorate($student);
        }
        return $student;
    }

    public function decorateCollection(array $students): array
    {
        return array_map(fn($student) => $this->decorate($student), $students);
    }
}

// الاستخدام
$decorator = new StudentDecoratorService();
$decorator->addDecorator(new WithPerformanceDecorator())
    ->addDecorator(new WithProgressDecorator());

$students = $decorator->decorateCollection($studentsArray);
```

---

## 🔔 تطبيق Observer Pattern (Events)

```php
// app/Events/ExamCreated.php
<?php

namespace App\Events;

use App\Models\Exam;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ExamCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(public Exam $exam)
    {
    }
}

// app/Listeners/LogExamCreated.php
namespace App\Listeners;

use App\Events\ExamCreated;
use Illuminate\Support\Facades\Log;

class LogExamCreated
{
    public function handle(ExamCreated $event)
    {
        Log::info("Exam created", [
            'exam_id' => $event->exam->id,
            'title' => $event->exam->title,
            'teacher' => $event->exam->teacher->name,
        ]);
    }
}

// app/Listeners/NotifyTeacherExamCreated.php
namespace App\Listeners;

use App\Events\ExamCreated;

class NotifyTeacherExamCreated
{
    public function handle(ExamCreated $event)
    {
        // Send notification
    }
}

// في EventServiceProvider
protected $listen = [
    ExamCreated::class => [
        LogExamCreated::class,
        NotifyTeacherExamCreated::class,
    ],
];

// في Controller أو Service
event(new ExamCreated($exam));
```

---

## 💾 تطبيق Singleton Pattern (Config/Logger)

```php
// app/Services/ConfigManager.php
<?php

namespace App\Services;

class ConfigManager
{
    private static $instance;
    private $config = [];

    private function __construct()
    {
        $this->loadConfig();
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function loadConfig()
    {
        $this->config = [
            'app_name' => 'ListenUp',
            'max_students_per_teacher' => 500,
            'max_exam_duration' => 480,
        ];
    }

    public function get(string $key)
    {
        return $this->config[$key] ?? null;
    }

    private function __clone()
    {
    }

    private function __wakeup()
    {
    }
}

// الاستخدام
$config = ConfigManager::getInstance();
$maxStudents = $config->get('max_students_per_teacher');
```

---

## 🔌 تطبيق Adapter Pattern (APIs)

```php
// app/Adapters/PaymentGatewayAdapter.php
<?php

namespace App\Adapters;

interface PaymentGatewayAdapter
{
    public function charge(float $amount, string $cardToken): array;
    public function refund(string $transactionId): array;
    public function verifyPayment(string $transactionId): bool;
}

// app/Adapters/StripeAdapter.php
namespace App\Adapters;

use Stripe\Stripe;
use Stripe\Charge;

class StripeAdapter implements PaymentGatewayAdapter
{
    public function __construct()
    {
        Stripe::setApiKey(env('STRIPE_SECRET'));
    }

    public function charge(float $amount, string $cardToken): array
    {
        try {
            $charge = Charge::create([
                'amount' => (int)($amount * 100),
                'currency' => 'usd',
                'source' => $cardToken,
            ]);

            return [
                'success' => true,
                'transaction_id' => $charge->id,
                'amount' => $charge->amount / 100,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    public function refund(string $transactionId): array
    {
        // Implementation
    }

    public function verifyPayment(string $transactionId): bool
    {
        // Implementation
    }
}

// app/Adapters/PayPalAdapter.php
namespace App\Adapters;

class PayPalAdapter implements PaymentGatewayAdapter
{
    public function charge(float $amount, string $cardToken): array
    {
        // PayPal implementation
    }

    public function refund(string $transactionId): array
    {
        // Implementation
    }

    public function verifyPayment(string $transactionId): bool
    {
        // Implementation
    }
}

// الاستخدام
$gateway = app(PaymentGatewayAdapter::class);
$result = $gateway->charge(100, $cardToken);
```

---

## 🎯 Checklist التطبيق

- [ ] إنشاء مجلدات الـ Patterns
- [ ] تطبيق Repository Pattern
- [ ] تطبيق Service Layer
- [ ] تطبيق Factory Pattern
- [ ] تطبيق Builder Pattern
- [ ] تطبيق Decorator Pattern
- [ ] إنشاء Events و Listeners
- [ ] تطبيق Singleton Pattern
- [ ] تطبيق Adapter Pattern
- [ ] Unit Tests لكل Pattern
- [ ] توثيق الـ Patterns

---

## 📚 الملفات المطلوبة

```
app/
├── Repositories/
│   ├── Contracts/
│   │   ├── PostRepositoryInterface.php
│   │   ├── TeacherRepositoryInterface.php
│   │   └── StudentRepositoryInterface.php
│   ├── PostRepository.php
│   ├── TeacherRepository.php
│   └── StudentRepository.php
├── Services/
│   ├── PostService.php
│   ├── TeacherService.php
│   └── StudentService.php
├── Factories/
│   ├── PostFactory.php
│   ├── ExamFactory.php
│   └── StudentFactory.php
├── Builders/
│   ├── StudentQueryBuilder.php
│   ├── ExamQueryBuilder.php
│   └── PostQueryBuilder.php
├── Decorators/
│   ├── StudentDecorator.php
│   ├── WithPerformanceDecorator.php
│   └── WithProgressDecorator.php
├── Adapters/
│   ├── PaymentGatewayAdapter.php
│   ├── StripeAdapter.php
│   └── PayPalAdapter.php
├── Events/
│   ├── PostPublished.php
│   ├── ExamCreated.php
│   └── StudentRegistered.php
├── Listeners/
│   ├── NotifyTeacherPostPublished.php
│   ├── LogExamCreated.php
│   └── SendWelcomeEmail.php
└── Providers/
    └── RepositoryServiceProvider.php
```

---

## 🔧 Service Provider Registration

```php
// config/app.php
'providers' => [
    // ...
    App\Providers\RepositoryServiceProvider::class,
],
```

---

## ✅ فوائد تطبيق Design Patterns

1. **Maintainability** - سهولة الصيانة
2. **Testability** - سهولة الاختبار
3. **Scalability** - سهولة التوسع
4. **Reusability** - إعادة الاستخدام
5. **Readability** - وضوح الكود
6. **Flexibility** - المرونة
7. **Performance** - الأداء
