# AIN HRMIS / Training System — Legacy VB6 Source Code Analysis

**Document Subject:** Functional and Relational Analysis of Training Execution & Evaluation Tables (`HR_0020`, `HR_0026`, `HR_0027`)  
**Source Directory:** `AINHRMISCode` (Visual Basic 6.0 Enterprise Edition)  
**Date of Analysis:** 2026-09-03  
**Status:** Ready for Review & Editing  

---

## 1. Executive Summary & Table Overview

In the legacy VB6 AIN HRMIS codebase, training execution, session lifecycle management, and participant evaluation are governed by a dual-model architecture:

1. **Session-Based Relational Execution Model (`HR_0026` &rarr; `HR_0027`):** Manages structured training classes/events, attendance tracking, quiz/practical scoring, and supervisor evaluation.
2. **Employee Training History Master (`HR_0020`):** Stores individual, employee-centric historical training records, ad-hoc certifications, and final synchronized outcomes.
3. **Crystal Reports Staging Tables (`HR_0020R`, `HR_0026R`, `HR_0027R`):** Local temporary tables in `Report.mdb` used during report generation.

| # | Table Name | Functional Role / Title | Primary Schema & Purpose |
|---|---|---|---|
| **1** | `HR_0020` | **Employee Training Record (History Master)** | **Historical Employee Record Table**. Key columns: `EmpNo`, `TopicNo`, `Title`, `TDate`, `DateFrom`, `DateTo`, `Duration`, `Provider`, `Trainer`, `Location`, `Bond`, `BondPeriod`, `Cost`, `Result`, `Remark`, `AddUser`, `AddDate`.<br>Stores flat training histories, external courses, legacy records, and synchronized completions. |
| **2** | `HR_0026` | **Training Session Header (Batch Master)** | **Session Master Table**. Primary Key: `TRS` (Training Registration Session No). Key columns: `OJTNo`/`TopicNo`, `TName`, `TSDate` (Start Date), `TEDate` (End Date), `Venue`/`Location`, `Trainer`/`TrainerEmpNo`, `TType` (Internal/External/OJT), `Cost`, `Status` (`OPEN`, `CLOSED`, `CANCEL`), `MaxPax`, `TargetScore`, `Duration`, `AddUser`, `AddDate`.<br>Represents the scheduled training event. |
| **3** | `HR_0027` | **Training Session Detail & Evaluation Matrix** | **1-to-Many Participant & Evaluation Roster**. Foreign Key: `TRS` (references `HR_0026.TRS`). Key columns: `EmpNo`, `Name`, `DivCode`, `DeptCode`, `SectCode`, `SubSectCode`, `Grade`, `Status` (`YES`/`NO` - Attendance/Completed), `PreScore`, `PostScore`, `PassingScore`, `Result` (`PASS`/`FAIL`), `EvalDate`, `EvaluatorEmpNo`, `Fee`, `Remark`, `AddUser`, `AddDate`.<br>Tracks participant attendance, pre/post evaluation scores, supervisor assessment, and certification status. |
| **4** | `HR_0020R / 26R / 27R` | **Crystal Report Staging Tables** | **MS Access (Report.mdb) Staging Work Tables**. Flushed prior to printing (`DELETE * FROM HR_0026R`, `HR_0027R`, `HR_0020R`) and filled with joined SQL Server records for Crystal Report printing. |

---

## 2. Form & Program Code Mapping Matrix

Below is the complete matrix of VB6 forms in `AINHRMISCode` that interact with `HR_0020`, `HR_0026`, and `HR_0027`:

