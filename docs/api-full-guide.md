# دليل API كامل - ListenUp Backend

هذا الدليل يغطي جميع الواجهات المتاحة في المشروع مع:

- الطريقة المطلوبة لكل طلب
- مثال body للـ request
- مثال response المتوقع
- ملاحظات مهمة لاستخدامها من الـ frontend أو Postman

## 1) الأساس

### Base URL

```text
http://127.0.0.1:8000/api
```

### Headers العامة

```http
Accept: application/json
Content-Type: application/json
```

### Token عند الحاجة

```http
Authorization: Bearer <token>
```

---

## 2) المصادقة - المعلم

### 2.1 تسجيل معلم جديد

#### Request

```http
POST /api/teacher/register
Content-Type: application/json
Accept: application/json
```

```json
{
    "name": "Ahmed",
    "email": "ahmed@example.com",
    "password": "password123",
    "password_confirmation": "password123"
}
```

#### Response 201

```json
{
    "message": "تم إنشاء الحساب بنجاح، يرجى إكمال الاشتراك.",
    "user": {
        "id": 1,
        "name": "Ahmed",
        "email": "ahmed@example.com",
        "role": "teacher",
        "is_guest": false,
        "created_at": "2026-07-15T00:00:00.000000Z"
    },
    "teacher_profile": {
        "id": 1,
        "user_id": 1,
        "user": {
            "id": 1,
            "name": "Ahmed",
            "email": "ahmed@example.com",
            "role": "teacher",
            "is_guest": false,
            "created_at": "2026-07-15T00:00:00.000000Z"
        }
    },
    "subscription": {
        "id": 1,
        "plan": "free",
        "price": 0,
        "status": "active"
    },
    "token": "<teacher_token>"
}
```

#### ملاحظات

- `password_confirmation` مطلوب.
- البريد الإلكتروني يجب أن يكون فريدًا.

---

### 2.2 تسجيل دخول معلم

#### Request

```http
POST /api/teacher/login
Content-Type: application/json
Accept: application/json
```

```json
{
    "email": "ahmed@example.com",
    "password": "password123"
}
```

#### Response 200

```json
{
    "message": "تم تسجيل الدخول بنجاح.",
    "user": {
        "id": 1,
        "name": "Ahmed",
        "email": "ahmed@example.com",
        "role": "teacher",
        "is_guest": false,
        "created_at": "2026-07-15T00:00:00.000000Z"
    },
    "token": "<teacher_token>"
}
```

---

## 3) المصادقة - الطالب

### 3.1 تسجيل طالب جديد

#### Request

```http
POST /api/student/register
Content-Type: application/json
Accept: application/json
```

```json
{
    "name": "Student One",
    "email": "student1@example.com",
    "password": "password123",
    "password_confirmation": "password123"
}
```

#### Response 201

```json
{
    "message": "تم إنشاء حساب الطالب بنجاح.",
    "user": {
        "id": 2,
        "name": "Student One",
        "email": "student1@example.com",
        "role": "student",
        "is_guest": false,
        "created_at": "2026-07-15T00:00:00.000000Z"
    },
    "student_profile_id": 1,
    "token": "<student_token>"
}
```

---

### 3.2 تسجيل دخول طالب

#### Request

```http
POST /api/student/login
Content-Type: application/json
Accept: application/json
```

```json
{
    "email": "student1@example.com",
    "password": "password123"
}
```

#### Response 200

```json
{
    "message": "تم تسجيل الدخول بنجاح.",
    "user": {
        "id": 2,
        "name": "Student One",
        "email": "student1@example.com",
        "role": "student",
        "is_guest": false,
        "created_at": "2026-07-15T00:00:00.000000Z"
    },
    "token": "<student_token>"
}
```

---

### 3.3 دخول الطالب إلى امتحان باستخدام كود الامتحان

#### Request

```http
POST /api/student/login/exam-code
Content-Type: application/json
Accept: application/json
```

