# Design Patterns in Laravel 2025-26

## 📚 أشهر Design Patterns في Laravel

### 1. **Repository Pattern**

الهدف: فصل Data Access Logic عن Business Logic

#### الفائدة:

- سهولة الاختبار (Testing)
- سهولة تبديل قاعدة البيانات
- تنظيم أفضل للكود

#### التطبيق على Posts:

```php
// interfaces/PostRepositoryInterface.php
namespace App\Repositories\Contracts;

interface PostRepositoryInterface
{
    public function all();
    public function find($id);
    public function create(array $data);
    public function update($id, array $data);
    public function delete($id);
    public function getByTeacher($teacherId);
    public function getPublished();
    public function getByType($type);
}

// PostRepository.php
namespace App\Repositories;

use App\Models\Post;
use App\Repositories\Contracts\PostRepositoryInterface;

class PostRepository implements PostRepositoryInterface
{
    protected $model;

    public function __construct(Post $post)
    {
        $this->model = $post;
    }

    public function all()
    {
        return $this->model->latest()->paginate(15);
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
        $post = $this->find($id);
        $post->update($data);
        return $post;
    }

    public function delete($id)
    {
        return $this->find($id)->delete();
    }

    public function getByTeacher($teacherId)
    {
        return $this->model->where('teacher_id', $teacherId)->latest()->paginate(15);
    }

    public function getPublished()
    {
        return $this->model->published()->latest()->paginate(15);
    }

    public function getByType($type)
    {
        return $this->model->ofType($type)->latest()->paginate(15);
    }
}

// استخدام في Controller
namespace App\Http\Controllers\Api;

use App\Repositories\Contracts\PostRepositoryInterface;

class PostController extends Controller
{
    protected $postRepository;

    public function __construct(PostRepositoryInterface $postRepository)
    {
        $this->postRepository = $postRepository;
    }

    public function index()
    {
        $posts = $this->postRepository->getByTeacher(auth()->id());
        return response()->json(['success' => true, 'data' => $posts]);
    }

    public function store(StorePostRequest $request)
    {
        $post = $this->postRepository->create(array_merge(
            $request->validated(),
            ['teacher_id' => auth()->id()]
        ));

        return response()->json(['success' => true, 'data' => $post], 201);
    }
}
```

---

### 2. **Service Layer Pattern**

الهدف: وضع Business Logic في Service Class منفصلة

#### الفائدة:

- منطق التطبيق منفصل عن الـ HTTP
- إعادة استخدام في مكان آخر (Console Commands, Jobs, etc)
- سهولة الاختبار

#### التطبيق:

```php
// app/Services/PostService.php
namespace App\Services;

use App\Models\Post;
use App\Repositories\Contracts\PostRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class PostService
{
    protected $postRepository;

    public function __construct(PostRepositoryInterface $postRepository)
    {
        $this->postRepository = $postRepository;
    }

    /**
     * Create a new post
     */
    public function createPost(int $teacherId, array $data): Post
    {
        $data['teacher_id'] = $teacherId;

        if (isset($data['is_published']) && $data['is_published']) {
            $data['published_at'] = now();
        }

        return $this->postRepository->create($data);
    }

    /**
     * Update post
     */
    public function updatePost(int $postId, array $data): Post
    {
        if (isset($data['is_published']) && $data['is_published']) {
            $data['published_at'] = now();
        }

        return $this->postRepository->update($postId, $data);
    }

    /**
     * Publish post
     */
    public function publishPost(int $postId): Post
    {
        return $this->postRepository->update($postId, [
            'is_published' => true,
            'published_at' => now(),
        ]);
    }

    /**
     * Get analytics
     */
    public function getPostAnalytics(int $teacherId): array
    {
        $posts = Post::where('teacher_id', $teacherId)->get();

        return [
            'total_posts' => $posts->count(),
            'total_views' => $posts->sum('views_count'),
            'published' => $posts->where('is_published', true)->count(),
            'average_views' => $posts->count() > 0
                ? round($posts->sum('views_count') / $posts->count(), 2)
                : 0,
            'by_type' => $posts->groupBy('type')->map->count(),
        ];
    }

    /**
     * Bulk publish posts
     */
    public function bulkPublish(array $postIds): int
    {
        return Post::whereIn('id', $postIds)->update([
            'is_published' => true,
            'published_at' => now(),
        ]);
    }
}

// في Controller
public function store(StorePostRequest $request)
{
    $post = $this->postService->createPost(auth()->id(), $request->validated());

    return response()->json(['success' => true, 'data' => $post], 201);
}

public function analytics()
{
    $analytics = $this->postService->getPostAnalytics(auth()->id());
    return response()->json(['success' => true, 'data' => $analytics]);
}
```

