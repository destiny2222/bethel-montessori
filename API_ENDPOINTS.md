# School Management System — Frontend API Endpoint Collection (`/api/v1`)

This reference guide provides the complete **REST API v1** endpoint specification, request payloads, query parameters, and response schemas for integrating the Next.js / Frontend application with the Laravel backend.

---

## 1. Global API Conventions

- **Base URL**: `http://127.0.0.1:8000/api/v1` (or your production domain + `/api/v1`)
- **Required Headers**:
  ```http
  Accept: application/json
  Content-Type: application/json
  Authorization: Bearer <sanctum_token>   # Required on all protected endpoints
  X-Branch-Id: <branch_uuid>              # Optional override for multi-branch scoping
  ```
- **Standard JSON Response Envelope**:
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
- **Standard Validation Error (`422 Unprocessable Entity`)**:
  ```json
  {
    "message": "The surname field is required.",
    "errors": {
      "surname": ["The surname field is required."]
    }
  }
  ```

---

## 2. Authentication & Branch Context

### 2.1 Login (`POST /api/v1/auth/login`) — *Public*
Authenticates either a portal `User` (Teacher, Accountant, Parent, Student, School Admin) or `Admin` (Super Admin) and returns a Sanctum Bearer token.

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
      "name": "Super Administrator",
      "email": "admin@gmail.com",
      "branch_id": "019a68b2-...",
      "roles": ["super_admin"],
      "permissions": ["branches.view", "students.create", "..."]
    }
  }
}
```

### 2.2 Get Current Authenticated User (`GET /api/v1/auth/me`) — *Protected*
Returns the logged-in user profile, active `current_branch`, `roles`, and `permissions`.

### 2.3 Logout (`POST /api/v1/auth/logout`) — *Protected*
Revokes the current Bearer token.

---

## 3. Public Sequenced Online Enrollment-to-Payment Flow

This public flow powers the `/enroll` page (modeled after `tbaworld.com/enroll`):
0. **Fetch Dynamic Enrollment Configuration** (`GET /api/v1/enrollments/config`)
1. **Submit Enrollment Form** (`POST /api/v1/enrollments`)
2. **Lookup Enrollment & Payment Summary** (`GET /api/v1/enrollments/status/{identifier}`)
3. **Initiate Online Payment Checkout** (`POST /api/v1/enrollments/{identifier}/pay`)
4. **Verify Payment Callback** (`POST /api/v1/enrollments/payments/{reference}/verify`)

### 3.0 Step 0 — Fetch Dynamic Enrollment Configuration (`GET /api/v1/enrollments/config`) — *Public*
Returns dynamic program fees (`nursery`, `primary`, `secondary`) and all active campuses for the enrollment form picker. Supports optional `?branch_id={uuid}` or `?branch={code}` query parameter to fetch branch-specific fees.

**Response (`200 OK`):**
```json
{
  "success": true,
  "message": "Enrollment configuration retrieved successfully.",
  "data": {
    "programFees": {
      "nursery": {
        "name": "Early Years & Nursery",
        "age": "1.5 – 5 Years",
        "fee": "₦20,000",
        "amount": 20000
      },
      "primary": {
        "name": "Primary Education",
        "age": "5 – 11 Years",
        "fee": "₦25,000",
        "amount": 25000
      },
      "secondary": {
        "name": "Secondary College",
        "age": "11 – 17 Years",
        "fee": "₦30,000",
        "amount": 30000
      }
    },
    "branches": {
      "gra": {
        "id": "019a68b2-8f1c-7012-9a3b-000000000001",
        "code": "gra",
        "name": "GRA Main Campus",
        "address": "12 Reservation Road, GRA, Benin City",
        "phone": "08001000001",
        "email": "gra@school.test",
        "is_main": true,
        "is_active": true
      },
      "aduwawa": {
        "id": "019a68b2-8f1c-7012-9a3b-000000000002",
        "code": "aduwawa",
        "name": "Aduwawa Campus",
        "address": "45 Auchi Road, Aduwawa, Benin City",
        "phone": "08001000002",
        "email": "aduwawa@school.test",
        "is_main": false,
        "is_active": true
      }
    }
  }
}
```

- **Fetch Program Definitions Only (`GET /api/v1/enrollments/programs`) — *Public***:
  Returns the standalone `programFees` dictionary (`nursery`, `primary`, `secondary` with `name`, `age`, `fee`, `amount`). Supports optional `?branch_id={uuid}` or `?branch={code}`.

### 3.1 Configure Program Definitions & Dynamic Fees (`PUT /api/v1/enrollments/config`) — *Protected (Super Admin & School Admin)*
Allows Super Administrators and School Administrators to dynamically customize the `programDefs` (program names, age brackets, admission fees).

**Request Body:**
```json
{
  "branch_id": "019a68b2-8f1c-7012-9a3b-000000000001",
  "programDefs": {
    "nursery": {
      "name": "Early Years & Nursery",
      "age": "1.5 – 5 Years",
      "amount": 22000
    },
    "primary": {
      "name": "Primary Education",
      "age": "5 – 11 Years",
      "amount": 28000
    },
    "secondary": {
      "name": "Secondary College",
      "age": "11 – 17 Years",
      "amount": 35000
    }
  }
}
```

---

### 3.2 Step 1 — Submit Online Enrollment (`POST /api/v1/enrollments`) — *Public*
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
  "relationship": "Father",
  "parent_address": "24 Airport Road, GRA"
}
```
> **`program` enum values**: `nursery`, `primary`, `secondary`

