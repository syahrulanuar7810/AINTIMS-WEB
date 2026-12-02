# System Architecture & Detailed Technical Specification: Training Management System (TMS)

**Document Code:** SPEC-TMS-2026-V1  
**Author:** Training & Development Executive  
**Target Platform:** IDE / Gemini Agent Workspace / Full-Stack Enterprise Stack  
**Status:** Approved for Implementation  

---

## Executive Summary & System Scope

The **Training Management System (TMS)** is designed to govern, track, and evaluate all employee learning initiatives across internal and external training streams. It ensures strict regulatory compliance (GMP, ISO, OSHA), provides automated workflows for practical job observations and quizzes, and enforces long-term evaluation via 60-day post-training effectiveness assessments (TEE).

### Key Business Requirements Covered
1. **Internal Training Operations:**
   - **OJT with Quiz Assessment:** Trainee completes online or written quiz; Trainer manually grades subjective short answers and signs off.
   - **OJT with Job Observation:** Supervisor conducts multi-point practical evaluation on the floor using a structured rubric.
   - **Compulsory Training (GMP & Business Compliance):** 100% mandatory compliance tracking with automated re-sits and pass threshold enforcement (80% minimum).
2. **External Training Operations:**
   - **External / Third-Party Seminars:** Automatic generation of Training Effectiveness Evaluations (TEE) triggered 60 days post-completion for supervisor review.
   - **General External Workshops:** Certificate uploading, attendance confirmation, and knowledge-sharing summary submission.

---

## 1. Top-Level Process Architecture & Workflows

### 1.1 Master Process Flowchart

```
                                  +---------------------------------+
                                  |    Training Need Identified     |
                                  |  (TNA / Annual Plan / Compliance|
                                  +----------------+----------------+
                                                   |
                                                   v
                                  +---------------------------------+
                                  |    Classify Training Category   |
                                  +--------+---------------+--------+
                                           |               |
                         +-----------------+               +-----------------+
                         |                                                   |
                         v                                                   v
            +------------------------+                          +--------------------------+
            |    INTERNAL TRAINING   |                          |    EXTERNAL TRAINING     |
            +---+----------------+---+                          +---+------------------+---+
                |                |                                  |                  |
                v                v                                  v                  v
     +--------------------+ +-------------------+        +--------------------+ +--------------------+
     | OJT (Quiz / Obs)   | | Compulsory (GMP)  |        | Third-Party / TEE  | | General External   |
     +--------------------+ +-------------------+        +--------------------+ +--------------------+
                |                |                                  |                  |
                +----------------+                                  +------------------+
                                 |                                           |
                                 +--------------------+----------------------+
                                                      |
                                                      v
                                  +----------------------------------+
                                  |  Post-Training Assessment & TEE  |
                                  +-------------------+--------------+
                                                      |
                                                      v
                                  +----------------------------------+
                                  |  Record Keeping & Compliance Log |
                                  +----------------------------------+
```

### 1.2 Workflow Execution Matrix

| Sub-Type | Trigger / Intake | Primary Evaluator | Evaluation Instrument | Success Criteria | Failure Action |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **OJT - Quiz** | Session Assignment | Designated Trainer | MCQ + Short Answer Quiz | Score $\ge 80\%$ | Max 2 Re-sits within 5 days |
| **OJT - Observation** | Floor Schedule | Direct Supervisor | Job Checklist Rubric | "Competent" rating across all tasks | Target coaching & re-observe in 7 days |
| **Compulsory (GMP)** | Onboarding / Annual | T&D / System Auto | MCQ Knowledge Assessment | Score $\ge 80\%$ | Mandatory retraining session |
| **External - 3rd Party**| HR Purchase Order | Supervisor & Trainee | TEE Form (30-90 Days Post) | KPI & Skill application $\ge 3/5$ | HR/T&D Review & Follow-up |
| **External - General** | Requisition Approval| Trainee | Certificate + Brief Summary | Verified Certificate Upload | Status remains incomplete |

---

## 2. Complete Database Schema & DDL Specification

Below is the production-ready PostgreSQL / MySQL compatible SQL schema definition including constraints, keys, and relational integrity rules.

