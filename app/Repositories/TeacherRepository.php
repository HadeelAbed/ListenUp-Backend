<?php

namespace App\Repositories;

use App\Models\Teacher;
use App\Repositories\Contracts\TeacherRepositoryInterface;

class TeacherRepository implements TeacherRepositoryInterface
{
    /**
     * Teacher Model instance
     */
    protected $model;

    /**
     * Constructor - Dependency Injection for the Model
     */
    public function __construct(Teacher $model)
    {
        $this->model = $model;
    }

    /**
     * Get all teachers with pagination
     */
    public function all($perPage = 15)
    {
        return $this->model->paginate($perPage);
    }

    /**
     * Find teacher by ID - throws 404 if not found
     */
    public function find($id)
    {
        return $this->model->findOrFail($id);
    }

    /**
     * Create new teacher record
     */
    public function create(array $data)
    {
        return $this->model->create($data);
    }

    /**
     * Update teacher record
     */
    public function update($id, array $data)
    {
        $teacher = $this->find($id);
        $teacher->update($data);
        return $teacher;
    }

    /**
     * Delete teacher record
     */
    public function delete($id)
    {
        return $this->find($id)->delete();
    }

    /**
     * Find teacher by email address
     */
    public function findByEmail($email)
    {
        return $this->model->where('email', $email)->first();
    }

    /**
     * Get teacher with all their students
     */
    public function getWithStudents($id)
    {
        return $this->model->with('students')->findOrFail($id);
    }

    /**
     * Get teacher with all their exams
     */
    public function getWithExams($id)
    {
        return $this->model->with('exams')->findOrFail($id);
    }

    /**
     * Get only active teachers
     */
    public function getActive()
    {
        return $this->model->paginate(15);
    }
}
