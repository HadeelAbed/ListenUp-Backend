<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Repositories\Contracts\TeacherRepositoryInterface;
use App\Repositories\TeacherRepository;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register repository bindings in the container
     * 
     * هنا نقول لـ Laravel: عندما يطلب أحد TeacherRepositoryInterface
     * أعطيه instance من TeacherRepository
     */
    public function register()
    {
        // Teacher Repository Binding
        $this->app->bind(
            TeacherRepositoryInterface::class,
            TeacherRepository::class
        );

        // Post Repository Binding (for later use)
        // $this->app->bind(
        //     PostRepositoryInterface::class,
        //     PostRepository::class
        // );

        // Student Repository Binding (for later use)
        // $this->app->bind(
        //     StudentRepositoryInterface::class,
        //     StudentRepository::class
        // );
    }

    /**
     * Bootstrap services (optional)
     * للعمليات الإضافية بعد تسجيل الـ Services
     */
    public function boot()
    {
        //
    }
}
