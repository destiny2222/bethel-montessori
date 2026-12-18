# School Management System — Frontend API Endpoint Collection (`/api/v1`)

This guide lists every **REST API v1** endpoint, with request payloads, query parameters, and response shapes, for integrating the Next.js frontend with the Laravel backend.

> **Interactive docs:** a full OpenAPI reference generated from the code (every field of every request and response) is served at **`/docs/api`**, with the raw spec at **`/docs/api.json`**. They are open in the local environment; elsewhere only a Super Admin signed in to the web admin panel can view them. When this guide and `/docs/api` disagree, `/docs/api` is correct.

---

## 1. Global API Conventions

- **Base URL**: `http://127.0.0.1:8000/api/v1` (or your production domain + `/api/v1`)
- **Required Headers**:
  ```http
  Accept: application/json
  Content-Type: application/json
  Authorization: Bearer <sanctum_token>   # Required on all protected endpoints
  X-Branch-Id: <branch_uuid>              # Optional: act within one specific branch
  ```
- **Branch scoping**: Every list endpoint only returns records from branches the signed-in user can access.
  - With `X-Branch-Id` (or a `branch_id` query/body parameter), results are limited to that one branch. The server responds `403` if the user has no access to it and `404` if it doesn't exist or is inactive.
  - Without it, results cover the user's active branch (set at login or via `switch-branch`) or all of their accessible branches. Super Admins see every branch.
- **Pagination**: Paginated lists accept `?page=` and `?per_page=` (max `100`; the default is `15` or `25` depending on the endpoint).
- **Success Envelope** (all endpoints):
  ```json
  {
    "success": true,
    "message": "Human-readable status message",
    "data": { ... },
    "meta": {
      "current_page": 1,
      "per_page": 15,
      "total": 42,
      "last_page": 3
    }
  }
  ```
  `meta` is only present on paginated lists.
- **Error Envelope** (`401`, `403`, `404`, `422`, `429`, …):
  ```json
  {
    "success": false,
    "message": "The surname field is required.",
    "errors": {
      "surname": ["The surname field is required."]
    }
  }
  ```
  `errors` is present on validation failures (`422`).
- **Exceptions to the envelope**: two public enrollment payment endpoints return the bare resource (`{"data": {...}}`): `POST /enrollments/{identifier}/pay` and `POST /enrollments/payments/{reference}/verify`. The two PDF endpoints return a file (`application/pdf`).
- **Rate limits** (per email + IP): login `5/min`, forgot/reset password `5/min`, public enrollment submission `10/min` per IP. Exceeding them returns `429`.

---

## 2. Authentication, Password Reset & Branch Context

| Method | Endpoint | Access | Description |
|---|---|---|---|
| `POST` | `/auth/login` | Public | Log in and receive a Bearer token |
| `GET` | `/auth/me` | Protected | Current user, active branch, roles & permissions |
| `POST` | `/auth/switch-branch` | Protected | Change the user's active branch |
| `POST` | `/auth/logout` | Protected | Revoke the current token |
| `POST` | `/auth/forgot-password` | Public | Email a password reset link |
| `POST` | `/auth/reset-password` | Public | Set a new password using the emailed token |

Logins, logouts and password resets are recorded in the audit log and feed the login report (§13).

### 2.1 Login (`POST /auth/login`) — *Public*
Authenticates either a portal `User` (School Admin, Teacher, Accountant, Parent, Student) or an `Admin` (Super Admin). Pass `"guard": "user"` or `"guard": "admin"` to force one account type.

**Request Body:**
```json
{
  "email": "admin@gmail.com",
  "password": "password",
  "device_name": "nextjs-web"
}
```

**Response (`200 OK`):**
```json
{
  "success": true,
  "message": "Authenticated successfully.",
  "data": {
    "token": "1|laravel_sanctum_token_string...",
    "token_type": "Bearer",
    "user": {
      "id": "019a68b2-...",
      "account_type": "user",
      "name": "Super Administrator",
      "email": "admin@gmail.com",
      "is_super_admin": true,
      "branch_id": "019a68b2-...",
      "current_branch": { "id": "019a68b2-...", "code": "gra", "name": "GRA Main Campus" },
      "accessible_branches": [ { "id": "019a68b2-...", "code": "gra" } ],
      "roles": ["super_admin"],
      "permissions": ["branches.view", "students.create", "..."]
    }
  }
}
```

### 2.2 Switch Branch (`POST /auth/switch-branch`) — *Protected*
```json
{ "branch_id": "019a68b2-..." }
```
Returns `data.current_branch` and the updated `data.user`. The server responds `403` if the user cannot access that branch and `422` if the branch is inactive.

### 2.3 Forgot Password (`POST /auth/forgot-password`) — *Public*
```json
{ "email": "parent@example.com" }
```
Always returns `200` with the same message, whether or not the email has an account, so the endpoint can't be used to discover registered emails. The emailed link points to the frontend:

