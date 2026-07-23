# دليل اختبار كل الواجهات في Postman - ListenUp Backend

هذا الملف يشرح لك خطوة بخطوة كيف تختبر كل endpoint في Postman، مع:

- ترتيب التنفيذ
- طريقة الإرسال
- الـ body المطلوب
- الـ response المتوقع
- المتغيرات المهمة

---

## ملفات جاهزة للاستخدام

- Collection: [docs/postman/listenup-backend.postman_collection.json](docs/postman/listenup-backend.postman_collection.json)
- Environment: [docs/postman/listenup-backend.postman_environment.json](docs/postman/listenup-backend.postman_environment.json)
- Manual Test Cases: [docs/postman-manual-test-cases.md](docs/postman-manual-test-cases.md)

---

## 1) إعداد Postman

### المتغيرات المطلوبة

أنشئ المتغيرات التالية داخل Environment:

- `base_url = http://127.0.0.1:8000/api`
- `teacher_token = `
- `student_token = `
- `exam_id = `
- `exam_code = `

### Headers عامة

أضف لكل طلب:

```http
Accept: application/json
Content-Type: application/json
```

إذا كان الطلب يحتاج مصادقة:

```http
Authorization: Bearer {{teacher_token}}
```

أو

```http
Authorization: Bearer {{student_token}}
```

---

## 2) اختبار المصادقة - المعلم

### 2.1 تسجيل معلم

#### الطلب

```http
POST {{base_url}}/teacher/register
```

#### Body

```json
{
    "name": "Ahmed",
    "email": "ahmed@example.com",
    "password": "password123",
    "password_confirmation": "password123"
}
```

#### المتوقع

- Status: `201`
- يجب أن يرجع:
    - `token`
    - `user`
    - `teacher_profile`
    - `subscription`

#### ما تخزنه

- خزّن `token` في `teacher_token`

---

### 2.2 تسجيل دخول معلم

#### الطلب

```http
POST {{base_url}}/teacher/login
```

#### Body

```json
{
    "email": "ahmed@example.com",
    "password": "password123"
}
```

#### المتوقع

- Status: `200`
- يجب أن يرجع `token`

#### ما تخزنه

- خزّن `token` في `teacher_token`

---

## 3) اختبار المصادقة - الطالب

### 3.1 تسجيل طالب

#### الطلب

```http
POST {{base_url}}/student/register
```

#### Body

```json
{
    "name": "Student One",
    "email": "student1@example.com",
    "password": "password123",
    "password_confirmation": "password123"
}
```

#### المتوقع

- Status: `201`
- يجب أن يرجع `token`

#### ما تخزنه

- خزّن `token` في `student_token`

---

### 3.2 تسجيل دخول طالب

#### الطلب

```http
POST {{base_url}}/student/login
```

#### Body

```json
{
    "email": "student1@example.com",
    "password": "password123"
}
```

#### المتوقع

- Status: `200`
- يجب أن يرجع `token`

---

### 3.3 دخول الطالب إلى امتحان بالكود

#### الطلب

```http
POST {{base_url}}/student/login/exam-code
```

#### Body

```json
{
    "name": "Student One",
    "exam_code": "{{exam_code}}"
}
```

#### المتوقع

- Status: `200`
- يجب أن يرجع:
    - `exam`
    - `exam_attempt_id`
    - `token`

---

## 4) اختبار إدارة الطلاب من المعلم

### 4.1 عرض الطلاب

#### الطلب

```http
GET {{base_url}}/teacher/students
Authorization: Bearer {{teacher_token}}
```

#### المتوقع

- Status: `200`
- يجب أن يرجع `students`

---

### 4.2 إضافة طالب جديد

#### الطلب

```http
POST {{base_url}}/teacher/students
Authorization: Bearer {{teacher_token}}
```

#### Body

```json
{
    "name": "Student Two",
    "email": "student2@example.com",
    "password": "password123"
}
```

#### المتوقع

- Status: `201`
- يجب أن يرجع:
    - `student_profile`
    - `user`

---

## 5) اختبار إدارة الامتحانات من المعلم

