# Design Patterns: Cheat Sheet (ملخص شامل)

## 📚 الـ 9 Patterns في صفحة واحدة

---

## 1️⃣ Repository Pattern

**الفكرة**: فصل البيانات عن Business Logic

```php
// Interface
interface TeacherRepositoryInterface {
    public function find($id);
    public function create(array $data);
    public function update($id, array $data);
}

// Implementation
class TeacherRepository implements TeacherRepositoryInterface { }

// استخدام
public function __construct(TeacherRepositoryInterface $repo) {
    $this->repo = $repo;
}

$teacher = $this->repo->find(1);
```

**فوائد**: Testable, Flexible, Decoupled
**متى**: عندما تحتاج أكثر من طريقة وصول للبيانات

---

## 2️⃣ Service Layer Pattern

**الفكرة**: عزل Business Logic عن Controllers

```php
class TeacherService {
    public function __construct(
        TeacherRepositoryInterface $repo
    ) { }

    public function register(array $data) {
        $data['password'] = Hash::make($data['password']);
        return $this->repo->create($data);
    }
}

// في Controller
$teacher = $this->service->register($request->validated());
```

**فوائد**: Reusable, Testable, Maintainable
**متى**: عندما تكون Business Logic معقدة

---

## 3️⃣ Factory Pattern

**الفكرة**: طريقة موحدة لإنشاء Objects

```php
class TeacherFactory {
    public static function create(string $name, string $email): Teacher {
        return Teacher::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('password'),
        ]);
    }

    public static function createAdmin(string $name, string $email): Teacher {
        return self::create($name, $email);
        // then assign admin role
    }
}

// الاستخدام
$teacher = TeacherFactory::create('Ahmed', 'ahmed@test.com');
```

**فوائد**: Simplified creation, Flexibility
**متى**: عندما تكون طريقة الإنشاء معقدة

---

## 4️⃣ Builder Pattern

**الفكرة**: بناء Queries معقدة بشكل قابل للقراءة

```php
class TeacherQueryBuilder {
    protected $query;

    public function __construct() {
        $this->query = Teacher::query();
    }

    public function active(): self {
        $this->query->where('status', 'active');
        return $this;
    }

    public function withStudents(): self {
        $this->query->with('students');
        return $this;
    }

    public function paginate($perPage = 15) {
        return $this->query->paginate($perPage);
    }
}

// الاستخدام
$teachers = (new TeacherQueryBuilder())
    ->active()
    ->withStudents()
    ->paginate();
```

**فوائد**: Readability, Flexibility, Chaining
**متى**: عندما تكون Queries معقدة

---

## 5️⃣ Decorator Pattern

**الفكرة**: إضافة Features ديناميكياً

```php
interface StudentDecorator {
    public function decorate(array $student): array;
}

class WithPerformanceDecorator implements StudentDecorator {
    public function decorate(array $student): array {
        $student['performance'] = [
            'avg_score' => 85.5,
            'total_exams' => 5,
        ];
        return $student;
    }
}

class DecoratorService {
    protected $decorators = [];

    public function add($decorator): self {
        $this->decorators[] = $decorator;
        return $this;
    }

    public function decorate(array $data): array {
        foreach ($this->decorators as $dec) {
            $data = $dec->decorate($data);
        }
        return $data;
    }
}

// الاستخدام
$service = new DecoratorService();
$service->add(new WithPerformanceDecorator())
    ->add(new WithProgressDecorator());
$decorated = $service->decorate($studentArray);
```

**فوائد**: Flexibility, No Inheritance Needed
**متى**: عندما تريد إضافة Features بدون تعديل الـ Original Class

---

## 6️⃣ Observer Pattern (Events)

**الفكرة**: Loose coupling بين Components

```php
// Event
class TeacherCreated {
    public function __construct(public Teacher $teacher) { }
}

// Listener 1
class SendWelcomeEmail {
    public function handle(TeacherCreated $event) {
        Mail::to($event->teacher->email)->send(new WelcomeMail());
    }
}

// Listener 2
class LogTeacherCreated {
    public function handle(TeacherCreated $event) {
        Log::info('Teacher created: ' . $event->teacher->name);
    }
}

// في EventServiceProvider
protected $listen = [
    TeacherCreated::class => [
        SendWelcomeEmail::class,
        LogTeacherCreated::class,
    ],
];

// في Service
event(new TeacherCreated($teacher));
```

**فوائد**: Loose coupling, Reusable, Async capable
**متى**: عندما تريد Multiple Listeners لنفس الـ Action

---

## 7️⃣ Strategy Pattern

**الفكرة**: تبديل Algorithms في Runtime

