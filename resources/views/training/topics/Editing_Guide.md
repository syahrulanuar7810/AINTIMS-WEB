# HG03 — Training Topic Master Manual Editing Guide

This guide is your direct reference when you need to manually edit, customize, or troubleshoot the **HG03** page (**Training Topic Master**).

---

## 🗂 File Structure Overview

All views and scripts for **HG03** are located in:  
📁 `resources/views/training/topics/`

```text
resources/views/training/topics/
├── index.blade.php                      # Main page shell & top action buttons (New, Edit, Save, Delete)
├── Editing_Guide.md                     # This reference guide
└── partials/
    ├── detail_tabs.blade.php            # [PRIMARY] Right side: Form cards, input fields, and all 3 tabs
    ├── sidebar_filter.blade.php         # Left side: Search input, Div/Dept filters, and listing container
    ├── topic_list_partial.blade.php     # Cards rendered inside the left topic list
    ├── modals.blade.php                 # All popup modal dialogs (Lookup, New OJT Code, Add Position)
    ├── styles.blade.php                 # High-Contrast Executive Light Mode CSS & styling
    └── scripts/
        ├── topic_master.blade.php       # [PRIMARY JS] Topic selection, cascading dropdowns, OJT filter, AJAX
        └── ojt_criteria.blade.php       # [TABLES JS] Position mapping (IN_0150H), SOP, and Trainer tables
```

---

## ⚡ Quick Reference: Which File Do I Open?

