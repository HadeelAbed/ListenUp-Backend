<?php

namespace App\Services\Exam;

use App\Models\Exam;
use App\Models\Teacher;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class ExamService
{
    public function listForTeacher(Teacher $teacher, ?string $status = null): LengthAwarePaginator
    {
        return Exam::query()
            ->where('teacher_id', $teacher->id)
            ->when($status, fn ($query) => $query->where('status', $status))
            ->withCount('attempts')
            ->latest()
            ->paginate(15);
    }

    public function createDraft(Teacher $teacher, array $data): Exam
    {
        return Exam::create([
            'teacher_id' => $teacher->id,
            'title' => $data['title'],
            'status' => 'draft',
            'expires_at' => $data['expires_at'] ?? null,
        ]);
    }

    public function update(Exam $exam, array $data): Exam
    {
        if ($exam->status === 'closed') {
            throw ValidationException::withMessages([
                'exam' => ['لا يمكن تعديل امتحان مغلق.'],
            ]);
        }

        $exam->update($data);

        return $exam->fresh();
    }

    public function generateCode(Exam $exam): Exam
    {
        if ($exam->exam_code === null) {
            $exam->update([
                'exam_code' => Exam::generateUniqueCode(),
            ]);
        }

        return $exam->fresh();
    }

    public function activate(Exam $exam): Exam
    {
        if ($exam->exam_code === null) {
            throw ValidationException::withMessages([
                'exam_code' => ['يجب توليد كود الامتحان قبل التفعيل.'],
            ]);
        }

        if ($exam->status === 'closed') {
            throw ValidationException::withMessages([
                'status' => ['لا يمكن تفعيل امتحان مغلق.'],
            ]);
        }

        $exam->update(['status' => 'active']);

        return $exam->fresh();
    }

    public function close(Exam $exam): Exam
    {
        if ($exam->status !== 'active') {
            throw ValidationException::withMessages([
                'status' => ['يمكن إغلاق الامتحانات النشطة فقط.'],
            ]);
        }

        $exam->update(['status' => 'closed']);

        return $exam->fresh();
    }

    public function saveAndGenerateCode(Exam $exam, array $data): Exam
    {
        $exam = $this->update($exam, $data);

        return $this->generateCode($exam);
    }
}
