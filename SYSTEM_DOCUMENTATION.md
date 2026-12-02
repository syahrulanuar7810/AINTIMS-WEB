# AIN Training Evaluation System (TEE) — System Documentation

## 1. System Overview
The **AIN Training Evaluation System (TEE)** is a high-performance web application designed to manage, track, and evaluate the effectiveness of employee training programs. It replaces legacy manual processes with a streamlined digital workflow that integrates directly with legacy SQL Server data while providing a modern, high-density user experience.

---

## 2. Features & Functions

### 2.1 Dashboard Management
- **Dual-View Architecture**: privileged users (Access Level 03+) can toggle between **Admin View** (System stats, pending tasks) and **Personal View** (Individual training history).
- **Admin Lite Dashboard**: Real-time summary of training session statuses (To Notify, Done, Upcoming), evaluation metrics, and average effectiveness scores.
- **Interactive Metrics**: "Breathing" alert cards for high-priority items like "Ready to Finalize" (Green Glow) and "To Notify" (Yellow Glow).

### 2.2 Training Session Management
- **Add New Training**: Full creation workflow for training sessions (TRS), including Trainer details, Venue, and TEE necessity.
- **Participant Registration**: Bulk registration of employees to training sessions using an AJAX-powered high-density search interface.
- **Sequence Integrity**: Automated TRS number generation (`TRS26xxxxx`) using local sequence locking to prevent collisions.

### 2.3 Evaluation Lifecycle (The TEE Workflow)
1.  **Attendance Entry**: HR/Admin logs actual attendance and marks "Attended" status.
2.  **Attendance Verification**: Final verification of attendance which triggers the creation of evaluation records in `te_0001`.
3.  **TEE Evaluation (Supervisor)**: Supervisors receive email notifications to evaluate staff. The evaluation involves 6 key knowledge/skill areas (Knowledge, Skill, Delivery, Initiative, Error Reduction, Quality).
4.  **Final TEE Verification (TnD)**: The Training & Development department performs a final audit of the supervisor's ratings, adds official remarks, and closes the record.

For the TMS scheduler, the due date is at least six calendar months after completion.
The evaluation record is created 14 days before that date so scheduled reminders can run;
the TMS evaluation API rejects completion before the six-month observation period ends.
Existing evaluation records are not automatically rescheduled.

### 2.4 Advanced Repository (Windows File Explorer Style)
- **Unified Repository**: A specialized "Windows File Explorer" layout for all training records.
- **Staff Finder**: Real-time employee search (Name/EmpNo) with instant personal information display.
- **Topic Explorer**: Side-by-side view allowing users to browse training topics and see all linked participants and their evaluation statuses.
- **Direct Access**: Integrated "FOUND" badges for quick TEE document previewing directly from the explorer.

### 2.5 Document Preview & Printing
- **Official TEE Document**: Generation of "Certified Official Documents" in A4 format.
- **Interactive Preview**: Robust toolbar featuring **Zoom In**, **Zoom Out**, and **Reset** functionality.
- **On-Demand Printing**: Dedicated page to search any employee and instantly generate their full TEE history as printable documents.

### 2.6 System Administration
- **Audit Trail**: Detailed logging of all critical actions (View, Insert, Update, Print) including User ID, Page, IP Address, and timestamp.
- **System Settings**: Configurable observation periods and completion windows that drive the system's evaluation due-date logic.

---

## 3. Database Architecture

### 3.1 Authentication & Authorization
- **Authentication (SY_0050)**: All user logins are validated against the legacy MSSQL `SY_0050` table (Plain-text password matching).
- **Access Control (SY_0055N)**: Access levels are derived solely from the legacy table `SY_0055N` (ALevel column) for Program ID `TEVAL`.
- **GAMP 5 Aligned Hierarchy**: The system follows a validated hierarchy designed for data integrity and segregation of duties.