```json
{
    "name": "Student One",
    "exam_code": "ABC123"
}
```

#### Response 200

```json
{
    "message": "تم الدخول إلى الامتحان بنجاح.",
    "user": {
        "id": 3,
        "name": "Student One",
        "email": "guest_abc123@example.com",
        "role": "student",
        "is_guest": true,
        "created_at": "2026-07-15T00:00:00.000000Z"
    },
    "student_profile_id": 2,
    "exam": {
        "id": 1,
        "title": "Listening Quiz",
        "exam_code": "ABC123"
    },
    "exam_attempt_id": 1,
    "token": "<student_exam_token>"
}
```

---

## 4) المعلم - الطلاب

### 4.1 عرض الطلاب الذين أضافهم المعلم

#### Request

```http
GET /api/teacher/students
Authorization: Bearer <teacher_token>
Accept: application/json
```

#### Response 200

```json
{
    "students": [
        {
            "id": 1,
            "user": {
                "id": 2,
                "name": "Student One",
                "email": "student1@example.com",
                "role": "student",
                "is_guest": false,
                "created_at": "2026-07-15T00:00:00.000000Z"
            },
            "created_by_teacher_id": 1,
            "created_at": "2026-07-15T00:00:00.000000Z"
        }
    ]
}
```

---

### 4.2 إضافة طالب من قبل المعلم

#### Request

```http
POST /api/teacher/students
Authorization: Bearer <teacher_token>
Content-Type: application/json
Accept: application/json
```

```json
{
    "name": "Student Two",
    "email": "student2@example.com",
    "password": "password123"
}
```

#### Response 201

```json
{
    "message": "تم إضافة الطالب بنجاح.",
    "user": {
        "id": 4,
        "name": "Student Two",
        "email": "student2@example.com",
        "role": "student",
        "is_guest": false,
        "created_at": "2026-07-15T00:00:00.000000Z"
    },
    "student_profile": {
        "id": 2,
        "created_by_teacher_id": 1,
        "user": {
            "id": 4,
            "name": "Student Two",
            "email": "student2@example.com",
            "role": "student",
            "is_guest": false,
            "created_at": "2026-07-15T00:00:00.000000Z"
        }
    },
    "temporary_password": null
}
```

#### ملاحظات

- إذا لم ترسل `password` فسيتم توليد كلمة مرور مؤقتة تلقائيًا.

---

## 5) المعلم - الامتحانات

### 5.1 عرض كل الامتحانات الخاصة بالمعلم

#### Request

```http
GET /api/teacher/exams?status=draft
Authorization: Bearer <teacher_token>
Accept: application/json
```

#### Response 200

```json
{
    "data": [
        {
            "id": 1,
            "title": "Listening Quiz",
            "exam_code": null,
            "status": "draft",
            "expires_at": null,
            "attempts_count": 0,
            "created_at": "2026-07-15T00:00:00.000000Z",
            "updated_at": "2026-07-15T00:00:00.000000Z"
        }
    ],
    "links": {
        "first": "http://127.0.0.1:8000/api/teacher/exams?page=1",
        "last": "http://127.0.0.1:8000/api/teacher/exams?page=1",
        "prev": null,
        "next": null
    },
    "meta": {
        "current_page": 1,
        "from": 1,
        "last_page": 1,
        "per_page": 15,
        "to": 1,
        "total": 1
    }
}
```

---

### 5.2 إنشاء امتحان جديد (مسودة)

#### Request

```http
POST /api/teacher/exams
Authorization: Bearer <teacher_token>
Content-Type: application/json
Accept: application/json
```

```json
{
    "title": "Listening Quiz",
    "expires_at": "2026-12-31T23:59:59Z"
}
```

#### Response 201

```json
{
    "message": "تم إنشاء الامتحان كمسودة.",
    "exam": {
        "id": 1,
        "title": "Listening Quiz",
        "exam_code": null,
        "status": "draft",
        "expires_at": "2026-12-31T23:59:59Z",
        "attempts_count": 0,
        "created_at": "2026-07-15T00:00:00.000000Z",
        "updated_at": "2026-07-15T00:00:00.000000Z"
    }
}
```

