<?php

namespace App\Repositories\Contracts;

interface TeacherRepositoryInterface
{
    /**
     * Get all teachers with pagination
     */
    public function all($perPage = 15);

    /**
     * Find teacher by ID
     */
    public function find($id);

    /**
     * Create new teacher
     */
    public function create(array $data);

    /**
     * Update teacher
     */
    public function update($id, array $data);

    /**
     * Delete teacher
     */
    public function delete($id);

    /**
     * Find teacher by email
     */
    public function findByEmail($email);

    /**
     * Get teachers with their students
     */
    public function getWithStudents($id);

    /**
     * Get teachers with their exams
     */
    public function getWithExams($id);

    /**
     * Get active teachers
     */
    public function getActive();
}
