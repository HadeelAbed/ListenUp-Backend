# Real-World Implementation على مشروع ListenUp

## 🎯 سيناريو واقعي: نظام الامتحانات المتقدم

### المتطلبات:

1. المعلم ينشئ امتحان
2. الطالب يحل الامتحان
3. النتائج تُحسب تلقائياً
4. التنبيهات تُرسل للمعلم والطالب
5. دعم أنواع مختلفة من الأسئلة

---

## تطبيق متكامل

### 1. Events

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
    public function __construct(public Exam $exam) { }
}

// app/Events/ExamAttemptSubmitted.php
<?php
namespace App\Events;

use App\Models\ExamAttempt;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ExamAttemptSubmitted
{
    use Dispatchable, SerializesModels;
    public function __construct(public ExamAttempt $attempt) { }
}

// app/Events/ExamAttemptGraded.php
<?php
namespace App\Events;

use App\Models\ExamAttempt;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ExamAttemptGraded
{
    use Dispatchable, SerializesModels;
    public function __construct(public ExamAttempt $attempt) { }
}
```

---

### 2. Repositories

```php
// app/Repositories/Contracts/ExamRepositoryInterface.php
<?php
namespace App\Repositories\Contracts;

interface ExamRepositoryInterface
{
    public function find($id);
    public function create(array $data);
    public function update($id, array $data);
    public function getByTeacher($teacherId);
    public function getActive($teacherId);
    public function getDraft($teacherId);
    public function addQuestions($examId, array $questions);
}

// app/Repositories/ExamRepository.php
<?php
namespace App\Repositories;

use App\Models\Exam;
use App\Repositories\Contracts\ExamRepositoryInterface;

class ExamRepository implements ExamRepositoryInterface
{
    protected $model;

    public function __construct(Exam $exam)
    {
        $this->model = $exam;
    }

    public function find($id)
    {
        return $this->model->with(['teacher', 'questions'])->findOrFail($id);
    }

    public function create(array $data)
    {
        return $this->model->create($data);
    }

    public function update($id, array $data)
    {
        $exam = $this->find($id);
        $exam->update($data);
        return $exam;
    }

    public function getByTeacher($teacherId)
    {
        return $this->model->where('teacher_id', $teacherId)
            ->with('questions')
            ->latest()
            ->paginate(15);
    }

    public function getActive($teacherId)
    {
        return $this->model->where('teacher_id', $teacherId)
            ->where('status', 'active')
            ->with('questions')
            ->get();
    }

    public function getDraft($teacherId)
    {
        return $this->model->where('teacher_id', $teacherId)
            ->where('status', 'draft')
            ->latest()
            ->paginate(15);
    }

    public function addQuestions($examId, array $questions)
    {
        $exam = $this->find($examId);
        foreach ($questions as $question) {
            $exam->questions()->create($question);
        }
        return $exam;
    }
}
```

---

### 3. Services

```php
// app/Services/ExamService.php
<?php
namespace App\Services;

use App\Events\ExamCreated;
use App\Models\Exam;
use App\Repositories\Contracts\ExamRepositoryInterface;
use Illuminate\Support\Str;

class ExamService
{
    protected $examRepository;
    protected $gradingService;

    public function __construct(
        ExamRepositoryInterface $examRepository,
        GradingService $gradingService
    ) {
        $this->examRepository = $examRepository;
        $this->gradingService = $gradingService;
    }

    /**
     * Create new exam
     */
    public function createExam(int $teacherId, array $data): Exam
    {
        $data['teacher_id'] = $teacherId;
        $data['exam_code'] = $this->generateExamCode();

        $exam = $this->examRepository->create($data);

        event(new ExamCreated($exam));

        return $exam;
    }

    /**
     * Activate exam
     */
    public function activateExam(int $examId): Exam
    {
        $exam = $this->examRepository->update($examId, [
            'status' => 'active',
            'activated_at' => now(),
        ]);

        return $exam;
    }

    /**
     * Close exam
     */
    public function closeExam(int $examId): Exam
    {
        return $this->examRepository->update($examId, [
            'status' => 'closed',
            'closed_at' => now(),
        ]);
    }

