# AIN HRMIS / Training System — Legacy VB6 Source Code Analysis

**Document Subject:** Functional and Relational Analysis of `IN_0150` Series Tables (Topic Master & Matrix)  
**Source Directory:** `AINHRMISCode` (Visual Basic 6.0 Enterprise Edition)  
**Date of Analysis:** 2026-09-03  
**Status:** Ready for Review & Editing  

---

## 1. Executive Summary & Table Overview

In the legacy VB6 HRMIS system, training topic management initially resided in a single flat table (`IN_0150`) and was subsequently normalized into a 1-to-many relational architecture comprising **7 master/relational tables** (`IN_0150A` through `IN_0150G`) and **report staging tables** (`IN_0150R` / `IN_0150AR` / `IN_0150BR`):

| # | Table Name | Functional Role / Title | Detailed Purpose & Description |
|---|---|---|---|
| **1** | `IN_0150` | **Legacy Topic Master (Flat Table)** | Original single-table topic master storing Topic No, Title, single Division, Dept, Sect, SOP, and Trainer in one un-normalized row. |
| **2** | `IN_0150A` | **Training Topic Header Master** | **Core Master Table**. Stores `TopicNo`, `Topic` (Title), `TType` (General/OJT/Technical), `Duration`, `Purpose`, `Scope`, `Status`, `RevisionNo`, `RevDate`, `Remark`, and audit metadata. |
| **3** | `IN_0150B` | **Organization Linkage Matrix** | **1-to-Many Org Mapping**. Maps a `TopicNo` to multiple Divisions (`DivCode`), Departments (`DeptCode`), Sections (`SectCode`), and Sub-Sections (`SubSectCode`) or `ALL`. |
| **4** | `IN_0150C` | **Frequency & Refresher Records** | **1-to-Many Retraining Schedule**. Defines retraining intervals, validity periods, and refresher cycles (e.g., Once, Annually, Bi-annually, Specific Month intervals). |
| **5** | `IN_0150D` | **Evaluation Criteria & Methods** | **1-to-Many Evaluation Matrix**. Defines evaluation methods (e.g., Written Exam, Practical Demonstration, Oral, Quiz), passing scores, and observation criteria. |
| **6** | `IN_0150E` | **Target Job Grade Records** | **1-to-Many Grade/Level Matrix**. Specifies eligible employee position grades/levels (e.g., E1–E5, N1–N4, M1–M3) required to undergo this topic. |
| **7** | `IN_0150F` | **SOP No. & Document Linkage** | **1-to-Many Document/SOP Matrix**. Associates the topic with one or more Standard Operating Procedures (`SOPNo`, Title, Revision). |
| **8** | `IN_0150G` | **Qualified Trainer Records** | **1-to-Many Trainer Matrix**. Identifies certified internal employee numbers (`TrainerEmpNo`) or external trainer names authorized to conduct the training. |
| **9** | `IN_0150R` / `IN_0150AR` | **Crystal Report Staging Tables** | **MS Access (Report.mdb) Staging Work Tables**. Temporary tables cleared (`DELETE * FROM ...`) and populated during Crystal Reports execution to flatten data before printing. |

---

## 2. Form & Program Code Mapping Matrix

Below is the mapping of all VB6 forms in `AINHRMISCode` that interact with the `IN_0150` series tables:

| VB6 Form File | Program Code | Form Caption / Title | Tables Used |
|---|---|---|---|
| `frmIN_Topic2.frm` | **AD21** | `AD21 : ON JOB TRAINING (OJT) TOPICS MASTER` | `IN_0150A`, `IN_0150B`, `IN_0150C`, `IN_0150D`, `IN_0150E`, `IN_0150F`, `IN_0150G` |
| `frmIN_Topic.frm` | **AD21 (Old)** | `AD21 : TRAINING TOPICS MASTER` (Legacy Single Table) | `IN_0150`, `IN_0150R` |
| `frmHR_TrainingR.frm` | **HGR1** | `HGR1 : TRAINING RELATED REPORTS` | `IN_0150A`, `IN_0150B`, `IN_0150AR`, `IN_0150BR` |
| `frmHR_Training.frm` | **AD07** | `AD07 : EMPLOYEE TRAINING RECORD` | `IN_0150`, `IN_0150A`, `IN_0150F` |
| `frmHR_RSessionS.frm` | **HT05** | `HT05 : TRAINING SESSION STATUS` | `IN_0150A`, `IN_0150B`, `IN_0150F` |
| `frmHR_RSessionM.frm` | **HT05** | `HT05 : TRAINING SESSION REGISTRATION` (Multi-Group) | `IN_0150A`, `IN_0150B`, `IN_0150F` |
| `frmHR_RSession.frm` | **HT05** | `HT05 : TRAINING SESSION REGISTRATION` | `IN_0150A`, `IN_0150B`, `IN_0150F` |
| `frmHR_RSession2.frm` | **HT06** | `HT06 : TRAINING REGISTRATION` | `IN_0150A`, `IN_0150B`, `IN_0150F` |
| `frmHR_RSession3.frm` | **HT06** | `HT06 : TRAINING EVALUATION STATUS` | `IN_0150A`, `IN_0150B`, `IN_0150F` |
| `frmHR_RSession4.frm` | **HT06** | `HT06 : TRAINING EVALUATION STATUS` (Extended) | `IN_0150A`, `IN_0150B`, `IN_0150F` |

