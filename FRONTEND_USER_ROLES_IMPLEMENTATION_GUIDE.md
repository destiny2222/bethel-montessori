# Frontend Implementation & Role Policy Guide (School Admin, Teacher, Parent, Student)

This guide specifies **every frontend user role** in the School Management System, their **backend authorization policies**, and **step-by-step frontend implementation patterns** for building the Next.js / React frontend application.

> [!IMPORTANT]
> **Super Admin & Dashboard-Only Boundaries (Not on Frontend)**:
> - **Payment Gateways Configuration** (API keys, secrets, webhooks for Paystack, Flutterwave, Korapay) is managed **strictly on the Super Admin Web Dashboard** (`/admin/payment-gateways`). The frontend only initiates checkouts for students and parents.
> - **Campus Switching (`/auth/switch-branch`) & Campuses CRUD (`/api/v1/branches`)** are Super Admin only. Frontend users are automatically and permanently scoped to their assigned campus (`user.branch_id`).
> - **Core Financial Ledger & Fee Configuration** are managed in the Super Admin Web Dashboard (`/admin/fees`). Parents and students only view invoices and make online payments.
> - **Security Audit Logs** (`/admin/audit-logs`) are restricted to Super Admin.

---

## 1. Role Architecture & Frontend Bootstrapping

When a user logs in via `POST /api/v1/auth/login`, the backend returns their Sanctum token, accessible branch context, assigned roles, and granular permissions:

```json
{
  "token": "1|sanctum_token...",
  "user": {
    "id": "019a68b2-...",
    "name": "Mrs. Adeola Johnson",
    "email": "teacher@school.test",
    "branch_id": "019a68b2-branch-uuid",
    "roles": ["teacher"],
    "permissions": ["teaching.manage", "attendance.mark", "marks.enter"],
    "current_branch": {
      "id": "019a68b2-branch-uuid",
      "code": "gra",
      "name": "Ikeja GRA Main Campus"
    }
  }
}
```

### Frontend Authentication & Route Guarding (Next.js)
1. **Store Token & User Profile**: Store token in `httpOnly` cookie or secure auth store (e.g. Zustand / Redux / NextAuth).
2. **Determine Active Portal Layout**:
   - `school_admin` $\rightarrow$ Redirect to `/school-admin/dashboard`
   - `teacher` $\rightarrow$ Redirect to `/teacher/dashboard`
   - `parent` $\rightarrow$ Redirect to `/parent/dashboard`
   - `student` $\rightarrow$ Redirect to `/student/dashboard`
3. **HTTP Client Interceptor**: Attach `Authorization: Bearer <token>` to all Axios / Fetch requests. The backend automatically scopes all database queries to `user.branch_id`.

---

## 2. Role: School Administrator (`school_admin`)

