# Best Practices و Common Mistakes في Design Patterns

## ✅ Best Practices

### 1. Repository Pattern

#### ✅ الطريقة الصحيحة

```php
// استخدام Interface
class PostController
{
    public function __construct(PostRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }
}

// استخدام Method Chaining
$posts = $this->repository->byTeacher($id)
    ->published()
    ->paginate();
```

#### ❌ الطريقة الخاطئة

```php
// استخدام Model مباشرة
class PostController
{
    public function index()
    {
        $posts = Post::all(); // ❌ لا تفصل Concerns
    }
}

// استخدام Repository بدون Interface
class PostRepository
{
    // ❌ يجعل الـ Testing صعب
}
```

---

### 2. Service Layer Pattern

#### ✅ الطريقة الصحيحة

```php
class PostService
{
    protected $postRepository;

    public function __construct(PostRepositoryInterface $repository)
    {
        $this->postRepository = $repository;
    }

    // Methods with single responsibility
    public function createPost(array $data): Post
    {
        $post = $this->postRepository->create($data);
        event(new PostCreated($post));
        return $post;
    }

    public function publishPost(int $postId): Post
    {
        $post = $this->postRepository->update($postId, [
            'is_published' => true,
            'published_at' => now(),
        ]);
        event(new PostPublished($post));
        return $post;
    }
}
```

#### ❌ الطريقة الخاطئة

```php
class PostService
{
    // ❌ God Object - يفعل كل شيء
    public function doEverything($data)
    {
        // Create, publish, notify, log, cache...
    }

    // ❌ لا يستخدم Repository
    public function create(array $data)
    {
        return Post::create($data);
    }
}
```

---

### 3. Factory Pattern

#### ✅ الطريقة الصحيحة

```php
// Factory Methods تعود Objects مكتملة
class PostFactory
{
    public static function createAnnouncement(
        int $teacherId,
        string $title,
        string $description
    ): Post {
        return Post::create([
            'teacher_id' => $teacherId,
            'title' => $title,
            'description' => $description,
            'type' => 'announcement',
            'is_published' => true,
            'published_at' => now(),
        ]);
    }
}

// استخدام واضح
$post = PostFactory::createAnnouncement(1, 'Welcome', 'First post');
```

#### ❌ الطريقة الخاطئة

```php
// ❌ Factory ناقصة
class PostFactory
{
    public static function create(array $data): Post
    {
        return Post::create($data); // ❌ ما الفائدة؟
    }
}

// ❌ Logic معقد في Factory
class PostFactory
{
    public static function create(array $data): Post
    {
        // 50 lines of logic ❌
    }
}
```

---

### 4. Builder Pattern

#### ✅ الطريقة الصحيحة

```php
$students = (new StudentQueryBuilder())
    ->byTeacher(auth()->id())
    ->active()
    ->hasActiveSubscription()
    ->searchByName('Ahmed')
    ->sortByLatest()
    ->paginate(20);
```

#### ❌ الطريقة الخاطئة

```php
// ❌ Builder بدون Fluent Interface
class StudentQueryBuilder
{
    public function byTeacher($id) { /* ... */ }
    public function active() { /* ... */ }
    // لا ترجع $this
}

// ❌ Builder معقدة جداً
class StudentQueryBuilder
{
    public function withEverything() { /* ... */ }
    public function getEverythingIncludingTheKitchenSink() { /* ... */ }
}
```

---

### 5. Decorator Pattern

#### ✅ الطريقة الصحيحة

```php
class PostDecoratorService
{
    protected $decorators = [];

    public function addDecorator(PostDecorator $decorator): self
    {
        $this->decorators[] = $decorator;
        return $this;
    }

    // Single Responsibility - كل decorator يفعل واحد فقط
}

$decorator = new PostDecoratorService();
$decorator->addDecorator(new WithAuthorDecorator())
    ->addDecorator(new WithStatisticsDecorator());
```

#### ❌ الطريقة الخاطئة

