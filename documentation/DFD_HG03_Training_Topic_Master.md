# Data Flow Diagram (DFD) — HG03: Training Topic Master

**Document Subject:** Software Architecture & Data Flow Specification for Module HG03 (`/training/topics`)  
**Application:** AIN Training Information Management System (AINTRIMS)  
**Standard Compliance:** GAMP 5, ISO 9001:2015, FDA 21 CFR Part 11  
**Target Program Code:** `HG03` (Legacy `AD21`)  
**Authorized Access Levels:** `04` (TnD Coordinator - Full Access) & `03` (Evaluator / Supervisor - Read/Write)  

---

## 1. System Overview

**HG03 (Training Topic Master)** serves as the central curriculum, competency matrix, and compliance catalog of the enterprise. It establishes:
1. Master training curriculum details (Topic No, Title, Category, Duration, Provider).
2. Assessment criteria requirements (Practical Examination, Written/Paper Test, Quiz, On-Job Observation).
3. Target employee job grades (`G1` through `G12`) and Retraining/Refresher frequency.
4. Organizational position mappings (`IN_0150H`) linking specific Divisions, Departments, Sections, Subsections, Units, and Designations to authentic OJT Code Numbers.
5. Standard Operating Procedure (`SOPNo`) linkages from QA Master (`QA_0070`).
6. Certified Qualified Trainers roster (`SY_0050` / `HR_0010`).
7. Formal title revision tracking with GAMP 5 compliant audit trails.

---

## 2. Level 0 DFD — Context Diagram

The Context Diagram illustrates the operational boundary of **HG03**, external user roles, external reference masters, and consuming downstream operational systems.

```mermaid
graph TD
    %% External Entities
    User["👤 Training Coordinator / Supervisor<br/>(Access Level 04 / 03)"]
    QAMaster["📄 QA Master System<br/>(SOP Database QA_0070)"]
    HRMaster["🏢 HR / Payroll Master<br/>(Org Hierarchy SY_0100 / SY_0180 / SY_0140 / SY_0050)"]
    
    %% Downstream Systems
    HG01["📅 Training Scheduling & Registration<br/>(HG01 / HG05)"]
    HG08["📋 Attendance & Execution<br/>(HG07 / HG08)"]
    HG13["📝 Assessment & Quiz Portal<br/>(HG13 Quizzes / HG10 Observation)"]
    
    %% Central Process
    HG03(("⚙️ 0.0<br/>HG03 Training Topic<br/>Master System"))

    %% Data Flows - Inputs
    User -->|"1. Topic Criteria, Grade Matrix,<br/>Position Scopes, Trainer Assignments"| HG03
    User -->|"2. Title Change Request & Reason"| HG03
    QAMaster -->|"3. SOP Document Registry (SOPNo, Title, Rev)"| HG03
    HRMaster -->|"4. Org Structure & Corporate Positions (SY_0140)"| HG03
    HRMaster -->|"5. Employee Registry & Trainer Profiles"| HG03

    %% Data Flows - Outputs
    HG03 -->|"6. Master Catalog, Filtering & Paginated Topics"| User
    HG03 -->|"7. Position OJT Mappings & Validated Topic Definitions"| HG01
    HG03 -->|"8. Required Evaluation Criteria & Authorized Trainers"| HG08
    HG03 -->|"9. Quiz Binding & Competency Checklists"| HG13
```

---

## 3. Level 1 DFD — Decomposed Process Diagram

Level 1 breaks down **HG03** into its six core operational processes, nine primary data stores, and external entity interactions.