    /**
     * Get exam statistics
     */
    public function getExamStatistics(int $examId): array
    {
        $exam = $this->examRepository->find($examId);
        $attempts = $exam->attempts()->with('student')->get();

        return [
            'total_attempts' => $attempts->count(),
            'average_score' => $attempts->count() > 0
                ? round($attempts->avg('score'), 2)
                : 0,
            'highest_score' => $attempts->max('score') ?? 0,
            'lowest_score' => $attempts->min('score') ?? 0,
            'completion_rate' => $this->calculateCompletionRate($exam),
            'by_student' => $attempts->map(function ($attempt) {
                return [
                    'student' => $attempt->student->name,
                    'score' => $attempt->score,
                    'attempts' => $attempt->attempt_number,
                ];
            }),
        ];
    }

    /**
     * Generate unique exam code
     */
    protected function generateExamCode(): string
    {
        do {
            $code = strtoupper(Str::random(6));
        } while (Exam::where('exam_code', $code)->exists());

        return $code;
    }

    protected function calculateCompletionRate(Exam $exam): float
    {
        // Logic to calculate completion rate
        return 0.0;
    }
}
```

---

### 4. Grading Service

```php
// app/Services/GradingService.php
<?php
namespace App\Services;

use App\Events\ExamAttemptGraded;
use App\Models\ExamAttempt;
use App\Strategies\GradingStrategy;

class GradingService
{
    protected $gradingStrategies = [];

    public function registerStrategy(string $type, GradingStrategy $strategy)
    {
        $this->gradingStrategies[$type] = $strategy;
    }

    /**
     * Grade exam attempt
     */
    public function gradeAttempt(ExamAttempt $attempt): ExamAttempt
    {
        $totalScore = 0;
        $totalPoints = 0;

        foreach ($attempt->responses as $response) {
            $question = $response['question'];
            $strategy = $this->gradingStrategies[$question['type']] ?? null;

            if ($strategy) {
                $score = $strategy->grade($response, $question);
                $totalScore += $score;
            }

            $totalPoints += $question['points'];
        }

        $attempt->update([
            'score' => round(($totalScore / $totalPoints) * 100, 2),
            'graded_at' => now(),
            'status' => 'graded',
        ]);

        event(new ExamAttemptGraded($attempt));

        return $attempt;
    }
}
```

---

### 5. Grading Strategies

```php
// app/Strategies/GradingStrategy.php
<?php
namespace App\Strategies;

interface GradingStrategy
{
    public function grade(array $response, array $question): float;
}

// app/Strategies/MultipleChoiceGradingStrategy.php
<?php
namespace App\Strategies;

class MultipleChoiceGradingStrategy implements GradingStrategy
{
    public function grade(array $response, array $question): float
    {
        $selectedAnswer = $response['answer'] ?? null;
        $correctAnswer = $question['correct_answer'];

        return $selectedAnswer === $correctAnswer
            ? $question['points']
            : 0;
    }
}

// app/Strategies/EssayGradingStrategy.php
<?php
namespace App\Strategies;

class EssayGradingStrategy implements GradingStrategy
{
    public function grade(array $response, array $question): float
    {
        // Needs manual grading
        return 0; // Will be updated by teacher
    }
}

// app/Strategies/TrueFalseGradingStrategy.php
<?php
namespace App\Strategies;

class TrueFalseGradingStrategy implements GradingStrategy
{
    public function grade(array $response, array $question): float
    {
        $selectedAnswer = $response['answer'] ?? null;
        $correctAnswer = $question['correct_answer'];

        return $selectedAnswer === $correctAnswer
            ? $question['points']
            : 0;
    }
}
```

---

### 6. Builders

```php
// app/Builders/ExamQueryBuilder.php
<?php
namespace App\Builders;

use App\Models\Exam;

class ExamQueryBuilder
{
    protected $query;

    public function __construct()
    {
        $this->query = Exam::query();
    }

    public function byTeacher(int $teacherId): self
    {
        $this->query->where('teacher_id', $teacherId);
        return $this;
    }

    public function active(): self
    {
        $this->query->where('status', 'active');
        return $this;
    }

    public function draft(): self
    {
        $this->query->where('status', 'draft');
        return $this;
    }

    public function withStudents(): self
    {
        $this->query->withCount('students');
        return $this;
    }

    public function withAttempts(): self
    {
        $this->query->withCount('attempts');
        return $this;
    }

    public function searchByTitle(string $title): self
    {
        $this->query->where('title', 'like', "%{$title}%");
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

    public function first()
    {
        return $this->query->first();
    }
}
```

---

### 7. Factories

```php
// app/Factories/ExamFactory.php
<?php
namespace App\Factories;

use App\Models\Exam;

class ExamFactory
{
    /**
     * Create standard exam
     */
    public static function createStandard(
        int $teacherId,
        string $title,
        int $durationMinutes = 60
    ): Exam {
        return Exam::create([
            'teacher_id' => $teacherId,
            'title' => $title,
            'duration_minutes' => $durationMinutes,
            'status' => 'draft',
            'passing_score' => 60,
        ]);
    }