```
{FRONTEND_URL}/reset-password?token=<token>&email=<email>
```

Your `/reset-password` page should read `token` and `email` from the query string. `FRONTEND_URL` is set in the backend `.env`. Repeated requests return `429`.

### 2.4 Reset Password (`POST /auth/reset-password`) — *Public*
```json
{
  "token": "<token from the email link>",
  "email": "parent@example.com",
  "password": "new-secure-password",
  "password_confirmation": "new-secure-password"
}
```
On success, all of the user's existing tokens are revoked, so they must log in again. An invalid or expired token returns `422`.

---

## 3. Public Online Enrollment-to-Payment Flow

This public flow powers the `/enroll` page:
0. **Fetch Enrollment Configuration** (`GET /enrollments/config`)
1. **Submit Enrollment Form** (`POST /enrollments`). The parent receives a confirmation email.
2. **Look Up Enrollment & Payment Summary** (`GET /enrollments/status/{identifier}`)
3. **Initiate Online Payment Checkout** (`POST /enrollments/{identifier}/pay`)
4. **Verify Payment Callback** (`POST /enrollments/payments/{reference}/verify`)

When an admin accepts or rejects the application (§6), the parent is emailed the decision. Accepted applications include the student's admission number; rejected ones include the reason.

### 3.0 Step 0 — Fetch Enrollment Configuration (`GET /enrollments/config`) — *Public*
Returns the program fees and all active campuses for the enrollment form. Accepts an optional `?branch_id={uuid}` or `?branch={code}` to get one branch's fees.

Fees come from the branch's **Admission Programs** (§5). If a branch has none, the defaults below are used, adjusted by any values set via `PUT /enrollments/config`.

**Response (`200 OK`):**
```json
{
  "success": true,
  "message": "Enrollment configuration retrieved successfully.",
  "data": {
    "programFees": {
      "nursery": { "id": "019a...", "code": "nursery", "name": "Early Years & Nursery", "age": "1.5 – 5 Years", "fee": "₦20,000", "amount": 20000 },
      "primary": { "id": "019a...", "code": "primary", "name": "Primary Education", "age": "5 – 11 Years", "fee": "₦25,000", "amount": 25000 },
      "secondary": { "id": "019a...", "code": "secondary", "name": "Secondary College", "age": "11 – 17 Years", "fee": "₦30,000", "amount": 30000 }
    },
    "branches": {
      "gra": { "id": "019a68b2-...", "code": "gra", "name": "GRA Main Campus", "address": "...", "phone": "...", "email": "...", "is_main": true, "is_active": true, "features": {} }
    },
    "branchesById": { "019a68b2-...": { "code": "gra", "...": "..." } },
    "branchList": [ { "id": "019a68b2-...", "code": "gra", "...": "..." } ]
  }
}
```
`id` and `code` are only present when the fees come from Admission Program records.

- **Program Definitions Only (`GET /enrollments/programs`) — *Public***: Returns just the `programFees` object. Accepts the same `?branch_id` / `?branch` parameters.

### 3.1 Configure Program Definitions & Fees (`PUT /enrollments/config`) — *Protected (Super Admin, School Admin, or `settings.manage`)*
Overrides program names, age ranges and fees for a branch. These values are only used when the branch has no Admission Program records (§5). `PUT`/`POST /enrollments/programs` is an alias.

**Request Body:**
```json
{
  "branch_id": "019a68b2-8f1c-7012-9a3b-000000000001",
  "programDefs": {
    "nursery": { "name": "Early Years & Nursery", "age": "1.5 – 5 Years", "amount": 22000 },
    "primary": { "name": "Primary Education", "age": "5 – 11 Years", "amount": 28000 },
    "secondary": { "name": "Secondary College", "age": "11 – 17 Years", "amount": 35000 }
  }
}
```

### 3.2 Step 1 — Submit Online Enrollment (`POST /enrollments`) — *Public*
**Request Body:**
```json
{
  "branch_id": "019a68b2-...",
  "program": "primary",
  "surname": "Okafor",
  "first_name": "Chidinma",
  "middle_name": "Grace",
  "gender": "female",
  "dob": "2018-05-14",
  "place_of_birth": "Benin City",
  "address": "24 Airport Road, GRA",
  "state_of_origin": "Edo",
  "lga": "Oredo",
  "religion": "Christianity",
  "previous_school": "Little Angels Montessori",
  "last_class_passed": "Nursery 3",
  "blood_group": "O+",
  "genotype": "AA",
  "medical_conditions": null,
  "allergies": null,
  "parent_name": "Engr. Emeka Okafor",
  "parent_email": "emeka.okafor@example.com",
  "parent_phone": "08030001111",
  "occupation": "Civil Engineer",
  "relationship": "father",
  "parent_address": "24 Airport Road, GRA"
}
```
> **`program` values**: `nursery`, `primary`, `secondary`

