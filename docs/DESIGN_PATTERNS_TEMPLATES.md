# Design Patterns Templates - النماذج الجاهزة

استخدم هذه النماذج الجاهزة! انسخ والصق وعدّل!

---

## 🔌 Repository Interface Template

```php
<?php
namespace App\Repositories\Contracts;

interface {{ModelName}}RepositoryInterface
{
    public function all($perPage = 15);
    public function find($id);
    public function create(array $data);
    public function update($id, array $data);
    public function delete($id);
    public function findBy(string $column, $value);
    public function getLatest($limit = 10);
    public function paginate($perPage = 15);
}
```

---

## 💾 Repository Implementation Template

```php
<?php
namespace App\Repositories;

use App\Models\{{ModelName}};
use App\Repositories\Contracts\{{ModelName}}RepositoryInterface;

class {{ModelName}}Repository implements {{ModelName}}RepositoryInterface
{
    protected $model;

    public function __construct({{ModelName}} $model)
    {
        $this->model = $model;
    }

    public function all($perPage = 15)
    {
        return $this->model->paginate($perPage);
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

    public function findBy(string $column, $value)
    {
        return $this->model->where($column, $value)->first();
    }

    public function getLatest($limit = 10)
    {
        return $this->model->latest()->limit($limit)->get();
    }

    public function paginate($perPage = 15)
    {
        return $this->model->paginate($perPage);
    }
}
```

---

## 💼 Service Template

```php
<?php
namespace App\Services;

use App\Repositories\Contracts\{{ModelName}}RepositoryInterface;

class {{ModelName}}Service
{
    protected ${{modelVariable}}Repository;

    public function __construct({{ModelName}}RepositoryInterface ${{modelVariable}}Repository)
    {
        $this->{{modelVariable}}Repository = ${{modelVariable}}Repository;
    }

    /**
     * Get all records
     */
    public function getAll($perPage = 15)
    {
        return $this->{{modelVariable}}Repository->all($perPage);
    }

    /**
     * Get single record
     */
    public function getById($id)
    {
        return $this->{{modelVariable}}Repository->find($id);
    }

    /**
     * Create new record
     */
    public function create(array $data)
    {
        // Add business logic here

        return $this->{{modelVariable}}Repository->create($data);
    }

    /**
     * Update record
     */
    public function update($id, array $data)
    {
        // Add business logic here

        return $this->{{modelVariable}}Repository->update($id, $data);
    }

    /**
     * Delete record
     */
    public function delete($id)
    {
        return $this->{{modelVariable}}Repository->delete($id);
    }
}
```

---

## 🏭 Factory Template

```php
<?php
namespace App\Factories;

use App\Models\{{ModelName}};

class {{ModelName}}Factory
{
    /**
     * Create default record
     */
    public static function create(array $data): {{ModelName}}
    {
        return {{ModelName}}::create($data);
    }

    /**
     * Create with specific state
     */
    public static function createActive(array $data): {{ModelName}}
    {
        return self::create([
            ....$data,
            'status' => 'active',
        ]);
    }

    /**
     * Create from another record
     */
    public static function createFromTemplate({{ModelName}} $template): {{ModelName}}
    {
        return self::create($template->toArray());
    }
}
```

---

## 🔨 Builder Template

```php
<?php
namespace App\Builders;

use App\Models\{{ModelName}};

class {{ModelName}}QueryBuilder
{
    protected $query;

    public function __construct()
    {
        $this->query = {{ModelName}}::query();
    }

    public function active(): self
    {
        $this->query->where('status', 'active');
        return $this;
    }

    public function inactive(): self
    {
        $this->query->where('status', '!=', 'active');
        return $this;
    }

    public function latest(): self
    {
        $this->query->latest();
        return $this;
    }

    public function oldest(): self
    {
        $this->query->oldest();
        return $this;
    }

    public function sortBy(string $column, string $direction = 'asc'): self
    {
        $this->query->orderBy($column, $direction);
        return $this;
    }

    public function search(string $column, string $value): self
    {
        $this->query->where($column, 'like', "%{$value}%");
        return $this;
    }

    public function filter(string $column, $value): self
    {
        $this->query->where($column, $value);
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

    public function first()
    {
        return $this->query->first();
    }

    public function count()
    {
        return $this->query->count();
    }
}
```

---

## 🎨 Decorator Interface Template

```php
<?php
namespace App\Decorators;

interface {{ModelName}}Decorator
{
    public function decorate(array $data): array;
}
```

---

## 🎨 Concrete Decorator Template

