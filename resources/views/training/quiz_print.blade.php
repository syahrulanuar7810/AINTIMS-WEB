<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Assessment Record - {{ $empNo }} - {{ $trs }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            margin: 0;
            padding: 20px;
            background: #f8fafc;
            color: #0f172a;
            font-size: 12px;
        }
        .page-container {
            max-width: 850px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            padding: 25px 30px;
            border-radius: 4px;
        }
        .no-print-bar {
            max-width: 850px;
            margin: 0 auto 15px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .btn-print {
            background-color: #004085;
            color: #ffffff;
            border: none;
            padding: 8px 18px;
            font-size: 13px;
            font-weight: bold;
            border-radius: 4px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-print:hover { background-color: #0369a1; }
        .btn-close-win {
            background-color: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
            padding: 8px 16px;
            font-size: 13px;
            font-weight: bold;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
        }

        /* Header */
        .doc-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2.5px solid #004085;
            padding-bottom: 12px;
            margin-bottom: 15px;
        }
        .header-left { display: flex; align-items: center; gap: 12px; }
        .header-left img.company-logo { height: 48px; object-fit: contain; }
        .header-title-box h1 {
            font-size: 15px;
            font-weight: 900;
            margin: 0;
            color: #004085;
            letter-spacing: 0.5px;
        }
        .header-title-box h2 {
            font-size: 10.5px;
            font-weight: 700;
            margin: 2px 0 0 0;
            color: #475569;
            text-transform: uppercase;
        }
        .header-right { display: flex; align-items: center; gap: 8px; }
        .circular-tnd-logo {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #004085;
            box-shadow: 0 2px 6px rgba(0,40,133,0.2);
        }

        /* Banner */
        .doc-banner {
            background-color: #004085;
            color: #ffffff;
            text-align: center;
            padding: 6px 10px;
            font-size: 13px;
            font-weight: 800;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            margin-bottom: 15px;
            border-radius: 3px;
        }

        /* Info Grid */
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
            font-size: 11px;
        }
        .info-table td {
            padding: 5px 8px;
            border: 1px solid #cbd5e1;
            vertical-align: middle;
        }
        .info-label {
            background-color: #f1f5f9;
            font-weight: 800;
            color: #004085;
            width: 16%;
            text-transform: uppercase;
            font-size: 10px;
        }
        .info-val {
            font-weight: 700;
            color: #0f172a;
            width: 34%;
        }

        /* Score Summary Box */
        .score-box {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #f8fafc;
            border: 2px solid #cbd5e1;
            border-radius: 4px;
            padding: 10px 15px;
            margin-bottom: 15px;
        }
        .score-item { text-align: center; }
        .score-item .label { font-size: 10px; text-transform: uppercase; font-weight: 800; color: #64748b; }
        .score-item .val { font-size: 18px; font-weight: 900; }
        .score-pass { color: #15803d; }
        .score-fail { color: #dc2626; }

        /* Questions Table */
        .q-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            font-size: 11px;
        }
        .q-table th {
            background-color: #004085;
            color: #ffffff;
            padding: 6px 8px;
            border: 1px solid #004085;
            text-align: left;
            font-weight: 800;
            font-size: 10.5px;
            text-transform: uppercase;
        }
        .q-table td {
            padding: 6px 8px;
            border: 1px solid #cbd5e1;
            vertical-align: top;
        }
        .q-table tr:nth-child(even) { background-color: #f8fafc; }

        /* Signatures */
        .sig-section {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin-top: 30px;
            page-break-inside: avoid;
        }
        .sig-box {
            flex: 1;
            border: 1px solid #94a3b8;
            border-radius: 4px;
            padding: 10px;
            height: 120px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .sig-title {
            font-size: 10px;
            font-weight: 800;
            color: #004085;
            text-transform: uppercase;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 3px;
        }
        .sig-line {
            border-top: 1px solid #0f172a;
            padding-top: 3px;
            font-size: 9.5px;
            font-weight: bold;
            color: #334155;
        }

        @media print {
            body { padding: 0; background: #ffffff; font-size: 11px; }
            .no-print-bar { display: none !important; }
            .page-container { border: none; box-shadow: none; padding: 0; max-width: 100%; }
        }
    </style>
</head>
<body>

<div class="no-print-bar">
    <div style="font-size: 14px; font-weight: 800; color: #004085;">
        <i class="bi bi-file-earmark-check-fill mr-1"></i> AUDITOR COMPLIANCE RECORD
    </div>
    <div style="display: flex; gap: 8px;">
        <button type="button" class="btn-print" onclick="window.print()">
            <i class="bi bi-printer-fill"></i> PRINT QUIZ ASSESSMENT SHEET
        </button>
        <button type="button" class="btn-close-win" onclick="window.close()">Close</button>
    </div>
</div>

<div class="page-container">
    <!-- Header -->
    <div class="doc-header">
        <div class="header-left">
            <img src="{{ asset('Logo_Ain_Baru.png') }}" alt="Ain Medicare" class="company-logo">
            <div class="header-title-box">
                <h1>AIN MEDICARE SDN. BHD.</h1>
                <h2>Administration &amp; Human Resource Division • Training And Development</h2>
            </div>
        </div>
        <div class="header-right">
            <img src="{{ asset('TND_logo.jpg') }}" alt="TND Logo" class="circular-tnd-logo">
        </div>
    </div>

    <div class="doc-banner">
        OFFICIAL TRAINING QUIZ ASSESSMENT &amp; EVALUATION RECORD (GMP AUDIT PACK)
    </div>

    @php
        $empName = trim($employee->EmpName ?? $employee->empname ?? 'Unknown');
        $deptCode = trim($employee->Dept ?? $employee->deptcode ?? '-');
        $secCode = trim($employee->Sec ?? $employee->seccode ?? '-');
        $post = trim($employee->Post ?? $employee->postcode ?? $employee->position ?? '-');
        $superCode = trim($employee->supercode ?? '-');
        $tTitle = trim($training->TName ?? 'Training Session');
        $tDate = $training && $training->TSDate ? \Carbon\Carbon::parse($training->TSDate)->format('d/M/Y') : '-';
        $trainer = trim($training->Trainer ?? 'Internal');

        $scorePct = $latestAttempt ? round($latestAttempt->percentage, 1) : 0;
        $isPass = $latestAttempt ? (strtoupper($latestAttempt->status ?? '') === 'PASSED' || $scorePct >= 80) : false;
        $subDate = $latestAttempt && $latestAttempt->submitted_at ? \Carbon\Carbon::parse($latestAttempt->submitted_at)->format('d/M/Y H:i:s') : '-';
    @endphp

    <!-- Candidate & Training Metadata -->
    <table class="info-table">
        <tr>
            <td class="info-label">Candidate Emp No</td>
            <td class="info-val" style="font-family: monospace; font-size: 12px; color: #004085;">{{ $empNo }}</td>
            <td class="info-label">Session Code (TRS)</td>
            <td class="info-val" style="font-family: monospace; font-size: 12px; color: #004085;">{{ $trs }}</td>
        </tr>
        <tr>
            <td class="info-label">Employee Name</td>
            <td class="info-val">{{ $empName }}</td>
            <td class="info-label">Training Title</td>
            <td class="info-val">{{ $tTitle }}</td>
        </tr>
        <tr>
            <td class="info-label">Department / Sec</td>
            <td class="info-val">{{ $deptCode }} / {{ $secCode }}</td>
            <td class="info-label">Training Date</td>
            <td class="info-val">{{ $tDate }}</td>
        </tr>
        <tr>
            <td class="info-label">Position / Grade</td>
            <td class="info-val">{{ $post }}</td>
            <td class="info-label">Trainer / Venue</td>
            <td class="info-val">{{ $trainer }} ({{ $training->Venue ?? 'N/A' }})</td>
        </tr>
        <tr>
            <td class="info-label">Supervisor Emp No</td>
            <td class="info-val">{{ $superCode }}</td>
            <td class="info-label">Assessment Submission</td>
            <td class="info-val">{{ $subDate }}</td>
        </tr>
    </table>

    <!-- Score & Trial Summary -->
    <div class="score-box">
        <div class="score-item">
            <div class="label">Assessment Result</div>
            <div class="val {{ $isPass ? 'score-pass' : 'score-fail' }}">
                <i class="bi {{ $isPass ? 'bi-check-circle-fill' : 'bi-x-circle-fill' }}"></i> {{ $isPass ? 'PASSED' : 'FAILED' }}
            </div>
        </div>
        <div class="score-item" style="border-left: 1px solid #cbd5e1; border-right: 1px solid #cbd5e1; padding: 0 25px;">
            <div class="label">Score Achieved</div>
            <div class="val {{ $isPass ? 'score-pass' : 'score-fail' }}" style="font-family: monospace;">
                {{ $scorePct }}%
            </div>
        </div>
        <div class="score-item" style="border-right: 1px solid #cbd5e1; padding-right: 25px;">
            <div class="label">Passing Requirement</div>
            <div class="val" style="color: #004085; font-family: monospace;">80.0%</div>
        </div>
        <div class="score-item">
            <div class="label">Quiz Trial Count</div>
            <div class="val" style="color: #b45309; font-family: monospace;">
                {{ $trialCount > 0 ? $trialCount : 1 }} {{ $trialCount > 1 ? 'TRIES' : 'TRY' }}
            </div>
        </div>
    </div>

    <!-- Questions Breakdown Table -->
    <div style="font-weight: 800; color: #004085; font-size: 11.5px; margin-bottom: 6px; text-transform: uppercase;">
        <i class="bi bi-list-ol mr-0.5"></i> Detailed Question Breakdown &amp; Audit Trail
    </div>
    <table class="q-table">
        <thead>
            <tr>
                <th style="width: 35px; text-align: center;">No.</th>
                <th>Question &amp; Evaluation Criteria</th>
                <th style="width: 140px; text-align: center;">Candidate's Answer</th>
                <th style="width: 140px; text-align: center;">Correct Answer</th>
                <th style="width: 75px; text-align: center;">Verdict</th>
            </tr>
        </thead>
        <tbody>
            @forelse($questions as $idx => $q)
                @php
                    $isCorrect = (bool)($q['is_correct'] ?? false);
                    $selected = trim($q['selected'] ?? '-');
                    $correct = trim($q['correct'] ?? '-');
                @endphp
                <tr>
                    <td style="text-align: center; font-weight: bold; color: #004085;">{{ $idx + 1 }}</td>
                    <td>
                        <div style="font-weight: bold; color: #0f172a; margin-bottom: 2px;">{{ $q['question'] ?? 'Question Item' }}</div>
                    </td>
                    <td style="text-align: center; font-weight: 700; color: {{ $isCorrect ? '#15803d' : '#dc2626' }};">
                        {{ $selected }}
                    </td>
                    <td style="text-align: center; font-weight: 700; color: #004085;">
                        {{ $correct }}
                    </td>
                    <td style="text-align: center;">
                        @if($isCorrect)
                            <span style="display: inline-block; padding: 2px 6px; background-color: #dcfce7; color: #15803d; border-radius: 3px; font-weight: 900; font-size: 10px;">
                                <i class="bi bi-check-lg"></i> PASS
                            </span>
                        @else
                            <span style="display: inline-block; padding: 2px 6px; background-color: #fef2f2; color: #dc2626; border-radius: 3px; font-weight: 900; font-size: 10px;">
                                <i class="bi bi-x-lg"></i> FAIL
                            </span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align: center; color: #64748b; font-style: italic; padding: 15px;">
                        No question breakdown details recorded for this candidate. Score was recorded via portal evaluation summary.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Auditor Signatures & Verification -->
    <div class="sig-section">
        <div class="sig-box">
            <div class="sig-title">Candidate Acknowledgement</div>
            <div class="sig-line">
                Name: {{ $empName }}<br>
                Date: {{ $subDate !== '-' ? substr($subDate, 0, 10) : '____/____/________' }}
            </div>
        </div>
        <div class="sig-box">
            <div class="sig-title">Trainer / Examiner Sign-Off</div>
            <div class="sig-line">
                Trainer: {{ $trainer }}<br>
                Date: ____/____/________
            </div>
        </div>
        <div class="sig-box">
            <div class="sig-title">TnD Department Verification &amp; Stamp</div>
            <div class="sig-line">
                Verified by: TnD Officer<br>
                Date: {{ date('d/m/Y') }}
            </div>
        </div>
    </div>
</div>

</body>
</html>
