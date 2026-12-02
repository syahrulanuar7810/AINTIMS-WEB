# Performance Qualification (PQ) — TEE System

## 1. Objective
To demonstrate that the TEE System consistently performs according to the user requirements (URS) and business processes in the production environment.

## 2. Business Process Verification
| Test ID | Business Requirement | Verification Step | Expected Result |
| :--- | :--- | :--- | :--- |
| **PQ-BUS-01** | Evaluation Timeline | Supervisor attempts to evaluate a new training. | Record is hidden/locked until the 6-month observation period ends. |
| **PQ-BUS-02** | Attendance Integrity | TnD staff verifies attendance and handouts. | Evaluation record (TE_0001) is automatically triggered and Supervisor is notified. |
| **PQ-BUS-03** | Personal Transparency | Normal Staff views own record via dashboard. | History matches official HR_0027 data; User cannot edit completed evaluations. |
| **PQ-BUS-04** | Restricted Entry | AL 01/02 staff adds new training. | User is forced as sole participant; Staff Search is disabled; Record saves successfully. |

## 3. Data Integrity & ALCOA+ Check
- **Attributable**: Every action has a User ID and Electronic Signature.
- **Legible**: UI font set to 12px (standard) and 10px (listings) for clarity.
- **Contemporaneous**: Timestamps are system-generated and immutable.
- **Original**: Primary data source is MSSQL legacy, mirrored locally for integrity.
- **Accurate**: Calculations for "Effectiveness" match the validated logic.

## 4. Approval
*Performance verified by:* ____________________ *Date:* __________
