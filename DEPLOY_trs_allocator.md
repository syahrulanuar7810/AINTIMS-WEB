# Trial Server Deployment — Legacy TRS Allocator (Option A)

Deploy ONLY these 2 new files. No existing files were modified.

## Files to copy (preserve folder structure)
- app/Services/Training/LegacyTrsAllocator.php
- app/Console/Commands/TrsBackfill.php

## Quick deploy steps (on the trial server)
1. Copy the 2 files above into the same paths on the server.
2. Clear compiled caches so the new class + command register:
   ```
   php artisan optimize:clear
   ```
3. Verify the command is registered:
   ```
   php artisan list | grep trs:backfill
   ```
   Expect: "trs:backfill   Assign TRS on-demand ..."

## Smoke test (SAFE — read only, no writes)
Run a dry-run for an employee that has legacy records without TRS:
```
php artisan trs:backfill --emp=<EMPNO> --dry-run
```
- It prints a table of candidate records and the TRS that WOULD be assigned.
- Nothing is written in --dry-run mode.

## When you are ready to assign for real (per record, on-demand)
```
php artisan trs:backfill --title="<EXACT TITLE>" --date=YYYY-MM-DD
```
- Idempotent: re-running the same record does nothing (it already has a TRS).
- Writes: HR_0020.TopicNo, HR_0026 (session), HR_0027 (participant), TE_AUDIT_TRAIL (audit).
- Format: TRS{YY}xxxxx where YY = the training record's year.

## What is NOT enabled (deferred)
- No automatic hooks. Nothing runs by itself. The allocator only acts when you call the command.

## Rollback for a single assignment (if needed)
A wrong assignment can be reversed by:
1. Set HR_0020.TopicNo back to '' for that EmpNo+Title+Date (both MySQL + sqlsrv).
2. Delete HR_0026 WHERE TRS=<the TRS>.
3. Delete HR_0027 WHERE TRS=<the TRS>.
4. Delete TE_AUDIT_TRAIL WHERE ACTION_TYPE='ASSIGN_LEGACY_TRS' AND DESCRIPTION LIKE '%<TRS>%'.
