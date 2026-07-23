# Quick Start: Design Patterns في Laravel

## 🚀 البدء السريع

### في 30 دقيقة فقط!

---

## Step 1: إنشاء المجلدات (2 دقيقة)

```bash
# في terminal
mkdir -p app/Repositories/Contracts
mkdir -p app/Services
mkdir -p app/Factories
mkdir -p app/Builders
mkdir -p app/Strategies
mkdir -p app/Events
mkdir -p app/Listeners
```

---

## Step 2: إنشاء Interface (3 دقائق)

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
}
```

---

## Step 3: إنشاء Implementation (3 دقائق)

```php
// app/Repositories/TeacherRepository.php
<?php
namespace App\Repositories;

use App\Models\Teacher;
use App\Repositories\Contracts\TeacherRepositoryInterface;

class TeacherRepository implements TeacherRepositoryInterface
{
    public function __construct(protected Teacher $model) {}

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
        $model = $this->find($id);
        $model->update($data);
        return $model;
    }

    public function delete($id)
    {
        return $this->find($id)->delete();
    }
}
```

---

## Step 4: إنشاء Service (5 دقائق)

```php
// app/Services/TeacherService.php
<?php
namespace App\Services;

use App\Repositories\Contracts\TeacherRepositoryInterface;
use Illuminate\Support\Facades\Hash;

class TeacherService
{
    public function __construct(
        protected TeacherRepositoryInterface $repository
    ) {}

    public function register(array $data): \App\Models\Teacher
    {
        $data['password'] = Hash::make($data['password']);
        return $this->repository->create($data);
    }

    public function update($id, array $data): \App\Models\Teacher
    {
        return $this->repository->update($id, $data);
    }

    public function getProfile($id): array
    {
        $teacher = $this->repository->find($id);
        return [
            'teacher' => $teacher,
            'students' => $teacher->students()->count(),
            'exams' => $teacher->exams()->count(),
            'posts' => $teacher->posts()->count(),
        ];
    }
}
```

---

## Step 5: Service Provider (3 دقائق)

```php
// app/Providers/RepositoryServiceProvider.php
<?php
namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Repositories\Contracts\TeacherRepositoryInterface;
use App\Repositories\TeacherRepository;

class RepositoryServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->bind(
            TeacherRepositoryInterface::class,
            TeacherRepository::class
        );
    }
}

// في config/app.php أضف إلى 'providers':
'App\Providers\RepositoryServiceProvider::class',
```

---

## Step 6: استخدام في Controller (3 دقائق)

```php
// app/Http/Controllers/Api/TeacherController.php
<?php
namespace App\Http\Controllers\Api;

use App\Services\TeacherService;

class TeacherController extends Controller
{
    public function __construct(
        protected TeacherService $service
    ) {}

    public function register(\Illuminate\Http\Request $request)
    {
        $teacher = $this->service->register($request->validated());
        return response()->json(['success' => true, 'data' => $teacher], 201);
    }

    public function profile($id)
    {
        $profile = $this->service->getProfile($id);
        return response()->json(['success' => true, 'data' => $profile]);
    }
}
```

---

## Step 7: اختياري - Builder Pattern (5 دقائق)

```php
// app/Builders/TeacherQueryBuilder.php
<?php
namespace App\Builders;

use App\Models\Teacher;

class TeacherQueryBuilder
{
    protected $query;

    public function __construct()
    {
        $this->query = Teacher::query();
    }

    public function withStudents(): self
    {
        $this->query->with('students');
        return $this;
    }

    public function withExams(): self
    {
        $this->query->with('exams');
        return $this;
    }

    public function active(): self
    {
        $this->query->whereNull('deleted_at');
        return $this;
    }

    public function paginate($perPage = 15)
    {
        return $this->query->paginate($perPage);
    }

    public function get()
    {
        return $this->query->get();
    }
}

// الاستخدام
$teachers = (new TeacherQueryBuilder())
    ->withStudents()
    ->withExams()
    ->active()
    ->paginate();
```

---

## Step 8: اختياري - Factory Pattern (3 دقائق)

```php
// app/Factories/TeacherFactory.php
<?php
namespace App\Factories;

use App\Models\Teacher;
use Illuminate\Support\Facades\Hash;

class TeacherFactory
{
    public static function create(
        string $name,
        string $email,
        string $password
    ): Teacher {
        return Teacher::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
        ]);
    }

    public static function createWithDefaults(
        string $name,
        string $email
    ): Teacher {
        return self::create($name, $email, 'password123');
    }
}

// الاستخدام
$teacher = TeacherFactory::create('Ahmed', 'ahmed@example.com', 'secure123');
```

---

## الخطوة التالية: Events (اختياري)

```php
// 1. Create Event
// app/Events/TeacherRegistered.php
<?php
namespace App\Events;

use App\Models\Teacher;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TeacherRegistered
{
    use Dispatchable, SerializesModels;
    public function __construct(public Teacher $teacher) {}
}

// 2. Create Listener
// app/Listeners/SendWelcomeEmail.php
<?php
namespace App\Listeners;

use App\Events\TeacherRegistered;

