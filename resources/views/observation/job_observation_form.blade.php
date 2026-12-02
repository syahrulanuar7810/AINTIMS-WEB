<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>JOB OBSERVATION & COMPETENCY ASSESSMENT FORM - AIN MEDICARE</title>
    <link href="https://fonts.googleapis.com/css2?family=Arial:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ── Reset & Screen Layout ── */
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            background-color: #64748b;
            color: #000000;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        /* ── Floating Top Toolbar ── */
        .no-print-toolbar {
            position: fixed;
            top: 12px;
            right: 16px;
            z-index: 9999;
            display: flex;
            align-items: center;
            gap: 8px;
            background: rgba(15, 23, 42, 0.92);
            backdrop-filter: blur(8px);
            padding: 8px 14px;
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.35);
            border: 1px solid rgba(255,255,255,0.15);
        }

        .toolbar-title {
            color: #f8fafc;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-right: 8px;
            padding-right: 12px;
            border-right: 1px solid rgba(255,255,255,0.25);
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .btn-tb {
            background: #1e293b;
            color: #ffffff;
            border: 1px solid #475569;
            padding: 6px 12px;
            font-size: 11px;
            font-weight: 700;
            border-radius: 5px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.15s ease;
            text-decoration: none;
        }

        .btn-tb:hover {
            background: #334155;
            border-color: #94a3b8;
            color: #ffffff;
        }

        .btn-tb-primary {
            background: #0284c7;
            border-color: #38bdf8;
            color: #ffffff;
        }

        .btn-tb-primary:hover {
            background: #0369a1;
            border-color: #7dd3fc;
        }

        .btn-tb-print {
            background: #004085;
            border-color: #60a5fa;
            color: #ffffff;
            padding: 6px 16px;
            font-size: 12px;
        }

        .btn-tb-print:hover {
            background: #002752;
            border-color: #93c5fd;
        }

        .btn-tb-save {
            background: #15803d;
            border-color: #4ade80;
            color: #ffffff;
            padding: 6px 16px;
            font-size: 12px;
            font-weight: 800;
            box-shadow: 0 2px 8px rgba(21, 128, 61, 0.4);
            cursor: pointer;
        }

        .btn-tb-save:hover {
            background: #166534;
            border-color: #86efac;
            color: #ffffff;
            box-shadow: 0 0 12px rgba(74, 222, 128, 0.6);
        }

        .btn-tb-save:disabled {
            background: #64748b;
            border-color: #94a3b8;
            opacity: 0.65;
            cursor: not-allowed;
            box-shadow: none;
        }

        .btn-tb-back {
            background: #334155;
            border-color: #64748b;
            color: #f8fafc;
            padding: 6px 14px;
            font-size: 11px;
            font-weight: 700;
        }

        .btn-tb-back:hover {
            background: #1e293b;
            border-color: #94a3b8;
            color: #ffffff;
        }

        .comment-input {
            width: 100%;
            min-height: 58px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            padding: 6px 8px;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8.5pt;
            color: #0f172a;
            box-sizing: border-box;
            border-radius: 4px;
            line-height: 1.4;
            resize: vertical;
        }

        .comment-input:focus {
            outline: none;
            border-color: #004085;
            background: #ffffff;
            box-shadow: 0 0 0 2px rgba(0, 64, 133, 0.15);
        }

        .bottom-action-bar {
            width: 210mm;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin: 0 auto 36px auto;
            padding: 14px 20px;
            background: rgba(15, 23, 42, 0.92);
            backdrop-filter: blur(8px);
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.3);
            border: 1px solid rgba(255,255,255,0.15);
        }

        /* Floating Toast / Notification */
        .assessment-toast {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 10000;
            padding: 12px 20px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
            font-weight: 700;
            box-shadow: 0 8px 24px rgba(0,0,0,0.25);
            transition: all 0.3s ease;
            transform: translateY(100px);
            opacity: 0;
            pointer-events: none;
        }
        .assessment-toast.show {
            transform: translateY(0);
            opacity: 1;
            pointer-events: auto;
        }
        .assessment-toast.success {
            background: #14532d;
            border: 1px solid #22c55e;
            color: #ffffff;
        }
        .assessment-toast.warning {
            background: #78350f;
            border: 1px solid #f59e0b;
            color: #ffffff;
        }
        .assessment-toast.error {
            background: #7f1d1d;
            border: 1px solid #ef4444;
            color: #ffffff;
        }

        .zoom-text {
            color: #cbd5e1;
            font-size: 11px;
            font-weight: 700;
            min-width: 44px;
            text-align: center;
        }

        /* ── Document Container ── */
        #zoom-wrapper {
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 60px 0 40px;
            transform-origin: top center;
            transition: transform 0.15s ease-out;
        }

        /* ── Page Sheet (Exact A4 Replica) ── */
        .sheet {
            width: 210mm;
            min-height: 297mm;
            padding: 14mm 18mm 14mm 18mm;
            background: #ffffff;
            box-shadow: 0 4px 25px rgba(0,0,0,0.25);
            margin-bottom: 24px;
            position: relative;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .sheet-content {
            flex-grow: 1;
        }

        /* ── Typography & General Styles ── */
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: 700; }
        .font-black { font-weight: 800; }

        /* Header Logo & Title */
        .doc-header {
            text-align: center;
            margin-bottom: 12px;
        }

        .doc-logo {
            height: 48px;
            max-width: 240px;
            object-fit: contain;
            display: block;
            margin: 0 auto 10px;
        }

        .doc-title {
            font-size: 13.5pt;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            margin: 0 0 10px;
            color: #000000;
        }

        /* Section Titles */
        .section-heading {
            font-size: 9.5pt;
            font-weight: 800;
            text-transform: uppercase;
            margin: 10px 0 4px;
            color: #000000;
        }

        .part-heading {
            font-size: 9.5pt;
            font-weight: 800;
            margin: 12px 0 5px;
            color: #000000;
            text-decoration: underline;
        }

        .objectives-text {
            font-size: 8.2pt;
            line-height: 1.45;
            text-align: justify;
            color: #000000;
            margin-bottom: 8px;
        }

        /* ── Tables ── */
        .form-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #000000;
            margin-bottom: 8px;
        }

        .form-table td, .form-table th {
            border: 1px solid #000000;
            padding: 3.5px 6px;
            font-size: 8.5pt;
            vertical-align: middle;
        }

        .form-table th {
            background-color: #000000 !important;
            color: #ffffff !important;
            font-weight: 700;
            text-align: center;
        }

        .form-table th.text-left {
            text-align: left;
        }

        .th-subcol {
            width: 20px;
            font-weight: 700;
        }

        .label-cell {
            font-weight: 700;
            color: #000000;
        }

        .input-text {
            font-weight: 700;
            color: #000000;
            font-size: 9pt;
        }

        /* Rubric Definition Table */
        .rubric-table th {
            padding: 4px 6px;
            font-size: 8pt;
        }

        .rubric-table td {
            font-size: 8pt;
            padding: 3px 6px;
            line-height: 1.35;
        }

        .rubric-score {
            font-size: 9pt;
            font-weight: 700;
            text-align: center;
        }

        .instruction-note {
            font-size: 8.2pt;
            font-style: italic;
            margin: 6px 0 4px;
            color: #000000;
        }

        /* Criteria Assessment Table */
        .criteria-table td {
            padding: 3.5px 6px;
            line-height: 1.3;
        }

        .criteria-num {
            font-weight: 700;
            text-align: center;
            font-size: 9pt;
            width: 28px;
        }

        .criteria-title {
            font-weight: 700;
            font-size: 8.5pt;
            color: #000000;
        }

        .criteria-desc {
            font-size: 7.8pt;
            color: #111111;
            margin-top: 1px;
            font-style: normal;
        }

        /* Interactive / Circled Score Bubbles */
        .score-box {
            text-align: center;
            width: 24px;
            padding: 2px !important;
        }

        .score-circle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            font-size: 8.5pt;
            font-weight: 600;
            color: #000000;
            cursor: pointer;
            user-select: none;
            transition: all 0.1s ease;
        }

        .score-circle:hover {
            background-color: #e2e8f0;
        }

        .score-circle.selected {
            border: 2px solid #000000 !important;
            font-weight: 800 !important;
            background-color: transparent !important;
        }

        /* Total Score Row */
        .total-score-label {
            text-align: right;
            font-weight: 800;
            font-size: 9pt;
            padding-right: 12px !important;
            background-color: #ffffff;
        }

        .total-score-value {
            text-align: center;
            font-weight: 800;
            font-size: 10pt;
            background-color: #ffffff;
        }

        /* Overall Assessment Checkboxes */
        .overall-box {
            margin: 10px 0 8px;
        }

        .overall-label {
            font-size: 9.5pt;
            font-weight: 800;
            margin-bottom: 5px;
        }

        .checkbox-row {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 4px;
            font-size: 8.8pt;
            color: #000000;
            cursor: pointer;
        }

        .chk-square {
            width: 14px;
            height: 14px;
            border: 1px solid #000000;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 900;
            line-height: 1;
            background: #ffffff;
        }

        .chk-square.checked::before {
            content: '✓';
            color: #000000;
            font-weight: 900;
        }

        /* Superior / Trainer Comments */
        .comment-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #000000;
            margin: 8px 0 10px;
        }

        .comment-table td {
            border: 1px solid #000000;
            padding: 4px 6px;
            vertical-align: top;
        }

        .comment-label {
            width: 130px;
            font-weight: 700;
            font-size: 8.5pt;
            color: #000000;
            line-height: 1.3;
        }

        .comment-content {
            font-size: 8.5pt;
            font-weight: 600;
            color: #000000;
            min-height: 48px;
            white-space: pre-wrap;
        }

        /* Part D: Approval */
        .approval-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #000000;
            margin-top: 4px;
        }

        .approval-table td {
            border: 1px solid #000000;
            padding: 4px 8px;
            font-size: 8.5pt;
            vertical-align: top;
            width: 50%;
        }

        .sig-block {
            height: 60px;
            display: flex;
            align-items: flex-end;
            padding-bottom: 4px;
        }

        .sig-meta {
            border-top: 1px solid #000000;
            padding-top: 4px;
            margin-top: 2px;
            font-size: 8.5pt;
        }

        /* Page Footer */
        .sheet-footer {
            text-align: center;
            font-size: 9pt;
            font-weight: 700;
            color: #000000;
            padding-top: 6px;
        }

        /* ── Exact Print Media Styling ── */
        @media print {
            @page {
                size: A4 portrait;
                margin: 12mm 15mm 12mm 15mm;
            }

            body {
                background: #ffffff !important;
                color: #000000 !important;
                padding: 0 !important;
                margin: 0 !important;
            }

            .no-print, .no-print-toolbar {
                display: none !important;
            }

            #zoom-wrapper {
                padding: 0 !important;
                margin: 0 !important;
                transform: none !important;
                width: 100% !important;
            }

            .sheet {
                width: 100% !important;
                min-height: auto !important;
                height: auto !important;
                padding: 0 !important;
                margin: 0 !important;
                box-shadow: none !important;
                border: none !important;
                background: transparent !important;
            }

            .sheet-break {
                page-break-before: always !important;
                break-before: page !important;
                margin-top: 0 !important;
                padding-top: 0 !important;
            }

            .form-table th {
                background-color: #000000 !important;
                color: #ffffff !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .score-circle.selected {
                border: 2px solid #000000 !important;
                background: transparent !important;
                font-weight: 900 !important;
            }

            .chk-square.checked::before {
                content: '✓' !important;
                color: #000000 !important;
            }

            .bottom-action-bar, .assessment-toast {
                display: none !important;
            }

            .comment-input {
                border: none !important;
                background: transparent !important;
                padding: 0 !important;
                resize: none !important;
                font-size: 8pt !important;
                color: #000000 !important;
                box-shadow: none !important;
            }
        }
    </style>