**Response (`201 Created`):**
Returns the created enrollment, including:
- `application_number`, in the form `{BRANCH_CODE}/APP/{YEAR}/{SEQ}` (e.g. `GRA/APP/2026/0001`)
- `payment_token`
- `enrollment_fee_amount`, returned as a decimal string (e.g. `"25000.00"`)
- `payment_status: "unpaid"`
- `expires_at`, which ends a 48-hour hold on the seat

A confirmation email is sent to `parent_email`.

### 3.3 Step 2 — Look Up Enrollment Status & Payment Providers (`GET /enrollments/status/{identifier}`) — *Public*
`{identifier}` can be the `id` (UUID), the `application_number`, or the `payment_token`.

**Response (`200 OK`):**
```json
{
  "success": true,
  "data": {
    "enrollment": {
      "id": "019a68b2-...",
      "application_number": "GRA/APP/2026/0001",
      "payment_token": "...",
      "status": "pending",
      "payment_status": "unpaid",
      "enrollment_fee_amount": "25000.00",
      "expires_at": "2026-11-11T14:00:00.000000Z"
    },
    "payment_summary": {
      "amount_due": "25000.00",
      "currency": "NGN",
      "payment_status": "unpaid",
      "is_expired": false,
      "expires_at": "2026-11-11T14:00:00.000Z",
      "default_provider": "paystack",
      "enabled_providers": [
        { "provider": "paystack", "is_default": true, "public_key": "pk_test_..." },
        { "provider": "flutterwave", "is_default": false, "public_key": "FLWPUBK_TEST-..." },
        { "provider": "korapay", "is_default": false, "public_key": "pk_test_..." }
      ]
    }
  }
}
```

### 3.4 Step 3 — Initiate Enrollment Payment (`POST /enrollments/{identifier}/pay`) — *Public*
**Request Body:**
```json
{
  "provider": "paystack",
  "callback_url": "https://your-frontend.com/enroll/payment-callback",
  "reactivate": false
}
```
If `provider` is omitted, the branch's default active provider is used. Set `"reactivate": true` to retry an expired application; this extends the hold by 24 hours.

**Response (`201 Created`)**, bare resource with no envelope:
```json
{
  "data": {
    "id": "019a68b2-...",
    "reference": "PAY-ENR-20261109-ABCD1234",
    "provider": "paystack",
    "amount": 25000.0,
    "currency": "NGN",
    "status": "pending",
    "checkout_url": "https://checkout.paystack.com/..."
  }
}
```

### 3.5 Step 4 — Verify Enrollment Payment (`POST /enrollments/payments/{reference}/verify`) — *Public*
Verifies the transaction with Paystack / Flutterwave / Korapay and sets the enrollment's `payment_status` to `"paid"`. Returns the bare transaction resource with no envelope.

---

## 4. Branches / Campuses (`/branches`)

| Method | Endpoint | Access | Description |
|---|---|---|---|
| `GET` | `/branches` | Public | Paginated list of active branches (`?is_active=1&search=gra`) |
| `GET` | `/branches/all` | Public | All active branches without pagination (for dropdowns) |
| `GET` | `/branches/{id}` | Public | Single campus details |
| `POST` | `/branches` | Protected (Super Admin / `branches.create`) | Create a branch |
| `PUT`/`PATCH` | `/branches/{id}` | Protected (`branches.update`) | Update a branch |
| `DELETE` | `/branches/{id}` | Protected (`branches.delete`) | Soft-delete a branch |

Branches are normally managed by the Super Administrator in the web admin dashboard (`/admin/branches`).

**Example Response (`GET /branches/all`):**
```json
{
  "success": true,
  "message": "All branches retrieved successfully.",
  "data": [
    {
      "id": "019a68b2-8f1c-7012-9a3b-000000000001",
      "code": "gra",
      "name": "GRA Main Campus",
      "address": "12 Reservation Road, GRA, Benin City",
      "phone": "08001000001",
      "email": "gra@school.test",
      "features": { "online_enrollment": true, "online_exams": true, "certificates": true },
      "is_main": true,
      "is_active": true,
      "created_at": "2026-11-08T16:42:21.000000Z",
      "updated_at": "2026-11-08T16:42:21.000000Z"
    }
  ]
}
```

---

## 5. Admission Programs & Fees (`/programs`)

Manages admission levels (e.g. Nursery, Primary, Secondary, Creche, A-Levels), their age ranges and application fees. These records are what `GET /enrollments/config` serves to the `/enroll` form. Super Admins can also manage them at `/admin/programs`.

