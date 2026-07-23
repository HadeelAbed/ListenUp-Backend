# خريطة الموقع للـ Frontend - ListenUp

هذا الملف يوضح الصفحات التي يحتاجها الموقع من جهة الـ frontend، مع الـ endpoint المناسب من الـ backend لكل صفحة.

## 1) الصفحات العامة

### 1.1 الصفحة الرئيسية

- الوصف: صفحة البداية للموقع
- الهدف: عرض معلومات عن التطبيق وبدء الاستخدام
- Backend مرتبط: لا يوجد endpoint مباشر

### 1.2 صفحة تسجيل الدخول

- الوصف: تسجيل دخول المعلم أو الطالب
- Backend:
    - Teacher Login: POST /api/teacher/login
    - Student Login: POST /api/student/login

### 1.3 صفحة التسجيل

- الوصف: اختيار نوع الحساب: معلم أو طالب
- Backend:
    - Teacher Register: POST /api/teacher/register
    - Student Register: POST /api/student/register

---

## 2) صفحة المعلم

### 2.1 لوحة المعلم الرئيسية

- الوصف: الصفحة الرئيسية بعد تسجيل الدخول كمعلم
- Backend:
    - GET /api/teacher/exams
    - GET /api/teacher/students
    - POST /api/teacher/subscribe

### 2.2 صفحة إدارة الامتحانات

- الوصف: عرض جميع الامتحانات الخاصة بالمعلم
- Backend:
    - GET /api/teacher/exams
    - GET /api/teacher/exams/{id}
    - POST /api/teacher/exams
    - PUT /api/teacher/exams/{id}
    - DELETE /api/teacher/exams/{id}

### 2.3 صفحة إنشاء امتحان

- الوصف: إنشاء امتحان جديد كمسودة
- Backend:
    - POST /api/teacher/exams

### 2.4 صفحة تعديل امتحان

- الوصف: تعديل تفاصيل امتحان موجود
- Backend:
    - PUT /api/teacher/exams/{id}

### 2.5 صفحة توليد الكود

- الوصف: توليد كود امتحان
- Backend:
    - POST /api/teacher/exams/{id}/generate-code
    - POST /api/teacher/exams/{id}/save-and-generate-code

### 2.6 صفحة تفعيل الامتحان

- الوصف: تفعيل امتحان بعد أن يكون لديه كود
- Backend:
    - POST /api/teacher/exams/{id}/activate

### 2.7 صفحة إغلاق الامتحان

- الوصف: إغلاق امتحان نشط
- Backend:
    - POST /api/teacher/exams/{id}/close

---

## 3) صفحة الطلاب

### 3.1 صفحة إدارة الطلاب

- الوصف: عرض الطلاب الذين أضافهم المعلم
- Backend:
    - GET /api/teacher/students

### 3.2 صفحة إضافة طالب

- الوصف: إنشاء حساب طالب جديد وربطه بالمعلم
- Backend:
    - POST /api/teacher/students

---

## 4) صفحة الاشتراك

### 4.1 صفحة الاشتراك

- الوصف: اختيار الخطة والاشتراك
- Backend:
    - POST /api/teacher/subscribe

### 4.2 صفحة الدفع

- الوصف: إدخال بيانات البطاقة ومحاكاة الدفع
- Backend:
    - POST /api/mock-payment/charge

---

## 5) صفحة الطالب

### 5.1 لوحة الطالب

- الوصف: الصفحة الرئيسية بعد دخول الطالب
- Backend:
    - POST /api/student/login/exam-code

### 5.2 صفحة دخول الامتحان بالكود

- الوصف: إدخال كود الامتحان للدخول
- Backend:
    - POST /api/student/login/exam-code

---

## 6) جدول الربط بين الصفحة والـ API

| الصفحة        | Endpoint المستخدم                                        |
| ------------- | -------------------------------------------------------- |
| تسجيل الدخول  | POST /api/teacher/login أو POST /api/student/login       |
| التسجيل       | POST /api/teacher/register أو POST /api/student/register |
| لوحة المعلم   | GET /api/teacher/exams                                   |
| إنشاء امتحان  | POST /api/teacher/exams                                  |
| تعديل امتحان  | PUT /api/teacher/exams/{id}                              |
| توليد كود     | POST /api/teacher/exams/{id}/generate-code               |
| تفعيل امتحان  | POST /api/teacher/exams/{id}/activate                    |
| إغلاق امتحان  | POST /api/teacher/exams/{id}/close                       |
| إدارة الطلاب  | GET /api/teacher/students                                |
| إضافة طالب    | POST /api/teacher/students                               |
| الاشتراك      | POST /api/teacher/subscribe                              |
| الدفع         | POST /api/mock-payment/charge                            |
| دخول الامتحان | POST /api/student/login/exam-code                        |

---

## 7) البيانات التي يجب حفظها في الـ frontend

- token بعد تسجيل الدخول أو التسجيل
- user بعد تسجيل الدخول أو التسجيل
- exam.id بعد إنشاء امتحان
- exam.exam_code بعد توليد الكود
- subscription بعد الاشتراك

---

## 8) الترتيب العملي لتنفيذ الموقع

1. صفحة تسجيل الدخول
2. صفحة التسجيل
3. لوحة المعلم
4. صفحة إدارة الامتحانات
5. صفحة إنشاء/تعديل امتحان
6. صفحة الطلاب
7. صفحة الاشتراك والدفع
8. صفحة الطالب ودخول الامتحان

---

## 9) ملاحظات مهمة

- كل طلب يحتاج `Accept: application/json`
- إذا كان هناك مصادقة، أضف `Authorization: Bearer <token>`
- يجب حفظ التوكن في localStorage أو sessionStorage
- الأفضل فصل الصفحات حسب دور المستخدم: teacher أو student