    /**
     * Create quiz
     */
    public static function createQuiz(
        int $teacherId,
        string $title
    ): Exam {
        return Exam::create([
            'teacher_id' => $teacherId,
            'title' => $title,
            'type' => 'quiz',
            'duration_minutes' => 15,
            'status' => 'draft',
            'passing_score' => 50,
        ]);
    }

    /**
     * Create from template
     */
    public static function createFromTemplate(
        int $teacherId,
        Exam $template
    ): Exam {
        $exam = Exam::create([
            'teacher_id' => $teacherId,
            'title' => $template->title . ' (Copy)',
            'description' => $template->description,
            'duration_minutes' => $template->duration_minutes,
            'passing_score' => $template->passing_score,
            'status' => 'draft',
        ]);

        foreach ($template->questions as $question) {
            $exam->questions()->create($question->toArray());
        }

        return $exam;
    }
}
```

---

### 8. Listeners

```php
// app/Listeners/NotifyTeacherExamCreated.php
<?php
namespace App\Listeners;

use App\Events\ExamCreated;
use App\Mail\ExamCreatedMail;
use Illuminate\Support\Facades\Mail;

class NotifyTeacherExamCreated
{
    public function handle(ExamCreated $event)
    {
        Mail::to($event->exam->teacher->email)
            ->send(new ExamCreatedMail($event->exam));
    }
}

// app/Listeners/LogExamCreated.php
<?php
namespace App\Listeners;

use App\Events\ExamCreated;
use Illuminate\Support\Facades\Log;

class LogExamCreated
{
    public function handle(ExamCreated $event)
    {
        Log::info('Exam created', [
            'exam_id' => $event->exam->id,
            'title' => $event->exam->title,
            'teacher' => $event->exam->teacher->name,
        ]);
    }
}

// app/Listeners/NotifyStudentsExamAttemptGraded.php
<?php
namespace App\Listeners;

use App\Events\ExamAttemptGraded;

class NotifyStudentsExamAttemptGraded
{
    public function handle(ExamAttemptGraded $event)
    {
        // Send notification to student
        // Notify teacher if score is low
    }
}
```

---

### 9. Controller

```php
// app/Http/Controllers/Api/ExamController.php
<?php
namespace App\Http\Controllers\Api;

use App\Builders\ExamQueryBuilder;
use App\Factories\ExamFactory;
use App\Services\ExamService;
use Illuminate\Http\Request;

class ExamController extends Controller
{
    protected $examService;

    public function __construct(ExamService $examService)
    {
        $this->examService = $examService;
    }

    public function index()
    {
        $exams = (new ExamQueryBuilder())
            ->byTeacher(auth()->id())
            ->withAttempts()
            ->sortByLatest()
            ->paginate();

        return response()->json(['success' => true, 'data' => $exams]);
    }

    public function store(Request $request)
    {
        $exam = $this->examService->createExam(
            auth()->id(),
            $request->validated()
        );

        return response()->json(['success' => true, 'data' => $exam], 201);
    }

    public function show($id)
    {
        $exam = (new ExamQueryBuilder())
            ->byTeacher(auth()->id())
            ->get()
            ->where('id', $id)
            ->first();

        if (!$exam) {
            return response()->json(['success' => false, 'message' => 'Not found'], 404);
        }

        return response()->json(['success' => true, 'data' => $exam]);
    }

    public function activate($id)
    {
        $exam = $this->examService->activateExam($id);
        return response()->json(['success' => true, 'data' => $exam]);
    }

    public function getStatistics($id)
    {
        $stats = $this->examService->getExamStatistics($id);
        return response()->json(['success' => true, 'data' => $stats]);
    }

    public function duplicate($id)
    {
        $original = (new ExamQueryBuilder())
            ->byTeacher(auth()->id())
            ->get()
            ->where('id', $id)
            ->first();

        $copy = ExamFactory::createFromTemplate(auth()->id(), $original);

        return response()->json(['success' => true, 'data' => $copy], 201);
    }
}
```

---

### 10. Service Provider

```php
// app/Providers/ExamServiceProvider.php
<?php
namespace App\Providers;

use App\Repositories\Contracts\ExamRepositoryInterface;
use App\Repositories\ExamRepository;
use App\Services\GradingService;
use App\Strategies\MultipleChoiceGradingStrategy;
use App\Strategies\TrueFalseGradingStrategy;
use App\Strategies\EssayGradingStrategy;
use Illuminate\Support\ServiceProvider;

class ExamServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->bind(
            ExamRepositoryInterface::class,
            ExamRepository::class
        );