**Response (`201 Created`):**
Returns the created enrollment with `application_number` (e.g. `ENR-2026-0001`), `payment_token`, `enrollment_fee_amount`, `payment_status: "unpaid"`, and `expires_at` (48-hour seat hold).

### 3.2 Step 2 — Lookup Enrollment Status & Active Payment Providers (`GET /api/v1/enrollments/status/{identifier}`) — *Public*
`{identifier}` can be the `id` (UUID), `application_number` (`ENR-2026-0001`), or `payment_token`.

**Response (`200 OK`):**
```json
{
  "success": true,
  "data": {
    "enrollment": {
      "id": "019a68b2-...",
      "application_number": "ENR-2026-0001",
      "payment_token": "tok_...",
      "status": "pending",
      "payment_status": "unpaid",
      "enrollment_fee_amount": 25000,
      "expires_at": "2026-11-11T14:00:00.000000Z"
    },
    "payment_summary": {
      "amount_due": 25000,
      "currency": "NGN",
      "payment_status": "unpaid",
      "is_expired": false,
      "default_provider": "paystack",
      "enabled_providers": [
        {
          "provider": "paystack",
          "is_default": true,
          "public_key": "pk_test_..."
        },
        {
          "provider": "flutterwave",
          "is_default": false,
          "public_key": "FLWPUBK_TEST-..."
        },
        {
          "provider": "korapay",
          "is_default": false,
          "public_key": "pk_test_..."
        }
      ]
    }
  }
}
```