| Method | Endpoint | Access | Description |
|---|---|---|---|
| `GET` | `/programs` | Public | List active admission programs (`?branch_id=...&search=nursery`) |
| `GET` | `/programs/{id}` | Public | View a single program |
| `POST` | `/programs` | Protected (Admin) | Create a program |
| `PUT`/`PATCH` | `/programs/{id}` | Protected (Admin) | Update details, fee or age range |
| `DELETE` | `/programs/{id}` | Protected (Admin) | Soft-delete a program |

**Create/Update Request Body:**
```json
{
  "branch_id": "019a68b2-8f1c-7012-9a3b-000000000001",
  "name": "Cambridge A-Levels",
  "code": "a-levels",
  "age_range": "16 – 19 Years",
  "fee_amount": 50000,
  "description": "Pre-university Cambridge curriculum",
  "sort_order": 4,
  "is_active": true
}
```

---

## 6. Admin Enrollment Review (`/enrollments`) — *Protected*

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/enrollments` | List applications (`?status=pending&payment_status=paid&program=primary&search=okafor`) |
| `GET` | `/enrollments/{id}` | View one application with its payment transactions |
| `POST` | `/enrollments/{id}/review` | Accept (creates the Student and Guardian) or reject |
| `DELETE` | `/enrollments/{id}` | Soft-delete an application |

**Review Request Body (`POST /enrollments/{id}/review`):**
```json
{
  "action": "accept",
  "admission_number": "GRA/2026/0042"
}
```
`admission_number` is optional. If omitted, one is generated as `{BRANCH_CODE}/{YEAR}/{SEQ}`.

To reject: `{"action": "reject", "rejection_reason": "Incomplete birth certificate"}`.

Either decision emails the parent and is recorded in the audit log.

---

## 7. Students, Guardians & Staff — *Protected*

### 7.1 Students (`/students`)
| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/students` | List students (`?program=primary&status=active&search=Tolu`). Parents only see their own children. |
| `POST` | `/students` | Admit/create a student (`admission_number` is generated if omitted) |
| `GET` | `/students/{id}` | Student with guardians and class history |
| `PUT`/`PATCH` | `/students/{id}` | Update a student |
| `DELETE` | `/students/{id}` | Soft-delete a student |
| `POST` | `/students/{id}/classes` | Assign to a class and section for a session |
| `POST` | `/students/{id}/promote` | Promote to a new session/class/section |

**Create/Update Student Payload** (send as multipart if uploading `profile_picture`):
```json
{
  "branch_id": "019a68b2-...",
  "admission_number": "GRA/2026/0050",
  "program": "primary",
  "surname": "Adeyemi",
  "first_name": "Tolu",
  "middle_name": "Oluwaseun",
  "gender": "female",
  "dob": "2017-08-21",
  "place_of_birth": "Lagos",
  "address": "15 Isaac John Street, Ikeja GRA",
  "state_of_origin": "Ogun",
  "lga": "Abeokuta South",
  "blood_group": "O+",
  "genotype": "AA",
  "status": "active"
}
```
`StudentResource` returns both `profile_picture` and the full `profile_picture_url`.

**Assign Class Payload (`POST /students/{id}/classes`):**
```json
{
  "academic_session_id": "019a68b2-...",
  "class_model_id": "019a68b2-...",
  "section_id": "019a68b2-...",
  "roll_number": "12",
  "is_current": true
}
```

**Promote Payload (`POST /students/{id}/promote`):**
```json
{
  "target_academic_session_id": "019a68b2-...",
  "target_class_model_id": "019a68b2-...",
  "target_section_id": "019a68b2-...",
  "roll_number": "4"
}
```

### 7.2 Guardians (`/guardians`)
Full CRUD: `GET`, `POST`, `GET /{id}`, `PUT /{id}`, `DELETE /{id}`.

