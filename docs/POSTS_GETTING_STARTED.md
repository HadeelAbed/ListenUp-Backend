# Getting Started with Posts Feature

## Prerequisites

- PHP 8.1+
- Laravel 11+
- Composer
- SQLite/MySQL

## Installation & Setup

### 1. Run Migration

```bash
php artisan migrate
```

### 2. Create Test Data

```bash
php artisan tinker

# Inside tinker:
$teacher = Teacher::factory()->create();
Post::factory(10)->for($teacher)->create();
```

## Running Tests

### Run All Tests

```bash
php artisan test tests/Feature/PostFeatureTest.php
php artisan test tests/Unit/PostUnitTest.php
php artisan test tests/Unit/Http/Controllers/Api/PostControllerUnitTest.php
```

### Run Specific Test

```bash
php artisan test tests/Feature/PostFeatureTest.php::test_teacher_can_create_post
```

### Run All Post Tests

```bash
php artisan test --filter=Post
```

### With Coverage Report

```bash
php artisan test --coverage
```

## API Testing

### 1. Register as Teacher

```bash
POST http://localhost:8000/api/teacher/register
{
    "name": "John Doe",
    "email": "teacher@test.com",
    "password": "password"
}
```

Response:

```json
{
    "message": "تم إنشاء حساب المعلم بنجاح.",
    "teacher": {...},
    "token": "TOKEN_HERE"
}
```

### 2. Login as Teacher

```bash
POST http://localhost:8000/api/teacher/login
{
    "email": "teacher@test.com",
    "password": "password"
}
```

### 3. Create Post

```bash
POST http://localhost:8000/api/teacher/posts
Authorization: Bearer TOKEN_HERE
Content-Type: application/json

{
    "title": "Class Announcement",
    "description": "Important information about the upcoming exam",
    "type": "announcement",
    "is_published": true
}
```

### 4. List Posts

```bash
GET http://localhost:8000/api/teacher/posts
Authorization: Bearer TOKEN_HERE
```

### 5. View Single Post

```bash
GET http://localhost:8000/api/teacher/posts/1
Authorization: Bearer TOKEN_HERE
```

### 6. Update Post

```bash
PUT http://localhost:8000/api/teacher/posts/1
Authorization: Bearer TOKEN_HERE
Content-Type: application/json

{
    "title": "Updated Title",
    "description": "Updated description"
}
```

### 7. Publish/Unpublish

```bash
# Publish
POST http://localhost:8000/api/teacher/posts/1/publish
Authorization: Bearer TOKEN_HERE

# Unpublish
POST http://localhost:8000/api/teacher/posts/1/unpublish
Authorization: Bearer TOKEN_HERE
```

### 8. Filter by Type

```bash
GET http://localhost:8000/api/teacher/posts/type/announcement
Authorization: Bearer TOKEN_HERE
```

### 9. Delete Post

```bash
DELETE http://localhost:8000/api/teacher/posts/1
Authorization: Bearer TOKEN_HERE
```

## Using Postman

### 1. Import Collection

- File: `docs/postman/listenup-backend.postman_collection.json`
- Add Posts folder with all endpoints

### 2. Set Environment Variables

```json
{
    "base_url": "http://localhost:8000",
    "teacher_token": "YOUR_TOKEN_HERE",
    "post_id": 1
}
```

### 3. Run Requests

Use the imported collection to test all endpoints

## Debugging

### View SQL Queries

Add to your `.env`:

```
APP_DEBUG=true
```

Then check `storage/logs/laravel.log`

### Database Inspection

```bash
php artisan tinker

# Check posts
Post::with('teacher')->get();

# Check specific teacher's posts
$teacher = Teacher::find(1);
$teacher->posts()->get();

# Check query scopes
Post::published()->get();
Post::ofType('announcement')->get();
```

## Troubleshooting

### 401 Unauthorized

- Ensure token is correct
- Token format should be: `Bearer {token}`
- Check token hasn't expired

### 403 Forbidden

- Verify you're a teacher (role:teacher middleware)
- Check you own the post (for update/delete)

### 422 Validation Error

- Check all required fields are provided
- Verify field types match requirements
- Check max length constraints

### 404 Not Found

- Post doesn't exist
- Check post ID in URL

## Performance Optimization

### Add to Database Queries

```php
// Use eager loading to avoid N+1 queries
Post::with('teacher')->paginate();

// Use specific columns
Post::select('id', 'teacher_id', 'title', 'created_at')->get();

// Use indexes (already set up in migration)
// - teacher_id
// - type
// - created_at
```

## Database Cleanup

### Reset Database

```bash
php artisan migrate:refresh
```

### Seed Test Data

```bash
php artisan db:seed
```

## File Structure Reference

```
📁 Posts Feature Implementation
├── 📄 Migration: database/migrations/2026_07_18_000001_create_posts_table.php
├── 📄 Model: app/Models/Post.php
├── 📄 Controller: app/Http/Controllers/Api/PostController.php
├── 📄 Policy: app/Policies/PostPolicy.php
├── 📄 Requests:
│   ├── app/Http/Requests/StorePostRequest.php
│   └── app/Http/Requests/UpdatePostRequest.php
├── 📄 Factory: database/factories/PostFactory.php
├── 📄 Tests:
│   ├── tests/Feature/PostFeatureTest.php
│   ├── tests/Unit/PostUnitTest.php
│   └── tests/Unit/Http/Controllers/Api/PostControllerUnitTest.php
└── 📄 Documentation:
    ├── docs/posts-feature.md
    ├── docs/POSTS_IMPLEMENTATION_SUMMARY.md
    └── docs/POSTS_ARCHITECTURE.md
```

## Key Commands

```bash
# Artisan Commands
php artisan migrate                    # Run migrations
php artisan migrate:refresh            # Reset and migrate
php artisan tinker                     # Interactive shell
php artisan test                       # Run all tests
php artisan test --filter=Post         # Run Post tests only

# Composer
composer install                       # Install dependencies
composer update                        # Update packages

# Git
git add .
git commit -m "feat: add posts feature"
git push
```

## API Rate Limiting (if applicable)

Posts endpoints inherit app's rate limiting configuration from `config/app.php`.

## Environment Variables

Ensure `.env` has:

```
APP_ENV=local
APP_DEBUG=true
DB_CONNECTION=sqlite
SANCTUM_STATEFUL_DOMAINS=localhost:3000
```

## Next Steps

1. ✅ Complete Posts Feature
2. ⏳ Add Student Post Interactions (likes, comments)
3. ⏳ Add Post Scheduling
4. ⏳ Add Rich Text Editor Support
5. ⏳ Add Post Search/Filter UI

## Support

For issues or questions:

1. Check the documentation in `docs/`
2. Review test cases for usage examples
3. Check Laravel documentation: https://laravel.com
4. Check Sanctum authentication: https://laravel.com/docs/sanctum

---

**Status**: Ready to use ✅
**Latest Update**: 2026-07-18
**Total Lines**: 1,500+
**Test Cases**: 41
**Endpoints**: 8
