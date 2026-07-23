# Manual Test Cases - ListenUp Backend

## 1. Teacher Auth

### Success Cases

- Register teacher with valid name, email, password, and password confirmation.
- Login teacher with correct credentials.
- Confirm the response contains token, user, teacher_profile, and subscription.

### Failure Cases

- Register with mismatched password confirmation.
- Login with wrong password.
- Login with non-existent email.

---

## 2. Student Auth

### Success Cases

- Register student with valid data.
- Login student with correct credentials.
- Access an exam using a valid exam code.

### Failure Cases

- Register with invalid email format.
- Login with wrong password.
- Attempt exam-code login with an invalid or expired exam code.

---

## 3. Teacher Students

### Success Cases

- List students for a teacher account.
- Create a new student successfully.

### Failure Cases

- Create a student without a password.
- Use an unauthenticated request.

---

## 4. Teacher Exams

### Success Cases

- List exams for the teacher.
- Create a new exam.
- Show a created exam.
- Update an exam title or expiry date.
- Generate an exam code.
- Activate an exam.
- Close an exam.

### Failure Cases

- Try to access or modify an exam that belongs to another teacher.
- Activate an exam without a generated code.
- Close an already closed exam.

---

## 5. Subscription and Payment

### Success Cases

- Create a subscription with a valid plan and payment reference.
- Submit a mock payment request with valid card data.

### Failure Cases

- Use an invalid payment reference or missing plan.
- Send malformed payment data.

---

## Recommended Order in Postman

1. Import the environment.
2. Run Teacher Register.
3. Run Teacher Login.
4. Run Student Register.
5. Run Student Login.
6. Create exam.
7. Generate exam code.
8. Activate exam.
9. Use exam code for student login.
10. Test subscription and mock payment.