        $this->app->singleton(GradingService::class, function () {
            $service = new GradingService();

            $service->registerStrategy(
                'multiple_choice',
                new MultipleChoiceGradingStrategy()
            );

            $service->registerStrategy(
                'true_false',
                new TrueFalseGradingStrategy()
            );

            $service->registerStrategy(
                'essay',
                new EssayGradingStrategy()
            );

            return $service;
        });
    }

    public function boot()
    {
        // Register events listeners
        $this->app['events']->listen(
            'App\Events\ExamCreated',
            [
                'App\Listeners\NotifyTeacherExamCreated',
                'App\Listeners\LogExamCreated',
            ]
        );
    }
}
```

---

### 11. Tests

```php
// tests/Feature/ExamServiceTest.php
<?php
namespace Tests\Feature;

use App\Events\ExamCreated;
use App\Factories\ExamFactory;
use App\Models\Exam;
use App\Services\ExamService;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class ExamServiceTest extends TestCase
{
    protected $examService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->examService = app(ExamService::class);
    }

    public function test_create_exam()
    {
        Event::fake();

        $teacher = \App\Models\Teacher::factory()->create();
        $exam = $this->examService->createExam($teacher->id, [
            'title' => 'Math Test',
            'description' => 'First semester',
            'duration_minutes' => 60,
        ]);

        $this->assertNotNull($exam->id);
        $this->assertEquals('draft', $exam->status);
        Event::assertDispatched(ExamCreated::class);
    }

    public function test_activate_exam()
    {
        $exam = Exam::factory()->create(['status' => 'draft']);
        $activated = $this->examService->activateExam($exam->id);

        $this->assertEquals('active', $activated->status);
        $this->assertNotNull($activated->activated_at);
    }

    public function test_close_exam()
    {
        $exam = Exam::factory()->create(['status' => 'active']);
        $closed = $this->examService->closeExam($exam->id);

        $this->assertEquals('closed', $closed->status);
    }

    public function test_exam_statistics()
    {
        $exam = Exam::factory()->create();
        $stats = $this->examService->getExamStatistics($exam->id);

        $this->assertArrayHasKey('total_attempts', $stats);
        $this->assertArrayHasKey('average_score', $stats);
    }
}
```

---

## 📊 Architecture Overview

```
┌─────────────────────────────────┐
│       Controller Layer          │
├─────────────────────────────────┤
│  ExamController                 │
│  ├─ index()                     │
│  ├─ store()                     │
│  ├─ activate()                  │
│  └─ getStatistics()             │
└──────────────┬──────────────────┘
               │
┌──────────────▼──────────────────┐
│       Service Layer             │
├─────────────────────────────────┤
│  ExamService                    │
│  ├─ createExam()                │
│  ├─ activateExam()              │
│  ├─ getExamStatistics()         │
│  └─ GradingService              │
└──────────────┬──────────────────┘
               │
┌──────────────▼──────────────────┐
│     Repository Layer            │
├─────────────────────────────────┤
│  ExamRepository                 │
│  ├─ find()                      │
│  ├─ create()                    │
│  ├─ update()                    │
│  └─ getByTeacher()              │
└──────────────┬──────────────────┘
               │
┌──────────────▼──────────────────┐
│       Model Layer               │
├─────────────────────────────────┤
│  Exam Model                     │
│  ExamAttempt Model              │
│  Question Model                 │
└─────────────────────────────────┘

Events & Listeners:
┌─ ExamCreated ──► NotifyTeacher
├─                ├─ Log Event
│                 └─ Cache Update
└─ ExamAttemptGraded ──► Notify Student
                     └─ Update Stats
```

---

## 🎯 Output Example

```json
{
    "success": true,
    "data": {
        "id": 1,
        "teacher_id": 1,
        "title": "Math Test",
        "description": "First semester",
        "status": "active",
        "exam_code": "ABC123",
        "duration_minutes": 60,
        "passing_score": 60,
        "questions_count": 20,
        "attempts_count": 45,
        "average_score": 72.5,
        "activated_at": "2026-07-18T10:00:00Z",
        "created_at": "2026-07-18T09:00:00Z"
    }
}
```

---

يمكن استخدام هذا الـ Implementation كنموذج لـ Features أخرى في المشروع!