class SendWelcomeEmail
{
    public function handle(TeacherRegistered $event)
    {
        // Send email
        \Mail::to($event->teacher->email)->send(
            new \App\Mail\WelcomeMail($event->teacher)
        );
    }
}

// 3. في EventServiceProvider
protected $listen = [
    TeacherRegistered::class => [
        SendWelcomeEmail::class,
    ],
];

// 4. استخدام
event(new TeacherRegistered($teacher));
```

---

## ✅ Testing

```php
// tests/Feature/TeacherServiceTest.php
<?php
namespace Tests\Feature;

use App\Services\TeacherService;
use App\Repositories\Contracts\TeacherRepositoryInterface;
use Mockery;
use Tests\TestCase;

class TeacherServiceTest extends TestCase
{
    public function test_register_teacher()
    {
        $repository = Mockery::mock(TeacherRepositoryInterface::class);
        $repository->shouldReceive('create')->once()->andReturn(new \App\Models\Teacher());

        $service = new TeacherService($repository);
        $teacher = $service->register([
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => 'password',
        ]);

        $this->assertNotNull($teacher);
    }
}
```

---

## 🎯 Checklist

- [ ] أنشأت المجلدات
- [ ] أنشأت Interface
- [ ] أنشأت Repository Implementation
- [ ] أنشأت Service
- [ ] أضفت Service Provider
- [ ] استخدمت في Controller
- [ ] أضفت اختياري: Builder
- [ ] أضفت اختياري: Factory
- [ ] أضفت اختياري: Events
- [ ] كتبت Tests

---

## 📚 الخطوة بعدها

بعد إتقان Repository + Service + Factory:

1. **Builder Pattern**: للـ Complex Queries
2. **Decorator Pattern**: لإضافة Features
3. **Observer Pattern**: للـ Events و Notifications
4. **Strategy Pattern**: للـ Algorithms المختلفة
5. **Adapter Pattern**: للـ External APIs

---

## 💡 Tips

### Tip 1: استخدم Type Hints

```php
// ✅ Good
public function __construct(TeacherRepositoryInterface $repository) {}

// ❌ Bad
public function __construct($repository) {}
```

### Tip 2: استخدم Constructor Property Promotion

```php
// ✅ Modern PHP
public function __construct(protected TeacherService $service) {}

// ❌ Old
private $service;
public function __construct(TeacherService $service) {
    $this->service = $service;
}
```

### Tip 3: استخدم Method Chaining

```php
// ✅ Fluent
$teachers = (new TeacherQueryBuilder())
    ->active()
    ->withStudents()
    ->paginate();

// ❌ Traditional
$builder = new TeacherQueryBuilder();
$builder->active();
$builder->withStudents();
$teachers = $builder->paginate();
```

### Tip 4: استخدم Contracts

```php
// ✅ Easy to test
interface TeacherServiceInterface { }
class TeacherService implements TeacherServiceInterface { }

// ❌ Hard to mock
class TeacherService { }
```

---

## 🔗 الملفات الكاملة

- `DESIGN_PATTERNS_GUIDE.md` - شرح شامل لكل Pattern
- `DESIGN_PATTERNS_IMPLEMENTATION.md` - تطبيق عملي
- `DESIGN_PATTERNS_BEST_PRACTICES.md` - Best Practices
- `DESIGN_PATTERNS_REAL_WORLD_EXAMPLE.md` - مثال واقعي متكامل

---

## ⏱️ الوقت اللازم

| Pattern    | وقت التعلم | وقت التطبيق |
| ---------- | ---------- | ----------- |
| Repository | 10 min     | 15 min      |
| Service    | 10 min     | 15 min      |
| Factory    | 5 min      | 10 min      |
| Builder    | 10 min     | 15 min      |
| Decorator  | 10 min     | 20 min      |
| Observer   | 10 min     | 15 min      |
| **Total**  | **55 min** | **90 min**  |

---

## 🚀 Next Steps

1. ✅ Apply Repository to Posts Model
2. ✅ Apply Service to Student Registration
3. ✅ Apply Factory to Exam Creation
4. ✅ Apply Builder to Complex Queries
5. ✅ Apply Events to Notifications
6. ✅ Write Unit Tests
7. ✅ Document the Code
8. ✅ Refactor Old Code

---

## 📞 الدعم

### المشاكل الشائعة

**مشكلة**: "Interface not found"

```
✅ تأكد من اسم الـ Namespace صحيح
✅ جرب `php artisan dump-autoload`
```

**مشكلة**: "Binding in service container failed"

```
✅ تأكد من أن Service Provider مضافة في config/app.php
✅ جرب `php artisan cache:clear`
```

**مشكلة**: "Method not found"

```
✅ تأكد من أن Method معرفة في Interface و Implementation
✅ تأكد من أن Object الصحيح يُمرر
```

---

## 🎓 Resources

- [Laravel Documentation](https://laravel.com/docs)
- [SOLID Principles](https://en.wikipedia.org/wiki/SOLID)
- [Design Patterns Book](https://refactoring.guru/design-patterns)

---

**Happy Coding! 🎉**

تذكر: البدء ببسيط أفضل من التعقيد. أضف Patterns عندما تحتاجها، لا قبلها!