### 7.3 Staff (`/staff`)
| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/staff` | List staff (`?department=Sciences&is_active=1&search=John`) |
| `POST` | `/staff` | Create a staff member (`employee_number` is generated if omitted) |
| `GET` | `/staff/{id}` | View a staff profile |
| `PUT`/`PATCH` | `/staff/{id}` | Update a staff profile |
| `DELETE` | `/staff/{id}` | Soft-delete a staff member |

**Create/Update Staff Payload:**
```json
{
  "branch_id": "019a68b2-...",
  "employee_number": "GRA/STF/2026/0005",
  "surname": "Nwosu",
  "first_name": "Chinedu",
  "middle_name": "Paul",
  "email": "chinedu.nwosu@example.com",
  "phone": "08023334444",
  "gender": "male",
  "dob": "1990-03-10",
  "designation": "Senior Mathematics Teacher",
  "department": "Sciences",
  "qualification": "B.Sc. Ed Mathematics",
  "joined_at": "2026-01-15",
  "address": "12 Victoria Island Way, Lagos",
  "is_active": true
}
```
`StaffResource` returns `profile_picture`, `profile_picture_url` and `address`.

---

## 8. Core Academic Structure — *Protected*

| Resource | Base Endpoint | Methods | Key Payload Fields |
|---|---|---|---|
| **Academic Sessions** | `/academic-sessions` | `GET, POST, GET/{id}, PUT/{id}, DELETE/{id}` | `name` (`"2026/2027"`), `start_date`, `end_date`, `is_current` |
| **School Classes** | `/school-classes` | `GET, POST, GET/{id}, PUT/{id}, DELETE/{id}` | `name` (`"Primary 1"`), `program` (`nursery`/`primary`/`secondary`), `numeric_level` |
| **Sections** | `/sections` | `GET, POST, GET/{id}, PUT/{id}, DELETE/{id}` | `class_model_id`, `class_teacher_id`, `name` (`"Gold"`), `capacity` |
| **Subjects** | `/subjects` | `GET, POST, GET/{id}, PUT/{id}, DELETE/{id}` | `name`, `code` (`"MTH101"`), `type` (`theory`/`practical`/`both`), `is_elective` |
| **Classrooms** | `/classrooms` | `GET, POST, GET/{id}, PUT/{id}, DELETE/{id}` | `name` (`"Block A - Room 101"`), `capacity` |
| **Class Routines** | `/class-routines` | `GET, POST, GET/{id}, PUT/{id}, DELETE/{id}` | `academic_session_id`, `class_model_id`, `section_id`, `subject_id`, `staff_id`, `classroom_id`, `day_of_week` (`monday`–`sunday`), `start_time` (`"08:00"`), `end_time` (`"09:00"`) |
| **Teacher Subjects** | `/teacher-subjects` | `GET, POST, DELETE/{id}` | `academic_session_id`, `staff_id`, `class_model_id`, `section_id`, `subject_id` |

All accept an optional `branch_id`. If omitted, the current branch is used.

---

## 9. Teaching & Learning — *Protected*

File uploads use `multipart/form-data` with a `file` field. Allowed types: jpg, jpeg, png, pdf, doc, docx, mp4, mp3 (max 20 MB).

| Resource | Endpoint | Methods | Key Fields / Notes |
|---|---|---|---|
| **Lessons** | `/lessons` | `GET, POST, GET/{id}, PUT/{id}, DELETE/{id}` | `academic_session_id`, `class_model_id`, `section_id`, `subject_id`, `title`, `description` |
| **Topics** | `/topics` | `GET, POST, GET/{id}, PUT/{id}, DELETE/{id}` | `lesson_id`, `title`, `description`, `is_completed`, `completed_at` |
| **Lesson Plans** | `/lesson-plans` | `GET, POST, GET/{id}, PUT/{id}, DELETE/{id}` | `academic_session_id`, `staff_id`, `class_model_id`, `subject_id`, `lesson_id`, `topic_id`, `lesson_date`, `objectives`, `content`, `status` |
| **Homeworks** | `/homeworks` | `GET, POST, GET/{id}, DELETE/{id}` | `academic_session_id`, `class_model_id`, `section_id`, `subject_id`, `staff_id`, `title`, `description`, `homework_date`, `submission_date`, `max_marks`, `file` |
| **Submit Homework** | `/homeworks/{homework}/submissions` | `POST` | `student_id`, `content`, `file` |
| **Evaluate Submission** | `/homeworks/{homework}/submissions/{submission}/evaluate` | `POST` | `marks_obtained` (≤ the homework's `max_marks`), `evaluation_remarks` |
| **Assignments** | `/assignments` | `GET, POST, GET/{id}, DELETE/{id}` | `academic_session_id`, `class_model_id`, `section_id`, `subject_id`, `staff_id`, `title`, `description`, `due_date`, `max_marks`, `file` |
| **Syllabi** | `/syllabi` | `GET, POST, GET/{id}, DELETE/{id}` | `academic_session_id`, `class_model_id`, `subject_id`, `title`, `description`, `file` |
| **Study Materials** | `/study-materials` | `GET, POST, GET/{id}, DELETE/{id}` | `academic_session_id`, `class_model_id`, `section_id`, `subject_id`, `title`, `description`, `material_type`, `file` (required). Responses include a temporary signed `download_url` (`/study-materials/{id}/download`). |

---

## 10. Attendance — *Protected*

> **Attendance `status` values** (student, staff and exam attendance): `present`, `absent`, `late`, `half_day`, `excused`

### 10.1 Student Attendance (`/student-attendances`)
Supports both **daily roll call** (`subject_id = null`) and **subject-wise attendance** (`subject_id = <uuid>`). Full CRUD; `POST` marks a whole class in one request. Marking the same student, date and subject again updates the existing record.

**Bulk Mark (`POST /student-attendances`):**
```json
{
  "branch_id": "019a68b2-...",
  "academic_session_id": "019a68b2-...",
  "class_model_id": "019a68b2-...",
  "section_id": "019a68b2-...",
  "subject_id": null,
  "attendance_date": "2026-11-09",
  "records": [
    { "student_id": "019a68b2-...", "status": "present", "remarks": "On time" },
    { "student_id": "019a68b2-...", "status": "late", "remarks": "Arrived 15 mins late" }
  ]
}
```

### 10.2 Staff Attendance (`/staff-attendances`)
Full CRUD; `POST` marks many staff in one request:
```json
{
  "attendance_date": "2026-11-09",
  "records": [
    { "staff_id": "019a68b2-...", "status": "present", "check_in_time": "07:45", "check_out_time": "16:00", "remarks": null }
  ]
}
```

---

## 11. Examinations, Marks & Online CBT Exams — *Protected*

| Endpoint | Methods | Key Fields / Notes |
|---|---|---|
| `/grade-scales` | `GET, POST, DELETE/{id}` | `grade` (`"A"`), `min_score` (`70`), `max_score` (`100`), `grade_point` (`5.0`), `remark` (`"Excellent"`) |
| `/exam-types` | `GET, POST, DELETE/{id}` | `name` (`"End of Term"`), `default_weight` (`100`), `calculation_rules` (e.g. `{"mode": "sum"}`) |
| `/exams` | `GET, POST, GET/{id}, PUT/{id}, DELETE/{id}` | `academic_session_id`, `exam_type_id`, `name`, `start_date`, `end_date`, `calculation_rules`, `is_published` |
| `/exam-schedules` | `GET, POST, DELETE/{id}` | `exam_id`, `class_model_id`, `section_id`, `subject_id`, `classroom_id`, `exam_date`, `start_time`, `end_time` (`"HH:MM"`), `max_ca_marks`, `max_exam_marks`, `pass_marks`. Filters: `?exam_id=&class_model_id=` |
| `/exam-attendances` | `GET, POST, DELETE/{id}` | Who sat each exam paper (see §11.1) |
| `/marks` | `GET, POST, PUT/{id}` | Bulk score entry (see §11.2) |
| `/questions` | `GET, POST, GET/{id}, DELETE/{id}` | Question bank (see §11.3) |
| `/online-exams` | `GET, POST, GET/{id}, DELETE/{id}` | `academic_session_id`, `class_model_id`, `section_id`, `subject_id`, `title`, `instructions`, `starts_at`, `ends_at`, `duration_minutes`, `pass_percentage`, `is_published`, `question_ids[]` |
| `/online-exams/{id}/attempts` | `POST` | Submit a student's CBT answers (see §11.4) |

### 11.1 Exam Attendance (`/exam-attendances`)
Records who sat each exam paper. Marking the same student on the same schedule again updates the record. Every student must belong to the schedule's branch, or the request fails with `422`.

**Bulk Mark (`POST /exam-attendances`)**, returns `201` with the saved records:
```json
{
  "exam_schedule_id": "019a68b2-...",
  "records": [
    { "student_id": "019a68b2-...", "status": "present" },
    { "student_id": "019a68b2-...", "status": "absent", "remarks": "Sick" }
  ]
}
```
**List filters**: `?exam_schedule_id=&student_id=&status=&per_page=` (default `50`, max `200`). Parents only see their own children's records and students only their own.

### 11.2 Marks (`POST /marks`)
Computes `total_score` from `ca_score` + `exam_score`, then looks up the `grade` from the branch's grade scale:
```json
{
  "exam_id": "019a68b2-...",
  "class_model_id": "019a68b2-...",
  "section_id": "019a68b2-...",
  "subject_id": "019a68b2-...",
  "records": [
    { "student_id": "019a68b2-...", "ca_score": 32, "exam_score": 45 },
    { "student_id": "019a68b2-...", "is_absent": true, "remark": "Absent" }
  ]
}
```

### 11.3 Questions (`POST /questions`)
- `type`: `mcq`, `true_false` or `fill_blank`
- `mcq` requires at least 2 `options`, each `{ "option_text": "...", "is_correct": true|false }`
- `true_false` and `fill_blank` require `correct_answer`
- Other fields: `class_model_id`, `subject_id`, `question_text`, `marks`, `explanation`

### 11.4 Online Exam Attempt (`POST /online-exams/{id}/attempts`)
Objective questions are graded automatically:
```json
{
  "student_id": "019a68b2-...",
  "answers": [
    { "question_id": "019a68b2-...", "selected_option_id": "019a68b2-..." },
    { "question_id": "019a68b2-...", "answer_text": "true" }
  ]
}
```

---

## 12. Fees, Invoices & Online Payment Gateways — *Protected*

### 12.1 Fee Setup & Invoicing
| Endpoint | Methods | Key Fields / Notes |
|---|---|---|
| `/fee-groups` | Full CRUD | `name`, `description`, `is_active` (e.g. Tuition, Boarding, Uniforms) |
| `/fee-types` | Full CRUD | Linked to `fee_group_id` |
| `/fee-masters` | Full CRUD | `academic_session_id`, `class_model_id`, `fee_group_id`, `fee_type_id`, `amount`, `due_date`, `fine_amount` |
| `/fee-discounts` | Full CRUD | `name`, `code`, `discount_type` (`fixed`/`percentage`), `value`, `description` |
| `/payment-methods` | Full CRUD | Cash, POS, Bank Transfer, Online |
| `/bank-accounts` | Full CRUD | School settlement bank accounts |
| `/invoices` | `GET, POST, GET/{id}, DELETE/{id}` | Filters: `?student_id=&status=`. Students and parents only see their own. |
| `/payments` | `GET, POST, GET/{id}` | Record a manual payment against an invoice and issue a receipt |

**Generate Student Invoice (`POST /invoices`):**
```json
{
  "academic_session_id": "019a68b2-...",
  "student_id": "019a68b2-...",
  "fee_master_id": "019a68b2-...",
  "fee_discount_id": "019a68b2-...",
  "title": "First Term 2026/2027 Tuition Invoice",
  "fine_amount": 0,
  "due_date": "2026-11-30"
}
```
- Without `fee_master_id`, send `subtotal_amount` directly.
- The response includes `invoice_number` (`{BRANCH}/INV/...`), `subtotal_amount`, `discount_amount`, `fine_amount`, `total_amount`, `paid_amount`, `balance_amount`, and `status` (`unpaid` / `partial` / `paid`).

**Record Manual Payment (`POST /payments`):**
```json
{
  "invoice_id": "019a68b2-...",
  "payment_method_id": "019a68b2-...",
  "bank_account_id": "019a68b2-...",
  "amount": 60000,
  "payment_date": "2026-11-10",
  "reference": "POS-123456",
  "note": "First installment"
}
```
Returns a receipt (`receipt_number`) and the updated `invoice` balances. Payments are recorded in the audit log.

### 12.2 Student Invoice Online Checkout & Webhooks

> [!NOTE]
> Online payment gateway credentials (Paystack, Flutterwave, Korapay) are managed in the Super Admin web dashboard (`/admin/payment-gateways`). The frontend only starts checkouts.

- **Gateway Configurations (`GET /payment-gateways`)**: List gateway configurations (admin only).
- **Active Providers for Checkout (`GET /payment-gateways/active`)**: Returns the enabled gateways and the default provider for the checkout dropdown.
- **Initialize Invoice Payment (`POST /online-payments/initialize`)**, returns `201`:
  ```json
  {
    "invoice_id": "019a68b2-...",
    "provider": "paystack",
    "amount": 165000,
    "customer_email": "parent@example.com",
    "callback_url": "https://your-frontend.com/portal/fees/callback"
  }
  ```
  `provider` and `amount` are optional; the defaults are the branch's default provider and the outstanding balance. Use a smaller `amount` for a part-payment; it cannot exceed the outstanding balance (`422`). Returns `data.checkout_url` and `data.reference`.
- **Verify Invoice Payment (`POST /online-payments/{reference}/verify`)**: Checks the payment with the provider, creates a `Payment` receipt, and updates the invoice balance and status (`partial` / `paid`). Response fields include `data.status`, `data.payment` and `data.invoice`.
- **Provider Webhooks (`POST /webhooks/payments/{provider}`) — *Public***: `{provider}` is `paystack`, `flutterwave` or `korapay`. Signatures are verified (HMAC or hash). This endpoint is called by the payment providers, not by the frontend.

---

## 13. Certificates, ID Cards, Reports, Settings & Calendar — *Protected*

### 13.1 Certificates & ID Cards
| Endpoint | Methods | Description |
|---|---|---|
| `/certificate-templates` | Full CRUD | HTML templates (`name`, `type`, `body_html`, `background_path`, `is_active`) |
| `/issued-certificates` | `GET, POST, GET/{id}, DELETE/{id}` | Issue a certificate (`student_id`, `certificate_template_id`, `type`, `issue_date`, `custom_html`) |
| `/issued-certificates/{id}/pdf` | `GET` | **Download the certificate as a PDF** (A4 landscape) |
| `/student-id-cards` | `GET, POST, GET/{id}, DELETE/{id}` | Issue an ID card (`student_id`, `academic_session_id`, `issue_date`, `expiry_date`) |
| `/student-id-cards/{id}/pdf` | `GET` | **Download the ID card as a PDF** (standard 85.6 × 54 mm card) |

- **Template placeholders** use single braces: `{student_name}`, `{admission_number}`, `{program}`, `{branch_name}`, `{issue_date}`, `{certificate_number}`. Student details are HTML-escaped when inserted.
- **PDF downloads**:
  - Certificate and ID card responses include a `pdf_url`. Fetch it with the Bearer token and save or open the `application/pdf` response; a plain `<a href>` won't work because it can't send the `Authorization` header.
  - Students and parents can only download their own documents.

### 13.2 Reports
All reports require the `reports.view` permission and only include the user's accessible branches.

| Endpoint | Description | Filters |
|---|---|---|
| `/reports/students` | Totals, active count, by program, by gender | — |
| `/reports/attendance` | Attendance summary | `?start_date=&end_date=&class_model_id=` |
| `/reports/exams` | Exam performance and grade distribution | `?exam_id=&class_model_id=` |
| `/reports/fees` | Invoiced vs. collected vs. outstanding | `?academic_session_id=` |
| `/reports/logins` | Login activity | `?from=YYYY-MM-DD&to=YYYY-MM-DD` (default: last 30 days) |

**Login Report Response (`GET /reports/logins`):**
```json
{
  "success": true,
  "message": "Login report retrieved successfully.",
  "data": {
    "from": "2026-11-18",
    "to": "2026-12-18",
    "total_logins": 42,
    "unique_users": 17,
    "by_day": { "2026-12-17": 9, "2026-12-18": 4 },
    "recent_logins": [
      {
        "actor_id": "019a68b2-...",
        "actor_type": "user",
        "actor_name": "Mrs. Adesuwa Obaseki",
        "branch_id": "019a68b2-...",
        "ip_address": "102.89.1.10",
        "user_agent": "Mozilla/5.0 ...",
        "logged_in_at": "2026-12-18T08:14:03.000000Z"
      }
    ]
  }
}
```
`recent_logins` holds the latest 50 logins.

### 13.3 Settings, Holidays & Audit Logs
| Endpoint | Methods | Description |
|---|---|---|
| `/settings` | `GET, PUT` | Branch settings. `GET ?group=fees`. `PUT` body: `{"branch_id": "...", "settings": [{"group": "general", "key": "school_name", "value": "..."}]}` |
| `/holidays` | Full CRUD | Academic calendar (`academic_session_id`, `title`, `description`, `start_date`, `end_date`) |
| `/audit-logs` | `GET, GET/{id}` | Log of sensitive actions (filter `?action=`). Includes enrollment decisions, mark edits, fee payments, role changes, logins and password resets. |

---

## 14. Roles & Permissions — *Protected (`roles.manage`)*

Lets the admin UI create custom roles, edit what each role can do, and assign roles to users. Every change is recorded in the audit log.

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/permissions` | All permissions, as a flat list and grouped by module |
| `GET` | `/roles` | All roles with their permissions and `users_count` |
| `POST` | `/roles` | Create a custom role |
| `GET` | `/roles/{id}` | View a role |
| `PUT`/`PATCH` | `/roles/{id}` | Rename a custom role and/or replace its permissions |
| `DELETE` | `/roles/{id}` | Delete a custom role that no user has |
| `PUT` | `/users/{user}/roles` | Replace a user's roles |

