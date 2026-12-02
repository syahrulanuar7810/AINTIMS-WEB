<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Observation History — AIN Training</title>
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
            background: var(--bg-page); color: var(--text-main);
            min-height: 100vh;
            display: flex; flex-direction: column; align-items: center;
            padding: 16px 10px 48px;
        }
        .wrap { width: 100%; max-width: 560px; display: flex; flex-direction: column; gap: 12px; }
        .card { background: var(--card-bg); border: 1px solid var(--border); border-radius: var(--radius); padding: 18px; box-shadow: 0 2px 10px rgba(15,23,42,0.05); }

        /* ── Header ── */
        .page-header { text-align: center; padding: 18px; }
        .logo-badge {
            display: inline-flex; align-items: center; justify-content: center;
            width: 48px; height: 48px;
            background: linear-gradient(135deg,#eff6ff,#fff); border: 2px solid var(--accent-blue);
            border-radius: 12px; color: var(--accent-blue); font-size: 20px;
            margin-bottom: 8px; box-shadow: 0 4px 10px rgba(30,64,175,0.15);
        }
        .page-header h1 { font-size: 1.1rem; font-weight: 800; color: var(--text-main); }
        .page-header p  { font-size: 0.72rem; color: var(--text-muted); margin-top: 3px; font-weight: 500; }

        /* ── Session Info ── */
        .session-pill {
            display: inline-flex; align-items: center; gap: 6px;
            background: #eff6ff; color: var(--accent-blue);
            border: 1px solid #bfdbfe; border-radius: 20px;
            font-size: 0.75rem; font-weight: 700;
            padding: 4px 12px;
        }

        /* ── Observation Timeline ── */
        .timeline { display: flex; flex-direction: column; gap: 12px; }

        .obs-card {
            border: 1.5px solid var(--border);
            border-radius: 10px; overflow: hidden;
            transition: box-shadow .2s;
        }
        .obs-card:hover { box-shadow: 0 4px 14px rgba(15,23,42,0.09); }
        .obs-card.competent    { border-color: #4ade80; }
        .obs-card.not-competent{ border-color: #fcd34d; }

        .obs-header {
            display: flex; align-items: center; gap: 12px;
            padding: 12px 14px; cursor: pointer;
        }
        .obs-num-badge {
            min-width: 36px; height: 36px;
            border-radius: 8px; font-size: 0.9rem; font-weight: 800;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }
        .badge-pass { background: #dcfce7; color: var(--accent-green); }
        .badge-fail { background: #fef3c7; color: var(--accent-amber); }

        .obs-meta { flex: 1; }
        .obs-result-tag {
            font-size: 0.68rem; font-weight: 800; text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 3px 9px; border-radius: 20px;
            margin-bottom: 3px; display: inline-block;
        }
        .tag-competent  { background: #dcfce7; color: #166534; }
        .tag-not        { background: #fef3c7; color: #92400e; }
        .obs-date       { font-size: 0.72rem; color: var(--text-muted); font-weight: 500; }
        .obs-rate       { font-size: 1.2rem; font-weight: 800; flex-shrink: 0; }
        .rate-pass      { color: var(--accent-green); }
        .rate-fail      { color: var(--accent-amber); }

        /* ── Expandable checklist ── */
        .obs-body {
            padding: 0 14px 14px;
            display: none;
            animation: slideDown .2s ease;
        }
        .obs-body.open { display: block; }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-4px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .mini-table { width: 100%; border-collapse: collapse; }
        .mini-table th, .mini-table td {
            padding: 7px 8px; text-align: left; font-size: 0.75rem;
            border-bottom: 1px solid #f1f5f9;
        }
        .mini-table th { font-weight: 700; color: var(--text-muted); font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.05em; }
        .mini-table td { font-weight: 500; color: var(--text-main); }
        .mini-table tr:last-child td { border-bottom: none; }

        .tag-c  { display: inline-block; background: #dcfce7; color: #166534; padding: 2px 6px; border-radius: 4px; font-size: 0.65rem; font-weight: 700; }
        .tag-nc { display: inline-block; background: #fee2e2; color: #991b1b; padding: 2px 6px; border-radius: 4px; font-size: 0.65rem; font-weight: 700; }
        .tag-no { display: inline-block; background: #f1f5f9; color: #64748b;  padding: 2px 6px; border-radius: 4px; font-size: 0.65rem; font-weight: 700; }

        /* ── Empty State ── */
        .empty-state {
            text-align: center; padding: 32px 16px; color: var(--text-muted);
        }
        .empty-state i { font-size: 2.5rem; margin-bottom: 10px; display: block; opacity: .4; }
        .empty-state p { font-size: 0.85rem; }

        /* ── Action Buttons ── */
        .btn {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 10px 16px; border: none; border-radius: 8px;
            font-size: 0.8rem; font-weight: 700; cursor: pointer; text-decoration: none;
            transition: transform .15s;
        }
        .btn:active { transform: scale(0.97); }
        .btn-blue   { background: var(--accent-blue); color: #fff; }
        .btn-outline { background: transparent; border: 1.5px solid var(--border); color: var(--text-muted); }

        .section-label {
            font-size: 0.68rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.07em; color: var(--text-muted); margin-bottom: 12px;
        }
    </style>
</head>
<body>

<div class="wrap">

    <!-- Header -->
    <div class="card page-header">
        <div class="logo-badge"><i class="fas fa-history"></i></div>
        <h1>Observation History</h1>
        <p>Job Observation records for this trainee</p>
    </div>

    <!-- Session + Trainee Info -->
    @if($training || $trs)
    <div class="card">
        <div class="section-label"><i class="fas fa-info-circle" style="margin-right:5px;"></i>Session Info</div>
        <div style="display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
            <span class="session-pill"><i class="fas fa-calendar-check"></i> {{ $trs }}</span>
            @if($training)
            <span style="font-size:0.8rem; font-weight:600; color:var(--text-main);">{{ $training->TName }}</span>
            @endif
        </div>
        @if($empNo)
        <div style="margin-top:8px; font-size:0.75rem; color:var(--text-muted);">
            <i class="fas fa-user-graduate" style="margin-right:5px;"></i>Trainee: <strong>{{ $empNo }}</strong>
        </div>
        @endif
    </div>
    @endif

    <!-- Timeline -->
    <div class="card">
        <div class="section-label"><i class="fas fa-clipboard-list" style="margin-right:5px;"></i>
            {{ $observations->count() }} Observation(s) on Record
        </div>

        @if($observations->isEmpty())
        <div class="empty-state">
            <i class="fas fa-clipboard"></i>
            <p>No observations recorded yet for this trainee session.</p>
        </div>
        @else
        <div class="timeline">
            @foreach($observations as $obs)
            @php
                $isComp = $obs->overall_result === 'COMPETENT';
            @endphp
            <div class="obs-card {{ $isComp ? 'competent' : 'not-competent' }}">
                <div class="obs-header" onclick="toggleObs({{ $obs->id }})">
                    <div class="obs-num-badge {{ $isComp ? 'badge-pass' : 'badge-fail' }}">
                        #{{ $obs->observation_number }}
                    </div>
                    <div class="obs-meta">
                        <div class="obs-result-tag {{ $isComp ? 'tag-competent' : 'tag-not' }}">
                            {{ $isComp ? '✅ Competent' : '⚠️ Not Yet Competent' }}
                        </div>
                        <div class="obs-date">
                            <i class="fas fa-calendar-alt" style="margin-right:4px;"></i>
                            {{ $obs->evaluation_date->format('d M Y, H:i') }}
                        </div>
                        <div class="obs-date" style="margin-top:2px;">
                            <i class="fas fa-user-tie" style="margin-right:4px;"></i>
                            {{ $obs->supervisor_name ?? $obs->supervisor_emp_no }}
                            @if($obs->evaluation_location)
                            &nbsp;&middot;&nbsp;
                            <i class="fas fa-map-marker-alt" style="margin-right:4px;"></i>{{ $obs->evaluation_location }}
                            @endif
                        </div>
                    </div>
                    <div class="obs-rate {{ $isComp ? 'rate-pass' : 'rate-fail' }}">
                        {{ number_format($obs->compliance_rate, 0) }}%
                    </div>
                </div>
                <div class="obs-body" id="obs-{{ $obs->id }}">
                    @if($obs->supervisor_notes)
                    <div style="background:#f8fafc; border:1px solid var(--border); border-radius:6px; padding:8px 10px; margin-bottom:10px; font-size:0.75rem; color:var(--text-muted);">
                        <i class="fas fa-comment-alt" style="margin-right:4px;"></i>{{ $obs->supervisor_notes }}
                    </div>
                    @endif
                    <table class="mini-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Task</th>
                                <th>Result</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($obs->checklists as $item)
                            <tr>
                                <td style="color:var(--text-muted); font-size:0.7rem;">{{ $item->sort_order }}</td>
                                <td>
                                    {{ $item->task_description }}
                                    @if($item->remarks)
                                    <div style="font-size:0.68rem; color:var(--text-muted); margin-top:2px; font-style:italic;">
                                        <i class="fas fa-comment-dots"></i> {{ $item->remarks }}
                                    </div>
                                    @endif
                                </td>
                                <td>
                                    @if($item->result === 'COMPLIANT')
                                    <span class="tag-c">C</span>
                                    @elseif($item->result === 'NON_COMPLIANT')
                                    <span class="tag-nc">NC</span>
                                    @else
                                    <span class="tag-no">N/O</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div style="margin-top:10px; text-align:right;">
                        <a href="{{ url('/observation/result') }}/{{ $obs->id }}" class="btn btn-outline" style="font-size:0.72rem; padding:7px 12px;">
                            <i class="fas fa-external-link-alt"></i> Full Result Card
                        </a>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        @endif
    </div>

    <!-- Actions -->
    <div class="card" style="display:flex; gap:8px; flex-wrap:wrap;">
        <a href="{{ url('/observation') }}?trs={{ $trs }}" class="btn btn-blue">
            <i class="fas fa-plus"></i> New Observation
        </a>
        <a href="{{ url('/observation') }}" class="btn btn-outline">
            <i class="fas fa-home"></i> Back to Portal
        </a>
    </div>

</div>

<script>
function toggleObs(id) {
    const body = document.getElementById('obs-' + id);
    body.classList.toggle('open');
}
</script>

</body>
</html>