### 5.1 عرض الامتحانات

#### الطلب

```http
GET {{base_url}}/teacher/exams
Authorization: Bearer {{teacher_token}}
```

#### المتوقع

- Status: `200`
- يجب أن يرجع `data`

---

### 5.2 إنشاء امتحان جديد

#### الطلب

```http
POST {{base_url}}/teacher/exams
Authorization: Bearer {{teacher_token}}
```

#### Body

```json
{
    "title": "Listening Quiz",
    "expires_at": "2026-12-31T23:59:59Z"
}
```

#### المتوقع

- Status: `201`
- يجب أن يرجع `exam`

#### ما تخزنه

- خزّن `exam.id` في `exam_id`

---

### 5.3 عرض امتحان محدد

#### الطلب

```http
GET {{base_url}}/teacher/exams/{{exam_id}}
Authorization: Bearer {{teacher_token}}
```

#### المتوقع

- Status: `200`

---

### 5.4 تعديل امتحان

#### الطلب

```http
PUT {{base_url}}/teacher/exams/{{exam_id}}
Authorization: Bearer {{teacher_token}}
```

#### Body

```json
{
    "title": "Updated Listening Quiz"
}
```

#### المتوقع

- Status: `200`

---

### 5.5 توليد كود امتحان

#### الطلب

```http
POST {{base_url}}/teacher/exams/{{exam_id}}/generate-code
Authorization: Bearer {{teacher_token}}
```

#### المتوقع

- Status: `200`
- يجب أن يرجع `exam.exam_code`

#### ما تخزنه

- خزّن `exam_code` في `exam_code`

---

### 5.6 حفظ وتوليد كود معًا

#### الطلب

```http
POST {{base_url}}/teacher/exams/{{exam_id}}/save-and-generate-code
Authorization: Bearer {{teacher_token}}
```

#### Body

```json
{
    "title": "Final Quiz"
}
```

#### المتوقع

- Status: `200`

---

### 5.7 تفعيل امتحان

#### الطلب

```http
POST {{base_url}}/teacher/exams/{{exam_id}}/activate
Authorization: Bearer {{teacher_token}}
```

#### المتوقع

- Status: `200`
- يجب أن يصبح `status = active`

---

### 5.8 إغلاق امتحان

#### الطلب

```http
POST {{base_url}}/teacher/exams/{{exam_id}}/close
Authorization: Bearer {{teacher_token}}
```

#### المتوقع

- Status: `200`
- يجب أن يصبح `status = closed`

---

## 6) اختبار الاشتراك

### 6.1 الاشتراك بخطة

#### الطلب

```http
POST {{base_url}}/teacher/subscribe
Authorization: Bearer {{teacher_token}}
```

#### Body

```json
{
    "plan": "gold",
    "payment_reference": "mock_001"
}
```

#### المتوقع

- Status: `201`
- يجب أن يرجع `subscription`

---

## 7) اختبار الدفع المحاكاة

### 7.1 محاكاة الدفع

#### الطلب

```http
POST {{base_url}}/mock-payment/charge
```

#### Body

```json
{
    "cardholder_name": "Ahmed",
    "card_number": "4111111111111111",
    "expiration_date": "12/30",
    "ccv": "123",
    "amount": 100
}
```

#### المتوقع

- Status: `200`
- يجب أن يرجع `success: true`

---

## 8) ترتيب الاختبار العملي

1. Register Teacher
2. Login Teacher
3. Create Exam
4. Generate Exam Code
5. Activate Exam
6. Register Student
7. Login Student
8. Login With Exam Code
9. Add Student via Teacher
10. Subscribe Teacher
11. Mock Payment Charge

---

## 9) ما الذي يجب أن تراه في Postman

### عند النجاح

- Status Code مناسب
- Response JSON واضح
- لا يوجد خطأ في التحقق Validation

### عند الفشل

- راجع رسالة الخطأ في `message` أو `errors`
- تأكد أن التوكن موجود
- تأكد أن `exam_code` صحيح
- تأكد أن البريد الإلكتروني فريد