**Built-in roles** (`is_system: true`): `super_admin`, `school_admin`, `teacher`, `accountant`, `parent`, `student`.
- They can't be renamed or deleted, but their permissions can be edited.
- `super_admin` always has every permission and can't be edited at all.

**Permissions Response (`GET /permissions`):**
```json
{
  "success": true,
  "data": {
    "permissions": ["academics.create", "academics.view", "..."],
    "grouped": {
      "academics": ["academics.create", "academics.delete", "academics.manage", "academics.update", "academics.view"],
      "fees": ["fees.collect", "fees.create", "..."],
      "roles": ["roles.manage"]
    }
  }
}
```

**Create Role (`POST /roles`):**
```json
{
  "name": "exam_officer",
  "permissions": ["exams.view", "exams.manage", "marks.view"]
}
```
`name` must be snake_case (lowercase letters, numbers, underscores) and unique. `permissions` must contain valid names from `GET /permissions` and may be empty (`[]`).

**Role Response:**
```json
{
  "success": true,
  "message": "Role created successfully.",
  "data": {
    "id": 7,
    "name": "exam_officer",
    "guard_name": "web",
    "is_system": false,
    "permissions": ["exams.manage", "exams.view", "marks.view"],
    "users_count": 0
  }
}
```

**Assign User Roles (`PUT /users/{user}/roles`):**
```json
{ "roles": ["teacher", "exam_officer"] }
```
- This replaces all of the user's current roles and returns the updated user.
- You can only change roles of users in branches you can access.
- Only a Super Admin can grant or remove `super_admin`, or change a Super Admin's roles. Anyone else gets `403`.
- Deleting a role that is still assigned to users returns `422`.