### 2.1 Backend Policy & Access Boundary
- **Policy Scope**: Scoped strictly to their assigned campus (`branch_id`).
- **Enforced Policies**: [`StudentPolicy`](file:///Users/mac/Documents/Dexnovate/school-management/app/Policies/StudentPolicy.php), [`StaffPolicy`](file:///Users/mac/Documents/Dexnovate/school-management/app/Policies/StaffPolicy.php), [`AcademicSessionPolicy`](file:///Users/mac/Documents/Dexnovate/school-management/app/Policies/AcademicSessionPolicy.php), [`EnrollmentApplicationPolicy`](file:///Users/mac/Documents/Dexnovate/school-management/app/Policies/EnrollmentApplicationPolicy.php).
- **Core Rule**: A `school_admin` manages campus-level academic operations (enrollment reviews, student directory, teachers, exams, classes) belonging to their campus. They cannot delete or alter other branches, nor configure system payment credentials.

---

### 2.2 School Admin Modules & Frontend Implementation Steps

#### Feature A: Online Enrollment Applications Review (`/school-admin/enrollments`)
*Review prospective students, verify online payment receipts, and admit students.*

1. **Step 1: Fetch Applications**
   - **Endpoint**: `GET /api/v1/enrollments?status=pending&page=1`
   - **UI**: Data table with filters for `status` (`pending`, `accepted`, `rejected`), `payment_status` (`paid`, `unpaid`), and `program` (`nursery`, `primary`, `secondary`).
2. **Step 2: Inspect Application Details**
   - **Endpoint**: `GET /api/v1/enrollments/{id}`
   - **UI**: Detail drawer/modal displaying student biodata, medical info, parent contact, and payment transaction logs.
3. **Step 3: Accept & Admit Student**
   - **Endpoint**: `POST /api/v1/enrollments/{id}/review`
   - **Payload**:
     ```json
     {
       "action": "accept",
       "admission_number": "GRA/2026/0101" // Optional: leave blank for auto-generation
     }
     ```
   - **Backend Behavior**: Automatically creates the [`Student`](file:///Users/mac/Documents/Dexnovate/school-management/app/Models/Student.php) record, links or creates the [`Guardian`](file:///Users/mac/Documents/Dexnovate/school-management/app/Models/Guardian.php), marks enrollment as `accepted`, and generates admission credentials.
4. **Step 4: Reject Application**
   - **Endpoint**: `POST /api/v1/enrollments/{id}/review`
   - **Payload**:
     ```json
     {
       "action": "reject",
       "rejection_reason": "Age requirement for Primary 1 not met."
     }
     ```

#### Feature B: Student Admission & Academic Promotions (`/school-admin/students`)
1. **Admit Student Directly**:
   - **Endpoint**: `POST /api/v1/students`
   - **Content-Type**: `multipart/form-data`
   - **Form Fields**: `branch_id`, `program`, `surname`, `first_name`, `gender`, `dob`, `address`, `profile_picture` (file upload).
2. **Assign Student to Class & Section**:
   - **Endpoint**: `POST /api/v1/students/{id}/classes`
   - **Payload**:
     ```json
     {
       "academic_session_id": "<uuid>",
       "class_model_id": "<uuid>",
       "section_id": "<uuid>",
       "roll_number": "14"
     }
     ```
3. **End-of-Term Promotion**:
   - **Endpoint**: `POST /api/v1/students/{id}/promote`
   - **Payload**:
     ```json
     {
       "target_academic_session_id": "<uuid>",
       "target_class_model_id": "<uuid>",
       "target_section_id": "<uuid>",
       "roll_number": "15"
     }
     ```

#### Feature C: Academic Structure Configuration (`/school-admin/academics`)
1. **Academic Sessions**: `POST /api/v1/academic-sessions` (`name`, `start_date`, `end_date`, `is_current: true`).
2. **Classes & Arms**: `POST /api/v1/school-classes` (`name: "Primary 4"`, `program: "primary"`), followed by `POST /api/v1/sections` (`class_model_id`, `name: "Gold"`, `capacity: 35`).
3. **Subjects**: `POST /api/v1/subjects` (`name: "Basic Science"`, `code: "SCI101"`, `type: "theory"`).
4. **Master Timetable / Routine**: `POST /api/v1/class-routines` (`academic_session_id`, `class_model_id`, `section_id`, `subject_id`, `staff_id`, `classroom_id`, `day_of_week: "monday"`, `start_time: "08:30"`, `end_time: "09:15"`).

#### Feature D: Staff Management (`/school-admin/staff`)
1. **Create Staff & Issue Portal Login**:
   - **Endpoint**: `POST /api/v1/staff`
   - **Payload**: `branch_id`, `first_name`, `surname`, `email`, `phone`, `gender`, `address`, `designation`, `department`, `profile_picture` (file), `role: "teacher"`.

#### Feature E: Certificates & Student ID Cards (`/school-admin/certificates`)
1. **Generate Student ID Card**:
   - **Endpoint**: `POST /api/v1/student-id-cards`
   - **Payload**: `{"student_id": "<uuid>", "issue_date": "2026-11-09", "expiry_date": "2027-11-09"}`
   - **Frontend UI**: Renders the digital ID card preview with student photo, barcode, admission number, and print trigger.
2. **Issue Academic Certificate / Testimonial**:
   - **Endpoint**: `POST /api/v1/issued-certificates`
   - **Payload**: `{"student_id": "<uuid>", "type": "Testimonial", "issue_date": "2026-11-09"}`

---

## 3. Role: Teacher (`teacher`)

### 3.1 Backend Policy & Access Boundary
- **Policy Scope**: Limited to classes, sections, and subjects assigned to the teacher (`teacher_subjects` or `sections.class_teacher_id`).
- **Enforced Policies**:
  - [`StudentAttendancePolicy`](file:///Users/mac/Documents/Dexnovate/school-management/app/Policies/StudentAttendancePolicy.php): Teachers can mark and update attendance for their assigned classes only.
  - [`HomeworkPolicy`](file:///Users/mac/Documents/Dexnovate/school-management/app/Policies/HomeworkPolicy.php): Teachers can create homework and grade submissions for their subjects.
  - [`MarkPolicy`](file:///Users/mac/Documents/Dexnovate/school-management/app/Policies/MarkPolicy.php): Teachers can enter and modify exam marks only for subjects they teach.
- **Core Rule**: Teachers can take daily attendance, issue homework, upload curriculum materials, and enter examination marks for students in their assigned classes.

---

### 3.2 Teacher Modules & Frontend Implementation Steps

#### Feature A: Teacher Schedule & Assigned Classes (`/teacher/schedule`)
1. **Fetch Assigned Classes & Subjects**:
   - **Endpoint**: `GET /api/v1/teacher-subjects`
   - **UI**: Schedule view listing active classes (e.g. *JSS 1 Gold - Mathematics*, *Primary 4 Blue - Science*).
2. **Weekly Timetable Grid**:
   - **Endpoint**: `GET /api/v1/class-routines?staff_id={current_teacher_id}`
   - **UI**: Interactive calendar grid from Monday to Friday highlighting lecture periods and assigned classrooms.

#### Feature B: Lesson Plans & Topics Tracker (`/teacher/lessons`)
1. **Step 1: Create Lesson Outline**:
   - **Endpoint**: `POST /api/v1/lessons`
   - **Payload**: `{"academic_session_id": "<uuid>", "class_model_id": "<uuid>", "subject_id": "<uuid>", "name": "Algebraic Fractions"}`
2. **Step 2: Add Sub-topics**:
   - **Endpoint**: `POST /api/v1/topics`
   - **Payload**: `{"lesson_id": "<uuid>", "name": "Simplifying Quadratic Equations"}`
3. **Step 3: Submit Weekly Lesson Plan**:
   - **Endpoint**: `POST /api/v1/lesson-plans`
   - **Payload**:
     ```json
     {
       "lesson_id": "<uuid>",
       "topic_id": "<uuid>",
       "plan_date": "2026-11-12",
       "objective": "Students understand denominator factorization",
       "teaching_method": "Interactive Whiteboard + Group Activity"
     }
     ```

#### Feature C: Homework & Assignment Evaluation (`/teacher/homework`)
1. **Step 1: Create & Distribute Homework**:
   - **Endpoint**: `POST /api/v1/homeworks`
   - **Content-Type**: `multipart/form-data`
   - **Payload**:
     ```json
     {
       "class_model_id": "<uuid>",
       "section_id": "<uuid>",
       "subject_id": "<uuid>",
       "title": "Thermodynamics Exercise 3",
       "description": "Complete questions 1 through 10 on page 42.",
       "homework_date": "2026-11-09",
       "submission_date": "2026-11-16",
       "attachment": "(binary PDF file)"
     }
     ```
2. **Step 2: Review Submissions**:
   - **Endpoint**: `GET /api/v1/homeworks/{id}/submissions`
   - **UI**: Submissions grid showing student name, submission date, attached PDF, and grading status (`submitted`, `graded`, `late`).
3. **Step 3: Grade Student Submission**:
   - **Endpoint**: `PUT /api/v1/homework-submissions/{submission_id}/evaluate`
   - **Payload**:
     ```json
     {
       "marks": 9.5,
       "remarks": "Excellent derivation on question 4."
     }
     ```

#### Feature D: Daily & Subject Attendance Roll Call (`/teacher/attendance`)
1. **Step 1: Load Class Roster**:
   - **Endpoint**: `GET /api/v1/students?class_model_id={class_id}&section_id={section_id}`
   - **UI**: Attendance roster with one-click toggles: `Present (P)`, `Absent (A)`, `Late (L)`, `Excused (E)`.
2. **Step 2: Bulk Submit Attendance**:
   - **Endpoint**: `POST /api/v1/student-attendances`
   - **Payload**:
     ```json
     {
       "academic_session_id": "<uuid>",
       "class_model_id": "<uuid>",
       "section_id": "<uuid>",
       "attendance_date": "2026-11-09",
       "records": [
         { "student_id": "uuid-1", "status": "present", "remark": null },
         { "student_id": "uuid-2", "status": "late", "remark": "Arrived 8:35am" },
         { "student_id": "uuid-3", "status": "absent", "remark": "Medical leave reported" }
       ]
     }
     ```

#### Feature E: Exam Question Bank & CBT Setup (`/teacher/exams`)
1. **Step 1: Add Questions to Question Bank**:
   - **Endpoint**: `POST /api/v1/questions`
   - **Payload**:
     ```json
     {
       "subject_id": "<uuid>",
       "question_type": "multiple_choice",
       "question_text": "What is the capital of Nigeria?",
       "default_mark": 2.0,
       "options": [
         { "text": "Lagos", "is_correct": false },
         { "text": "Abuja", "is_correct": true },
         { "text": "Kano", "is_correct": false }
       ]
     }
     ```
2. **Step 2: Attach Questions to Online CBT Exam**:
   - **Endpoint**: `POST /api/v1/online-exams/{id}/questions`
   - **Payload**: `{"question_ids": ["<uuid-1>", "<uuid-2>", "<uuid-3>"]}`

#### Feature F: Enter Examination Scores (`/teacher/marks`)
1. **Step 1: Fetch Grade Input Grid**:
   - **Endpoint**: `GET /api/v1/marks?exam_id={id}&class_model_id={id}&section_id={id}&subject_id={id}`
   - **UI**: Spreadsheet-like input grid with real-time total computation.
2. **Step 2: Save Assessment Marks**:
   - **Endpoint**: `POST /api/v1/marks`
   - **Payload**:
     ```json
     {
       "exam_id": "<uuid>",
       "student_id": "<uuid>",
       "subject_id": "<uuid>",
       "ca1_score": 18,
       "ca2_score": 19,
       "exam_score": 54
     }
     ```
   - **Backend Behavior**: The backend automatically resolves the branch's active [`GradeScale`](file:///Users/mac/Documents/Dexnovate/school-management/app/Models/GradeScale.php), calculates `total_score = 91`, `grade = "A"`, `grade_point = 5.0`, and `remark = "Distinction"`.

---

## 4. Role: Parent / Guardian (`parent`)

### 4.1 Backend Policy & Access Boundary
- **Policy Scope**: Strictly scoped to their **own children / wards** via the `guardian_student` relationship.
- **Enforced Policies**:
  - [`StudentPolicy::view`](file:///Users/mac/Documents/Dexnovate/school-management/app/Policies/StudentPolicy.php#L36-L38): Only allows viewing student records where `$student->guardians()->where('user_id', $user->id)->exists()`.
  - [`InvoicePolicy::view`](file:///Users/mac/Documents/Dexnovate/school-management/app/Policies/InvoicePolicy.php#L30-L34): Only allows viewing invoices belonging to their ward.
  - [`PaymentTransactionPolicy::initiateForInvoice`](file:///Users/mac/Documents/Dexnovate/school-management/app/Policies/PaymentTransactionPolicy.php): Allows parents to initiate online checkout for their child's invoice.
- **Core Rule**: Parents can only access records, attendance, report cards, and fee invoices linked to their confirmed wards.

---

### 4.2 Parent Modules & Frontend Implementation Steps

#### Feature A: Parent Dashboard & Ward Switcher (`/parent/dashboard`)
1. **Fetch Linked Wards**:
   - **Endpoint**: `GET /api/v1/students` (The backend automatically filters to wards where `guardian.user_id = auth()->id()`).
   - **UI**: If parent has multiple children, render a dropdown/pill switcher (e.g. `[Tolu Adeyemi - Primary 4] | [Kehinde Adeyemi - Nursery 2]`). Selecting a child filters the dashboard context.

#### Feature B: Ward Attendance Tracker (`/parent/attendance`)
1. **Monthly Attendance Calendar**:
   - **Endpoint**: `GET /api/v1/student-attendances?student_id={ward_id}&month=11&year=2026`
   - **UI**: Visual calendar highlighting days Present (Green), Late (Yellow), and Absent (Red), with overall attendance rate percentage (e.g. `96.4%`).

#### Feature C: Homework & Study Materials (`/parent/academics`)
1. **Track Ward's Assignments**:
   - **Endpoint**: `GET /api/v1/homeworks?student_id={ward_id}`
   - **UI**: List of active and overdue homework items, completion indicators, and teacher marks/feedback.

#### Feature D: Term Report Cards & Marks (`/parent/results`)
1. **View Examination Results**:
   - **Endpoint**: `GET /api/v1/marks?student_id={ward_id}`
   - **UI**: Subject-by-subject score breakdown (`CA1`, `CA2`, `Exam`, `Total`, `Grade`, `Remark`).
2. **Download Official Term Report Sheet**:
   - **Endpoint**: `GET /api/v1/reports/exams?student_id={ward_id}&academic_session_id={id}`
   - **UI**: Formatted PDF printable report card featuring school crest, principal signature, class teacher remarks, and cumulative GPA.

#### Feature E: Outstanding Invoices & 1-Click Online Fee Payment (`/parent/fees`)
*Parents pay invoices online without needing to know or configure gateway API credentials.*

1. **Step 1: List Ward Invoices**:
   - **Endpoint**: `GET /api/v1/invoices?student_id={ward_id}`
   - **UI**: Billing history showing `Invoice Number`, `Total Due`, `Balance`, `Status` (`unpaid`, `partially_paid`, `paid`).
2. **Step 2: Initiate Instant Online Payment**:
   - **Endpoint**: `POST /api/v1/online-payments/initialize`
   - **Payload**:
     ```json
     {
       "invoice_id": "<ward_invoice_uuid>",
       "amount": 155000,
       "callback_url": "https://portal.school.test/parent/fees/callback"
     }
     ```
   - **Response**:
     ```json
     {
       "success": true,
       "data": {
         "authorization_url": "https://checkout.paystack.com/019a68b2-xxx",
         "reference": "SMS-INV-20261109-0012",
         "provider": "paystack"
       }
     }
     ```
   - **UI**: Automatically triggers Paystack / Flutterwave popup modal or redirects to the secure checkout page.
3. **Step 3: Payment Verification Callback**:
   - **Endpoint**: `POST /api/v1/online-payments/{reference}/verify`
   - **UI**: Displays instant payment confirmation receipt and updates invoice balance to `₦0.00 (PAID)`.

---

## 5. Role: Student (`student`)

### 5.1 Backend Policy & Access Boundary
- **Policy Scope**: Limited strictly to their **own student profile**.
- **Enforced Policies**:
  - [`StudentPolicy::view`](file:///Users/mac/Documents/Dexnovate/school-management/app/Policies/StudentPolicy.php#L40-L42): Students can only access their own record (`$user->student?->id === $student->id`).
  - [`HomeworkSubmissionPolicy`](file:///Users/mac/Documents/Dexnovate/school-management/app/Policies/HomeworkSubmissionPolicy.php): Students can only submit files to assignments belonging to their active class.
  - [`OnlineExamAttemptPolicy`](file:///Users/mac/Documents/Dexnovate/school-management/app/Policies/OnlineExamAttemptPolicy.php): Enforces exam window timing, duration limits, and prevents multiple attempts.

---

### 5.2 Student Modules & Frontend Implementation Steps

#### Feature A: Student Command Center (`/student/dashboard`)
1. **Load Student Profile & Current Class**:
   - **Endpoint**: `GET /api/v1/students/{my_student_id}`
   - **UI**: Student greeting, profile photo with passport URL, admission number, active class/arm (`JSS 1 Gold`), and today's period schedule.

#### Feature B: Class Timetable & Routines (`/student/timetable`)
1. **Fetch Class Daily Schedule**:
   - **Endpoint**: `GET /api/v1/class-routines?class_model_id={my_class_id}&section_id={my_section_id}`
   - **UI**: Daily schedule showing period start/end times, subject codes, teacher names, and classroom numbers.

#### Feature C: Homework Submission (`/student/homework`)
1. **Step 1: View Pending Assignments**:
   - **Endpoint**: `GET /api/v1/homeworks?class_model_id={my_class_id}&section_id={my_section_id}`
   - **UI**: Cards listing active homework, subject tag, due date countdown, and teacher instructions.
2. **Step 2: Upload Solution / Homework Submission**:
   - **Endpoint**: `POST /api/v1/homeworks/{id}/submissions`
   - **Content-Type**: `multipart/form-data`
   - **Payload**:
     - `attachment`: Uploaded PDF, Word doc, or scanned worksheet image.
     - `submission_note`: Optional comment (e.g. *"Completed sections A and B"*).

#### Feature D: Syllabi & Study Materials Library (`/student/library`)
1. **Download Course Materials**:
   - **Endpoint**: `GET /api/v1/syllabi?class_model_id={my_class_id}`
   - **UI**: Searchable subject library with one-click PDF downloads for term curriculum and teacher notes.

#### Feature E: Online CBT Examination (`/student/exams/cbt`)
1. **Step 1: Check Available Exams**:
   - **Endpoint**: `GET /api/v1/online-exams?class_model_id={my_class_id}&status=published`
   - **UI**: Exam entry cards with instructions, start window, and duration (e.g. *60 minutes*).
2. **Step 2: Start CBT Attempt**:
   - **Endpoint**: `POST /api/v1/online-exams/{id}/attempts`
   - **Backend Behavior**: Verifies student is in class, checks attempt limit, logs `started_at`, and returns the shuffled question set.
3. **Step 3: Submit Answers**:
   - **Endpoint**: `POST /api/v1/online-exam-attempts/{attempt_id}/answers`
   - **Payload**:
     ```json
     {
       "question_id": "<uuid>",
       "selected_option_id": "<uuid>"
     }
     ```
4. **Step 4: Finalize CBT Exam**:
   - **Endpoint**: `POST /api/v1/online-exam-attempts/{attempt_id}/submit`
   - **Backend Behavior**: Grades multiple choice items instantly, saves score, and marks attempt as `completed`.

#### Feature F: Report Card & Grade Sheet (`/student/report-card`)
1. **Inspect Term Performance**:
   - **Endpoint**: `GET /api/v1/marks?student_id={my_student_id}&academic_session_id={current_session_id}`
   - **UI**: Interactive grade sheet with score chips, grade points, and term average.

#### Feature G: Digital Student ID Card (`/student/id-card`)
1. **View & Print Digital ID Card**:
   - **Endpoint**: `GET /api/v1/student-id-cards?student_id={my_student_id}`
   - **UI**: Renders credit-card-sized ID card with passport photo, student barcode, matriculation number, and print button.

---

## 6. Role & Endpoint Matrix Quick Reference

| Feature Area | Endpoint | School Admin | Teacher | Parent | Student |
|---|---|:---:|:---:|:---:|:---:|
| **Authentication** | `POST /api/v1/auth/login` | ✅ | ✅ | ✅ | ✅ |
| **Online Enrollments** | `GET, POST /api/v1/enrollments` | Full Review | ❌ | ❌ | ❌ |
| **Students Directory** | `GET, POST, PUT /api/v1/students` | Full CRUD | View Roster | My Wards Only | My Profile Only |
| **Promote Students** | `POST /api/v1/students/{id}/promote` | ✅ | ❌ | ❌ | ❌ |
| **Staff Directory** | `GET, POST, PUT /api/v1/staff` | Full CRUD | View Sibling Staff | ❌ | ❌ |
| **Academic Setup** | `/academic-sessions`, `/school-classes` | Full CRUD | View Timetable | View Timetable | View Timetable |
| **Class Routine** | `GET, POST /api/v1/class-routines` | Full CRUD | View My Routine | View Ward Routine | View My Routine |
| **Lesson Plans** | `/lessons`, `/topics`, `/lesson-plans` | Review/Approve | Full CRUD | ❌ | ❌ |
| **Homework Creation** | `POST /api/v1/homeworks` | Manage | Create/Grade | ❌ | ❌ |
| **Homework Submit** | `POST /api/v1/homeworks/{id}/submissions` | ❌ | ❌ | ❌ | ✅ (My Class) |
| **Take Attendance** | `POST /api/v1/student-attendances` | View/Override | Mark Assigned | ❌ | ❌ |
| **View Attendance** | `GET /api/v1/student-attendances` | All Campus | My Classes | My Wards | My Record |
| **Question Bank** | `/api/v1/questions` | Manage | Create/Edit | ❌ | ❌ |
| **Take CBT Exam** | `POST /api/v1/online-exams/{id}/attempts` | ❌ | ❌ | ❌ | ✅ (Live Exams) |
| **Enter Scores** | `POST, PUT /api/v1/marks` | Approve | Enter/Edit | ❌ | ❌ |
| **View Scores** | `GET /api/v1/marks` | All Campus | My Classes | My Wards | My Report Card |
| **Pay Fees Online** | `POST /api/v1/online-payments/initialize` | ❌ | ❌ | ✅ (My Wards) | ❌ |
| **Digital ID Cards** | `/api/v1/student-id-cards` | Generate/Print | ❌ | View Wards | View/Print Mine |
| **Academic Reports**| `GET /api/v1/reports/exams` | ✅ | ✅ (My Classes) | ❌ | ❌ |