```php
interface GradingStrategy {
    public function grade(array $response, array $question): float;
}

class MultipleChoiceStrategy implements GradingStrategy {
    public function grade(array $response, array $question): float {
        return $response['answer'] === $question['correct']
            ? $question['points'] : 0;
    }
}

class EssayStrategy implements GradingStrategy {
    public function grade(array $response, array $question): float {
        return 0; // Manual grading needed
    }
}

// الاستخدام
$strategies = [
    'multiple_choice' => new MultipleChoiceStrategy(),
    'essay' => new EssayStrategy(),
];

$score = $strategies[$question['type']]->grade($response, $question);
```

**فوائد**: Flexibility, Easy to add new strategies
**متى**: عندما تكون عندك خوارزميات مختلفة

---

## 8️⃣ Singleton Pattern

**الفكرة**: Single Instance globally accessible

```php
class ConfigManager {
    private static $instance;
    private $config = [];

    private function __construct() {
        $this->config = config('app');
    }

    public static function getInstance(): self {
        if (!self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function get(string $key) {
        return $this->config[$key] ?? null;
    }

    private function __clone() { }
}

// الاستخدام
$config = ConfigManager::getInstance();
$appName = $config->get('name');
```

**فوائد**: Single source of truth
**متى**: Configuration, Logger, Cache managers
⚠️ **احذر**: قد تجعل Testing صعب

---

## 9️⃣ Adapter Pattern

**الفكرة**: Integrate third-party services

```php
interface PaymentGateway {
    public function charge(float $amount, string $token): array;
}

class StripeAdapter implements PaymentGateway {
    public function charge(float $amount, string $token): array {
        $charge = Stripe\Charge::create([
            'amount' => (int)($amount * 100),
            'currency' => 'usd',
            'source' => $token,
        ]);

        return [
            'success' => true,
            'transaction_id' => $charge->id,
        ];
    }
}

class PayPalAdapter implements PaymentGateway {
    public function charge(float $amount, string $token): array {
        // PayPal implementation
    }
}

// الاستخدام - يمكن تبديل الـ Provider بسهولة
$gateway = app(PaymentGateway::class);
$result = $gateway->charge(100, $cardToken);
```

**فوائد**: Easy switching between providers
**متى**: Third-party integrations (Payment, Email, SMS)

---

## 🎯 Decision Matrix - متى تستخدم أي Pattern?

```
Project Type         | Recommended Patterns
--------------------|--------------------
Small (< 20 models)  | Service + Events
Medium (20-100)      | Repository + Service + Events + Factory
Large (100+)         | All patterns + DDD
--------------------|--------------------
DB Operations        | Repository + Builder
Complex Logic        | Service + Strategy
Object Creation      | Factory
API Integration      | Adapter
Dynamic Features     | Decorator
Notifications        | Observer/Events
Configuration        | Singleton
--------------------|--------------------
Start Learning       | Repository → Service → Factory
Quick Wins           | Events → Builder → Decorator
Advanced            | Strategy → Adapter → Singleton
```

---

## 📊 Complexity vs Benefit

```
┌─────────────────────────────────────────┐
│  Very Beneficial                        │
│  ├─ Repository    ████░  (Easy)        │
│  ├─ Service       ████░  (Easy)        │
│  ├─ Factory       ███░░  (Medium)      │
│  ├─ Builder       ███░░  (Medium)      │
│  ├─ Events        ███░░  (Medium)      │
│  ├─ Decorator     ███░░  (Medium)      │
│  ├─ Strategy      ██░░░  (Hard)        │
│  ├─ Adapter       ██░░░  (Hard)        │
│  └─ Singleton     █░░░░  (Risky)       │
└─────────────────────────────────────────┘
```

---

## ✅ Best Practices Checklist

```
□ استخدم Interfaces دائماً
□ استخدم Dependency Injection
□ Single Responsibility Principle
□ اكتب Tests أولاً (TDD)
□ لا تفرط في الـ Patterns
□ اقرأ SOLID Principles
□ توثق الـ Code
□ Code Review قبل Deploy
□ Performance Testing
□ Security Audit
```

---

## ❌ Common Mistakes

```
WRONG ❌                          | RIGHT ✅
-----------------------------------------
new Service()                    | Inject $service
Service::getInstance()           | Dependency Injection
try { } catch { }               | Custom Exceptions
Global Variables                 | Services
$GLOBALS, static                | Singletons (careful!)
No Tests                         | 100% Coverage
Hard to test                     | Mockable interfaces
Tight Coupling                   | Loose Coupling
God Object Service              | Single Responsibility
Multiple Patterns mixed         | One Pattern at a time
```

---

## 🚀 Implementation Flow

```
Week 1: Repository + Service
├─ Create Repository Interface
├─ Create Repository Implementation
├─ Create Service
├─ Update Controllers
└─ Write Tests

Week 2: Factory + Builder + Events
├─ Create Factories
├─ Create QueryBuilders
├─ Create Events & Listeners
└─ Write Tests

Week 3+: Advanced Patterns
├─ Create Decorators
├─ Create Strategies
├─ Create Adapters
└─ Optimize & Performance
```