---

## 3. Detailed Process Breakdown by Table

### 3.1 `IN_0150A` — Training Topic Master Header
- **Primary Form:** `frmIN_Topic2.frm` (Program AD21)
- **Key Processes:**
  1. **CRUD Operations:** Full Create, Read, Update, and Delete of core topic records (`TopicNo`, `Topic`, `TType`, `Duration`, `Status`, `RevisionNo`, `RevDate`).
  2. **Topic Renumbering / Migration:** Executes batch update cascading `txtCurr_TopicNo` to `txtNew_TopicNo`.
  3. **Topic Cloning:** Reads parameters from an existing topic (`txtOldTopicNo`) to pre-populate new revision versions.
- **Consuming Lookup Processes:**
  - `frmHR_Training.frm` (AD07) & `frmHR_RSession*.frm` (HT05/HT06): Resolves `TopicNo` to display the Topic Title in session rosters and employee training profiles.
  - `frmHR_TrainingR.frm` (HGR1): Reads topic headers to format training catalog reports and matrices.

---

### 3.2 `IN_0150B` — Organization Linkage Matrix (Div/Dept/Sect/SubSect)
- **Primary Form:** `frmIN_Topic2.frm` (Program AD21 - Tab 2)
- **Key Processes:**
  1. **Multi-Org Binding:** Connects a topic to multiple Divisions, Departments, Sections, and SubSections (or wildcard `ALL`).
  2. **Cascading Refresh:** Clears previous links (`DELETE FROM IN_0150B WHERE TopicNo = '...'`) and re-inserts current assignments upon saving.
- **Consuming Processes:**
  - `frmHR_RSession*.frm`: Filters available topics when the user selects a specific Division, Department, or Section.
  - `frmHR_TrainingR.frm`: Gathers all general topics (`DivCode = 'ALL'`) alongside department-specific topics to generate division training roadmaps.

---

### 3.3 `IN_0150C` — Frequency & Retraining Intervals
- **Primary Form:** `frmIN_Topic2.frm` (Program AD21 - Tab 3)
- **Key Processes:**
  1. **Retraining Cycle Definition:** Stores frequency rules (e.g. 12 months, 24 months, or One-Time).
  2. **Lifecycle Maintenance:** Flushed and re-written during topic saves.

---

### 3.4 `IN_0150D` — Evaluation Criteria & Methods
- **Primary Form:** `frmIN_Topic2.frm` (Program AD21 - Tab 4)
- **Key Processes:**
  1. **Criteria Setup:** Establishes evaluation methods (e.g. Practical, Written Exam, Verbal), passing marks, and required evaluator levels.
  2. **Rebuild on Save:** Flushed (`DELETE FROM IN_0150D WHERE TopicNo = '...'`) and re-populated.

---

### 3.5 `IN_0150E` — Target Job Grade Records
- **Primary Form:** `frmIN_Topic2.frm` (Program AD21 - Tab 5)
- **Key Processes:**
  1. **Target Grade Matrix:** Sets job grades (e.g., Executive, Non-Executive, Operator, Supervisor) eligible/mandated for the training.
  2. **Data Cleanup:** Deletes invalid grade mappings (`DELETE FROM IN_0150E WHERE TopicNo = '...' AND Grade NOT IN ('-')`).

---

### 3.6 `IN_0150F` — SOP No. & Document References
- **Primary Form:** `frmIN_Topic2.frm` (Program AD21 - Tab 6)
- **Key Processes:**
  1. **SOP Binding:** Associates Standard Operating Procedures (`SOPNo`) to the training topic.
- **Consuming Lookup Processes:**
  - `frmHR_Training.frm` & `frmHR_RSession*.frm`: Enables topic lookup by SOP Number (`SELECT TopicNo FROM IN_0150F WHERE SOPNo LIKE '%...'`).

---

### 3.7 `IN_0150G` — Qualified Trainer Records
- **Primary Form:** `frmIN_Topic2.frm` (Program AD21 - Tab 7)
- **Key Processes:**
  1. **Trainer Registration:** Maintains qualified internal staff (`TrainerEmpNo`) and external trainers authorized to conduct the session.

---

### 3.8 `IN_0150` — Legacy Flat Topic Master
- **Primary Forms:** `frmIN_Topic.frm` (Program AD21 Old), `frmHR_Training.frm` (Program AD07)
- **Key Processes:**
  1. Legacy CRUD topic maintenance in single flat structure.
  2. Historical fallback queries in employee training profile views.

---

### 3.9 `IN_0150R` / `IN_0150AR` / `IN_0150BR` — Crystal Report Staging Tables
- **Primary Forms:** `frmIN_Topic.frm`, `frmHR_TrainingR.frm` (Program HGR1)
- **Key Processes:**
  1. **Report Session Initialization:** Purges temporary staging tables in local Access database `Report.mdb` (`cnReport.Execute "DELETE * FROM IN_0150AR"`).
  2. **Data Flattening & Extraction:** Reads relational SQL Server records from `IN_0150A`/`IN_0150B`, inserts flattened rows into `IN_0150AR`/`IN_0150BR`, and launches Crystal Reports (`Crystl32.OCX`) for print/preview.
