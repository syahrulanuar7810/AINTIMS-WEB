<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Observation Result — AIN Training</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-page:      #f1f5f9;
            --card-bg:      #ffffff;
            --accent-blue:  #1e40af;
            --accent-green: #15803d;
            --accent-amber: #d97706;
            --text-main:    #0f172a;
            --text-muted:   #4b5563;
            --border:       #cbd5e1;
            --radius:       10px;
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Inter', sans-serif; }
        body {
            background: var(--bg-page);
            min-height: 100vh;
            display: flex; flex-direction: column; align-items: center;
            padding: 16px 10px 48px;
            color: var(--text-main);
        }
        .wrap { width: 100%; max-width: 520px; display: flex; flex-direction: column; gap: 12px; }
        .card { background: var(--card-bg); border: 1px solid var(--border); border-radius: var(--radius); padding: 20px; box-shadow: 0 2px 10px rgba(15,23,42,0.05); }

        /* ── Result Hero ── */
        .result-hero {
            text-align: center;
            padding: 28px 20px;
        }
        .result-icon {
            width: 72px; height: 72px;
            border-radius: 50%;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 2rem; margin-bottom: 14px;
        }
        .icon-pass { background: #dcfce7; color: var(--accent-green); border: 3px solid #4ade80; }
        .icon-fail { background: #fef3c7; color: var(--accent-amber); border: 3px solid #fcd34d; }

        .result-title { font-size: 1.5rem; font-weight: 800; line-height: 1.2; margin-bottom: 4px; }
        .result-pass { color: var(--accent-green); }
        .result-fail { color: var(--accent-amber); }

        .result-rate {
            font-size: 3rem; font-weight: 800; letter-spacing: -0.03em; line-height: 1;
            margin: 12px 0 6px;
        }
        .result-sub { font-size: 0.8rem; color: var(--text-muted); font-weight: 500; }

        /* ── Stats Row ── */
        .stats-row {
            display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px;
            margin-top: 16px;
        }
        .stat-box {
            background: #f8fafc; border: 1px solid var(--border);
            border-radius: 8px; padding: 12px 8px; text-align: center;
        }
        .stat-num { font-size: 1.6rem; font-weight: 800; line-height: 1; }
        .stat-label { font-size: 0.65rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); margin-top: 3px; }
        .stat-green { color: var(--accent-green); }
        .stat-red   { color: #dc2626; }
        .stat-gray  { color: #64748b; }

        /* ── Info Card ── */
        .info-rows { display: flex; flex-direction: column; gap: 8px; }
        .info-row { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; }
        .info-key { font-size: 0.75rem; color: var(--text-muted); font-weight: 500; flex-shrink: 0; }
        .info-val { font-size: 0.78rem; font-weight: 700; color: var(--text-main); text-align: right; }

        /* ── Checklist Table ── */
        .section-label {
            font-size: 0.68rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.07em; color: var(--text-muted); margin-bottom: 12px;
        }
        .cl-item {
            display: flex; gap: 10px; padding: 10px;
            border: 1px solid var(--border); border-radius: 8px; margin-bottom: 7px;
        }
        .cl-item.compliant    { border-color: #86efac; background: #f0fdf4; }
        .cl-item.noncompliant { border-color: #fca5a5; background: #fef2f2; }
        .cl-item.notobserved  { background: #f8fafc; }

        .cl-icon { font-size: 1rem; flex-shrink: 0; margin-top: 1px; }
        .cl-icon.compliant    { color: var(--accent-green); }
        .cl-icon.noncompliant { color: #dc2626; }
        .cl-icon.notobserved  { color: #94a3b8; }

        .cl-task { font-size: 0.8rem; font-weight: 600; color: var(--text-main); line-height: 1.4; }
        .cl-remarks { font-size: 0.72rem; color: var(--text-muted); margin-top: 3px; font-style: italic; }

        .result-tag {
            display: inline-block; font-size: 0.62rem; font-weight: 700;
            text-transform: uppercase; letter-spacing: 0.05em;
            padding: 2px 7px; border-radius: 4px; margin-left: 6px;
        }
        .tag-c  { background: #dcfce7; color: #166534; }
        .tag-nc { background: #fee2e2; color: #991b1b; }
        .tag-no { background: #f1f5f9; color: #64748b; }

        /* ── Action Buttons ── */
        .btn-row { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 4px; }
        .btn {
            padding: 12px 8px; border: none; border-radius: 8px;
            font-size: 0.8rem; font-weight: 700; cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: 6px;
            transition: transform .15s, opacity .15s;
        }
        .btn:active { transform: scale(0.97); opacity: .9; }
        .btn-primary { background: var(--accent-blue); color: #fff; }
        .btn-outline  {
            background: transparent; color: var(--text-muted);
            border: 1.5px solid var(--border);
        }
        .btn-print {
            grid-column: 1 / -1;
            background: #004085; color: #fff;
        }

        @media print {
            body { background: #fff; padding: 0; }
            .btn-row, .no-print { display: none; }
            .wrap { max-width: 100%; }
        }
    </style>
</head>
<body>

<div class="wrap">

    @php
        $isCompetent = $observation->overall_result === 'COMPETENT';
        $c  = $observation->compliant_tasks;
        $nc = $observation->total_tasks - $c;
        $totalEvaluated = $observation->total_tasks;
        $rate = $observation->compliance_rate;
    @endphp

    <!-- ══ RESULT HERO ══ -->
    <div class="card result-hero">
        <div style="margin-bottom: 14px; text-align: center;">
            <div style="display: inline-flex; align-items: center; justify-content: center; padding: 6px 20px; background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
                <img src="{{ asset('Logo_Ain_Baru.png') }}" alt="AIN Medicare Logo" style="height: 40px; width: auto; object-fit: contain;">
            </div>
        </div>
        <div class="result-icon {{ $isCompetent ? 'icon-pass' : 'icon-fail' }}">
            @if($isCompetent)
                <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" fill="#15803d" viewBox="0 0 16 16" style="display: block;">
                    <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zm-3.97-3.03a.75.75 0 0 0-1.08.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l4.992-5.99a.75.75 0 0 0-.018-1.042z"/>
                </svg>
            @else
                <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" fill="#d97706" viewBox="0 0 16 16" style="display: block;">
                    <path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767L8.982 1.566zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5zm.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/>
                </svg>
            @endif
        </div>

        <div class="result-title {{ $isCompetent ? 'result-pass' : 'result-fail' }}">
            {{ $isCompetent ? 'Competent' : 'Not Yet Competent' }}
        </div>
        <p class="result-sub">Observation #{{ $observation->observation_number }} completed</p>

        <div class="result-rate" style="color: {{ $isCompetent ? 'var(--accent-green)' : 'var(--accent-amber)' }}">
            {{ number_format($rate, 0) }}%
        </div>
        <div class="result-sub">{{ $observation->ainedu_observation_id !== null ? 'Portal Weighted Score (75% passing)' : 'Compliance Rate' }}</div>

        <div class="stats-row">
            <div class="stat-box">
                <div class="stat-num stat-green">{{ $c }}</div>
                <div class="stat-label">Compliant</div>
            </div>
            <div class="stat-box">
                <div class="stat-num stat-red">{{ $nc }}</div>
                <div class="stat-label">Non-Compliant</div>
            </div>
            <div class="stat-box">
                <div class="stat-num stat-gray">{{ $observation->checklists->where('result','NOT_OBSERVED')->count() }}</div>
                <div class="stat-label">Not Observed</div>
            </div>
        </div>

        @if(!$isCompetent)
        <div style="margin-top:16px; background:#fffbeb; border:1px solid #fcd34d; border-radius:8px; padding:10px 12px; text-align:left;">
            <div style="font-size:0.75rem; font-weight:700; color:#92400e; margin-bottom:2px;">
                <i class="fas fa-redo" style="margin-right:4px;"></i>Re-Observation Required
            </div>
            <div style="font-size:0.7rem; color:#78350f;">
                {{ $observation->ainedu_observation_id !== null ? 'Review or re-observation may be required.' : 'A re-observation has been scheduled. The trainee must demonstrate all non-compliant tasks before the deadline.' }}
            </div>
        </div>
        @endif
    </div>

    <!-- ══ OBSERVATION DETAILS ══ -->
    <div class="card">
        <div class="section-label"><i class="fas fa-info-circle" style="margin-right:5px;"></i>Observation Details</div>
        <div class="info-rows">
            <div class="info-row">
                <span class="info-key">Training Session</span>
                <span class="info-val">{{ $observation->userTraining->legacy_trs ?? '—' }}</span>
            </div>
            <div class="info-row">
                <span class="info-key">Trainee</span>
                <span class="info-val">{{ $observation->userTraining->emp_no ?? '—' }}</span>
            </div>
            <div class="info-row">
                <span class="info-key">Supervisor</span>
                <span class="info-val">{{ $observation->supervisor_name ?? $observation->supervisor_emp_no }}</span>
            </div>
            <div class="info-row">
                <span class="info-key">Evaluation Date</span>
                <span class="info-val">{{ $observation->evaluation_date->format('d M Y, H:i') }}</span>
            </div>
            @if($observation->evaluation_location)
            <div class="info-row">
                <span class="info-key">Location</span>
                <span class="info-val">{{ $observation->evaluation_location }}</span>
            </div>
            @endif
            @if($observation->supervisor_notes)
            <div class="info-row" style="flex-direction:column; gap:4px;">
                <span class="info-key"><i class="fas fa-comment-alt" style="margin-right:4px;"></i>Supervisor Notes</span>
                <span style="font-size:0.78rem; color:var(--text-main); line-height:1.5; background:#f8fafc; border-radius:6px; padding:8px; border:1px solid var(--border);">
                    {{ $observation->supervisor_notes }}
                </span>
            </div>
            @endif
        </div>
    </div>

    <!-- ══ CHECKLIST DETAIL ══ -->
    <div class="card">
        <div class="section-label"><i class="fas fa-list-ul" style="margin-right:5px;"></i>Checklist Results</div>
        @foreach($observation->checklists as $item)
            @php
                $cls = match($item->result) {
                    'COMPLIANT'     => 'compliant',
                    'NON_COMPLIANT' => 'noncompliant',
                    default         => 'notobserved',
                };
                $tagCls = match($item->result) {
                    'COMPLIANT'     => 'tag-c',
                    'NON_COMPLIANT' => 'tag-nc',
                    default         => 'tag-no',
                };
                $tagText = match($item->result) {
                    'COMPLIANT'     => 'C',
                    'NON_COMPLIANT' => 'NC',
                    default         => 'N/O',
                };
                $iconCls = $cls;
                $iconName = match($item->result) {
                    'COMPLIANT'     => 'fa-check-circle',
                    'NON_COMPLIANT' => 'fa-times-circle',
                    default         => 'fa-eye-slash',
                };
            @endphp
            <div class="cl-item {{ $cls }}">
                <div class="cl-icon {{ $iconCls }}"><i class="fas {{ $iconName }}"></i></div>
                <div style="flex:1;">
                    <div class="cl-task">
                        {{ $item->sort_order }}. {{ $item->task_description }}
                        <span class="result-tag {{ $tagCls }}">{{ $tagText }}</span>
                        @if($item->portal_score !== null)
                            <span class="result-tag">{{ $item->portal_score }}/4</span>
                        @endif
                    </div>
                    @if($item->criteria)
                    <div class="cl-remarks"><i class="fas fa-info-circle"></i> {{ $item->criteria }}</div>
                    @endif
                    @if($item->remarks)
                    <div class="cl-remarks" style="color: #374151; font-style:normal; margin-top:4px;">
                        <i class="fas fa-comment-alt" style="margin-right:3px;"></i>{{ $item->remarks }}
                    </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <!-- ══ ACTIONS ══ -->
    <div class="card no-print">
        <div class="btn-row">
            <a href="{{ url('/observation') }}?trs={{ $observation->userTraining->legacy_trs ?? '' }}" class="btn btn-primary">
                <i class="fas fa-plus"></i> New Observation
            </a>
            <a href="{{ url('/observation/history') }}?trs={{ $observation->userTraining->legacy_trs ?? '' }}&emp_no={{ $observation->userTraining->emp_no ?? '' }}"
               class="btn btn-outline">
                <i class="fas fa-history"></i> View History
            </a>
            <button class="btn btn-print" onclick="window.print()">
                <i class="fas fa-print"></i> Print / Save PDF
            </button>
        </div>
    </div>

</div>

</body>
</html>
