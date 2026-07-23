```mermaid
graph TD
    A[Teacher] -->|1:N| B[Post]
    C[API Request] -->|Authenticated| D[PostController]
    D -->|Check Auth| E[EnsureUserHasRole]
    D -->|Authorize| F[PostPolicy]
    D -->|Validate| G[StorePostRequest/UpdatePostRequest]
    D -->|Query/Store| B
    B -->|Belongs To| A
    B -->|Scope: published| H[Query Results]
    B -->|Scope: byType| I[Filtered Results]
    B -->|Scope: byTeacher| J[Teacher Posts]
    K[Tests] -->|Feature| L[PostFeatureTest - 17 tests]
    K -->|Unit| M[PostUnitTest - 13 tests]
    K -->|Unit| N[PostControllerUnitTest - 11 tests]

    style A fill:#4a90e2
    style B fill:#7ed321
    style D fill:#f5a623
    style K fill:#bd10e0
    style E fill:#50e3c2
    style F fill:#b8e986
```

## System Architecture

### Layer 1: HTTP Layer (Request/Response)

```
Client Request
    ↓
Routes (api.php)
    ↓
PostController (8 endpoints)
    ↓
Response (JSON)
```

### Layer 2: Security Layer

```
AuthMiddleware (auth:sanctum)
    ↓
RoleMiddleware (role:teacher)
    ↓
PostPolicy (ownership check)
```

### Layer 3: Validation Layer

```
StorePostRequest
    ↓
UpdatePostRequest
    ↓
Validated Data → Controller
```

### Layer 4: Data Layer

```
Post Model
    ↓
Database (posts table)
    ↓
Teacher Model (relationship)
```

### Layer 5: Business Logic

```
PostController Methods
    ↓
Post Model Methods (publish, unpublish, incrementViews)
    ↓
Query Scopes (published, ofType, byTeacher)
```

## Database Schema

```
┌─────────────────────────────────────┐
│          Posts Table                │
├─────────────────────────────────────┤
│ id (PK)                             │
│ teacher_id (FK → teachers.id)       │ ← CASCADE DELETE
│ title (VARCHAR 255)                 │
│ description (TEXT)                  │
│ type (ENUM: announcement|material|  │
│       discussion)                    │
│ attachment_url (VARCHAR 255)        │
│ views_count (INT, default: 0)       │
│ is_published (BOOLEAN, default: 1)  │
│ published_at (TIMESTAMP)            │
│ created_at (TIMESTAMP)              │
│ updated_at (TIMESTAMP)              │
├─────────────────────────────────────┤
│ INDEX: teacher_id                   │
│ INDEX: type                         │
│ INDEX: created_at                   │
└─────────────────────────────────────┘
        ↑
        │ belongs to
        │
┌─────────────────────────────────────┐
│        Teachers Table               │
├─────────────────────────────────────┤
│ id (PK)                             │
│ name, email, password...            │
└─────────────────────────────────────┘
```

## API Endpoints Overview

```
Teacher Posts Management
├── GET  /api/teacher/posts
│   └── List all posts (paginated, 15/page)
├── POST /api/teacher/posts
│   └── Create new post
├── GET  /api/teacher/posts/{id}
│   └── View single post (increments views)
├── PUT  /api/teacher/posts/{id}
│   └── Update post (owner only)
├── DELETE /api/teacher/posts/{id}
│   └── Delete post (owner only)
├── POST /api/teacher/posts/{id}/publish
│   └── Publish post (owner only)
├── POST /api/teacher/posts/{id}/unpublish
│   └── Unpublish post (owner only)
└── GET  /api/teacher/posts/type/{type}
    └── Filter by type (owner only)
```

## Validation Flow

```
Request
   ↓
StorePostRequest/UpdatePostRequest
   ↓
├─ title: required|string|max:255
├─ description: required|string|max:5000
├─ type: sometimes|in:announcement,material,discussion
├─ attachment_url: nullable|url
└─ is_published: sometimes|boolean
   ↓
Valid Data → Controller
   ↓
Store/Update Database
```

## Test Coverage