---

### 5.3 عرض امتحان محدد

#### Request

```http
GET /api/teacher/exams/1
Authorization: Bearer <teacher_token>
Accept: application/json
```

#### Response 200

```json
{
    "exam": {
        "id": 1,
        "title": "Listening Quiz",
        "exam_code": null,
        "status": "draft",
        "expires_at": "2026-12-31T23:59:59Z",
        "attempts_count": 0,
        "created_at": "2026-07-15T00:00:00.000000Z",
        "updated_at": "2026-07-15T00:00:00.000000Z"
    }
}
```

---

### 5.4 تحديث امتحان

#### Request

```http
PUT /api/teacher/exams/1
Authorization: Bearer <teacher_token>
Content-Type: application/json
Accept: application/json
```

```json
{
    "title": "Updated Listening Quiz"
}
```

#### Response 200

```json
{
    "message": "تم حفظ الامتحان بنجاح.",
    "exam": {
        "id": 1,
        "title": "Updated Listening Quiz",
        "exam_code": null,
        "status": "draft",
        "expires_at": null,
        "attempts_count": 0,
        "created_at": "2026-07-15T00:00:00.000000Z",
        "updated_at": "2026-07-15T00:00:00.000000Z"
    }
}
```

---

### 5.5 حذف امتحان مسودة

#### Request

```http
DELETE /api/teacher/exams/1
Authorization: Bearer <teacher_token>
Accept: application/json
```

#### Response 200

```json
{
    "message": "تم حذف المسودة بنجاح."
}
```

#### ملاحظات

- يمكن حذف الامتحانات فقط إذا كانت `status = draft`.

---

### 5.6 توليد كود امتحان

#### Request

```http
POST /api/teacher/exams/1/generate-code
Authorization: Bearer <teacher_token>
Accept: application/json
```

#### Response 200

```json
{
    "message": "تم توليد كود الامتحان بنجاح.",
    "exam": {
        "id": 1,
        "title": "Listening Quiz",
        "exam_code": "ABC123",
        "status": "draft",
        "expires_at": null,
        "attempts_count": 0,
        "created_at": "2026-07-15T00:00:00.000000Z",
        "updated_at": "2026-07-15T00:00:00.000000Z"
    }
}
```

---

### 5.7 حفظ وتوليد كود امتحان معًا

#### Request

```http
POST /api/teacher/exams/1/save-and-generate-code
Authorization: Bearer <teacher_token>
Content-Type: application/json
Accept: application/json
```

```json
{
    "title": "Final Quiz"
}
```

#### Response 200

```json
{
    "message": "تم حفظ الامتحان وتوليد الكود بنجاح.",
    "exam": {
        "id": 1,
        "title": "Final Quiz",
        "exam_code": "ABC123",
        "status": "draft",
        "expires_at": null,
        "attempts_count": 0,
        "created_at": "2026-07-15T00:00:00.000000Z",
        "updated_at": "2026-07-15T00:00:00.000000Z"
    }
}
```

---

### 5.8 تفعيل امتحان

#### Request

```http
POST /api/teacher/exams/1/activate
Authorization: Bearer <teacher_token>
Accept: application/json
```

#### Response 200

```json
{
    "message": "تم تفعيل الامتحان بنجاح.",
    "exam": {
        "id": 1,
        "title": "Listening Quiz",
        "exam_code": "ABC123",
        "status": "active",
        "expires_at": null,
        "attempts_count": 0,
        "created_at": "2026-07-15T00:00:00.000000Z",
        "updated_at": "2026-07-15T00:00:00.000000Z"
    }
}
```

#### ملاحظات

- يجب أن يكون للامتحان `exam_code` قبل التفعيل.

---

### 5.9 إغلاق امتحان

#### Request

