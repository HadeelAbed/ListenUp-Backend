# Posts Feature Documentation

## Overview

The Posts feature allows teachers to create, manage, and share announcements, study materials, and discussion topics with their students.

## Data Model

### Post Table

```sql
CREATE TABLE posts (
    id BIGINT PRIMARY KEY,
    teacher_id BIGINT FOREIGN KEY -> teachers(id) ON DELETE CASCADE,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    type ENUM('announcement', 'material', 'discussion') DEFAULT 'announcement',
    attachment_url VARCHAR(255) NULLABLE,
    views_count INT DEFAULT 0,
    is_published BOOLEAN DEFAULT true,
    published_at TIMESTAMP NULLABLE,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,

    INDEXES: teacher_id, type, created_at
)
```

### Post Types

- **announcement**: General announcements for the class
- **material**: Study materials, resources, documents
- **discussion**: Topics for class discussion

## API Endpoints

### Teacher Posts Management

All endpoints require authentication with `auth:sanctum` and role `teacher`.

#### 1. List Teacher's Posts

```
GET /api/teacher/posts
```

**Response**: Paginated list of teacher's posts (15 per page)

```json
{
    "success": true,
    "data": {
        "data": [...],
        "links": {...},
        "meta": {...}
    }
}
```

#### 2. Create Post

```
POST /api/teacher/posts
```

**Request**:

```json
{
    "title": "Welcome to Class",
    "description": "This is the first announcement.",
    "type": "announcement", // optional, default: announcement
    "attachment_url": "https://...", // optional
    "is_published": true // optional, default: true
}
```

**Response** (201):

```json
{
    "success": true,
    "message": "Post created successfully",
    "data": {
        "id": 1,
        "teacher_id": 1,
        "title": "Welcome to Class",
        "description": "This is the first announcement.",
        "type": "announcement",
        "attachment_url": null,
        "views_count": 0,
        "is_published": true,
        "published_at": "2026-07-18T...",
        "created_at": "2026-07-18T...",
        "updated_at": "2026-07-18T..."
    }
}
```

#### 3. View Post (increments views)

```
GET /api/teacher/posts/{post_id}
```

**Response**:

```json
{
    "success": true,
    "data": {
        "id": 1,
        "views_count": 1,
        ...
    }
}
```

#### 4. Update Post

```
PUT /api/teacher/posts/{post_id}
```

**Request**: Any of the post fields (all optional)

```json
{
    "title": "Updated Title",
    "description": "Updated description",
    "type": "material"
}
```

**Response** (200):

```json
{
    "success": true,
    "message": "Post updated successfully",
    "data": {...}
}
```

#### 5. Delete Post

```
DELETE /api/teacher/posts/{post_id}
```

**Response** (200):

```json
{
    "success": true,
    "message": "Post deleted successfully"
}
```

#### 6. Publish Post

```
POST /api/teacher/posts/{post_id}/publish
```

**Response** (200):

```json
{
    "success": true,
    "message": "Post published successfully",
    "data": {
        "is_published": true,
        "published_at": "2026-07-18T..."
    }
}
```

#### 7. Unpublish Post

```
POST /api/teacher/posts/{post_id}/unpublish
```

**Response** (200):

```json
{
    "success": true,
    "message": "Post unpublished successfully",
    "data": {
        "is_published": false
    }
}
```

#### 8. Filter Posts by Type

```
GET /api/teacher/posts/type/{type}
```

**Params**: type = 'announcement' | 'material' | 'discussion'
**Response**: Paginated list of posts of specified type

### Validation Rules

#### StorePostRequest

```php
'title' => 'required|string|max:255',
'description' => 'required|string|max:5000',
'type' => 'sometimes|in:announcement,material,discussion',
'attachment_url' => 'nullable|url',
'is_published' => 'sometimes|boolean',
```

#### UpdatePostRequest

```php
'title' => 'sometimes|string|max:255',
'description' => 'sometimes|string|max:5000',
'type' => 'sometimes|in:announcement,material,discussion',
'attachment_url' => 'nullable|url',
'is_published' => 'sometimes|boolean',
```