```mermaid
graph TD
    %% Entities
    TnD["👤 TnD Coordinator / Supervisor<br/>(AL 04 / 03)"]
    Downstream["📦 Downstream Modules<br/>(HG01, HG05, HG08, HG13)"]

    %% Data Stores
    D1[("D1: IN_0150 / LocalOjtTopic<br/>Topic Master Header")]
    D2[("D2: IN_0150A<br/>Topic Description & Titles")]
    D3[("D3: IN_0150C<br/>Retraining Frequencies")]
    D4[("D4: IN_0150D<br/>Evaluation Methods & Criteria")]
    D5[("D5: IN_0150E<br/>Target Grade Matrix G1-G12")]
    D6[("D6: IN_0150H<br/>Position & OJT Code Mapping")]
    D7[("D7: IN_0150F<br/>Linked SOP Master References")]
    D8[("D8: IN_0150G<br/>Qualified Trainers Roster")]
    D9[("D9: AuditTrail / IN_0150_Log<br/>Title Change & Audit History")]
    D10[("D10: Corporate Masters<br/>QA_0070, SY_0140, SY_0100")]
    D11[("D11: HR_0020 / HR_0026<br/>Historical Training Sessions")]

    %% Processes
    P1(("1.0<br/>Catalog Filter &<br/>Topic Retrieval"))
    P2(("2.0<br/>Topic Definition &<br/>Assessment Rules"))
    P3(("3.0<br/>Org Scope & Position<br/>OJT Mapping"))
    P4(("4.0<br/>SOP & Qualified Trainer<br/>Assignment"))
    P5(("5.0<br/>Title Revision &<br/>Audit Trail Engine"))
    P6(("6.0<br/>History Ingestion &<br/>Master Synchronization"))

    %% Data Flows P1
    TnD -->|"Filter Criteria (Div/Dept/Search/Category)"| P1
    D1 -.->|"Header Data"| P1
    D2 -.->|"Title & Dates"| P1
    D6 -.->|"OJT Code No"| P1
    D10 -.->|"Org Tree (SY_0100/0180)"| P1
    P1 -->|"Paginated Topic Listing & Badges"| TnD

    %% Data Flows P2
    TnD -->|"Topic Form (Type, Provider, Eval Methods, Freq, Grades)"| P2
    P2 -->|"Create / Update"| D1
    P2 -->|"Topic Header"| D2
    P2 -->|"Retrain Interval"| D3
    P2 -->|"Exam / Observation Rules"| D4
    P2 -->|"Grade Checkboxes G1-G12"| D5
    P2 -->|"Confirmation Toast & Status"| TnD

    %% Data Flows P3
    TnD -->|"Select Org Hierarchy + Position + OJT Code"| P3
    D10 -.->|"Designations (SY_0140)"| P3
    P3 -->|"Store Position Rows"| D6
    D6 -.->|"Load Active Position Roster"| P3
    P3 -->|"Dynamic Position Roster Table"| TnD

    %% Data Flows P4
    TnD -->|"Search SOP / Select Qualified Trainer"| P4
    D10 -.->|"Active SOPs (QA_0070) & Staff (SY_0050)"| P4
    P4 -->|"Linked SOP Numbers"| D7
    P4 -->|"Qualified Trainers"| D8
    P4 -->|"Updated SOP & Trainer Tables"| TnD

    %% Data Flows P5
    TnD -->|"Submit New Title + Reason for Change"| P5
    P5 -->|"Update Current Title"| D2
    P5 -->|"Log Immutable Audit Trail"| D9
    P5 -->|"Revision Confirmation"| TnD

    %% Data Flows P6
    D11 -.->|"Completed Sessions & Attendees"| P6
    P6 -->|"Render Session History Tab"| TnD
    D1 & D2 & D6 -.->|"AutoSync Mirror Service"| P6
    P6 -->|"Synchronized Topics & OJT Codes"| Downstream
```

---

## 4. Level 2 DFD — Sub-Process Specifications

### 4.1 Sub-Process 3.0: Position & Organization Scope Mapping (`IN_0150H`)

Handles cascading organizational allocation and assignment of specific OJT Code Numbers to divisional roles.