```http
POST /api/teacher/exams/1/close
Authorization: Bearer <teacher_token>
Accept: application/json
```

#### Response 200

```json
{
    "message": "تم إغلاق الامتحان بنجاح.",
    "exam": {
        "id": 1,
        "title": "Listening Quiz",
        "exam_code": "ABC123",
        "status": "closed",
        "expires_at": null,
        "attempts_count": 0,
        "created_at": "2026-07-15T00:00:00.000000Z",
        "updated_at": "2026-07-15T00:00:00.000000Z"
    }
}
```

---

## 6) الاشتراك

### 6.1 الاشتراك بخطة معلم

#### Request

```http
POST /api/teacher/subscribe
Authorization: Bearer <teacher_token>
Content-Type: application/json
Accept: application/json
```

```json
{
    "plan": "gold",
    "payment_reference": "mock_001"
}
```

#### Response 201

```json
{
    "message": "تم تسجيل الاشتراك بنجاح.",
    "subscription": {
        "id": 1,
        "teacher_profile_id": 1,
        "plan": "gold",
        "price": 9.99,
        "status": "pending",
        "payment_reference": "mock_001",
        "started_at": null,
        "expires_at": null,
        "created_at": "2026-07-15T00:00:00.000000Z",
        "updated_at": "2026-07-15T00:00:00.000000Z"
    }
}
```

#### ملاحظات

- `plan` يقبل: `free`, `gold`, `diamond`
- `payment_reference` مطلوب فقط للخطط المدفوعة

---

## 7) الدفع المحاكاة

### 7.1 محاكاة الدفع

#### Request

```http
POST /api/mock-payment/charge
Content-Type: application/json
Accept: application/json
```

```json
{
    "cardholder_name": "Ahmed",
    "card_number": "4111111111111111",
    "expiration_date": "12/30",
    "ccv": "123",
    "amount": 100
}
```

#### Response 200 - نجاح

```json
{
    "success": true,
    "payment_reference": "mock_123",
    "message": "تمت عملية الدفع بنجاح (محاكاة)."
}
```

#### Response 402 - فشل

```json
{
    "success": false,
    "message": "فشلت عملية الدفع (محاكاة)."
}
```

---

## 8) كيف تختبره خطوة بخطوة

1. شغّل الخادم:

    ```bash
    php artisan serve
    ```

2. سجل معلمًا باستخدام `/teacher/register`.

3. سجّل الدخول باستخدام `/teacher/login` واحفظ التوكن.

4. أنشئ امتحانًا باستخدام `/teacher/exams`.

5. جرّب توليد الكود باستخدام `/teacher/exams/{id}/generate-code`.

6. فعّل الامتحان باستخدام `/teacher/exams/{id}/activate`.

7. استخدم كود الامتحان في `/student/login/exam-code`.

8. جرّب إضافة طالب من خلال `/teacher/students`.

9. جرّب الاشتراك عبر `/teacher/subscribe`.

10. جرّب الدفع المحاكي عبر `/mock-payment/charge`.

---

## 9) ملاحظات مهمة للـ frontend

- استخدم `Authorization: Bearer <token>` مع كل endpoint يحتاج مصادقة.
- احفظ `token` بعد تسجيل الدخول أو التسجيل.
- عند إنشاء امتحان جديد، تأكد من حفظ `exam.id` لاستخدامه لاحقًا.
- عند توليد الكود، احفظ `exam.exam_code` لاستخدامه لاحقًا في تسجيل الطالب.
- في حالة `teacher/register`، خذ `subscription.plan` و `subscription.status` مباشرة من الاستجابة.
- في حالة `teacher/students`, خذ `student_profile` مباشرة من الاستجابة.

---

## 10) ملفات Postman

يمكنك استيراد الملفات التالية:

- [docs/postman/listenup-backend.postman_collection.json](docs/postman/listenup-backend.postman_collection.json)
- [docs/postman/listenup-backend.postman_environment.json](docs/postman/listenup-backend.postman_environment.json)