---

### 3. **Factory Pattern**

الهدف: إنشاء Objects بطريقة منظمة

#### الفائدة:

- توحيد طريقة الإنشاء
- تغيير الإنشاء دون تعديل الـ Consumer

#### التطبيق:

```php
// app/Factories/PostFactory.php
namespace App\Factories;

use App\Models\Post;

class PostFactory
{
    /**
     * Create announcement post
     */
    public static function createAnnouncement(
        int $teacherId,
        string $title,
        string $description,
        ?string $attachmentUrl = null
    ): Post {
        return Post::create([
            'teacher_id' => $teacherId,
            'title' => $title,
            'description' => $description,
            'type' => 'announcement',
            'attachment_url' => $attachmentUrl,
            'is_published' => true,
            'published_at' => now(),
        ]);
    }

    /**
     * Create material post
     */
    public static function createMaterial(
        int $teacherId,
        string $title,
        string $description,
        string $attachmentUrl
    ): Post {
        return Post::create([
            'teacher_id' => $teacherId,
            'title' => $title,
            'description' => $description,
            'type' => 'material',
            'attachment_url' => $attachmentUrl,
            'is_published' => true,
            'published_at' => now(),
        ]);
    }

    /**
     * Create discussion post
     */
    public static function createDiscussion(
        int $teacherId,
        string $title,
        string $description
    ): Post {
        return Post::create([
            'teacher_id' => $teacherId,
            'title' => $title,
            'description' => $description,
            'type' => 'discussion',
            'is_published' => true,
            'published_at' => now(),
        ]);
    }

    /**
     * Create draft post
     */
    public static function createDraft(
        int $teacherId,
        string $title,
        string $description,
        string $type = 'announcement'
    ): Post {
        return Post::create([
            'teacher_id' => $teacherId,
            'title' => $title,
            'description' => $description,
            'type' => $type,
            'is_published' => false,
        ]);
    }
}

// الاستخدام
$post = PostFactory::createAnnouncement(
    teacherId: auth()->id(),
    title: 'Welcome',
    description: 'First announcement'
);
```

---

### 4. **Strategy Pattern**

الهدف: تبديل الخوارزميات في Runtime

#### الفائدة:

- سهولة إضافة خوارزميات جديدة
- تبديل بدون تعديل الكود القديم

#### التطبيق:

```php
// interfaces/NotificationStrategy.php
namespace App\Notifications\Strategies;

interface NotificationStrategy
{
    public function send(string $recipient, string $message): bool;
}

// EmailNotificationStrategy.php
namespace App\Notifications\Strategies;

use Mail;

class EmailNotificationStrategy implements NotificationStrategy
{
    public function send(string $recipient, string $message): bool
    {
        try {
            Mail::to($recipient)->send(new PostNotification($message));
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
}

// SmsNotificationStrategy.php
namespace App\Notifications\Strategies;

class SmsNotificationStrategy implements NotificationStrategy
{
    public function send(string $recipient, string $message): bool
    {
        // استخدام SMS API
        return true;
    }
}

// NotificationManager.php
namespace App\Notifications;

use App\Notifications\Strategies\NotificationStrategy;

class NotificationManager
{
    protected $strategy;

    public function setStrategy(NotificationStrategy $strategy)
    {
        $this->strategy = $strategy;
        return $this;
    }

    public function notify(string $recipient, string $message): bool
    {
        return $this->strategy->send($recipient, $message);
    }
}

// الاستخدام
$notifier = new NotificationManager();

// استخدام Email
$notifier->setStrategy(new EmailNotificationStrategy())
    ->notify('teacher@example.com', 'Post published');

// استخدام SMS
$notifier->setStrategy(new SmsNotificationStrategy())
    ->notify('+966501234567', 'Post published');
```

---

### 5. **Observer Pattern**

الهدف: التنبيه عند حدوث أحداث معينة

#### الفائدة:

- Loose coupling بين Components
- معالجة متعددة للحدث الواحد

#### التطبيق:

```php
// app/Events/PostPublished.php
namespace App\Events;

use App\Models\Post;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PostPublished
{
    use Dispatchable, SerializesModels;

    public function __construct(public Post $post)
    {
    }
}

// app/Listeners/NotifyTeacherPostPublished.php
namespace App\Listeners;

use App\Events\PostPublished;
use Illuminate\Support\Facades\Mail;

class NotifyTeacherPostPublished
{
    public function handle(PostPublished $event)
    {
        Mail::to($event->post->teacher->email)->send(
            new PostPublishedMail($event->post)
        );
    }
}

// app/Listeners/LogPostPublished.php
namespace App\Listeners;

use App\Events\PostPublished;
use Illuminate\Support\Facades\Log;

class LogPostPublished
{
    public function handle(PostPublished $event)
    {
        Log::info("Post published", [
            'post_id' => $event->post->id,
            'title' => $event->post->title,
            'teacher' => $event->post->teacher->name,
        ]);
    }
}

// في EventServiceProvider
protected $listen = [
    PostPublished::class => [
        NotifyTeacherPostPublished::class,
        LogPostPublished::class,
    ],
];

// في Service أو Controller
event(new PostPublished($post));
```

---

### 6. **Decorator Pattern**

الهدف: إضافة مسؤوليات جديدة للـ Objects بدون تعديل الـ Class

#### الفائدة:

- إضافة features ديناميكياً
- تجنب الـ Class explosion

#### التطبيق:

```php
// interface PostDecorator.php
namespace App\Decorators;

interface PostDecorator
{
    public function decorate(array $post): array;
}

// WithAuthorDecorator.php
namespace App\Decorators;

class WithAuthorDecorator implements PostDecorator
{
    public function decorate(array $post): array
    {
        $post['author'] = [
            'id' => $post['teacher_id'],
            'name' => $post['teacher']['name'],
            'email' => $post['teacher']['email'],
        ];
        return $post;
    }
}

// WithStatisticsDecorator.php
namespace App\Decorators;

class WithStatisticsDecorator implements PostDecorator
{
    public function decorate(array $post): array
    {
        $post['stats'] = [
            'views' => $post['views_count'] ?? 0,
            'comments' => 0, // placeholder
            'likes' => 0,    // placeholder
        ];
        return $post;
    }
}

// PostDecorationService.php
namespace App\Services;

class PostDecorationService
{
    protected $decorators = [];

    public function addDecorator($decorator)
    {
        $this->decorators[] = $decorator;
        return $this;
    }

    public function decorate(array $post): array
    {
        foreach ($this->decorators as $decorator) {
            $post = $decorator->decorate($post);
        }
        return $post;
    }

    public function decorateCollection(array $posts): array
    {
        return array_map(fn($post) => $this->decorate($post), $posts);
    }
}

// الاستخدام
$decorator = new PostDecorationService();
$decorator->addDecorator(new WithAuthorDecorator())
    ->addDecorator(new WithStatisticsDecorator());

$posts = Post::all()->toArray();
$decorated = $decorator->decorateCollection($posts);
```

---

### 7. **Builder Pattern**

الهدف: بناء Objects معقدة بطريقة سهلة

#### الفائدة:

- واجهة سهلة الاستخدام
- Readable code

#### التطبيق:

```php
// app/Builders/PostQueryBuilder.php
namespace App\Builders;

use App\Models\Post;

class PostQueryBuilder
{
    protected $query;

    public function __construct()
    {
        $this->query = Post::query();
    }

    public function byTeacher(int $teacherId): self
    {
        $this->query->where('teacher_id', $teacherId);
        return $this;
    }

    public function published(): self
    {
        $this->query->where('is_published', true);
        return $this;
    }

    public function ofType(string $type): self
    {
        $this->query->where('type', $type);
        return $this;
    }

    public function withAuthor(): self
    {
        $this->query->with('teacher');
        return $this;
    }

    public function sortByLatest(): self
    {
        $this->query->latest();
        return $this;
    }

    public function sortByMostViewed(): self
    {
        $this->query->orderBy('views_count', 'desc');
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

// الاستخدام
$posts = (new PostQueryBuilder())
    ->byTeacher(auth()->id())
    ->published()
    ->ofType('announcement')
    ->withAuthor()
    ->sortByLatest()
    ->paginate();

// أو
$post = (new PostQueryBuilder())
    ->byTeacher(auth()->id())
    ->ofType('material')
    ->sortByMostViewed()
    ->first();
```

---

### 8. **Singleton Pattern**

الهدف: ضمان وجود instance واحدة فقط من الـ Class

#### الفائدة:

- Resource management
- مشاركة state واحدة

#### التطبيق:

```php
// app/Services/LoggerService.php
namespace App\Services;

class LoggerService
{
    protected static $instance;
    protected $logs = [];

    private function __construct()
    {
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function log(string $message, string $level = 'info'): void
    {
        $this->logs[] = [
            'timestamp' => now(),
            'level' => $level,
            'message' => $message,
        ];
    }

    public function getLogs(): array
    {
        return $this->logs;
    }

    private function __clone()
    {
    }

    private function __wakeup()
    {
    }
}

// الاستخدام
$logger = LoggerService::getInstance();
$logger->log('Post created', 'info');

// نفس الـ instance
$logger2 = LoggerService::getInstance();
$logger2->log('Post published', 'info');

dump($logger === $logger2); // true
```