| What do you want to edit? | File to open |
| :--- | :--- |
| **Form fields, labels, layout, or tabs**<br>*(Topic No, Title, Category, Evaluation check boxes, Grade Mapping, Retraining Frequency, Position inline inputs)* | [`partials/detail_tabs.blade.php`](file:///c:/Development/AINTIMSystem/resources/views/training/topics/partials/detail_tabs.blade.php) |
| **Left-hand topics directory & filters**<br>*(Search box, Division/Dept dropdown filters, Topic count)* | [`partials/sidebar_filter.blade.php`](file:///c:/Development/AINTIMSystem/resources/views/training/topics/partials/sidebar_filter.blade.php) |
| **Popup Modals / Dialogs**<br>*(Topic Lookup modal, "Enter New OJT CODE NO." modal, Add Position modal)* | [`partials/modals.blade.php`](file:///c:/Development/AINTIMSystem/resources/views/training/topics/partials/modals.blade.php) |
| **Autofill, Cascading & OJT Filtering (JS)**<br>*(Selecting a topic, Div➔Dept cascade, OJT filtering by Div/Dept, Save/Edit toggles)* | [`partials/scripts/topic_master.blade.php`](file:///c:/Development/AINTIMSystem/resources/views/training/topics/partials/scripts/topic_master.blade.php) |
| **Position Mapping, SOP & Trainer Tables (JS)**<br>*(Adding/removing rows in Position table, SOP live search, Trainer list)* | [`partials/scripts/ojt_criteria.blade.php`](file:///c:/Development/AINTIMSystem/resources/views/training/topics/partials/scripts/ojt_criteria.blade.php) |
| **Colors, Fonts, Badges, Hover Effects (CSS)**<br>*(Listbox font sizes, table highlight colors, button transitions)* | [`partials/styles.blade.php`](file:///c:/Development/AINTIMSystem/resources/views/training/topics/partials/styles.blade.php) |
| **Top Action Buttons**<br>*(New, Edit, Save, Delete, Close buttons in header)* | [`index.blade.php`](file:///c:/Development/AINTIMSystem/resources/views/training/topics/index.blade.php) |

---

## 🔍 Detailed Breakdown of Key Files

### 1. `detail_tabs.blade.php` (Form HTML & Cards)
This is the main file containing the HTML structure of the right-hand panel:
- **Tab 1: Training Details (`#tab-details`)**
  - **Topic Information Card:** `#TopicNo`, `#Topic` (Title), `#Provider`, `#Trainer`.
  - **Evaluation Methods Card:** Checkboxes for Not Required (`#Eva_NR`), Practical Test (`#eva_prac`), Paper Test (`#Eva_Paper`), and On-Job Observation (`#eva_ojt`).
  - **Retraining Frequency Card:** Dropdown `#frequencySelect` (WR, 1Year, 2Year, 3Year, etc.) and dynamic badge container `#freqBadgeContainer`.
  - **Grade Mapping Card:** Toggle buttons (`HIDE` / `SHOW`) and checkboxes (`G1` through `G12`).
  - **Position & Org Scope Card (`IN_0150H`):**
    - Two-row layout:
      - Row 1 (Org Scope): Cascading inputs (`#app_div_select`, `#app_dept_select`, `#app_sec_select`, `#app_subsec_select`, `#app_unit_select`) and breadcrumb hint (`#orgScopeHint`).
      - Row 2 (Mapping & Date): Effective Date input (`#app_effdate_input`), designation select (`#app_position_select`), OJT listbox (`#app_ojt_input`), and inline `+ Add` button (`#btnAddAppDirect`).
    - Position table: `#positionTableBody` (includes Div, Dept, Sect, Sub, Unit, Position, OJT Code No., and Effective Date columns).
  - **Linked SOPs Card (`QA_0070`):** Live search input `#direct_sop_input`, square 3-dotted lookup button `#btnOpenSopLookupModal` (`...` opens `#modalSopMaster` to search active SOP master list with radio filters for SOP No / SOP Name), `+ Add` button (`#btnAddSopDirect`), and table `#tableSop`.
  - **Qualified Trainers Card:** Employee selector `#selTrainer`, `+ Add Trainer` button, and table `#trainerTableBody`.
- **Tab 2: Training Records History (`#tab-records`)**
  - Displays training sessions and completions history for the selected topic.
- **Tab 3: Change Training Title (`#tab-history`)**
  - Form to record revisions/updates to the topic title.

---

### 2. `topic_master.blade.php` (Primary JavaScript)
Controls the dynamic behavior of the page:
- `loadTopicDetails(topicNo, ojtCode)`: Performs AJAX request to `/training/topics/{topicNo}/edit` and fills all form cards.
- `populateDeptDropdown()`, `populateSecDropdown()`, `populateSubSecDropdown()`, `populateUnitDropdown()`: Manages cascading org scope.
- `filterAppOjtByScope()` & `populateTopicOjtListbox()`: Filters the `#app_ojt_input` listbox based on the selected `DIV` and `DEPT`.
- `enableEditMode()` / `cancelEditMode()`: Toggles fields between readonly/disabled and editable mode.
- `submitMainForm()`: Validates and posts changes to `/training/topics`.

---

### 3. `ojt_criteria.blade.php` (Table Data Scripts)
Manages the interactive data tables:
- `positionList`: Array holding all active position rows (`DivCode`, `DeptCode`, `SectCode`, `Position`, `OJTCodeNo`).
- `addPositionFromInlineRow()`: Reads inline scope inputs and appends to `positionList`.
- `removePosition(index)`: Removes a position row and updates the OJT scope filter.
- `sopList` & `trainerList`: Manages linked SOPs and trainers.

---

### 4. `styles.blade.php` (CSS Guidelines)
Adheres strictly to **High-Contrast Executive Light Mode**:
- **Backgrounds:** Clean white (`#ffffff`) or Aero Frosted Glass (`rgba(255, 255, 255, 0.85)`).
- **Text:** Deep Charcoal Ink Slate (`#0f172a` / `#000000`).
- **Primary Accent:** Solid Navy Blue (`#004085` / `#0369a1`).
- **Table Hover (HG08 Standard):** Skyblue highlight (`#e0f2fe`) with deep blue left border.
- **OJT Listbox Font Rule:** `#app_ojt_input` font size is strictly capped at `9.5px` so listbox options never exceed the form label size.

---

## 🛠 Related Backend Files (Controllers & Services)

If you need to edit backend data loading, saving, or organization structure:
- **Topic Controller:**  
  [`app/Http/Controllers/Training/TopicMasterController.php`](file:///c:/Development/AINTIMSystem/app/Http/Controllers/Training/TopicMasterController.php)
- **Organization Hierarchy Service:**  
  [`app/Services/OrganizationHierarchyService.php`](file:///c:/Development/AINTIMSystem/app/Services/OrganizationHierarchyService.php)  
  *(Generates Div ➔ Dept ➔ Section structure from active staff in `SY_0100`)*
- **Topic Model:**  
  [`app/Models/Tms/IN_0150M.php`](file:///c:/Development/AINTIMSystem/app/Models/Tms/IN_0150M.php)
- **Position Mapping Model:**  
  [`app/Models/Tms/IN_0150H.php`](file:///c:/Development/AINTIMSystem/app/Models/Tms/IN_0150H.php)
- **System Architecture & Data Flow Diagram (DFD):**  
  [`documentation/DFD_HG03_Training_Topic_Master.md`](file:///c:/Development/AINTIMSystem/documentation/DFD_HG03_Training_Topic_Master.md)

---

## 💡 Quick Tips for Manual Edits
1. After editing any Blade file (`.blade.php`), run `php artisan view:clear` if your changes don't appear immediately.
2. If you modify `OrganizationHierarchyService.php`, run `php artisan cache:clear` because the organization structure is cached for fast loading.