```php
// ❌ Decorator كبيرة تفعل كل شيء
class MegaDecorator implements PostDecorator
{
    public function decorate($post) {
        // 200 lines
    }
}

// ❌ Order matters ولا يوجد documentation
$decorator->addDecorator(new A())
    ->addDecorator(new B()) // قد يعطي نتيجة مختلفة
```

---

### 6. Observer Pattern (Events)

#### ✅ الطريقة الصحيحة

```php
// Event واضح ومحدد
class PostPublished
{
    public function __construct(public Post $post) { }
}

// Listeners مستقلة
class NotifyStudentsPostPublished { /* ... */ }
class LogPostPublished { /* ... */ }
class CachePostPublished { /* ... */ }

// في EventServiceProvider
protected $listen = [
    PostPublished::class => [
        NotifyStudentsPostPublished::class,
        LogPostPublished::class,
        CachePostPublished::class,
    ],
];

// استخدام
event(new PostPublished($post));
```

#### ❌ الطريقة الخاطئة

```php
// ❌ Events عامة جداً
class DataChanged { }

// ❌ Listeners مرتبطة
class NotifyAndLogAndCacheAndSendEmail {
    public function handle($event) { /* 500 lines */ }
}

// ❌ Magic Events
event('some.event'); // ❌ أين تعريفها؟
```

---

### 7. Singleton Pattern

#### ✅ الطريقة الصحيحة

```php
class ConfigManager
{
    private static $instance;

    private function __construct() { }

    public static function getInstance(): self
    {
        if (!self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    // Prevent cloning
    private function __clone() { }
    private function __wakeup() { }
}
```

#### ❌ الطريقة الخاطئة

```php
// ❌ Singleton بدون حماية
class LoggerService
{
    public static $instance;

    public static function getInstance()
    {
        // لا يحمي من Cloning أو Serialization
        return self::$instance;
    }
}

// ❌ Abuse الـ Singleton
class God { // ❌ يحتوي على كل شيء
    private static $instance;
}
```

---

### 8. Adapter Pattern

#### ✅ الطريقة الصحيحة

```php
// Interface واحدة
interface PaymentGatewayAdapter
{
    public function charge(float $amount, string $token): array;
}

// Implementation مختلفة
class StripeAdapter implements PaymentGatewayAdapter { /* ... */ }
class PayPalAdapter implements PaymentGatewayAdapter { /* ... */ }

// استخدام
$gateway = resolve(PaymentGatewayAdapter::class);
$result = $gateway->charge(100, $token);
```

#### ❌ الطريقة الخاطئة

```php
// ❌ Interface معقدة
interface PaymentAdapter
{
    public function chargeWithStripe();
    public function chargeWithPayPal();
    public function chargeWithSquare();
}

// ❌ Implementation يفعل كل شيء
class PaymentAdapter
{
    public function charge($amount, $type, $token) {
        switch($type) {
            case 'stripe': // 100 lines
            case 'paypal': // 100 lines
        }
    }
}
```

---

## ⚠️ Common Mistakes

### Mistake 1: Over-Engineering

```php
// ❌ Pattern بدون فائدة
class SimpleRepository implements RepositoryInterface
{
    public function all() { return Model::all(); }
}

// ✅ استخدم Pattern عند الحاجة
// للـ Projects الصغيرة, قد لا تحتاج Repository
```

### Mistake 2: Not Testing

```php
// ❌ Design Pattern بدون Tests
class TeacherService { /* ... */ }

// ✅ دائماً أكتب Tests
class TeacherServiceTest extends TestCase
{
    public function test_register_teacher()
    {
        $service = new TeacherService(new MockRepository());
        $teacher = $service->register($data);
        $this->assertNotNull($teacher);
    }
}
```

### Mistake 3: Mixing Patterns

```php
// ❌ mixing بطريقة مربكة
class WeirdService
{
    public function __construct(Factory $factory, Repository $repo, Builder $builder)
    {
        // كل الـ Patterns معاً!
    }
}

// ✅ استخدم الـ Patterns بوضوح
class StudentService
{
    public function __construct(StudentRepositoryInterface $repository)
    {
        // واحدة في الوقت
    }
}
```

