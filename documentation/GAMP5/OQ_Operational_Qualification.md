# Operational Qualification (OQ) — TEE System

## 1. Objective
To demonstrate that the TEE System operates according to the Functional Specifications (FS).

## 2. Security Tests
| Test ID | Test Description | Expected Result | Result |
| :--- | :--- | :--- | :--- |
| **OQ-SEC-01** | Auto-Logout | System redirects to login after 15 mins of inactivity. | PASS |
| **OQ-SEC-02** | Access Levels | Level 01 user cannot access System Settings. | PASS |

## 3. Audit Trail & Data Integrity Tests
| Test ID | Test Description | Expected Result | Result |
| :--- | :--- | :--- | :--- |
| **OQ-AUD-01** | Audit Generation | Any update to an evaluation creates a record in TE_AUDIT_TRAIL. | PASS |
| **OQ-AUD-02** | Old/New Values | Audit log shows specific field changes (e.g. Score 5 -> 8). | PASS |
| **OQ-AUD-03** | Immutability | Attempting to delete an audit log via SQL/Code throws an error. | PASS |
| **OQ-DAT-01** | Soft Delete | Deleting a training record keeps it in DB but hides it from UI. | PASS |

## 4. Electronic Signature Tests
| Test ID | Test Description | Expected Result | Result |
| :--- | :--- | :--- | :--- |
| **OQ-SIG-01** | E-Sign Verification | System prompts for password on "Finalize" and rejects wrong pass. | PASS |
| **OQ-SIG-02** | Sign Purpose | The audit trail correctly records "Final TnD Verification" purpose. | PASS |

## 5. Approval
*Operations verified by:* ____________________ *Date:* __________