---

### 9. **Adapter Pattern**

الهدف: توافقية بين Interfaces مختلفة

#### الفائدة:

- Integration مع مكتبات خارجية
- تغيير المكتبات بسهولة

#### التطبيق:

```php
// interface StorageAdapter.php
namespace App\Storage\Adapters;

interface StorageAdapter
{
    public function store(string $path, string $content): bool;
    public function get(string $path): string;
    public function delete(string $path): bool;
    public function exists(string $path): bool;
}

// S3StorageAdapter.php
namespace App\Storage\Adapters;

use Aws\S3\S3Client;

class S3StorageAdapter implements StorageAdapter
{
    protected $client;

    public function __construct(S3Client $client)
    {
        $this->client = $client;
    }

    public function store(string $path, string $content): bool
    {
        try {
            $this->client->putObject([
                'Bucket' => env('AWS_BUCKET'),
                'Key' => $path,
                'Body' => $content,
            ]);
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    public function get(string $path): string
    {
        $result = $this->client->getObject([
            'Bucket' => env('AWS_BUCKET'),
            'Key' => $path,
        ]);
        return $result['Body'];
    }

    public function delete(string $path): bool
    {
        $this->client->deleteObject([
            'Bucket' => env('AWS_BUCKET'),
            'Key' => $path,
        ]);
        return true;
    }

    public function exists(string $path): bool
    {
        return $this->client->doesObjectExist(env('AWS_BUCKET'), $path);
    }
}

// LocalStorageAdapter.php
namespace App\Storage\Adapters;

use Illuminate\Support\Facades\Storage;

class LocalStorageAdapter implements StorageAdapter
{
    public function store(string $path, string $content): bool
    {
        return Storage::put($path, $content);
    }

    public function get(string $path): string
    {
        return Storage::get($path);
    }

    public function delete(string $path): bool
    {
        return Storage::delete($path);
    }

    public function exists(string $path): bool
    {
        return Storage::exists($path);
    }
}

// الاستخدام
$storage = app(StorageAdapter::class);
$storage->store('posts/attachment.pdf', $content);
```

---

## 📊 مقارنة Pattern ت الأداء

| Pattern    | Memory   | Speed     | Complexity |
| ---------- | -------- | --------- | ---------- |
| Repository | Low      | Fast      | Medium     |
| Service    | Low      | Fast      | Medium     |
| Factory    | Very Low | Very Fast | Low        |
| Strategy   | Medium   | Medium    | High       |
| Observer   | Medium   | Fast      | High       |
| Decorator  | Medium   | Medium    | High       |
| Builder    | Low      | Fast      | Medium     |
| Singleton  | Very Low | Very Fast | Low        |
| Adapter    | Low      | Fast      | Medium     |

---

## 🎯 متى تستخدم كل Pattern؟

### Repository Pattern

- ✅ عندما تريد Abstraction للـ Database
- ✅ لتسهيل الـ Unit Testing
- ✅ لتغيير مصدر البيانات بسهولة

### Service Pattern

- ✅ عندما تكون Business Logic معقدة
- ✅ عندما تريد إعادة استخدام المنطق
- ✅ لفصل Concerns

### Factory Pattern

- ✅ عندما تريد توحيد طريقة الإنشاء
- ✅ عندما يكون الإنشاء معقداً
- ✅ لتسهيل إضافة objects جديدة

### Strategy Pattern

- ✅ عندما يكون لديك خوارزميات متعددة
- ✅ عندما تريد اختيار الخوارزمية في Runtime
- ✅ لتجنب الـ If/Else chains

### Observer Pattern

- ✅ عندما تريد decoupling بين Components
- ✅ عندما يكون لديك معالجات متعددة لحدث واحد
- ✅ للمراقبة والتنبيهات

### Decorator Pattern

- ✅ عندما تريد إضافة مسؤوليات ديناميكياً
- ✅ عندما تريد تجنب الـ Inheritance
- ✅ لمعالجة متعددة الطبقات

### Builder Pattern

- ✅ عندما يكون الـ Query معقداً
- ✅ عندما تريد Readable code
- ✅ لبناء objects step-by-step

### Singleton Pattern

- ✅ عندما تريد instance واحدة فقط
- ✅ لـ Shared resources
- ✅ لـ Logger, Config, Database connections

### Adapter Pattern

- ✅ عندما تريد Integration مع مكتبات خارجية
- ✅ عندما تريد تبديل المكتبات
- ✅ لتوحيد الـ Interface
