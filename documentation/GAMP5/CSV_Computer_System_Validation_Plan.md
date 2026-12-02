# Computer System Validation (CSV) Plan — TEE System

## 1. Document Control
* **Document ID:** CSV-VP-001
* **System Name:** Training Effectiveness Evaluation (TEE) System
* **Classification:** GAMP 5 Category 5 (Custom Application)
* **Status:** Released
* **Version:** 1.0

---

## 2. Introduction & Purpose
This **Computer System Validation (CSV) Plan** establishes the validation strategy, regulatory compliance rules, and acceptance criteria for the Training Effectiveness Evaluation (TEE) System at AMSB. 
The system operates as a dual-role dashboard facilitating Legacy Authentication, GAMP 5 role hierarchies, and E-Signatures to satisfy FDA 21 CFR Part 11 and EU Annex 11 requirements.

---

## 3. Validation Lifecycle Strategy
Validation follows the V-Model life-cycle, mapping user needs to technical implementation and testing protocols:

```mermaid
graph TD
    URS["User Requirements Specification (URS)"] --> VSR["Validation Summary Report (VSR)"]
    FS["Functional Specification (FS)"] --> PQ["Performance Qualification (PQ)"]
    DD["Detailed Design"] --> OQ["Operational Qualification (OQ)"]
    Build["Code & Unit Tests"] --> IQ["Installation Qualification (IQ)"]
    
    IQ --> OQ
    OQ --> PQ
    PQ --> VSR
```

### 3.1 GAMP 5 Categorization
* **Software Classification:** GAMP 5 Category 5 (Custom Code developed within the Laravel Framework).
* **Hardware Classification:** GAMP 5 Category 1 (Standard Virtualized Server Infrastructure).

---

## 4. Regulatory Compliance Framework (21 CFR Part 11 & EU Annex 11)

### 4.1 Legacy Authentication Hardening (SY_0050)
* **Single Source of Truth:** All user logins must be authenticated against the legacy table `SY_0050` on the legacy MSSQL `sqlsrv` connection.
* **Plaintext Password Matching:** Strict plaintext verification without Laravel bcrypt fallbacks.

### 4.2 Access Control & ALevel Hierarchy (SY_0055N)
* Access levels are strictly numeric, mapped as follows in descending power order:
  * `04`: **Coordinator (TnD)** — Full Access (RWED)
  * `03`: **Evaluator (Supervisor)** — Read, Write, Edit (RWE)
  * `02`: **Dept. Clerk** — Read, Write (RW)
  * `01`: **Normal Staff** — Read (R)
  * `05`: **External Auditor** — Report Only (Lowest)
* **Menu Policy:** All features remain visible. Unauthorized tabs display with muted opacity and a lock icon.

### 4.3 Electronic Signature & Re-Authentication
* Critical actions (such as attendance verification, evaluation submission, and final verification & closure) require the active user to re-authenticate with their credentials.

### 4.4 Immutable Audit Trail & Soft Deletes
* **Audit Trail:** Automatic time-stamped capture of all inserts, updates, and deletes with old and new state details.
* **Soft Deletes:** No operational records are deleted; soft deletes preserve record history.

---

## 5. Qualification Protocols & Execution

### 5.1 Installation Qualification (IQ)
* **Objective:** Verify that the server configuration, database connections, and source code are successfully deployed.
* **Key Tests:** Laravel environment file setup, MySQL database tables, and connection stability to legacy SQL Server.

### 5.2 Operational Qualification (OQ)
* **Objective:** Verify that all functions, gates, and permission constraints operate correctly under default and extreme conditions.
* **Key Tests:** Access Level restriction tests, Lock badge rendering, Auto-Logout timeout, and Plaintext Password matches.

### 5.3 Performance Qualification (PQ)
* **Objective:** Verify business processes from start to finish, confirming data synchronization and automated uppercase rendering.
* **Key Tests:** End-to-end evaluation flow, uppercase topic auto-conversion, and TEE verification mirroring.

---

## 6. Validation Deliverables Status
* **URS:** Completed and Approved
* **FS:** Completed and Approved
* **TM (Traceability Matrix):** Completed and Approved
* **IQ Protocol & Report:** Executed & Verified
* **OQ Protocol & Report:** Executed & Verified
* **PQ Protocol & Report:** Executed & Verified
* **VSR (Validation Summary Report):** Executed & Approved

---

## 7. Approval Sign-off
*This plan has been reviewed and approved in accordance with AMSB Standard Operating Procedures.*

**Validation Engineer:** ____________________ **Date:** __________

**Quality Assurance:** ____________________ **Date:** __________
