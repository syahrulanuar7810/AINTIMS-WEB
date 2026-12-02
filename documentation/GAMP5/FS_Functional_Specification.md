# Functional Specification (FS) — TEE System

## 1. Traceability to URS
This document maps technical functions to the User Requirements Specification.

## 2. Security & Access Control (URS-FUN-02, URS-REG-05)
- **FS-SEC-01**: Access is controlled via `CheckLegacyAccess` middleware based on the power mapping: 04 (5) > 03 (4) > 02 (3) > 01 (2) > 05 (1).
- **FS-SEC-02**: Session lifetime is set to 15 minutes in `config/session.php`.
- **FS-SEC-03**: `AuthenticateSession` middleware is enabled to manage concurrent sessions and password changes.

## 3. Data Integrity & Audit Trail (URS-REG-01, URS-REG-02, URS-REG-04)
- **FS-DAT-01**: `LogsActivity` trait is applied to `Evaluation`, `LocalTraining`, and `LocalParticipant` models.
- **FS-DAT-02**: Structured data (Old vs New values) is captured in `TE_AUDIT_TRAIL.OLD_VALUES` and `NEW_VALUES`.
- **FS-DAT-03**: `AuditTrail` model prohibits updates and deletes to ensure immutability.
- **FS-DAT-04**: `SoftDeletes` trait is implemented on critical tables to prevent permanent data loss.

## 4. Electronic Signatures (URS-REG-03)
- **FS-SIG-01**: Re-authentication is performed via `AuthController@verifySignature` comparing plain-text credentials against `SY_0050.Pass`.
- **FS-SIG-02**: Signature purpose and timestamp are recorded in the audit trail for every signed event.

## 5. Training Management (URS-FUN-01, URS-FUN-03, URS-FUN-06)
- **FS-TRN-01**: TRS sequence generation utilizes the legacy `SY_0040` table as the Source of Truth with row-level locking (`lockForUpdate`) to prevent duplicates.
- **FS-TRN-02**: Restricted 'Self-Entry' mode for AL 01/02 forces the logged-in user as the sole participant and disables employee search.
- **FS-TRN-03**: Evaluation records are only triggered upon T&D verification of attendance and handouts.