---

## 📝 File Structure

```
app/
├── Repositories/
│   ├── Contracts/
│   │   ├── TeacherRepositoryInterface.php
│   │   ├── StudentRepositoryInterface.php
│   │   └── ExamRepositoryInterface.php
│   ├── TeacherRepository.php
│   ├── StudentRepository.php
│   └── ExamRepository.php
├── Services/
│   ├── TeacherService.php
│   ├── StudentService.php
│   └── ExamService.php
├── Factories/
│   ├── TeacherFactory.php
│   ├── StudentFactory.php
│   └── ExamFactory.php
├── Builders/
│   ├── TeacherQueryBuilder.php
│   ├── StudentQueryBuilder.php
│   └── ExamQueryBuilder.php
├── Decorators/
│   ├── StudentDecorator.php
│   ├── WithPerformanceDecorator.php
│   └── WithProgressDecorator.php
├── Strategies/
│   ├── GradingStrategy.php
│   ├── MultipleChoiceStrategy.php
│   └── EssayStrategy.php
├── Adapters/
│   ├── PaymentGateway.php
│   ├── StripeAdapter.php
│   └── PayPalAdapter.php
├── Events/
│   ├── TeacherCreated.php
│   ├── ExamSubmitted.php
│   └── StudentRegistered.php
├── Listeners/
│   ├── SendWelcomeEmail.php
│   ├── LogTeacherCreated.php
│   └── NotifyExamSubmitted.php
└── Providers/
    ├── RepositoryServiceProvider.php
    └── EventServiceProvider.php
```

---

## 🧪 Testing Pattern

```php
// Test Repository
$mock = Mockery::mock(RepositoryInterface::class);
$mock->shouldReceive('find')->with(1)->andReturn($model);

// Test Service with Mock
$service = new Service($mock);
$result = $service->getById(1);

// Test Controller
$response = $this->get('/api/resource');
$response->assertStatus(200);

// Test Events
Event::fake();
event(new TestEvent($data));
Event::assertDispatched(TestEvent::class);
```

---

## 📊 Performance Impact

| Pattern    | Memory | Speed | Best For            |
| ---------- | ------ | ----- | ------------------- |
| Repository | +5%    | +2%   | Data abstraction    |
| Service    | +2%    | +1%   | Business logic      |
| Factory    | +1%    | +1%   | Object creation     |
| Builder    | +3%    | +2%   | Query building      |
| Decorator  | +4%    | +2%   | Feature addition    |
| Observer   | +2%    | +3%   | Event handling      |
| Strategy   | +1%    | 0%    | Algorithm switching |
| Adapter    | +2%    | +5%   | External services   |
| Singleton  | -10%   | 0%    | Shared instance     |

---

## 🎓 Learning Resources

1. **Read First**
    - DESIGN_PATTERNS_GUIDE.md
    - DESIGN_PATTERNS_BEST_PRACTICES.md

2. **Understand**
    - DESIGN_PATTERNS_REAL_WORLD_EXAMPLE.md
    - DESIGN_PATTERNS_IMPLEMENTATION.md

3. **Practice**
    - QUICK_START_DESIGN_PATTERNS.md
    - DESIGN_PATTERNS_TEMPLATES.md

4. **Reference**
    - This Cheat Sheet
    - DESIGN_PATTERNS_ROADMAP.md

---

## 🎯 Your Next Steps

```
1. Choose one pattern (Start with Repository)
2. Read the guide
3. Copy template
4. Implement
5. Write tests
6. Deploy
7. Move to next pattern
```

---

## 📞 Quick Reference

```php
// Repository - فصل Data Access
public function __construct(Interface $repo) { }

// Service - ضع Business Logic
public function complexOperation() { }

// Factory - طريقة موحدة للإنشاء
TeacherFactory::create($name, $email);

// Builder - Queries سهلة
(new QueryBuilder())->active()->paginate();

// Decorator - إضافة Features
$decorator->add(new Decorator())->decorate($data);

// Observer - اسمع الـ Events
event(new Event($data));

// Strategy - تبديل Algorithms
$strategy->execute($data);

// Adapter - وصل الخدمات الخارجية
$adapter->charge($amount, $token);

// Singleton - Instance واحد
Singleton::getInstance();
```

---

**Congratulations!** أنت الآن تفهم جميع الـ 9 Design Patterns! 🎉

---

## 🏁 Success Metrics

- [ ] تفهم مفهوم كل Pattern
- [ ] تعرف متى تستخدم كل Pattern
- [ ] يمكنك تطبيق Pattern في 15 دقيقة
- [ ] تكتب Tests لـ Patterns
- [ ] تستطيع شرح Pattern لزميل

---

**Good Luck! 🚀**