```mermaid
graph TD
    Coordinator["👤 Coordinator"]
    SY0100[("SY_0100 / SY_0180<br/>Active Employee Hierarchy")]
    SY0140[("SY_0140<br/>Designation Master")]
    IN0150H[("IN_0150H<br/>Position Curriculum Table")]

    Step1["3.1 Cascade Org Selector<br/>(Div ➔ Dept ➔ Sect ➔ Sub ➔ Unit)"]
    Step2["3.2 Select Position Designation"]
    Step3["3.3 Auto-Filter OJT Code Listbox<br/>by Selected Div/Dept"]
    Step4["3.4 Validate Duplicate Mapping<br/>(Scope + Position + TopicNo)"]
    Step5["3.5 Commit Mapping Record<br/>with Effective Date"]

    Coordinator -->|"1. Select Division"| Step1
    SY0100 -.->|"Active Division/Dept Trees"| Step1
    Step1 -->|"2. Choose Role"| Step2
    SY0140 -.->|"Filtered Position Names"| Step2
    Step2 -->|"3. Filter Curriculum"| Step3
    Step3 -->|"4. Click + Add Inline"| Step4
    Step4 -->|"5. Insert Row"| Step5
    Step5 -->|"Persist IN_0150H"| IN0150H
```

---

### 4.2 Sub-Process 4.0: SOP Document & Trainer Matrix Assignment

Manages compliance references to Standard Operating Procedures and certified internal trainers.

```mermaid
graph TD
    User["👤 Coordinator"]
    QA0070[("QA_0070<br/>Active SOP Master")]
    SY0050[("SY_0050 / HR_0010<br/>Active Staff Directory")]
    IN0150F[("IN_0150F<br/>Linked SOP Table")]
    IN0150G[("IN_0150G<br/>Qualified Trainer Table")]

    %% SOP Subflow
    User -->|"Typeahead SOP No / Title"| S1["4.1 AJAX SOP Query"]
    QA0070 -.->|"Matching SOP Records"| S1
    S1 -->|"Display Suggestions / Modal"| User
    User -->|"Click '+ Add SOP'"| S2["4.2 Link SOP to Topic"]
    S2 -->|"Insert Record"| IN0150F

    %% Trainer Subflow
    User -->|"Search Internal Employee"| T1["4.3 Employee Query"]
    SY0050 -.->|"Active Staff List"| T1
    T1 -->|"Select Employee"| User
    User -->|"Click '+ Add Trainer'"| T2["4.4 Authorize Trainer"]
    T2 -->|"Insert Record"| IN0150G
```

---

### 4.3 Sub-Process 5.0: Title Revision & GAMP 5 Audit Logging

Ensures regulatory compliance when modifying established training topic titles.

```mermaid
graph TD
    User["👤 Coordinator"]
    IN0150A[("IN_0150A<br/>Topic Master Header")]
    AuditLog[("AuditTrail / IN_0150_Log<br/>Immutable Audit Records")]

    User -->|"Input: New Title + Reason for Change"| V1["5.1 Validate Input & Permissions"]
    V1 -->|"Authorized (AL 03/04)"| V2["5.2 Archive Previous Title Record"]
    V2 -->|"Capture User, Timestamp, IP, Old/New Value"| AuditLog
    V2 -->|"5.3 Overwrite Active Title & Bump Revision"| IN0150A
    V2 -->|"Notify Success & Update Screen Cache"| User
```

---

## 5. Data Store Dictionary (Schema Reference)