| VB6 Form File | Program Code | Form Caption / Title | Tables Used | Primary Process Role |
|---|---|---|---|---|
| `frmHR_RSession.frm` | **HT05** | `HT05 : TRAINING SESSION REGISTRATION` | `HR_0026`, `HR_0027`, `HR_0020`, Staging | Create/Schedule Session (`HR_0026`), Enroll Staff (`HR_0027`), Print Attendance Sheets. |
| `frmHR_RSessionM.frm` | **HT05** | `HT05 : TRAINING SESSION REGISTRATION (MULTI)` | `HR_0026`, `HR_0027`, `HR_0020`, Staging | Multi-department batch participant registration and session allocation. |
| `frmHR_RSessionS.frm` | **HT05** | `HT05 : TRAINING SESSION STATUS` | `HR_0026`, `HR_0027`, Staging | Session monitoring, date range filtering, participant tally, and session closure (`CLOSED`). |
| `frmHR_RSession2.frm` | **HT06** | `HT06 : TRAINING REGISTRATION` | `HR_0026`, `HR_0027`, Staging | Staff/Supervisor registration into available open sessions; validation of duplicates. |
| `frmHR_RSession3.frm` | **HT06** | `HT06 : TRAINING EVALUATION STATUS` | `HR_0026`, `HR_0027`, `HR_0020`, Staging | Record pre/post test marks, practical results, supervisor evaluation; update `HR_0027.Result` and sync to `HR_0020`. |
| `frmHR_RSession4.frm` | **HT06** | `HT06 : TRAINING EVALUATION STATUS (OJT EXTENDED)` | `HR_0026`, `HR_0027`, `HR_0020`, Staging | Extended OJT evaluation: observation periods, practical scoring, supervisor milestone signoff, and completion sync to `HR_0020`. |
| `frmHR_Training.frm` | **AD07** | `AD07 : EMPLOYEE TRAINING RECORD` | `HR_0020` | Direct CRUD maintenance of individual employee training history, external seminars, and certifications. |
| `frmHR_GTraining.frm` | **AD07** | `AD07 : GROUPING STAFF TRAINING RECORD` | `HR_0020` | Bulk multi-employee record insertion directly into `HR_0020`. |
| `frmHR_DTraining.frm` | **AD07** | `AD07 : GROUPING STAFF TRAINING RECORD (DEPT)` | `HR_0020` | Departmental bulk assignment directly into `HR_0020`. |
| `frmHR_OJT.frm` | **AD07** | `AD07 : ON THE JOB TRAINING RECORD` | `HR_0020` | Individual OJT record entry directly into `HR_0020`. |
| `frmHR_TrainingR.frm` | **HGR1** | `HGR1 : TRAINING RELATED REPORTS` | `HR_0020`, `HR_0026`, `HR_0027`, Staging | Comprehensive reporting: training matrices, employee training transcripts, attendance summaries, audit reports. |
| `frmTrainingClock.frm` | **HR-CLK** | `TRAINING CLOCK-IN / ATTENDANCE SCANNER` | `HR_0026`, `HR_0020` | Barcode/badge clock-in scanner for live session attendance recording. |
| `frmHR_RBudget.frm` | **HR-BDG** | `TRAINING BUDGET & EXPENSE ANALYSIS` | `HR_0026`, `HR_0027` | Financial analysis: training costs, trainer fees, cost per participant. |
| `frmIN_EmployeeB.frm` | **AD01** | `EMPLOYEE PROFILE / MASTER CARD` | `HR_0020` | Displays full historical training records on the employee master card. |
| `frmAdmin_Report.frm` | **ADM-RPT**| `ADMINISTRATIVE COMPLIANCE & AUDIT REPORT` | `HR_0020` | Historical staff compliance audit reporting. |
| `frmList_TrainTitle.frm`| **LOOKUP** | `LIST OF TITLE OF TRAINING` | `HR_0020` | Title lookup helper (`SELECT Title FROM HR_0020 GROUP BY Title`). |
| `Module1.bas` | **GLOBAL** | Global Database Utilities & Staging Routines | `HR_0020`, `HR_0026`, `HR_0027`, Staging | Generates unique Session IDs (`TRS`), initializes staging tables, and performs integrity checks. |

---

## 3. Detailed Process Breakdown by Table

