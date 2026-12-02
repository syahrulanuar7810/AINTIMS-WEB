# Legacy AINHRMIS Training Migration Inventory

Created: 2026-06-08

## Source Package

The copied legacy package is in `AINHRMIS/`.

Known contents:

- `AINHRMIS/AINHRMIS.exe` - compiled VB6 HRMIS executable.
- `AINHRMIS/Data/Report.mdb` - Access report/work tables. Opened successfully with `Microsoft.ACE.OLEDB.16.0`.
- `AINHRMIS/Report/*.rpt` - Crystal Reports files.
- `AINHRMIS/Image/*` - legacy image assets.

No VB6 source files were found in the copied folder:

- No `.vbp`
- No `.frm`
- No `.bas`
- No `.cls`
- No `.ctl`
- No `.res`

This means migration should be driven by extracted executable metadata, database schemas, Crystal report metadata, existing Laravel code, and any screenshots/user walkthroughs we can capture from the running VB6 app.

## Legacy Training Screens Found In EXE

The executable contains VB6 form and caption strings for these training-related screens:

| Legacy form | Extracted purpose |
| --- | --- |
| `frmFlow_Training` | Training management workflow menu |
| `frmHR_Training` | Training topic master / training title maintenance |
| `frmHR_DTraining` | Detailed training records / centralized training records |
| `frmHR_TRAttendance` | Training attendance plan |
| `frmHR_RSession` | Training session registration |
| `frmHR_RSession2` | Training registration / participant registration |
| `frmHR_RSession3` | Training evaluation status |
| `frmHR_RSession4` | Training attendance and status |
| `frmHR_RSessionS` | Training session status |
| `frmHR_RBudget` | Training budget master |
| `frmHR_TrainingR` | Training related reports |
| `frmTrainingClock` | Training clock/manual attendance update |
| `frmHR_GTraining` | Training grouping/general training screen |

Extracted legacy menu/actions:

- Training Management Workflow
- Training Topic Master (New)
- Training Topic Master (Old)
- Training Registration
- Register Training Plan
- Register Training Participants
- Training Participants
- Training Attendance
- Update manual or clocking attendance by Training Session No
- Update Training Evaluation / Assessment Status
- Update Training Arrangement - Done/Cancel/Post-poned
- Training Records
- Centralized and All Training Records
- Training Reports
- OJT Topic Registration and Maintenance
- Training Budget Master

## Legacy Training Reports Found

The `frmHR_TrainingR` strings expose these report options:

- Training Record - by Emp. No
- Training Record - by Topic / Title
- Training Record - by Training Date
- Training Record for Computer System Users
- On-Job Training Topics by Division
- On-Job Training Topics by Department
- On-Job Training Topics by Section
- On-Job Training Topics by Emp. No
- On-Job Training Matrix by Div-Dept-Sect-SubSect-Unit
- On-Job Training Matrix by Emp. No
- On-Job Training Topics Master
- On-Job Training (OJT) List
- Manpower vs Training General Topic Matrix
- List of Training Title Changes
- List of Training by SOP No
- List of Employees by Internal and External Training
- OJT Matrix By Emp No For New Div-Dept-Sect-SSect

Attendance-related report strings are also present, but those are outside the immediate HR training migration unless needed for training attendance clocking.

## MDB Tables Related To Training

`Report.mdb` appears to hold report/output tables, not live operational records. All inspected HR training report tables currently have zero rows.

Likely training/report tables:

| MDB table | Meaning inferred from columns |
| --- | --- |
| `HR_0020R` | Training history/report output by employee/topic/date |
| `HR_0021R` | Internal/external training summary by employee |
| `HR_0025R` | OJT/training topic report output |
| `HR_0026R` | Training session report output |
| `HR_0027R` | Training participant report output |
| `HR_0028R` | Training cost/participant summary report output |
| `SY_0100TR` | Employee change/training-related report output |

Important columns found:

- `HR_0026R`: `TRS`, `TName`, `TSDate`, `TEDate`, `TSTime`, `TETime`, `Venue`, `Trainer`, `Target`, `Register`, `Actual`, `Status`, `OJTNo`
- `HR_0027R`: `TRS`, `EmpNo`, `Status`, `Notes`, `EmpName`, `Division`, `Dept`, `Sect`, `SSect`, `Grade`, `Position`
- `HR_0020R`: `EmpNo`, `Title`, `TDate`, `TopicNo`, `NOD`, `Cost`, `Venue`, `Trainer`, `Period`, `Category`, `Status`, `SOPNo`
- `HR_0028R`: `TRS`, `TName`, `SDate`, `EDate`, `APax`, `AFee`, `BPax`, `BFee`, `CPax`, `CFee`, `Participant`

## Existing Laravel Coverage

The current Laravel app already covers part of the legacy training workflow:

| Laravel area | Legacy equivalent |
| --- | --- |
| `/training/create` | Training session registration / add new training |
| `HR_0026` local table | Legacy `HR_0026` training sessions |
| `HR_0027` local table | Legacy `HR_0027` participants |
| `HR_0020` local table/model | Legacy training history |
| `/training/verification` | Training attendance/status/evaluation verification |
| Evaluation module | TEE evaluation and supervisor evaluation flow |
| `/training/records` | Centralized/all training records |
| `/training/print-on-demand` | Some training print/report workflow |

Existing local migrations partially mirror legacy table names, which is good for migration continuity.

## Functional Gaps To Migrate Next

Priority migration gaps from AINHRMIS, beyond the current TEE demo:

1. Training topic master
   - Legacy screens: `frmHR_Training`
   - Needed Laravel module: training title/topic master with SOP no, OJT no, effective date, division/department/section applicability, old/new topic handling, change audit.

2. Full training session registration
   - Legacy screens: `frmHR_RSession`, `frmHR_RSession2`, `frmHR_RSessionS`
   - Needed Laravel improvements: OJT number support, budget support, previous training records panel, registered/actual/target participant summary, arrangement status.

3. Participant registration and attendance plan
   - Legacy screens: `frmHR_TRAttendance`, `frmHR_RSession2`
   - Needed Laravel improvements: planned participant list, training date list, registered participant status, bulk selection by organization.

4. Attendance clock/manual update
   - Legacy screens: `frmTrainingClock`
   - Legacy integrations found: `ATTENDANCE_LOG`, `attendance_KB`, `attendance_FINGERTEC`, `attendance_ZK`, `attendance_KLM`
   - Needed Laravel module: import/process attendance readers and map clocking to training session attendance.

5. Evaluation/assessment status
   - Legacy screens: `frmHR_RSession3`, `frmHR_RSession4`
   - Needed Laravel improvements: explicit attendance status, evaluation status, assessment passed/failed, re-training flag, evaluation period.

6. Training budget
   - Legacy screen: `frmHR_RBudget`
   - Needed Laravel module: budget master and session budget assignment.

7. Reports
   - Legacy screen: `frmHR_TrainingR`
   - Needed Laravel reports: employee history, topic/title history, date-based training report, OJT matrix, SOP no report, internal/external training summary, training title change log.

## Recommended Migration Order

1. Stabilize source-of-truth tables
   - Confirm live MSSQL tables for `HR_0020`, `HR_0026`, `HR_0027`, `SY_0040`, `SY_0100`, and likely topic master/OJT tables.
   - Do not rely on `Report.mdb` as live data; treat it as report schema evidence.

2. Build the training topic master
   - This unlocks cleaner session registration, OJT linkage, SOP reporting, and title change reporting.

3. Expand session registration
   - Add OJT no, budget, arrangement status, target/register/actual rules, and previous-history lookup.

4. Finish participant/attendance workflows
   - Planned participants, attendance update, assessment/evaluation status, re-training flag.

5. Rebuild priority reports in Laravel
   - Start with reports used by HR/TnD most often, then matrix reports.

6. Optional: run the VB6 EXE for screenshots/walkthroughs
   - Use only as a reference copy. The executable should not be treated as source code.

## Immediate Next Engineering Tasks

- Identify the live MSSQL table used by `frmHR_Training` for training topic master.
- Compare Laravel `HR_0026` migration against live legacy `HR_0026` columns, especially `OJTNo`, `Register`, `Target`, `Actual`, and `Status` semantics.
- Add missing local columns only after confirming the live SQL Server schema.
- Decide whether Laravel should continue dual-writing to MSSQL during transition or become the new source of truth after a cutoff date.