```sql
-- ========================================================
-- 1. USERS & ROLES
-- ========================================================
CREATE TABLE roles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL UNIQUE -- 'Admin', 'Trainer', 'Supervisor', 'Employee'
);

CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    employee_id VARCHAR(30) NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    department VARCHAR(100) NOT NULL,
    supervisor_id INT NULL,
    role_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (supervisor_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (role_id) REFERENCES roles(id)
);

-- ========================================================
-- 2. TRAINING MODULES & SESSIONS
-- ========================================================
CREATE TABLE training_modules (
    id INT PRIMARY KEY AUTO_INCREMENT,
    code VARCHAR(30) NOT NULL UNIQUE,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    category ENUM('INTERNAL', 'EXTERNAL') NOT NULL,
    sub_type ENUM(
        'OJT_QUIZ', 
        'OJT_OBSERVATION', 
        'COMPULSORY_GMP', 
        'EXTERNAL_THIRD_PARTY', 
        'EXTERNAL_GENERAL'
    ) NOT NULL,
    passing_score DECIMAL(5,2) DEFAULT 80.00,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE training_sessions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    module_id INT NOT NULL,
    trainer_id INT NULL,
    external_provider_name VARCHAR(150) NULL,
    location VARCHAR(150),
    start_date DATETIME NOT NULL,
    end_date DATETIME NOT NULL,
    status ENUM('PLANNED', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED') DEFAULT 'PLANNED',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (module_id) REFERENCES training_modules(id),
    FOREIGN KEY (trainer_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE user_trainings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    session_id INT NOT NULL,
    enrollment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    attendance_status ENUM('PENDING', 'ATTENDED', 'ABSENT') DEFAULT 'PENDING',
    overall_status ENUM('IN_PROGRESS', 'PASSED', 'FAILED', 'RE_SIT_REQUIRED') DEFAULT 'IN_PROGRESS',
    completion_date DATETIME NULL,
    certificate_url VARCHAR(255) NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (session_id) REFERENCES training_sessions(id) ON DELETE CASCADE,
    UNIQUE(user_id, session_id)
);

-- ========================================================
-- 3. QUIZ ENGINE
-- ========================================================
CREATE TABLE quizzes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    module_id INT NOT NULL UNIQUE,
    title VARCHAR(150) NOT NULL,
    total_marks INT NOT NULL DEFAULT 100,
    FOREIGN KEY (module_id) REFERENCES training_modules(id) ON DELETE CASCADE
);

CREATE TABLE quiz_questions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    quiz_id INT NOT NULL,
    question_text TEXT NOT NULL,
    question_type ENUM('MULTIPLE_CHOICE', 'TRUE_FALSE', 'SHORT_ANSWER') NOT NULL,
    max_marks INT NOT NULL DEFAULT 10,
    FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE
);

CREATE TABLE quiz_options (
    id INT PRIMARY KEY AUTO_INCREMENT,
    question_id INT NOT NULL,
    option_text TEXT NOT NULL,
    is_correct BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (question_id) REFERENCES quiz_questions(id) ON DELETE CASCADE
);

CREATE TABLE quiz_attempts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_training_id INT NOT NULL,
    attempt_number INT DEFAULT 1,
    score_obtained DECIMAL(5,2) NULL,
    is_passed BOOLEAN NULL,
    marked_by_trainer_id INT NULL,
    marked_at DATETIME NULL,
    trainer_remarks TEXT,
    FOREIGN KEY (user_training_id) REFERENCES user_trainings(id) ON DELETE CASCADE,
    FOREIGN KEY (marked_by_trainer_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE quiz_responses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    attempt_id INT NOT NULL,
    question_id INT NOT NULL,
    selected_option_id INT NULL,
    text_response TEXT NULL,
    marks_awarded DECIMAL(5,2) DEFAULT 0.00,
    FOREIGN KEY (attempt_id) REFERENCES quiz_attempts(id) ON DELETE CASCADE,
    FOREIGN KEY (question_id) REFERENCES quiz_questions(id) ON DELETE CASCADE,
    FOREIGN KEY (selected_option_id) REFERENCES quiz_options(id) ON DELETE SET NULL
);

-- ========================================================
-- 4. JOB OBSERVATION WORKFLOW
-- ========================================================
CREATE TABLE job_observations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_training_id INT NOT NULL UNIQUE,
    supervisor_id INT NOT NULL,
    evaluation_date DATETIME NOT NULL,
    overall_result ENUM('COMPETENT', 'NOT_YET_COMPETENT') NOT NULL,
    resit_date DATETIME NULL,
    supervisor_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_training_id) REFERENCES user_trainings(id) ON DELETE CASCADE,
    FOREIGN KEY (supervisor_id) REFERENCES users(id)
);

CREATE TABLE job_observation_checklists (
    id INT PRIMARY KEY AUTO_INCREMENT,
    observation_id INT NOT NULL,
    task_description VARCHAR(255) NOT NULL,
    is_compliant BOOLEAN NOT NULL DEFAULT FALSE,
    remarks VARCHAR(255) NULL,
    FOREIGN KEY (observation_id) REFERENCES job_observations(id) ON DELETE CASCADE
);

-- ========================================================
-- 5. TRAINING EFFECTIVENESS EVALUATION (TEE)
-- ========================================================
CREATE TABLE tee_evaluations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_training_id INT NOT NULL UNIQUE,
    supervisor_id INT NOT NULL,
    due_date DATE NOT NULL,
    evaluated_at DATETIME NULL,
    status ENUM('PENDING', 'COMPLETED', 'OVERDUE') DEFAULT 'PENDING',
    kpi_impact_rating INT CHECK (kpi_impact_rating BETWEEN 1 AND 5),
    skill_application_rating INT CHECK (skill_application_rating BETWEEN 1 AND 5),
    supervisor_comments TEXT,
    FOREIGN KEY (user_training_id) REFERENCES user_trainings(id) ON DELETE CASCADE,
    FOREIGN KEY (supervisor_id) REFERENCES users(id)
);

-- INDEXES FOR OPTIMIZED DASHBOARD QUERIES
CREATE INDEX idx_user_trainings_status ON user_trainings(user_id, overall_status);
CREATE INDEX idx_sessions_dates ON training_sessions(start_date, end_date);
CREATE INDEX idx_tee_status_due ON tee_evaluations(status, due_date);
```