```php
<?php
namespace App\Decorators;

class {{DecoratorName}} implements {{ModelName}}Decorator
{
    public function decorate(array $data): array
    {
        // Add your decoration logic here
        $data['decorated'] = true;

        return $data;
    }
}
```

---

## 📤 Decorator Service Template

```php
<?php
namespace App\Services;

class {{ModelName}}DecoratorService
{
    protected $decorators = [];

    public function addDecorator($decorator): self
    {
        $this->decorators[] = $decorator;
        return $this;
    }

    public function decorate(array $data): array
    {
        foreach ($this->decorators as $decorator) {
            $data = $decorator->decorate($data);
        }
        return $data;
    }

    public function decorateCollection(array $collection): array
    {
        return array_map(fn($item) => $this->decorate($item), $collection);
    }
}
```

---

## 📢 Event Template

```php
<?php
namespace App\Events;

use App\Models\{{ModelName}};
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class {{EventName}}
{
    use Dispatchable, SerializesModels;

    public function __construct(public {{ModelName}} ${{modelVariable}})
    {
    }
}
```

---

## 👂 Listener Template

```php
<?php
namespace App\Listeners;

use App\Events\{{EventName}};

class {{ListenerName}}
{
    public function handle({{EventName}} $event)
    {
        // Handle the event

    }
}
```

---

## ⚙️ Strategy Interface Template

```php
<?php
namespace App\Strategies;

interface {{StrategyName}}Strategy
{
    public function execute(array $data): mixed;
}
```

---

## ⚙️ Concrete Strategy Template

```php
<?php
namespace App\Strategies;

class {{ConcreteName}}Strategy implements {{StrategyName}}Strategy
{
    public function execute(array $data): mixed
    {
        // Implement strategy

        return $data;
    }
}
```

---

## 🔌 Adapter Interface Template

```php
<?php
namespace App\Adapters;

interface {{AdapterName}}
{
    public function connect();
    public function execute(array $params);
    public function disconnect();
}
```

---

## 🔌 Concrete Adapter Template

```php
<?php
namespace App\Adapters;

class {{ConcreteName}}Adapter implements {{AdapterName}}
{
    protected $connection;

    public function connect()
    {
        // Connect to external service
    }

    public function execute(array $params)
    {
        // Execute operation

        return [];
    }

    public function disconnect()
    {
        // Disconnect
    }
}
```

---

## 🧪 Unit Test Template

```php
<?php
namespace Tests\Unit;

use App\Models\{{ModelName}};
use App\Services\{{ModelName}}Service;
use App\Repositories\Contracts\{{ModelName}}RepositoryInterface;
use Mockery;
use Tests\TestCase;

class {{ModelName}}ServiceTest extends TestCase
{
    protected $service;
    protected $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = Mockery::mock({{ModelName}}RepositoryInterface::class);
        $this->service = new {{ModelName}}Service($this->repository);
    }

    public function test_get_all()
    {
        $this->repository->shouldReceive('all')->once()->andReturn([]);

        $result = $this->service->getAll();

        $this->assertIsArray($result);
    }

    public function test_create()
    {
        $data = ['name' => 'Test'];
        $model = new {{ModelName}}($data);

        $this->repository->shouldReceive('create')->with($data)->andReturn($model);

        $result = $this->service->create($data);

        $this->assertNotNull($result);
    }
}
```

---

## 🧪 Feature Test Template

```php
<?php
namespace Tests\Feature;

use App\Models\{{ModelName}};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class {{ModelName}}FeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_get_all()
    {
        {{ModelName}}::factory()->count(3)->create();

        $response = $this->get('/api/{{modelVariable}}');

        $response->assertStatus(200)
            ->assertJsonStructure(['data']);
    }

    public function test_can_create()
    {
        $response = $this->post('/api/{{modelVariable}}', [
            'name' => 'Test',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure(['data']);
    }

    public function test_can_show()
    {
        $model = {{ModelName}}::factory()->create();

        $response = $this->get("/api/{{modelVariable}}/{$model->id}");

        $response->assertStatus(200)
            ->assertJson(['data' => ['id' => $model->id]]);
    }
}
```

---

## Service Provider Template

```php
<?php
namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Repositories\Contracts\{{ModelName}}RepositoryInterface;
use App\Repositories\{{ModelName}}Repository;

class {{ModelName}}ServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->bind(
            {{ModelName}}RepositoryInterface::class,
            {{ModelName}}Repository::class
        );
    }

    public function boot()
    {
        // Register events, etc.
    }
}
```

---

## 🎮 Controller Template

