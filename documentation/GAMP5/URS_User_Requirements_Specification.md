# User Requirements Specification (URS) — TEE System

## 1. Introduction
This document defines the user requirements for the **Training Effectiveness Evaluation (TEE) System** at AMSB. The system is classified as **GAMP 5 Category 5 (Custom Software)**.

## 2. Regulatory Compliance (GAMP 5 / 21 CFR Part 11)
- **URS-REG-01**: The system must maintain an automated, time-stamped audit trail of all critical data entries and modifications.
- **URS-REG-02**: Audit trail records must capture the User ID, Timestamp, Action, and both Old and New values for structured data.
- **URS-REG-03**: The system must enforce Electronic Signatures for critical actions (e.g., Final Verification, Evaluation Submission), requiring re-authentication.
- **URS-REG-04**: No critical data shall be permanently deleted from the database (Soft Deletes requirement).
- **URS-REG-05**: The system must enforce a 15-minute inactivity auto-logout to ensure session security.

## 3. Functional Requirements
- **URS-FUN-01**: The system must synchronize training, participant, sequence, employee, and training history/evaluation status data from the legacy SQL Server (HR_0026, HR_0027, HR_0020, SY_0100, SY_0040) and authenticate/authorize users against legacy tables (SY_0050, SY_0055N).
- **URS-FUN-02**: The system must provide a multi-level access hierarchy (04=RWED, 03=RWE, 02=RW, 01=R, 05=Report).
- **URS-FUN-03**: Coordinators (TnD) must be able to verify attendance and finalize evaluation records.
- **URS-FUN-04**: Supervisors must be able to record effectiveness ratings for subordinates after a mandatory 6-month observation period.
- **URS-FUN-05**: All users must be able to view their personal training history.
- **URS-FUN-06**: Staff (AL 01/02) must be able to record their own attended training via a restricted 'Self-Entry' mode.


## 4. Technical Requirements
- **URS-TEC-01**: The system must operate on a dual-database architecture (MySQL local + MSSQL legacy).
- **URS-TEC-02**: The system must provide high-contrast UI (Deep Obsidian theme) for operational clarity.