```
Tests (41 cases)
├── Feature Tests (17)
│   ├─ Create operations
│   ├─ Read operations
│   ├─ Update operations
│   ├─ Delete operations
│   ├─ Authorization checks
│   ├─ Type filtering
│   ├─ Publish/Unpublish
│   └─ Validation errors
├── Unit Tests - Model (13)
│   ├─ Relationships
│   ├─ Scopes
│   ├─ Methods
│   ├─ Cascade delete
│   └─ Data types
└── Unit Tests - Controller (11)
    ├─ All CRUD operations
    ├─ Response structures
    └─ Type filtering
```

## Authorization Matrix

```
Action              | View | Create | Update | Delete | Publish | Unpublish
─────────────────────────────────────────────────────────────────────────────
Guest              |  ✓   |   ✗    |   ✗    |   ✗    |    ✗    |    ✗
Authenticated      |  ✓   |   ✗    |   ✗    |   ✗    |    ✗    |    ✗
Teacher (Own)      |  ✓   |   ✓    |   ✓    |   ✓    |    ✓    |    ✓
Teacher (Other)    |  ✓   |   ✓    |   ✗    |   ✗    |    ✗    |    ✗
```

## Request/Response Examples

### Create Post Request

```
POST /api/teacher/posts
Authorization: Bearer {token}
Content-Type: application/json

{
    "title": "Welcome",
    "description": "First announcement",
    "type": "announcement",
    "attachment_url": null,
    "is_published": true
}
```

### Create Post Response (201)

```
{
    "success": true,
    "message": "Post created successfully",
    "data": {
        "id": 1,
        "teacher_id": 1,
        "title": "Welcome",
        "description": "First announcement",
        "type": "announcement",
        "attachment_url": null,
        "views_count": 0,
        "is_published": true,
        "published_at": "2026-07-18T10:30:00Z",
        "created_at": "2026-07-18T10:30:00Z",
        "updated_at": "2026-07-18T10:30:00Z"
    }
}
```

### Error Response (403)

```
{
    "success": false,
    "message": "This action is unauthorized."
}
```

## File Structure

```
listenup-backend/
├── app/
│   ├── Http/
│   │   ├── Controllers/Api/
│   │   │   └── PostController.php
│   │   ├── Requests/
│   │   │   ├── StorePostRequest.php
│   │   │   └── UpdatePostRequest.php
│   │   └── Middleware/
│   │       └── EnsureUserHasRole.php
│   ├── Models/
│   │   ├── Post.php (NEW)
│   │   └── Teacher.php (UPDATED)
│   └── Policies/
│       └── PostPolicy.php
├── database/
│   ├── factories/
│   │   └── PostFactory.php
│   └── migrations/
│       └── 2026_07_18_000001_create_posts_table.php
├── tests/
│   ├── Feature/
│   │   └── PostFeatureTest.php
│   └── Unit/
│       ├── PostUnitTest.php
│       └── Http/Controllers/Api/
│           └── PostControllerUnitTest.php
├── routes/
│   └── api.php (UPDATED)
└── docs/
    ├── posts-feature.md
    └── POSTS_IMPLEMENTATION_SUMMARY.md
```

## Data Flow Diagram

```
┌─────────────┐
│ Frontend    │
└──────┬──────┘
       │ HTTP Request
       ↓
┌─────────────────────────────────┐
│ routes/api.php                  │
│ POST /teacher/posts             │
└─────────────────┬───────────────┘
                  │
                  ↓
┌─────────────────────────────────────────┐
│ Middleware Stack                        │
│ 1. auth:sanctum (authentication)        │
│ 2. role:teacher (authorization)         │
└─────────────────┬───────────────────────┘
                  │
                  ↓
┌─────────────────────────────────────────┐
│ StorePostRequest (validation)           │
└─────────────────┬───────────────────────┘
                  │
                  ↓
┌──────────────────────────────────────────────────┐
│ PostController::store()                          │
│ 1. Verify authorization via PostPolicy           │
│ 2. Create Post instance                         │
│ 3. Save to database                             │
│ 4. Return 201 response                          │
└──────────────────┬───────────────────────────────┘
                   │
                   ↓
┌──────────────────────────────────────────────────┐
│ Database: INSERT INTO posts                      │
└──────────────────┬───────────────────────────────┘
                   │
                   ↓
┌──────────────────────────────────────────────────┐
│ Response (201 Created) with Post data            │
└──────────────────┬───────────────────────────────┘
                   │
                   ↓
┌─────────────┐
│ Frontend    │
└─────────────┘
```