### 3.3 Step 3 — Initiate Enrollment Payment (`POST /api/v1/enrollments/{identifier}/pay`) — *Public*
**Request Body:**
```json
{
  "provider": "paystack",
  "callback_url": "https://your-frontend.com/enroll/payment-callback"
}
```
*(If `provider` is omitted, the branch's default active provider is used automatically.)*

**Response (`201 Created`):**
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

### 3.4 Step 4 — Verify Enrollment Payment (`POST /api/v1/enrollments/payments/{reference}/verify`) — *Public*
Verifies the transaction with Paystack / Flutterwave / Korapay and transitions `enrollment.payment_status` to `"paid"`.

---

## 4. Public Branches / Campuses (`/api/v1/branches`) — *Public*

> **Notice**: Campus creation, editing, and deletion are managed strictly by the Super Administrator via the Web Admin Dashboard (`/admin/branches`). Frontend clients and the public web portal consume these public endpoints for admissions campus selection, dropdowns, and campus directories.

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/v1/branches` | Paginated listing of active branches (`?is_active=1&search=gra&all=true`) |
| `GET` | `/api/v1/branches/all` | Fetch all active branches without pagination (for select dropdowns and campus pickers) |
| `GET` | `/api/v1/branches/{id}` | Get single campus details |

**Example Response (`GET /api/v1/branches/all`):**
```json
{
  "success": true,
  "message": "All branches retrieved successfully.",
  "data": [
    {
      "id": "019a68b2-8f1c-7012-9a3b-000000000001",
      "code": "gra",
      "name": "Ikeja GRA Main Campus",
      "address": "12 Isaac John Street, GRA Ikeja, Lagos",
      "phone": "08001000001",
      "email": "gra@school.test",
      "features": {
        "online_enrollment": true,
        "online_exams": true,
        "certificates": true
      },
      "is_main": true,
      "is_active": true,
      "created_at": "2026-11-08T16:42:21.000000Z",
      "updated_at": "2026-11-08T16:42:21.000000Z"
    }
  ]
}
```

---

## 5. Admission Programs & Dynamic Fees (`/api/v1/programs`)

A dedicated module for managing school admission levels (e.g. Nursery, Primary, Secondary, Creche, A-Levels), age brackets, and application fees.
- **Super Admin Web Dashboard**: Full CRUD interface at `/admin/programs` with live KPI stats, creation/edit modals, and active toggles.
- **Public Frontend Portal**: Serves dynamic program choices to the online `/enroll` form via `GET /api/v1/programs` and `GET /api/v1/enrollments/config`.

| Method | Endpoint | Access | Description |
|---|---|---|---|
| `GET` | `/api/v1/programs` | *Public* | List active admission programs (`?branch_id=...&search=nursery`) |
| `GET` | `/api/v1/programs/{id}` | *Public* | View single admission program details |
| `POST` | `/api/v1/programs` | *Protected (Admin)* | Create a new admission program |
| `PUT` | `/api/v1/programs/{id}` | *Protected (Admin)* | Update program details, fee amount, or age range |
| `DELETE` | `/api/v1/programs/{id}` | *Protected (Admin)* | Soft-delete an admission program |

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

## 6. Admin Enrollment Review (`/api/v1/enrollments`)

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/v1/enrollments` | List applications (`?status=pending&payment_status=paid&program=primary&search=okafor`) |
| `GET` | `/api/v1/enrollments/{id}` | View single application + transactions |
| `POST` | `/api/v1/enrollments/{id}/review` | Accept (auto-creates Student + Guardian) or Reject |
| `DELETE` | `/api/v1/enrollments/{id}` | Soft-delete enrollment application |

**Review Request Body (`POST /api/v1/enrollments/{id}/review`):**
```json
{
  "action": "accept",
  "admission_number": "GRA/2026/0042"
}
```
*(Or to reject: `{"action": "reject", "rejection_reason": "Incomplete birth certificate"}`)*

---

## 7. Students, Guardians & Staff

### 6.1 Students (`/api/v1/students`)
| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/v1/students` | List students (`?program=primary&status=active&search=Tolu`) |
| `POST` | `/api/v1/students` | Admit/create a student |
| `GET` | `/api/v1/students/{id}` | Get student with guardians & class history |
| `PUT` | `/api/v1/students/{id}` | Update student record |
| `DELETE` | `/api/v1/students/{id}` | Soft-delete student |
| `POST` | `/api/v1/students/{id}/classes` | Assign student to a class & section for a session |
| `POST` | `/api/v1/students/{id}/promote` | Promote student to a new session/class/section |

**Create/Update Student Payload (`POST /api/v1/students`):**
```json
{
  "branch_id": "019a68b2-...",
  "admission_number": "GRA/2026/0050",
  "program": "primary",
  "surname": "Adeyemi",
  "first_name": "Tolu",
  "middle_name": "Oluwaseun",
  "gender": "female",
  "profile_picture": "student-passports/tolu.jpg",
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
*(Note: `StudentResource` returns both `profile_picture` and the full `profile_picture_url`.)*

**Assign Class Payload (`POST /api/v1/students/{id}/classes`):**
```json
{
  "academic_session_id": "019a68b2-...",
  "class_model_id": "019a68b2-...",
  "section_id": "019a68b2-...",
  "roll_number": "12"
}
```

### 6.2 Guardians (`/api/v1/guardians`)
Standard `apiResource` (`GET`, `POST`, `GET /{id}`, `PUT /{id}`, `DELETE /{id}`).

### 6.3 Staff (`/api/v1/staff`)
| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/v1/staff` | List staff (`?department=Sciences&is_active=1&search=John`) |
| `POST` | `/api/v1/staff` | Create staff member |
| `GET` | `/api/v1/staff/{id}` | View staff profile |
| `PUT` | `/api/v1/staff/{id}` | Update staff profile |
| `DELETE` | `/api/v1/staff/{id}` | Soft-delete staff member |

**Create/Update Staff Payload (`POST /api/v1/staff`):**
```json
{
  "branch_id": "019a68b2-...",
  "employee_number": "GRA/STF/2026/0005",
  "surname": "Nwosu",
  "first_name": "Chinedu",
  "middle_name": "Paul",
  "email": "chinedu.nwosu@tbaworld.com",
  "phone": "08023334444",
  "gender": "male",
  "profile_picture": "staff-passports/chinedu.jpg",
  "dob": "1990-03-10",
  "designation": "Senior Mathematics Teacher",
  "department": "Sciences",
  "qualification": "B.Sc. Ed Mathematics",
  "joined_at": "2026-01-15",
  "address": "12 Victoria Island Way, Lagos",
  "is_active": true
}
```
*(Note: `StaffResource` returns `profile_picture`, `profile_picture_url`, and `address`.)*

---

## 7. Core Academic Structure

| Resource | Base Endpoint | Supported Methods | Key Payload Fields |
|---|---|---|---|
| **Academic Sessions** | `/api/v1/academic-sessions` | `GET, POST, GET/{id}, PUT/{id}, DELETE/{id}` | `branch_id`, `name` (`"2026/2027"`), `start_date`, `end_date`, `is_current` |
| **School Classes** | `/api/v1/school-classes` | `GET, POST, GET/{id}, PUT/{id}, DELETE/{id}` | `branch_id`, `name` (`"Primary 1"`), `program` (`nursery`/`primary`/`secondary`), `numeric_level` |
| **Sections** | `/api/v1/sections` | `GET, POST, GET/{id}, PUT/{id}, DELETE/{id}` | `branch_id`, `class_model_id`, `class_teacher_id`, `name` (`"Gold"`), `capacity` |
| **Subjects** | `/api/v1/subjects` | `GET, POST, GET/{id}, PUT/{id}, DELETE/{id}` | `branch_id`, `name`, `code` (`"MTH101"`), `type` (`theory`/`practical`/`both`), `is_elective` |
| **Classrooms** | `/api/v1/classrooms` | `GET, POST, GET/{id}, PUT/{id}, DELETE/{id}` | `branch_id`, `name` (`"Block A - Room 101"`), `capacity` |
| **Class Routines** | `/api/v1/class-routines` | `GET, POST, GET/{id}, PUT/{id}, DELETE/{id}` | `academic_session_id`, `class_model_id`, `section_id`, `subject_id`, `staff_id`, `classroom_id`, `day_of_week` (`monday`–`sunday`), `start_time` (`"08:00"`), `end_time` (`"09:00"`) |
| **Teacher Subjects** | `/api/v1/teacher-subjects` | `GET, POST, DELETE/{id}` | `academic_session_id`, `staff_id`, `class_model_id`, `section_id`, `subject_id` |

---

## 8. Teaching & Learning Module

| Resource | Endpoint | Methods | Key Fields / Notes |
|---|---|---|---|
| **Lessons** | `/api/v1/lessons` | `GET, POST, GET/{id}, PUT/{id}, DELETE/{id}` | `class_model_id`, `subject_id`, `title`, `description` |
| **Topics** | `/api/v1/topics` | `GET, POST, GET/{id}, PUT/{id}, DELETE/{id}` | `lesson_id`, `title`, `is_completed` |
| **Lesson Plans** | `/api/v1/lesson-plans` | `GET, POST, GET/{id}, PUT/{id}, DELETE/{id}` | `academic_session_id`, `staff_id`, `class_model_id`, `subject_id`, `lesson_id`, `topic_id`, `lesson_date`, `objectives`, `content`, `status` |
| **Homeworks** | `/api/v1/homeworks` | `GET, POST, GET/{id}, DELETE/{id}` | `academic_session_id`, `class_model_id`, `section_id`, `subject_id`, `title`, `description`, `submission_date`, `max_marks` |
| **Submit Homework** | `POST /api/v1/homeworks/{homework}/submissions` | `POST` | `student_id`, `content`, `attachment` (file) |
| **Evaluate Submission**| `POST /api/v1/homeworks/{homework}/submissions/{submission}/evaluate` | `POST` | `marks_obtained`, `teacher_remarks` |
| **Assignments** | `/api/v1/assignments` | `GET, POST, GET/{id}, DELETE/{id}` | `academic_session_id`, `class_model_id`, `subject_id`, `title`, `due_date`, `max_marks` |
| **Syllabi** | `/api/v1/syllabi` | `GET, POST, GET/{id}, DELETE/{id}` | `academic_session_id`, `class_model_id`, `subject_id`, `title`, `file` |
| **Study Materials** | `/api/v1/study-materials` | `GET, POST, GET/{id}, DELETE/{id}` | Multipart upload (`file`). `GET /{id}` returns a temporary signed download URL (`/api/v1/study-materials/{id}/download`). |

---

## 9. Attendance Module

### 9.1 Student Attendance (`/api/v1/student-attendances`)
Supports both **Daily Roll Call** (`subject_id = null`) and **Subject-wise Attendance** (`subject_id = <uuid>`).

**Bulk Mark Student Attendance (`POST /api/v1/student-attendances`):**
```json
{
  "branch_id": "019a68b2-...",
  "academic_session_id": "019a68b2-...",
  "class_model_id": "019a68b2-...",
  "section_id": "019a68b2-...",
  "subject_id": null,
  "attendance_date": "2026-11-09",
  "records": [
    {
      "student_id": "019a68b2-...",
      "status": "present",
      "remarks": "On time"
    },
    {
      "student_id": "019a68b2-...",
      "status": "late",
      "remarks": "Arrived 15 mins late"
    }
  ]
}
```
> **`status` enum**: `present`, `absent`, `late`, `half_day`

### 9.2 Staff Attendance (`/api/v1/staff-attendances`)
Bulk mark staff attendance with `attendance_date` and `records: [{ "staff_id": "...", "status": "present", "check_in": "07:45", "check_out": "16:00" }]`.

---

## 10. Examinations, Marks & Online CBT Exams

| Endpoint | Method | Description |
|---|---|---|
| `/api/v1/grade-scales` | `GET, POST, DELETE/{id}` | `grade` (`"A"`), `min_score` (`70`), `max_score` (`100`), `grade_point` (`5.0`), `remark` (`"Excellent"`) |
| `/api/v1/exam-types` | `GET, POST, DELETE/{id}` | `name` (`"First Term"`), `default_weight` (`100`), `calculation_rules` (`{"mode": "weighted", "weights": {"ca1": 20, "ca2": 20, "exam": 60}}`) |
| `/api/v1/exams` | `GET, POST, GET/{id}, PUT/{id}, DELETE/{id}` | `academic_session_id`, `exam_type_id`, `name`, `start_date`, `end_date`, `is_published` |
| `/api/v1/exam-schedules` | `GET, POST, DELETE/{id}` | `exam_id`, `class_model_id`, `subject_id`, `classroom_id`, `exam_date`, `start_time`, `end_time`, `max_marks`, `pass_marks` |
| `/api/v1/marks` | `GET, POST, PUT/{id}` | Record/compute student scores (`assessment_scores: {"ca1": 18, "ca2": 17, "exam": 52}`) — auto-computes `total_score`, `grade`, `grade_point`, and `remark` |
| `/api/v1/questions` | `GET, POST, GET/{id}, DELETE/{id}` | Question bank (`class_model_id`, `subject_id`, `question_type`: `mcq`/`true_false`/`short_answer`, `question_text`, `options`, `correct_answer`, `marks`) |
| `/api/v1/online-exams` | `GET, POST, GET/{id}, DELETE/{id}` | Create CBT exam & attach `question_ids` |
| `/api/v1/online-exams/{id}/attempts` | `POST` | Submit student CBT answers (`student_id`, `answers: {"<question_id>": "A"}`) — auto-grades objective questions |

---

## 11. Fees, Invoices & Online Payment Gateways (Paystack, Flutterwave, Korapay)

### 11.1 Fee Setup & Invoicing
| Endpoint | Methods | Description |
|---|---|---|
| `/api/v1/fee-groups` | `apiResource` | e.g., Tuition, Boarding, Uniforms |
| `/api/v1/fee-types` | `apiResource` | Linked to `fee_group_id` |
| `/api/v1/fee-masters` | `apiResource` | Assign fee amount & due date to a class/program |
| `/api/v1/fee-discounts` | `apiResource` | Fixed or percentage scholarships/sibling discounts |
| `/api/v1/payment-methods` | `apiResource` | Cash, POS, Bank Transfer, Online |
| `/api/v1/bank-accounts` | `apiResource` | School settlement bank accounts |
| `/api/v1/invoices` | `GET, POST, GET/{id}, DELETE/{id}` | Generate student invoice with line items & discounts |
| `/api/v1/payments` | `GET, POST, GET/{id}` | Record manual payment against an invoice & issue receipt |

**Generate Student Invoice (`POST /api/v1/invoices`):**
```json
{
  "branch_id": "019a68b2-...",
  "academic_session_id": "019a68b2-...",
  "student_id": "019a68b2-...",
  "title": "First Term 2026/2027 Tuition Invoice",
  "due_date": "2026-11-30",
  "items": [
    { "description": "Tuition Fee", "amount": 150000 },
    { "description": "STEM Lab Levy", "amount": 25000 }
  ],
  "discount_amount": 10000,
  "fine_amount": 0
}
```

### 11.2 Student Invoice Online Checkout & Webhooks

> [!NOTE]
> **Gateway Credentials Setup**:
> Online Payment Gateways (Paystack, Flutterwave, Korapay API credentials, secrets, and webhooks) are managed **strictly within the Super Admin Web Dashboard** (`/admin/payment-gateways`). The frontend application does not manage gateway configurations; it only initiates consumer checkouts.

- **Active Providers for Checkout (`GET /api/v1/payment-gateways/active`) — *Protected***:
  Returns active gateways enabled for the school (e.g. `paystack`, `flutterwave`, `korapay`) and the active default provider for the payment checkout dropdown.

- **Initialize Invoice Payment (`POST /api/v1/online-payments/initialize`) — *Protected***:
  ```json
  {
    "invoice_id": "019a68b2-...",
    "provider": "paystack",
    "amount": 165000,
    "callback_url": "https://your-frontend.com/portal/fees/callback"
  }
  ```
  *(Returns `checkout_url` and `reference`.)*
- **Verify Invoice Payment (`POST /api/v1/online-payments/{reference}/verify`) — *Protected***:
  Verifies the payment with the provider, creates a `Payment` receipt, and updates the `Invoice` balance & status (`paid` / `partially_paid`).
- **Provider Webhooks (`POST /api/v1/webhooks/payments/{provider}`) — *Public***:
  Supports `{provider}` = `paystack`, `flutterwave`, or `korapay` with HMAC/hash signature verification.

---

## 12. Certificates, ID Cards, Reports & Academic Calendar

| Endpoint | Method | Description |
|---|---|---|
| `/api/v1/certificate-templates` | `apiResource` | HTML templates with placeholders (`{{student_name}}`, `{{admission_number}}`, etc.) |
| `/api/v1/issued-certificates` | `GET, POST, GET/{id}, DELETE/{id}` | Generate certificate for a student (`student_id`, `type`, `issue_date`) |
| `/api/v1/student-id-cards` | `GET, POST, GET/{id}, DELETE/{id}` | Generate student ID card (`student_id`, `issue_date`, `expiry_date`) |
| `/api/v1/reports/students` | `GET` | Student demographics & program distribution report |
| `/api/v1/reports/attendance` | `GET` | Attendance summary (`?start_date=2026-11-01&end_date=2026-11-30`) |
| `/api/v1/reports/exams` | `GET` | Exam performance & grade distribution report |
| `/api/v1/reports/fees` | `GET` | Invoiced vs. collected vs. outstanding fee summary |
| `/api/v1/settings` | `GET, PUT` | Branch-scoped operational settings (`school_name`, `currency`, `enrollment_fee`) |
| `/api/v1/holidays` | `apiResource` | Academic calendar holidays (`title`, `start_date`, `end_date`) |

