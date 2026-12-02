=== AINTRIMS Integration ===
Contributors: ainmedicare
Tags: training, quiz, lms, aintrims, sync
Requires at least: 5.0
Tested up to: 6.7
Stable tag: 1.0.0
License: GPLv2 or later

A WordPress plugin to automatically sync completed self-service training quiz scores from AINEdu to the AINTRIMS master database.

== Description ==
This plugin bridges AINEdu with AINTRIMS:
- Automatically detects staff employee numbers upon quiz completion.
- Sends score, status, percentage, and completion timestamps to AINTRIMS via secure Bearer API.
- Updates the centralized Training Matrix in real time.

== Installation ==
1. Upload the `aintims-integration` folder to your `/wp-content/plugins/` directory on the AINEdu server.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Go to `Settings -> AINTRIMS Integration` in WP Admin.
4. Verify your API Endpoint and Token, and click 'Test Connection'.
5. When creating/editing a Quiz, fill in the 'AINTRIMS TRS Code' in the sidebar (e.g. TRS2600044).
