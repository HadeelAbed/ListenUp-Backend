# دليل API - ListenUp Backend

هذا الملف يوضّح كيف تختبر الواجهات الحالية في المشروع وكيف تستوردها في Postman.

## 1) تشغيل الخادم

```bash
php artisan serve
```

القاعدة الافتراضية:

```text
http://127.0.0.1:8000/api
```

## 2) الرؤوس المطلوبة

- `Accept: application/json`
- إذا كان الطلب يحتاج مصادقة، أضف:
    - `Authorization: Bearer <token>`

## 3) المسارات المتاحة

### المصادقة - المعلم

- `POST /teacher/register`
- `POST /teacher/login`

### المصادقة - الطالب

- `POST /student/register`
- `POST /student/login`
- `POST /student/login/exam-code`

### المعلم - الامتحانات

- `GET /teacher/exams`
- `POST /teacher/exams`
- `GET /teacher/exams/{exam}`
- `PUT /teacher/exams/{exam}`
- `DELETE /teacher/exams/{exam}`
- `POST /teacher/exams/{exam}/generate-code`
- `POST /teacher/exams/{exam}/save-and-generate-code`
- `POST /teacher/exams/{exam}/activate`
- `POST /teacher/exams/{exam}/close`

### الاشتراك والمدفوعات

- `POST /teacher/subscribe`
- `POST /mock-payment/charge`

## 4) أمثلة سريعة

### تسجيل معلم

```http
POST /api/teacher/register
Content-Type: application/json
Accept: application/json

{
  "name": "Ahmed",
  "email": "ahmed@example.com",
  "password": "password123",
  "password_confirmation": "password123"
}
```

### تسجيل دخول معلم

```http
POST /api/teacher/login
Content-Type: application/json
Accept: application/json

{
  "email": "ahmed@example.com",
  "password": "password123"
}
```

### إنشاء امتحان (بعد تسجيل الدخول)

```http
POST /api/teacher/exams
Authorization: Bearer <teacher_token>
Content-Type: application/json
Accept: application/json

{
  "title": "Listening Quiz",
  "expires_at": "2026-12-31T23:59:59Z"
}
```

### توليد كود امتحان

```http
POST /api/teacher/exams/{exam_id}/generate-code
Authorization: Bearer <teacher_token>
Accept: application/json
```

### تسجيل طالب باستخدام كود الامتحان

```http
POST /api/student/login/exam-code
Content-Type: application/json
Accept: application/json

{
  "name": "Student One",
  "exam_code": "ABC123"
}
```

## 5) كيف تختبره عمليًا

1. شغّل الخادم.
2. سجّل معلمًا عبر `POST /teacher/register`.
3. سجّل الدخول عبر `POST /teacher/login` واحفظ التوكن.
4. استخدم التوكن في `Authorization` لطلبات المعلم.
5. أنشئ امتحانًا ثم جرّب:
    - `POST /teacher/exams/{id}/generate-code`
    - `POST /teacher/exams/{id}/activate`
6. استخدم كود الامتحان في `POST /student/login/exam-code`.

## 6) كيف تستورد المجموعة في Postman

1. افتح Postman.
2. اختر Import.
3. استورد الملف:
    - `docs/postman/listenup-backend.postman_collection.json`
    - `docs/postman/listenup-backend.postman_environment.json`
4. افتح Environment واستخدم المتغيرات الافتراضية.
5. شغّل الطلبات بالترتيب:
    - Teacher Register
    - Teacher Login
    - Create Exam
    - Generate Exam Code
    - Student Login With Exam Code

## 7) ملاحظات مهمة

- بعض الطلبات تحتاج مصادقة معلم.
- البريد الإلكتروني يجب أن يكون فريدًا.
- `password_confirmation` مطلوب عند التسجيل.
- `plan` في الاشتراك يقبل: `free`, `gold`, `diamond`.
- `payment_reference` مطلوب فقط للخطط المدفوعة.
