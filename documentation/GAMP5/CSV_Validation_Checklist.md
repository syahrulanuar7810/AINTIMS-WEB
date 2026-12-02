# Computer System Validation (CSV) Checklist — TEE System

This document is the human-readable Markdown companion to the [CSV_Validation_Checklist.csv](file:///c:/Development/laravel-trainingeva/documentation/GAMP5/CSV_Validation_Checklist.csv) file. 

While the `.csv` file is designed to be opened in spreadsheet software like **Microsoft Excel** or **Google Sheets** for interactive tracking and sign-off, this Markdown file provides a clean, visual representation of the validated requirements directly in your code editor.

---

## 📋 Validation Checklist

| Requirement ID | Category | Requirement Description | Test Case Reference | Test Procedure | Expected Result | Actual Result | Status |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **URS-REG-01** | Regulatory | Automated Audit Trail | OQ-AUD-01 | Trigger a record insert or modify action in TEE records | Audit trail record automatically captured in audit table with user ID, timestamp, old and new values | Audit trail records successfully created in audit logs with all values | <span style="color:#2ecc71; font-weight:bold;">🟢 PASSED</span> |
| **URS-REG-03** | Regulatory | Electronic Signatures | OQ-SIG-01 | Submit a final verification and close request as T&D coordinator | Re-authentication password prompt is displayed and validated against legacy SY_0050 table before saving | E-Sign verification re-authenticated successfully using plain-text SY_0050 matching | <span style="color:#2ecc71; font-weight:bold;">🟢 PASSED</span> |
| **URS-REG-04** | Regulatory | Soft Deletes | OQ-DAT-01 | Execute delete on an evaluation record | Record is not permanently deleted from database; `deleted_at` is updated | Record preserved with soft-delete timestamp. Data remains immutable | <span style="color:#2ecc71; font-weight:bold;">🟢 PASSED</span> |
| **URS-FUN-01** | Data Sync | Sync Legacy Records | OQ-SYNC-01 | Verify table mirror synchronization from MSSQL legacy connection to local MySQL | MySQL HR_0020 mirror is populated with new records without modifying existing evaluations | Sync commands query, transfer, and lock tables successfully without overwrite cycle | <span style="color:#2ecc71; font-weight:bold;">🟢 PASSED</span> |
| **URS-FUN-02** | Access Control | Access Hierarchy & Menu | OQ-SEC-02 | Log in with Access Level 01 or 02 and navigate system | All restricted menu choices remain visible but display locked icons and are non-clickable | Restricted routes returned 403; Lock badge display rendered with muted opacity | <span style="color:#2ecc71; font-weight:bold;">🟢 PASSED</span> |
| **URS-FUN-07** | Aesthetics | Deep Obsidian Theme | OQ-THEME-01 | Change themes and check Topic Repo grid items | System transitions from light grey mode to dark obsidian, cards border glow orange on hover | Theme transition state persists smoothly with glowing orange highlights on interactive cards | <span style="color:#2ecc71; font-weight:bold;">🟢 PASSED</span> |
| **URS-FUN-08** | Data Formatting | Standardize Uppercase Records | PQ-CAPS-01 | Search for staff history, topic repo list, and attendee list | All training topics, participant names, dept codes, and status fields display in uppercase only | All values converted by `mb_strtoupper` in controller and forced to uppercase by CSS `text-transform` | <span style="color:#2ecc71; font-weight:bold;">🟢 PASSED</span> |
| **URS-FUN-09** | Data Formatting | Small-Letter Email Exemption | PQ-CAPS-02 | Inspect supervisor email in Staff Finder display card | Supervisor email displays in small letters / lowercase | Email input field remained completely in small letters, ignoring uppercase rule | <span style="color:#2ecc71; font-weight:bold;">🟢 PASSED</span> |

---

## 🚀 How to Use the CSV and Markdown Files

### Option A: Open Interactive spreadsheet (Recommended for QA Sign-Off)
1. Open your Windows **File Explorer** and navigate to `c:\Development\laravel-trainingeva\documentation\GAMP5\`.
2. Double-click the file named **`CSV_Validation_Checklist.csv`**.
3. It will automatically open in **Microsoft Excel** (or LibreOffice Calc / Google Sheets).
4. You can now use Excel's native features to **filter by category**, **sort by status**, **add validation signatures**, or **export to PDF** for formal audit submission.

### Option B: View directly in your IDE (Recommended for Developers)
1. Open the companion Markdown file: **[CSV_Validation_Checklist.md](file:///c:/Development/laravel-trainingeva/documentation/GAMP5/CSV_Validation_Checklist.md)**.
2. Toggle your IDE's **Markdown Preview Mode** (e.g., `Ctrl + Shift + V` in VS Code).
3. The raw text will render into a beautiful, high-contrast, structured table with badges representing test outcomes.