## Authorization Rules

### PostPolicy

- **view**: Public (everyone can view)
- **create**: Only authenticated teachers
- **update**: Only post owner (teacher who created it)
- **delete**: Only post owner
- **publish**: Only post owner
- **unpublish**: Only post owner

**Example Error**:

```json
{
    "success": false,
    "message": "This action is unauthorized."
}
```

## Database Relationships

### Post Model

```php
// Relationships
$post->teacher;  // belongsTo Teacher

// Scopes
Post::published()              // WHERE is_published = true
Post::ofType('announcement')   // WHERE type = ?
Post::byTeacher($teacherId)    // WHERE teacher_id = ?

// Methods
$post->publish()      // Publishes and sets published_at
$post->unpublish()    // Unpublishes the post
$post->incrementViews() // Increments views_count by 1
```

### Teacher Model

```php
$teacher->posts;  // hasMany Post, cascade delete
```

## Testing

### Test Files

- `tests/Feature/PostFeatureTest.php` - 17 feature tests
- `tests/Unit/PostUnitTest.php` - 13 unit tests
- `tests/Unit/Http/Controllers/Api/PostControllerUnitTest.php` - 11 controller tests

### Running Tests

```bash
# All post tests
php artisan test tests/Feature/PostFeatureTest.php
php artisan test tests/Unit/PostUnitTest.php
php artisan test tests/Unit/Http/Controllers/Api/PostControllerUnitTest.php

# Specific test
php artisan test tests/Feature/PostFeatureTest.php::test_teacher_can_create_post
```

### Test Coverage

- ✅ Create/Read/Update/Delete operations
- ✅ Authorization checks (own vs other's posts)
- ✅ Publish/Unpublish functionality
- ✅ Type filtering
- ✅ View count incrementing
- ✅ Validation error handling
- ✅ Cascade delete behavior
- ✅ Unauthenticated access denial

## Features

### Post Management

- ✅ Create posts with automatic publication timestamp
- ✅ Edit existing posts
- ✅ Delete posts
- ✅ Publish/Unpublish posts
- ✅ Track post views
- ✅ Categorize by type

### Query Capabilities

- ✅ Get all teacher's posts (paginated)
- ✅ Filter by type (announcement/material/discussion)
- ✅ Sorted by most recent

### Security

- ✅ Role-based access (teacher only)
- ✅ Post ownership verification
- ✅ Unauthenticated access denial
- ✅ Input validation

## Future Enhancements

- [ ] Student reactions (likes, emoji reactions)
- [ ] Comments on posts
- [ ] Pin important posts
- [ ] Schedule posts for later publication
- [ ] Multi-file attachments
- [ ] Post scheduling/automation
- [ ] Analytics (engagement metrics)
- [ ] Rich text editor support (Markdown/HTML)

## Migration

### Running Migration

```bash
php artisan migrate
```

### Rollback Migration

```bash
php artisan migrate:rollback --step=1
```

## Factory Usage

### Creating Test Data

```php
// Single post
Post::factory()->create();

// Multiple posts
Post::factory(10)->create();

// With specific teacher
Post::factory()->create(['teacher_id' => $teacher->id]);

// Specific types
Post::factory()->announcement()->create();
Post::factory()->material()->create();
Post::factory()->discussion()->create();

// Unpublished post
Post::factory()->unpublished()->create();

// With attachment
Post::factory()->withAttachment()->create();
```

## Integration Notes

### With Teacher Model

- Teachers have many posts (1:N relationship)
- Deleting a teacher cascade deletes all their posts

### With Future Student Interactions

- Posts are independent entities
- Can be extended for student reactions/comments
- View counts track engagement

## Error Handling

### Common Errors

```json
// Unauthorized access (403)
{
    "message": "This action is unauthorized."
}

// Not found (404)
{
    "message": "No query results for model..."
}

// Validation error (422)
{
    "message": "The given data was invalid.",
    "errors": {
        "title": ["Post title is required"]
    }
}

// Unauthenticated (401)
{
    "message": "Unauthenticated."
}
```