### Mistake 4: Ignoring SOLID

```php
// ❌ Violates Single Responsibility
class UserService
{
    public function registerUser() { /* ... */ }
    public function sendEmail() { /* ... */ }
    public function logActivity() { /* ... */ }
    public function processPayment() { /* ... */ }
}

// ✅ Follows SOLID
class UserRegistrationService
{
    public function __construct(
        UserRepositoryInterface $repository,
        EmailServiceInterface $emailService
    ) { }

    public function register(array $data): User
    {
        $user = $this->repository->create($data);
        $this->emailService->sendWelcome($user);
        return $user;
    }
}
```

### Mistake 5: Not Using Dependency Injection

```php
// ❌ Hard to test
class PostService
{
    public function create(array $data)
    {
        $post = new Post();
        $post->fill($data)->save();
        return $post;
    }
}

// ✅ Easy to test
class PostService
{
    public function __construct(PostRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function create(array $data): Post
    {
        return $this->repository->create($data);
    }
}
```

---

## 🎯 Performance Tips

### 1. Caching

```php
class PostRepository implements PostRepositoryInterface
{
    public function find($id)
    {
        return Cache::remember("post.{$id}", 3600, function () use ($id) {
            return $this->model->findOrFail($id);
        });
    }
}
```

### 2. Lazy Loading

```php
class PostQueryBuilder
{
    public function withAuthor(): self
    {
        $this->query->with('teacher'); // Eager loading
        return $this;
    }
}
```

### 3. Query Optimization

```php
public function getAnalytics()
{
    return $this->model
        ->selectRaw('type, COUNT(*) as count, AVG(views_count) as avg_views')
        ->groupBy('type')
        ->get();
}
```

---

## 📊 Pattern Selection Guide

```
┌─ Project Size?
├─ Small (<100 classes)
│  └─ Services + Events = Enough
├─ Medium (100-500 classes)
│  └─ Services + Repository + Events + Builder
└─ Large (>500 classes)
   └─ All Patterns + DDD

┌─ Database Usage?
├─ Simple CRUD
│  └─ Repository + Factory
├─ Complex Queries
│  └─ Repository + Builder
└─ Multiple DBs
   └─ Adapter + Repository

┌─ Integration Needs?
├─ Single Service
│  └─ Service Layer
├─ Multiple Services
│  └─ Adapter Pattern
└─ Event-Driven
   └─ Observer Pattern
```

---

## 🔄 Migration Path

### Phase 1: Foundation

- [ ] Create Services for Business Logic
- [ ] Create Events for Notifications
- [ ] Basic Error Handling

### Phase 2: Repository

- [ ] Create Repository Interfaces
- [ ] Create Repository Implementations
- [ ] Inject in Services

### Phase 3: Builders & Factories

- [ ] Create QueryBuilders
- [ ] Create Factories
- [ ] Replace raw queries

### Phase 4: Advanced Patterns

- [ ] Adapters for Integrations
- [ ] Decorators for Extensions
- [ ] Strategies for Algorithms

---

## 📚 Testing with Patterns

```php
class PostServiceTest extends TestCase
{
    public function test_create_post()
    {
        $repository = Mockery::mock(PostRepositoryInterface::class);
        $repository->shouldReceive('create')->once()->andReturn(new Post());

        $service = new PostService($repository);
        $post = $service->createPost(['title' => 'Test']);

        $this->assertNotNull($post);
    }
}
```

---

## ✨ Summary

| Pattern    | Use When                    | Avoid When                |
| ---------- | --------------------------- | ------------------------- |
| Repository | Need DB Abstraction         | Simple Projects           |
| Service    | Complex Business Logic      | Simple Controllers        |
| Factory    | Creating Objects            | Simple Objects            |
| Builder    | Complex Queries             | Simple Queries            |
| Decorator  | Adding Features Dynamically | Static Features           |
| Observer   | Event-Driven Architecture   | Simple Operations         |
| Singleton  | Single Instance Needed      | Multiple Instances Better |
| Adapter    | Integrating External APIs   | Internal Code             |