---

## 3. REST API Interface Specification

### 3.1 Trainer Quiz Grading API

`POST /api/v1/quizzes/attempts/{attempt_id}/grade`

**Headers:**  
`Authorization: Bearer <jwt_token>`  
`Content-Type: application/json`

**Request Payload:**
```json
{
  "trainer_id": 12,
  "trainer_remarks": "Demonstrated good comprehension of standard procedures, minor clarification needed on section 3.",
  "grades": [
    {
      "response_id": 1045,
      "marks_awarded": 8.5
    },
    {
      "response_id": 1046,
      "marks_awarded": 10.0
    }
  ]
}
```

**Response Payload (200 OK):**
```json
{
  "status": "success",
  "message": "Quiz attempt graded successfully.",
  "data": {
    "attempt_id": 88,
    "user_training_id": 341,
    "total_score": 88.50,
    "passing_score": 80.00,
    "is_passed": true,
    "overall_status": "PASSED"
  }
}
```

---

### 3.2 Supervisor Job Observation Submission API

`POST /api/v1/observations/submit`

**Request Payload:**
```json
{
  "user_training_id": 342,
  "supervisor_id": 5,
  "evaluation_date": "2026-08-05T09:00:00Z",
  "overall_result": "COMPETENT",
  "supervisor_notes": "Employee executed cleanroom gowning and machine calibration without guidance.",
  "checklist": [
    {
      "task_description": "Perform line clearance check",
      "is_compliant": true,
      "remarks": "Fully compliant"
    },
    {
      "task_description": "Calibrate digital weighing scale",
      "is_compliant": true,
      "remarks": "Zero-point verification completed"
    }
  ]
}
```

**Response Payload (201 Created):**
```json
{
  "status": "success",
  "data": {
    "observation_id": 51,
    "user_training_id": 342,
    "result": "COMPETENT",
    "updated_user_training_status": "PASSED"
  }
}
```

---

### 3.3 Training Effectiveness Evaluation (TEE) API

`PUT /api/v1/tee/{tee_id}/evaluate`

**Request Payload:**
```json
{
  "supervisor_id": 5,
  "kpi_impact_rating": 4,
  "skill_application_rating": 5,
  "supervisor_comments": "Post-external workshop performance shows 15% reduction in SOP batch processing time."
}
```

---

## 4. Automation & Background Jobs Architecture

### Event Triggers & Cron Rules
1. **TEE Event Trigger (Post-External Completion):**
   - **Condition:** When `user_trainings.overall_status` transitions to `PASSED` for modules where `category = 'EXTERNAL'` and `sub_type = 'EXTERNAL_THIRD_PARTY'`.
   - **Action:** System automatically creates a record in `tee_evaluations` with `due_date = CURRENT_DATE + INTERVAL '60 DAYS'`.
2. **Overdue TEE Scanner (Daily Cron Job @ 00:00 UTC):**
   - **Query:** `SELECT * FROM tee_evaluations WHERE status = 'PENDING' AND due_date < CURRENT_DATE`
   - **Action:** Updates `status` to `OVERDUE` and dispatches notification emails to Supervisor and T&D Executive.
3. **Compulsory Compliance Reminder (Weekly Cron Job):**
   - Scans all active employees for non-completed `COMPULSORY_GMP` modules and sends email prompts to line managers.

---

## 5. Development Milestones & Implementation Checklist

- [ ] **Phase 1: Environment & Database Setup**
  - Execute DDL SQL script to set up tables and relational constraints.
  - Seed initial `roles` and system administrator account.
- [ ] **Phase 2: Core Module & Session Management**
  - Build CRUD endpoints for `training_modules` and `training_sessions`.
  - Build user enrollment workflow.
- [ ] **Phase 3: Quiz Engine & Marking Portal**
  - Build MCQ auto-grading engine.
  - Implement Trainer UI for manual grading of short answer questions.
- [ ] **Phase 4: Job Observation & Floor Mobile Interface**
  - Develop mobile/tablet friendly Supervisor checklist interface.
- [ ] **Phase 5: External Training & TEE Module**
  - Implement 60-day post-training TEE generation triggers.
  - Setup automated email notification scheduler.
