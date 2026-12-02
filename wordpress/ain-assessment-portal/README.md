# AIN Assessment Portal

This is a **staging-only attendance, quiz and OJT pilot**, not a replacement for
the live portal. TEE links to its existing implementation. It does not change AIN Gate Keeper,
existing shortcodes, existing REST routes, or the HG08 QR destination.

The pilot shortcode is `[ain_assessment_attendance]`. Its REST routes use
`ain-assessment/v1/self-attendance`, not the existing `scwp/v1` namespace.
It reads the existing `aintims_sessions` roster and writes to the existing
`aintims_attendance` and `aintims_clock_events` tables, using the site's
WordPress prefix. It only accepts one unambiguous registered roster match.
Employee numbers are not authentication; this pilot does not by itself prove a
staff member's identity or secure the public portal.

The pilot quiz shortcode is `[ain_assessment_quiz]`; its routes are under
`ain-assessment/v1/quiz`. It reads existing quiz and session tables, grades on
the server, and saves attempts to the existing `aintims_quiz_attempts` table
for the current importer. It uses exact session TRS codes and requires an
unambiguous roster entry with a name. Test this against live quiz configurations
and employee data in staging before considering cutover. As in the original
portal, the displayed quiz time limit is not enforced by this pilot, and quiz
submissions do not have a retry idempotency key.

The pilot OJT shortcode is `[ain_assessment_ojt]`; its routes are under
`ain-assessment/v1/observation`. It uses the existing observation and template
tables and preserves the 1–4 scoring and 75% competency threshold. The
template table must exist and use InnoDB. Submitted criteria must match the
current template and the trainee must uniquely match the session roster.
Supervisor employee numbers alone do not authenticate the supervisor; the
pilot is not suitable for production until supervisor authorization is designed
and verified. Its synchronization routes require `X-API-Token`, while the
current Laravel importer uses the legacy routes without this pilot token.
Do not switch the importer or allow competing legacy template writers without a
coordinated cutover.

The `[ain_assessment_tee]` shortcode provides a link to the **existing
authenticated** Laravel TEE workflow; it does not collect or synchronize TEE
ratings in WordPress. An optional positive `?teid=...` opens that evaluation;
without an ID it opens the evaluation list. Set
`AIN_ASSESSMENT_TEE_APP_URL` in protected WordPress configuration to the
HTTPS base URL of the Laravel application, without a query string or fragment.
The evaluator must sign in to Laravel and satisfy its existing permissions.
This intentionally does not implement login-free TEE access.

## Staging prerequisites

- Restore a verified WordPress database **and files** backup into an isolated
  staging site. Do not connect staging to production databases or services.
- Install this directory as its own plugin. When an administrator loads a
  WordPress admin page, the clock installer may create the clock event table.
  The database account needs the appropriate privileges. Both attendance and
  event tables must use InnoDB. The installer does not change existing engines.
- Ensure Gate Keeper permits access to the staging pilot page and REST routes.
  Place the pilot shortcode on a separate page and supply a synthetic session
  as `?trs=...`. Do not replace the live shortcode or change HG08 yet.
- The clock history endpoint uses the existing nonempty
  `scwp_settings['api_token']` and `X-API-Token` contract; do not print or
  rotate the existing token without coordinating its other consumers. The
  Laravel clock importer currently points to the original `scwp/v1` route, so
  HG08 will **not** import pilot clock-outs until a coordinated cutover is made.
- Test IN, cancel, OUT, a new day, stale confirmation, duplicate requests,
  failure recovery, simultaneous scans, quiz grading and synchronization with
  synthetic data. The old
  attendance writer does not take the clock lock; do not run both writers for
  the same session during a production cutover.
- Compare the deployed Gate Keeper source and schemas with the staging copy,
  verify the backup can be restored, and plan route ownership, synchronization
  and rollback before any production change.

Compare the actual live quiz and OJT implementations and contracts before
migrating them. Login-free TEE requires a separately verified evaluator
authorization and synchronization contract; Laravel currently has multiple
TEE workflows with different rating scales.