| Data Store | Entity / Table Name | Primary Key | Key Attributes | Purpose in HG03 |
| :--- | :--- | :--- | :--- | :--- |
| **D1** | `IN_0150` | `TopicNo` | `Category`, `Provider`, `Trainer`, `Eva_NR`, `Eva_Practical`, `Eva_Paper`, `Eva_OJob` | Legacy & core flat topic configuration |
| **D2** | `IN_0150A` | `TopicNo` | `Topic`, `TType`, `Duration`, `RevisionNo`, `RevDate`, `Status` | Primary topic header & descriptive metadata |
| **D3** | `IN_0150C` | `TopicNo, Frequency` | `Frequency`, `Duration`, `Remark` | Retraining interval & refresher scheduling |
| **D4** | `IN_0150D` | `TopicNo, Evaluation` | `Evaluation`, `PassScore`, `AddUser`, `AddDate` | Mandatory assessment methods (Paper, Quiz, OJT) |
| **D5** | `IN_0150E` | `TopicNo, Grade` | `G1` to `G12` flags (`Y`/`N`), `DivCode`, `DeptCode` | Target job level and eligibility matrix |
| **D6** | `IN_0150H` | `TopicNo, DivCode, DeptCode, Position` | `SectCode`, `SubSectCode`, `UnitCode`, `OJTCodeNo`, `DateEff` | Organization role & specific OJT Code mapping |
| **D7** | `IN_0150F` | `TopicNo, SOPNo` | `SOPNo`, `AddUser`, `AddDate` | Linked QA Standard Operating Procedures |
| **D8** | `IN_0150G` | `TopicNo, Trainer` | `Trainer`, `TrainerType`, `AddUser`, `AddDate` | Certified qualified internal trainers roster |
| **D9** | `AuditTrail` / `IN_0150_Log` | `id` / `LogID` | `EmpNo`, `Action`, `OldValue`, `NewValue`, `Reason`, `created_at` | Immutable revision and title change audit trail |
| **D10** | `QA_0070` | `SOPNo` | `SOPTitle`, `RevNo`, `Status` | External SOP catalog master |
| **D10** | `SY_0140` | `TPosition` | `TPosition`, `Grade`, `DeptCode` | Corporate designation & job title master |
| **D10** | `SY_0100` / `SY_0180` | `EmpNo` / `DeptCode` | `DivCode`, `DeptCode`, `SectCode`, `SubSectCode`, `UnitCode` | Corporate organizational hierarchy master |
| **D11** | `HR_0020` / `HR_0026` | `TRSNo, EmpNo` | `TDate`, `Status`, `Venue`, `Trainer` | Historical session records and participant log |

---

## 6. Data Flow Matrix

| Flow ID | Flow Name | Source | Destination | Data Structure / Payload |
| :--- | :--- | :--- | :--- | :--- |
| **DF-01** | Topic Search & Filter | Browser Client | Controller (`index`) | Query strings: `search`, `div`, `dept`, `sect`, `category`, `page` |
| **DF-02** | Topic Details Retrieval | Controller (`edit`) | Browser Form | JSON payload: Topic Header, Evaluation Flags, Grades, Positions (`IN_0150H`), SOPs (`IN_0150F`), Trainers (`IN_0150G`) |
| **DF-03** | SOP Lookup Query | Browser Client | Controller (`searchSops`) | Query string `q` ➔ JSON array of `{ SOPNo, SOPTitle }` from `QA_0070` |
| **DF-04** | Topic Creation / Update | Browser Form | Controller (`store` / `update`) | Multi-part form data: `TopicNo`, `Topic`, `Category`, `grades[]`, `evaluations[]`, `positions[]`, `sops[]`, `trainers[]` |
| **DF-05** | Title Change Request | Browser Modal | Controller (`changeTitle`) | POST payload: `topic_no`, `new_title`, `change_reason`, `emp_no` |
| **DF-06** | Audit Trail Emission | Controller / Observer | `audit_trails` table | Record: `{ model: 'IN_0150M', action: 'UPDATE_TITLE', old: '...', new: '...', user: '...' }` |
| **DF-07** | Downstream Sync | Controller / AutoSync | SQLSRV (`PQData`/`AINData`) | Batch replication of `IN_0150`, `IN_0150A`, `IN_0150H` across database connections |

---

## 7. GAMP 5 & Regulatory Controls Summary

1. **Access Level Control:** Only authenticated users with Access Level `04` (TnD Coordinator) or `03` (Supervisor) can initiate CRUD mutations on `HG03`. All other levels are restricted or view-only.
2. **Immutable Audit Trail:** Changes to topic titles and curriculum mappings are recorded with timestamp, authenticated user ID, and justification notes.
3. **Dual Database Integrity:** Master records are maintained on MySQL (`amsb21`) with synchronized mirroring to SQL Server (`PQData` in Dev/Staging, `AINData` in Production) ensuring continuity with legacy systems.