```php
<?php
namespace App\Http\Controllers\Api;

use App\Services\{{ModelName}}Service;
use App\Http\Requests\Store{{ModelName}}Request;
use App\Http\Requests\Update{{ModelName}}Request;
use Illuminate\Http\JsonResponse;

class {{ModelName}}Controller extends Controller
{
    public function __construct(
        protected {{ModelName}}Service $service
    ) {}

    public function index(): JsonResponse
    {
        $data = $this->service->getAll();
        return response()->json(['success' => true, 'data' => $data]);
    }

    public function store(Store{{ModelName}}Request $request): JsonResponse
    {
        $data = $this->service->create($request->validated());
        return response()->json(['success' => true, 'data' => $data], 201);
    }

    public function show($id): JsonResponse
    {
        $data = $this->service->getById($id);
        return response()->json(['success' => true, 'data' => $data]);
    }

    public function update(Update{{ModelName}}Request $request, $id): JsonResponse
    {
        $data = $this->service->update($id, $request->validated());
        return response()->json(['success' => true, 'data' => $data]);
    }

    public function destroy($id): JsonResponse
    {
        $this->service->delete($id);
        return response()->json(['success' => true, 'message' => 'Deleted']);
    }
}
```

---

## 📋 Usage Example

### Replace these placeholders:

| Placeholder         | Example                                       |
| ------------------- | --------------------------------------------- |
| `{{ModelName}}`     | `Teacher`, `Student`, `Exam`                  |
| `{{modelVariable}}` | `teacher`, `student`, `exam`                  |
| `{{EventName}}`     | `TeacherCreated`, `ExamSubmitted`             |
| `{{ListenerName}}`  | `NotifyTeacherCreated`, `LogExamSubmitted`    |
| `{{DecoratorName}}` | `WithStudentsDecorator`, `WithStatsDecorator` |
| `{{StrategyName}}`  | `GradingStrategy`, `PaymentStrategy`          |
| `{{AdapterName}}`   | `PaymentGateway`, `EmailService`              |
| `{{ConcreteName}}`  | `StripeAdapter`, `GmailAdapter`               |

---

## 📝 Example Replacement

### Before:

```php
interface {{ModelName}}RepositoryInterface
```

### After:

```php
interface TeacherRepositoryInterface
```

---

## 🎯 Quick Copy-Paste Guide

1. **Repository**

    ```bash
    # Copy TeacherRepositoryInterface template
    # Replace {{ModelName}} with "Teacher"
    # Save to app/Repositories/Contracts/TeacherRepositoryInterface.php

    # Copy {{ModelName}}Repository template
    # Replace {{ModelName}} with "Teacher"
    # Save to app/Repositories/TeacherRepository.php
    ```

2. **Service**

    ```bash
    # Copy Service template
    # Replace {{ModelName}} with "Teacher"
    # Replace {{modelVariable}} with "teacher"
    # Save to app/Services/TeacherService.php
    ```

3. **Builder**

    ```bash
    # Copy Builder template
    # Replace {{ModelName}} with "Teacher"
    # Add custom methods
    # Save to app/Builders/TeacherQueryBuilder.php
    ```

4. **Factory**
    ```bash
    # Copy Factory template
    # Replace {{ModelName}} with "Teacher"
    # Add factory methods
    # Save to app/Factories/TeacherFactory.php
    ```

---

## ⏱️ Time Saving Tips

### Pro Tip 1: Use VS Code Snippets

Create snippets for each pattern in `.vscode/snippets.json`:

```json
{
    "Repository Interface": {
        "prefix": "repo-interface",
        "body": [
            "<?php\nnamespace App\\Repositories\\Contracts;\n\ninterface ${1:ModelName}RepositoryInterface\n{",
            "    public function all();",
            "    public function find($id);",
            "    public function create(array $data);",
            "    public function update($id, array $data);",
            "    public function delete($id);",
            "}"
        ]
    }
}
```

### Pro Tip 2: Use Find & Replace

Open Find & Replace (Ctrl+H), use these replacements:

- `{{ModelName}}` → `Teacher`
- `{{modelVariable}}` → `teacher`

### Pro Tip 3: Batch Creation

Create multiple files with same pattern at once:

```bash
# Create Teachers
cp template/Repository.php app/Repositories/TeacherRepository.php
sed -i 's/{{ModelName}}/Teacher/g' app/Repositories/TeacherRepository.php

# Create Students
cp template/Repository.php app/Repositories/StudentRepository.php
sed -i 's/{{ModelName}}/Student/g' app/Repositories/StudentRepository.php
```

---

## ✨ Final Checklist

- [ ] Copy template
- [ ] Replace placeholders
- [ ] Add custom methods
- [ ] Write tests
- [ ] Document changes

---

**Happy Coding! 🎉**

هذه النماذج توفر 80% من الكود المطلوب!