</head>
<body>

    <!-- Floating Action Toolbar (Hidden during Print) -->
    <div class="no-print-toolbar no-print">
        <div class="toolbar-title">
            <i class="fa-solid fa-clipboard-check" style="color: #38bdf8;"></i>
            <span>TND Assessment Form</span>
        </div>

        <button class="btn-tb" onclick="changeZoom(-0.1)" title="Zoom Out"><i class="fa-solid fa-minus"></i></button>
        <div class="zoom-text" id="zoom-level">100%</div>
        <button class="btn-tb" onclick="changeZoom(0.1)" title="Zoom In"><i class="fa-solid fa-plus"></i></button>
        <button class="btn-tb" onclick="resetZoom()" title="Reset Zoom">Reset</button>

        <div style="width: 1px; height: 18px; background: rgba(255,255,255,0.25); margin: 0 4px;"></div>

        @if(!empty($trs) || !empty($employeeNo))
            <a href="{{ route('observation.form', ['mode' => 'blank']) }}" class="btn-tb" title="View Blank Printable Template">
                <i class="fa-regular fa-file"></i> Blank Template
            </a>
        @endif

        <button class="btn-tb btn-tb-print" onclick="window.print()">
            <i class="fa-solid fa-print"></i> PRINT FORM
        </button>

        <div style="width: 1px; height: 18px; background: rgba(255,255,255,0.25); margin: 0 4px;"></div>

        @empty($portalObservation)
        <button type="button" class="btn-tb btn-tb-save" id="btn-save-top" onclick="saveAssessment()">
            <i class="fa-solid fa-floppy-disk"></i> SAVE ASSESSMENT
        </button>
        @endempty

        <button type="button" class="btn-tb btn-tb-back" id="btn-back-top" onclick="handleBackAction()">
            <i class="fa-solid fa-arrow-left"></i> Back
        </button>
    </div>

    <!-- Zoom & Print Wrapper -->
    <div id="zoom-wrapper">

        <!-- ═══════════════════════════════════════════════
             PAGE 1: PART A, PART B, PART C (CRITERIA 1 - 4)
             ═══════════════════════════════════════════════ -->
        <div class="sheet" id="page-1">
            <div class="sheet-content">

                <!-- Header Logo & Title -->
                <div class="doc-header">
                    <div style="display: flex; align-items: center; justify-content: center; gap: 16px; margin-bottom: 8px;">
                        <img src="{{ asset('Logo_Ain_Baru.png') }}" class="doc-logo" alt="AIN MEDICARE" style="height: 46px; width: auto; object-fit: contain;">
                        <img src="{{ asset('TND_logo.jpg') }}" alt="TND Logo" style="width: 48px; height: 48px; border-radius: 50%; object-fit: cover; box-shadow: 0 2px 6px rgba(0,40,133,0.18); border: 2px solid #ffffff;">
                    </div>
                    <div style="font-size: 11pt; font-weight: 900; color: #004085; letter-spacing: 0.5px; text-transform: uppercase; margin-bottom: 2px;">AIN MEDICARE SDN. BHD.</div>
                    <div style="font-size: 8.5pt; font-weight: 800; color: #475569; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Training and Development Department</div>
                    <h1 class="doc-title" style="margin-top: 4px;">JOB OBSERVATION &amp; COMPETENCY ASSESSMENT FORM</h1>
                </div>

                <!-- OBJECTIVES -->
                <div class="section-heading">OBJECTIVES</div>
                <p class="objectives-text">
                    To assess the level of understanding, knowledge, and competency of personnel in performing their assigned tasks.
                    The assessment includes the proper use of applicable computer systems, tools, and work processes in accordance
                    with the relevant SOP, Work Instruction, or established work procedure. This record provides documented
                    evidence of personnel competency and forms part of the personnel qualification requirements for the assigned Job
                    Description.
                </p>

                <!-- Part A: Employee Information -->
                <div class="part-heading">Part A: Employee Information</div>
                <table class="form-table">
                    <tr>
                        <td class="label-cell" style="width: 26%;">Employee Name</td>
                        <td class="input-text">{{ $employeeName ?? '' }}</td>
                    </tr>
                    <tr>
                        <td class="label-cell">Employee No.</td>
                        <td class="input-text">{{ $employeeNo ?? '' }}</td>
                    </tr>
                    <tr>
                        <td class="label-cell">Department</td>
                        <td class="input-text">{{ $department ?? '' }}</td>
                    </tr>
                    <tr>
                        <td class="label-cell">Section</td>
                        <td class="input-text">{{ $section ?? '' }}</td>
                    </tr>
                </table>

                <!-- Part B: Training Details -->
                <div class="part-heading">Part B: Training Details</div>
                <table class="form-table">
                    <tr>
                        <td colspan="2" style="padding-top: 4px; padding-bottom: 4px;">
                            <span class="label-cell">Training Title / Module: </span>
                            <span class="input-text" style="margin-left: 6px;">{{ $trainingTitle ?? '' }}</span>
                        </td>
                    </tr>
                    <tr>
                        <td style="width: 50%;">
                            <span class="label-cell">Date Start Observation: </span>
                            <span class="input-text">{{ $dateStart ?? '' }}</span>
                        </td>
                        <td style="width: 50%;">
                            <span class="label-cell">Time Start Observation: </span>
                            <span class="input-text">{{ $timeStart ?? '' }}</span>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <span class="label-cell">Date End Observation: </span>
                            <span class="input-text">{{ $dateEnd ?? '' }}</span>
                        </td>
                        <td>
                            <span class="label-cell">Time End Observation: </span>
                            <span class="input-text">{{ $timeEnd ?? '' }}</span>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <span class="label-cell">Total Day Observation: </span>
                            <span class="input-text">{{ $totalDays ?? '' }}</span>
                        </td>
                        <td>
                            <span class="label-cell">Total Time Observation: </span>
                            <span class="input-text">{{ $totalTime ?? '' }}</span>
                        </td>
                    </tr>
                </table>

                <!-- Part C: Assessment Criteria -->
                <div class="part-heading">Part C: Assessment Criteria</div>

                <!-- Rubric Rating Definition Table -->
                <table class="form-table rubric-table">
                    <thead>
                        <tr>
                            <th style="width: 8%;">Score</th>
                            <th style="width: 32%; text-align: left; padding-left: 8px;">Rating</th>
                            <th style="width: 60%; text-align: left; padding-left: 8px;">Definitions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="rubric-score">4</td>
                            <td class="font-bold">Exceeds Expectations</td>
                            <td>Performs the task correctly and independently with excellent understanding and minimal/no supervision.</td>
                        </tr>
                        <tr>
                            <td class="rubric-score">3</td>
                            <td class="font-bold">Meets Expectations</td>
                            <td>Performs the task correctly according to SOP/WI or established procedure with minimal guidance.</td>
                        </tr>
                        <tr>
                            <td class="rubric-score">2</td>
                            <td class="font-bold">Partially Meets Expectations</td>
                            <td>Performs the task with some errors or requires additional guidance/supervision.</td>
                        </tr>
                        <tr>
                            <td class="rubric-score">1</td>
                            <td class="font-bold">Does Not Meet Expectations</td>
                            <td>Unable to perform the task correctly and requires re-training before qualification.</td>
                        </tr>
                    </tbody>
                </table>

                <div class="instruction-note">Please circle the appropriate score.</div>

                <!-- Criteria Table (Items 1 to 4) -->
                <table class="form-table criteria-table">
                    <thead>
                        <tr>
                            <th style="width: 6%;">No.</th>
                            <th class="text-left" style="width: 74%; padding-left: 8px;">Assessment Criteria</th>
                            <th colspan="4" style="width: 20%;">Score</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Item 1 -->
                        <tr data-row="1">
                            <td class="criteria-num">1</td>
                            <td>
                                <div class="criteria-title">{{ $recordedCriteria[1]?->task_description ?? 'Understands the objective and purpose of the training' }}</div>
                                <div class="criteria-desc">{{ isset($recordedCriteria[1]) ? ($recordedCriteria[1]->criteria ?? '') : '(Employee can explain the purpose, objective and expected outcome of the task/process)' }}</div>
                            </td>
                            @for($s = 1; $s <= 4; $s++)
                                <td class="score-box">
                                    <span class="score-circle {{ ($scores[1] ?? null) == $s ? 'selected' : '' }}" @empty($portalObservation) onclick="selectScore(1, {{ $s }})" @endempty>{{ $s }}</span>
                                </td>
                            @endfor
                        </tr>

                        <!-- Item 2 -->
                        <tr data-row="2">
                            <td class="criteria-num">2</td>
                            <td>
                                <div class="criteria-title">{{ $recordedCriteria[2]?->task_description ?? 'Understands the process flow and work procedure' }}</div>
                                <div class="criteria-desc">{{ isset($recordedCriteria[2]) ? ($recordedCriteria[2]->criteria ?? '') : '(Employee can explain the sequence of activities and key steps required to perform the task)' }}</div>
                            </td>
                            @for($s = 1; $s <= 4; $s++)
                                <td class="score-box">
                                    <span class="score-circle {{ ($scores[2] ?? null) == $s ? 'selected' : '' }}" @empty($portalObservation) onclick="selectScore(2, {{ $s }})" @endempty>{{ $s }}</span>
                                </td>
                            @endfor
                        </tr>

                        <!-- Item 3 -->
                        <tr data-row="3">
                            <td class="criteria-num">3</td>
                            <td>
                                <div class="criteria-title">{{ $recordedCriteria[3]?->task_description ?? 'Performs the task according to the applicable SOP / Work Instruction' }}</div>
                                <div class="criteria-desc">{{ isset($recordedCriteria[3]) ? ($recordedCriteria[3]->criteria ?? '') : '(Employee performs the task correctly and follows the current approved SOP/WI or established work process)' }}</div>
                            </td>
                            @for($s = 1; $s <= 4; $s++)
                                <td class="score-box">
                                    <span class="score-circle {{ ($scores[3] ?? null) == $s ? 'selected' : '' }}" @empty($portalObservation) onclick="selectScore(3, {{ $s }})" @endempty>{{ $s }}</span>
                                </td>
                            @endfor
                        </tr>

                        <!-- Item 4 -->
                        <tr data-row="4">
                            <td class="criteria-num">4</td>
                            <td>
                                <div class="criteria-title">{{ $recordedCriteria[4]?->task_description ?? 'Demonstrates correct use of system, tools or equipment' }}</div>
                                <div class="criteria-desc">{{ isset($recordedCriteria[4]) ? ($recordedCriteria[4]->criteria ?? '') : '(Employee can correctly use the relevant system, equipment, tools or forms required to perform the task)' }}</div>
                            </td>
                            @for($s = 1; $s <= 4; $s++)
                                <td class="score-box">
                                    <span class="score-circle {{ ($scores[4] ?? null) == $s ? 'selected' : '' }}" @empty($portalObservation) onclick="selectScore(4, {{ $s }})" @endempty>{{ $s }}</span>
                                </td>
                            @endfor
                        </tr>
                    </tbody>
                </table>

            </div>

            <!-- Page 1 Footer -->
            <div class="sheet-footer">1</div>
        </div>

        <!-- ═══════════════════════════════════════════════
             PAGE 2: CRITERIA 5 - 10, TOTAL, OVERALL, PART D
             ═══════════════════════════════════════════════ -->
        <div class="sheet sheet-break" id="page-2">
            <div class="sheet-content">

                <!-- Header Logo on Page 2 -->
                <div class="doc-header" style="margin-bottom: 14px;">
                    <div style="display: flex; align-items: center; justify-content: center; gap: 16px;">
                        <img src="{{ asset('Logo_Ain_Baru.png') }}" class="doc-logo" alt="AIN MEDICARE" style="height: 38px; width: auto; object-fit: contain;">
                        <img src="{{ asset('TND_logo.jpg') }}" alt="TND Logo" style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover; box-shadow: 0 2px 6px rgba(0,40,133,0.18); border: 2px solid #ffffff;">
                    </div>
                </div>

                <!-- Criteria Table (Items 5 to 10 + Total Score) -->
                <table class="form-table criteria-table">
                    <thead>
                        <tr>
                            <th style="width: 6%;">No.</th>
                            <th class="text-left" style="width: 74%; padding-left: 8px;">Assessment Criteria</th>
                            <th colspan="4" style="width: 20%;">Score</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Item 5 -->
                        <tr data-row="5">
                            <td class="criteria-num">5</td>
                            <td>
                                <div class="criteria-title">{{ $recordedCriteria[5]?->task_description ?? 'Applies Good Documentation Practice (GDocP) and Data Integrity requirements' }}</div>
                                <div class="criteria-desc">{{ isset($recordedCriteria[5]) ? ($recordedCriteria[5]->criteria ?? '') : '(Employee records information accurately, completely, legibly and contemporaneously, where applicable)' }}</div>
                            </td>
                            @for($s = 1; $s <= 4; $s++)
                                <td class="score-box">
                                    <span class="score-circle {{ ($scores[5] ?? null) == $s ? 'selected' : '' }}" @empty($portalObservation) onclick="selectScore(5, {{ $s }})" @endempty>{{ $s }}</span>
                                </td>
                            @endfor
                        </tr>

                        <!-- Item 6 -->
                        <tr data-row="6">
                            <td class="criteria-num">6</td>
                            <td>
                                <div class="criteria-title">{{ $recordedCriteria[6]?->task_description ?? 'Completes the task accurately and within the required timeframe' }}</div>
                                <div class="criteria-desc">{{ isset($recordedCriteria[6]) ? ($recordedCriteria[6]->criteria ?? '') : '(Employee completes the assigned task correctly within the expected time without compromising quality or compliance)' }}</div>
                            </td>
                            @for($s = 1; $s <= 4; $s++)
                                <td class="score-box">
                                    <span class="score-circle {{ ($scores[6] ?? null) == $s ? 'selected' : '' }}" @empty($portalObservation) onclick="selectScore(6, {{ $s }})" @endempty>{{ $s }}</span>
                                </td>
                            @endfor
                        </tr>

                        <!-- Item 7 -->
                        <tr data-row="7">
                            <td class="criteria-num">7</td>
                            <td>
                                <div class="criteria-title">{{ $recordedCriteria[7]?->task_description ?? 'Demonstrates ability to identify and respond to errors/deviations' }}</div>
                                <div class="criteria-desc">{{ isset($recordedCriteria[7]) ? ($recordedCriteria[7]->criteria ?? '') : '(Employee knows what to do when an error, discrepancy, abnormal condition or deviation is identified, including escalation where required)' }}</div>
                            </td>
                            @for($s = 1; $s <= 4; $s++)
                                <td class="score-box">
                                    <span class="score-circle {{ ($scores[7] ?? null) == $s ? 'selected' : '' }}" @empty($portalObservation) onclick="selectScore(7, {{ $s }})" @endempty>{{ $s }}</span>
                                </td>
                            @endfor
                        </tr>

                        <!-- Item 8 -->
                        <tr data-row="8">
                            <td class="criteria-num">8</td>
                            <td>
                                <div class="criteria-title">{{ $recordedCriteria[8]?->task_description ?? 'Performs the task with minimal supervision' }}</div>
                                <div class="criteria-desc">{{ isset($recordedCriteria[8]) ? ($recordedCriteria[8]->criteria ?? '') : '(Employee is able to perform the task correctly with minimal guidance after training)' }}</div>
                            </td>
                            @for($s = 1; $s <= 4; $s++)
                                <td class="score-box">
                                    <span class="score-circle {{ ($scores[8] ?? null) == $s ? 'selected' : '' }}" @empty($portalObservation) onclick="selectScore(8, {{ $s }})" @endempty>{{ $s }}</span>
                                </td>
                            @endfor
                        </tr>

                        <!-- Item 9 -->
                        <tr data-row="9">
                            <td class="criteria-num">9</td>
                            <td>
                                <div class="criteria-title">{{ $recordedCriteria[9]?->task_description ?? 'Demonstrates understanding of safety and compliance requirements' }}</div>
                                <div class="criteria-desc">{{ isset($recordedCriteria[9]) ? ($recordedCriteria[9]->criteria ?? '') : '(Employee follows applicable safety, GMP, regulatory and departmental requirements related to the task)' }}</div>
                            </td>
                            @for($s = 1; $s <= 4; $s++)
                                <td class="score-box">
                                    <span class="score-circle {{ ($scores[9] ?? null) == $s ? 'selected' : '' }}" @empty($portalObservation) onclick="selectScore(9, {{ $s }})" @endempty>{{ $s }}</span>
                                </td>
                            @endfor
                        </tr>

                        <!-- Item 10 -->
                        <tr data-row="10">
                            <td class="criteria-num">10</td>
                            <td>
                                <div class="criteria-title">{{ $recordedCriteria[10]?->task_description ?? 'Overall competency demonstrated' }}</div>
                                <div class="criteria-desc">{{ isset($recordedCriteria[10]) ? ($recordedCriteria[10]->criteria ?? '') : '(Employee demonstrates sufficient knowledge, skill and understanding to perform the assigned task independently)' }}</div>
                            </td>
                            @for($s = 1; $s <= 4; $s++)
                                <td class="score-box">
                                    <span class="score-circle {{ ($scores[10] ?? null) == $s ? 'selected' : '' }}" @empty($portalObservation) onclick="selectScore(10, {{ $s }})" @endempty>{{ $s }}</span>
                                </td>
                            @endfor
                        </tr>

                        <!-- Total Score Row -->
                        <tr>
                            <td colspan="2" class="total-score-label">Total Score</td>
                            <td colspan="4" class="total-score-value" id="display-total-score">
                                {{ $totalScore ?? '' }}
                            </td>
                        </tr>
                    </tbody>
                </table>

                <!-- Overall Assessment -->
                <div class="overall-box">
                    <div class="overall-label">Overall Assessment:</div>
                    <div class="checkbox-row" @empty($portalObservation) onclick="toggleAssessment('competent')" @endempty>
                        <span class="chk-square {{ ($overallResult ?? '') === 'COMPETENT' || (empty($portalObservation) && ($totalScore ?? 0) >= 21 && ($totalScore ?? 0) <= 40) ? 'checked' : '' }}" id="chk-competent"></span>
                        <span>Competent – Meets / Exceeds Expectations @if(empty($portalObservation)) (Score 21 - 40) @endif</span>
                    </div>
                    <div class="checkbox-row" @empty($portalObservation) onclick="toggleAssessment('not_yet')" @endempty>
                        <span class="chk-square {{ ($overallResult ?? '') === 'NOT_YET_COMPETENT' || (empty($portalObservation) && ($totalScore ?? 0) > 0 && ($totalScore ?? 0) <= 20) ? 'checked' : '' }}" id="chk-not-yet"></span>
                        <span>Not Yet Competent – Re-training Required @if(empty($portalObservation)) (Score 1 - 20) @endif</span>
                    </div>
                </div>

                <!-- Superior / Trainer comment Box -->
                <table class="comment-table">
                    <tr>
                        <td class="comment-label">Superior / Trainer comment:</td>
                        <td class="comment-content" style="min-height: 52px; padding: 4px 6px;">
                            @if(!empty($portalObservation))
                                <div class="comment-input" style="white-space: pre-wrap;">{{ $supervisorComments }}</div>
                            @else
                                <textarea id="supervisor_comments" class="comment-input" rows="3" placeholder="Enter superior / trainer comments or observations here..." oninput="markDirty()">{{ $supervisorComments ?? '' }}</textarea>
                            @endif
                        </td>
                    </tr>
                </table>

                <!-- Part D: Approval -->
                <div class="part-heading" style="margin-top: 14px;">Part D: Approval</div>
                <table class="approval-table">
                    <tr>
                        <td>
                            <div class="font-bold">Checked by:</div>
                            <div class="sig-block">
                                @if(!empty($checkedByName) && !empty($checkedByDate))
                                    <div style="font-size: 7.5pt; color: #1e293b; font-style: italic;">
                                        {{ !empty($portalObservation) ? 'Submitted via AINEdu' : 'Digitally verified via AINTRIMS' }}
                                    </div>
                                @endif
                            </div>
                            <div class="sig-meta">
                                <div><span class="font-bold">Name: </span><span class="input-text" id="checked_by_name_display">{{ $checkedByName ?: (auth()->user()?->EmpName ?? auth()->user()?->name ?? '') }}</span></div>
                                <div style="margin-top: 2px;"><span class="font-bold">Date: </span><span class="input-text" id="checked_by_date_display">{{ $checkedByDate ?: date('d/m/Y') }}</span></div>
                            </div>
                        </td>
                        <td>
                            <div class="font-bold">Approved by:</div>
                            <div class="sig-block">
                                @if(!empty($approvedByName) && !empty($approvedByDate))
                                    <div style="font-size: 7.5pt; color: #1e293b; font-style: italic;">
                                        Digitally approved via AINTRIMS
                                    </div>
                                @endif
                            </div>
                            <div class="sig-meta">
                                <div><span class="font-bold">Name: </span><span class="input-text">{{ $approvedByName ?? '' }}</span></div>
                                <div style="margin-top: 2px;"><span class="font-bold">Date: </span><span class="input-text">{{ $approvedByDate ?? '' }}</span></div>
                            </div>
                        </td>
                    </tr>
                </table>

            </div>

            <!-- Page 2 Footer -->
            <div class="sheet-footer">2</div>
        </div>

        @foreach(array_chunk(array_slice($recordedCriteria ?? [], 10, null, true), 4, true) as $page => $items)
            <div class="sheet sheet-break">
                <div class="sheet-content">
                    <div class="part-heading">Part C: Assessment Criteria (continued)</div>
                    <table class="criteria-table">
                        <thead>
                            <tr><th>No.</th><th>Assessment criteria</th><th>Score</th></tr>
                        </thead>
                        <tbody>
                            @foreach($items as $order => $item)
                                <tr>
                                    <td class="criteria-num">{{ $order }}</td>
                                    <td>
                                        <div class="criteria-title">{{ $item->task_description }}</div>
                                        <div class="criteria-desc">{{ $item->criteria }}</div>
                                    </td>
                                    <td class="score-box">{{ $scores[$order] ?? '' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="sheet-footer">{{ $page + 3 }}</div>
            </div>
        @endforeach

    </div>

    <!-- Bottom Action Bar (Hidden during Print) -->
    <div class="bottom-action-bar no-print">
        @empty($portalObservation)
        <button type="button" class="btn-tb btn-tb-save" onclick="saveAssessment()" style="padding: 10px 24px; font-size: 13px;">
            <i class="fa-solid fa-floppy-disk"></i> SAVE ASSESSMENT
        </button>
        @endempty
        <button type="button" class="btn-tb btn-tb-print" onclick="window.print()" style="padding: 10px 20px; font-size: 13px;">
            <i class="fa-solid fa-print"></i> PRINT FORM
        </button>
        <button type="button" class="btn-tb btn-tb-back" onclick="handleBackAction()" style="padding: 10px 20px; font-size: 13px;">
            <i class="fa-solid fa-arrow-left"></i> Close / Back
        </button>
    </div>

    <!-- Feedback Toast -->
    <div id="assessment-toast" class="assessment-toast">
        <i id="toast-icon" class="fa-solid fa-circle-check"></i>
        <span id="toast-message">Assessment saved</span>
    </div>

    <!-- Script for Interactive Circling, Total Score, Save & Zoom -->
    <script>
        let currentZoom = 1.0;
        let isDirty = false;
        let isSaving = false;
        const currentTrs = "{{ (!empty($trs) && $trs !== '-') ? $trs : 'DIRECT-KEYIN' }}";
        const currentEmpNo = "{{ $employeeNo ?? '' }}";
        const scores = {};
        @if(!empty($scores))
            (function() {
                const raw = {!! json_encode($scores) !!};
                if (Array.isArray(raw)) {
                    raw.forEach((val, idx) => {
                        if (val !== null && val !== undefined && idx > 0) scores[idx] = parseInt(val);
                    });
                } else if (typeof raw === 'object' && raw !== null) {
                    Object.keys(raw).forEach(k => {
                        if (raw[k] !== null && raw[k] !== undefined && k !== '0') scores[k] = parseInt(raw[k]);
                    });
                }
            })();
        @endif

        function markDirty() {
            isDirty = true;
        }

        // Warn user before leaving page if there are unsaved changes
        window.addEventListener('beforeunload', function(e) {
            if (isDirty && !isSaving) {
                e.preventDefault();
                e.returnValue = 'You have unsaved assessment changes. Are you sure you want to leave?';
                return e.returnValue;
            }
        });

        function changeZoom(delta) {
            currentZoom = Math.min(Math.max(currentZoom + delta, 0.5), 2.0);
            applyZoom();
        }

        function resetZoom() {
            currentZoom = 1.0;
            applyZoom();
        }

        function applyZoom() {
            const wrapper = document.getElementById('zoom-wrapper');
            if (wrapper) {
                wrapper.style.transform = `scale(${currentZoom})`;
            }
            const label = document.getElementById('zoom-level');
            if (label) {
                label.innerText = Math.round(currentZoom * 100) + '%';
            }
        }

        function selectScore(row, score) {
            markDirty();
            const rowElem = document.querySelector(`tr[data-row="${row}"]`);
            if (!rowElem) return;

            const circles = rowElem.querySelectorAll('.score-circle');
            circles.forEach(c => {
                if (parseInt(c.innerText.trim()) === score) {
                    if (c.classList.contains('selected')) {
                        c.classList.remove('selected');
                        delete scores[row];
                    } else {
                        c.classList.add('selected');
                        scores[row] = score;
                    }
                } else {
                    c.classList.remove('selected');
                }
            });

            recalculateTotal();
        }

        function recalculateTotal() {
            let total = 0;
            let answeredCount = 0;
            for (let i = 1; i <= 10; i++) {
                if (scores[i]) {
                    total += parseInt(scores[i]);
                    answeredCount++;
                }
            }

            const totalDisplay = document.getElementById('display-total-score');
            if (totalDisplay) {
                totalDisplay.innerText = answeredCount > 0 ? total : '';
            }

            const chkComp = document.getElementById('chk-competent');
            const chkNotYet = document.getElementById('chk-not-yet');

            if (chkComp && chkNotYet) {
                if (answeredCount > 0) {
                    if (total >= 21) {
                        chkComp.classList.add('checked');
                        chkNotYet.classList.remove('checked');
                    } else {
                        chkComp.classList.remove('checked');
                        chkNotYet.classList.add('checked');
                    }
                } else {
                    chkComp.classList.remove('checked');
                    chkNotYet.classList.remove('checked');
                }
            }
        }

        function toggleAssessment(type) {
            markDirty();
            const chkComp = document.getElementById('chk-competent');
            const chkNotYet = document.getElementById('chk-not-yet');
            if (type === 'competent') {
                chkComp.classList.toggle('checked');
                chkNotYet.classList.remove('checked');
            } else {
                chkNotYet.classList.toggle('checked');
                chkComp.classList.remove('checked');
            }
        }

        function showToast(type, message) {
            const toast = document.getElementById('assessment-toast');
            const icon = document.getElementById('toast-icon');
            const msg = document.getElementById('toast-message');
            if (!toast || !icon || !msg) return;

            toast.className = `assessment-toast show ${type}`;
            msg.innerText = message;
            if (type === 'success') {
                icon.className = 'fa-solid fa-circle-check';
            } else if (type === 'warning') {
                icon.className = 'fa-solid fa-triangle-exclamation';
            } else {
                icon.className = 'fa-solid fa-circle-xmark';
            }

            setTimeout(() => {
                toast.classList.remove('show');
            }, 3500);
        }

        async function saveAssessment() {
            if (!currentEmpNo) {
                showToast('error', 'Cannot save blank form template. Valid Trainee Employee No. required.');
                return;
            }

            // Validate all 10 criteria
            let answeredCount = 0;
            let total = 0;
            for (let i = 1; i <= 10; i++) {
                if (scores[i]) {
                    answeredCount++;
                    total += parseInt(scores[i]);
                }
            }

            if (answeredCount < 10) {
                showToast('warning', `Please score all 10 criteria before saving (currently ${answeredCount}/10 completed).`);
                return;
            }

            const overallResult = (total >= 21) ? 'COMPETENT' : 'NOT_YET_COMPETENT';
            const comments = (document.getElementById('supervisor_comments')?.value || '').trim();

            const saveBtns = document.querySelectorAll('.btn-tb-save');
            saveBtns.forEach(b => {
                b.disabled = true;
                b.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> SAVING...';
            });

            isSaving = true;

            const cleanScores = {};
            for (let i = 1; i <= 10; i++) {
                if (scores[i] !== undefined && scores[i] !== null) {
                    cleanScores[i] = parseInt(scores[i]);
                }
            }

            const payload = {
                trs: currentTrs || 'DIRECT-KEYIN',
                emp_no: currentEmpNo,
                topic: "{{ addslashes($trainingTitle ?? '') }}",
                scores: cleanScores,
                total_score: total,
                overall_result: overallResult,
                supervisor_comments: comments,
                supervisor_emp_no: "{{ auth()->user()?->EmpNo ?? '' }}",
                supervisor_name: "{{ auth()->user()?->EmpName ?? auth()->user()?->name ?? '' }}"
            };

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            try {
                const response = await fetch("{{ route('observation.form.save') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token
                    },
                    body: JSON.stringify(payload)
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    isDirty = false;
                    saveBtns.forEach(b => {
                        b.innerHTML = '<i class="fa-solid fa-check"></i> SAVED!';
                        b.style.background = '#15803d';
                    });

                    showToast('success', `Assessment Saved! Status: ${overallResult} (${total}/40). Closing tab...`);

                    // Send notification to opener window (HG08 tab) so it refreshes the roster seamlessly
                    if (window.opener && !window.opener.closed) {
                        try {
                            window.opener.postMessage({
                                type: 'ASSESSMENT_SAVED',
                                trs: currentTrs,
                                emp_no: currentEmpNo,
                                overall_result: overallResult,
                                total_score: total
                            }, '*');
                            window.opener.focus();
                        } catch(e) {
                            console.warn('Opener postMessage error:', e);
                        }
                    }

                    // Smoothly close this assessment form tab after 1.2 seconds
                    setTimeout(() => {
                        window.close();
                    }, 1200);

                } else {
                    throw new Error(data.message || 'Failed to save assessment');
                }
            } catch (err) {
                console.error('Save assessment error:', err);
                showToast('error', err.message || 'Failed to save assessment.');
                saveBtns.forEach(b => {
                    b.disabled = false;
                    b.innerHTML = '<i class="fa-solid fa-floppy-disk"></i> SAVE ASSESSMENT';
                });
            } finally {
                isSaving = false;
            }
        }

        function handleBackAction() {
            if (isDirty) {
                if (!confirm('You have unsaved changes in this assessment form. Are you sure you want to close without saving?')) {
                    return;
                }
            }

            isDirty = false;

            // Activate opener (HG08) and close this tab
            if (window.opener && !window.opener.closed) {
                try {
                    window.opener.focus();
                } catch(e) {}
            }

            window.close();

            // Fallback if browser blocks script window.close() (e.g. opened directly without window.open)
            setTimeout(() => {
                if (window.history.length > 1) {
                    window.history.back();
                }
            }, 250);
        }
    </script>
</body>
</html>