### 3.1 `HR_0026` — Training Session Header Master
- **Primary Forms:** `frmHR_RSession.frm`, `frmHR_RSessionM.frm`, `frmHR_RSessionS.frm` (Program HT05), `frmHR_RSession2/3/4.frm` (Program HT06)
- **Key Lifecycle Processes:**
  1. **Session Creation & Scheduling:** Generates next `TRS` sequence (e.g. `TRS-2024-001`) and inserts session header with Topic, Start/End Dates, Venue, Trainer, Maximum Pax, and Target Passing Score.
  2. **Session Status Progression:** Updates status lifecycle:
     - `OPEN` &rarr; Active enrollment and registration open.
     - `CLOSED` &rarr; Training completed, all evaluations finalized, participant roster locked.
     - `CANCEL` &rarr; Session aborted.
  3. **Session Deletion / Reset:** Deleting a session deletes the header from `HR_0026` and cascades deletion to all enrolled participant records in `HR_0027`.
- **Consuming / Reporting Processes:**
  - `frmHR_TrainingR.frm` (HGR1): Queries `HR_0026` to verify official session dates and trainer details when building training compliance matrices.
  - `frmTrainingClock.frm`: Validates active open sessions for barcode/badge clock-in scans.
  - `frmHR_RBudget.frm`: Aggregates training session costs (fees, meals, materials) against budget allocations.

---

### 3.2 `HR_0027` — Training Session Detail & Participant Evaluation Matrix
- **Primary Forms:** `frmHR_RSession.frm` / `M.frm` / `S.frm` (HT05), `frmHR_RSession2/3/4.frm` (HT06)
- **Key Lifecycle Processes:**
  1. **Enrollment / Roster Assignment:** Adds participants by `TRS` and `EmpNo`. Captures snapshot of employee Division, Department, Section, SubSection, and Grade at time of training.
  2. **Attendance Verification:** Updates `Status = 'YES'` or `'NO'` to reflect whether the employee attended the session.
  3. **Pre & Post Test Scoring:** Records pre-test scores (`PreScore`) and post-test scores (`PostScore`) against passing criteria (`PassingScore`).
  4. **Supervisor Evaluation (TEE):** In `frmHR_RSession3.frm` and `frmHR_RSession4.frm`, captures supervisor practical ratings, observation checklist completion, evaluator employee number (`EvaluatorEmpNo`), and evaluation date (`EvalDate`).
  5. **Outcome Certification:** Sets final outcome `Result = 'PASS'` or `'FAIL'`.
  6. **Synchronization to Master:** Upon session completion, finalized participant records in `HR_0027` are automatically posted into `HR_0020` as permanent employee training history.
- **Consuming / Reporting Processes:**
  - `frmHR_TrainingR.frm`: Evaluates `(SELECT TRS FROM HR_0027 WHERE EmpNo = '...' AND STATUS = 'YES')` to determine employee training compliance.

---

### 3.3 `HR_0020` — Employee Training Record (History Master)
- **Primary Forms:** `frmHR_Training.frm`, `frmHR_GTraining.frm`, `frmHR_DTraining.frm`, `frmHR_OJT.frm` (Program AD07), `frmIN_EmployeeB.frm` (Program AD01)
- **Key Processes:**
  1. **Direct / Ad-Hoc Entry:** Allows HR administrators to manually record historical external seminars, university certifications, conferences, and bonding agreements (`Bond`, `BondPeriod`).
  2. **Bulk / Departmental Entry:** `frmHR_GTraining.frm` and `frmHR_DTraining.frm` insert multiple rows into `HR_0020` for all selected staff in a department.
  3. **Historical Transcript Display:** `frmIN_EmployeeB.frm` and `frmHR_Training.frm` query `HR_0020 WHERE EmpNo = '...' ORDER BY TDate` to render the employee's lifelong training record.

---

### 3.4 `HR_0020R` / `HR_0026R` / `HR_0027R` — Crystal Report Staging Tables
- **Primary Forms:** `frmHR_TrainingR.frm`, `frmHR_RSession*.frm`, `Module1.bas`
- **Key Processes:**
  1. **Staging Table Reset:** Flushes temporary tables in local `Report.mdb` before every report run.
  2. **Data Transformation:** Extracts relational data from SQL Server (`HR_0026` &rarr; `HR_0027` &rarr; `HR_0020`), denormalizes the rows into the staging tables, and passes them to Crystal Reports (`Crystl32.OCX`) for rendering and exporting.
