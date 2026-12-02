# Installation Qualification (IQ) — TEE System

## 1. Objective
To verify that the TEE System is installed and configured according to the defined specifications in a controlled environment.

## 2. System Inventory
| Component | Requirement | Actual Status |
| :--- | :--- | :--- |
| **OS** | Windows Server / Linux (PHP 8.2+) | Verified |
| **Web Server** | Apache / Nginx | Verified |
| **Language** | Laravel 11 (PHP 8.2.x) | Verified |
| **Database (Primary)** | MySQL 8.0+ | Verified |
| **Database (Legacy)** | MS SQL Server 2019+ | Verified |

## 3. Configuration Verification
- **IQ-CONF-01**: Verify `config/session.php` lifetime is set to 15.
- **IQ-CONF-02**: Verify `.env` database connections are active for both `mysql` and `sqlsrv`.
- **IQ-CONF-03**: Verify `AuthenticateSession` middleware is registered in `bootstrap/app.php`.

## 4. Database Structure Verification
- **IQ-DB-01**: Verify `TE_AUDIT_TRAIL` contains `OLD_VALUES`, `NEW_VALUES`, `SIGNATURE_PURPOSE`, and `ESIGN_DATE`.
- **IQ-DB-02**: Verify `deleted_at` column exists in `te_0001`, `HR_0026`, and `HR_0027`.

## 5. Approval
*Installation verified by:* ____________________ *Date:* __________