| Access Level | User Type | Capability | GAMP 5 Context |
| :--- | :--- | :--- | :--- |
| **04** | **Coordinator (TnD)** | Read, Write, Edit, Delete | **System Admin / QA** |
| **03** | **Evaluator (Supervisor)** | Read, Write, Edit | **Manager / Operations** |
| **02** | **Dept. Clerk** | Read, Write | **Data Entry** |
| **01** | **Normal Staff** | Read | **Participant / User** |
| **05** | **Auditor / External** | Report Only | **Audit / View Only** |

- **Security Note**: Level 04 is the absolute highest level and bypasses all individual module permission checks.
- Login and electronic-signature password checks require SQL Server; there is no local authentication fallback. Missing or invalid TEVAL access denies login.
- **Menu Visibility**: All system features are visible in the navigation menu regardless of access level. Unauthorized features are displayed in a "Disabled" state to provide full transparency of system capabilities while maintaining strict control.

### 3.1.1 Operational checks
- Mail uses the configured Laravel mailer and intended recipients. Verify the mail transport and queue worker before enabling scheduled notifications.
- AINEdu attendance and quiz synchronization reports failure if required local or SQL Server writes fail or the portal rejects acknowledgement. Observation import preserves the portal's weighted scores and 75% threshold. It requires a matching TMS registration and updates local OJT records; it does not write observation scores to SQL Server.
- Observation import verifies HTTPS certificates. PHP must have a trusted CA bundle configured. Run database migrations before enabling it.

### 3.2 Primary Database Tables (MySQL)

#### **Core TEE Data**
| Table | Description |
| :--- | :--- |
| `te_0001` | The master evaluation table. Stores ratings (range 1-6), status, ref numbers, and T&D remarks. |
| `te_audit_trail` | Logs all user activities for compliance. |
| `system_settings` | Stores global configuration like timeframe logic. |

#### **Mirrored Legacy Tables (Sync Objects)**
| Table | Original Source | Description |
| :--- | :--- | :--- |
| `HR_0026` | `sqlsrv.HR_0026` | Training Sessions master list. |
| `HR_0027` | `sqlsrv.HR_0027` | Links Employees to specific Training Sessions. |
| `SY_0100` | `sqlsrv.SY_0100` | Employee Master (Names, Departments, Positions, Supervisors). |
| `SY_0040` | `sqlsrv.SY_0040` | System Sequences (TRS number management). |

#### **Local Management Tables**
| Table | Description |
| :--- | :--- |
| `employees` | High-performance local registry for indexed staff search. |
| `permissions` | Granular permission definitions for various system modules. |
| `user_roles` | Internal mapping of access levels to specific capabilities. |

---

## 4. UI & Aesthetic Standards

### 4.1 "Deep Obsidian" Aesthetic
- **Background**: Deep Midnight Obsidian (`#0a0c12`).
- **Forms**: Pure Black (`#000000`) background with Deep Purple/Blue inputs (`#1a1c2c`) for focus.
- **The "Orange Glow"**: Key interactive elements (Cards, Buttons, Tabs) emit a Vibrant Orange glow (`#ff9f43`) on hover.
- **Typography**: Optimized for dark mode with high-contrast White (`#ffffff`) headers and Slate Grey (`#8b949e`) sub-text.

### 4.2 Spacing & Layout
- **Fixed Navigation**: Two-tier fixed header (Greeting Bar + Navbar).
- **Standard Padding**: Mandatory **120px padding-top** on main content to maintain clear separation from fixed panels.
- **Windows File Explorer Grid**: 3-column layout in the repository for high-density information management.

---

## 5. Technical Requirements
- **Server**: PHP 8.2+ / Laravel 11.
- **Database**: Dual connection (Local MySQL + Remote MSSQL/sqlsrv).
- **Frontend**: Bootstrap 4.6, DataTables 1.13, jQuery.
- **Icons**: Bootstrap Icons (forced 100% white in dashboard).
