@extends('layouts.app')

@section('title', 'TMS Compliance Dashboard')

@section('content')
<style>
/* ── Gaya Papan Pemuka Pematuhan TMS ── */
:root {
    --tms-blue:   #1e40af;
    --tms-green:  #15803d;
    --tms-red:    #dc2626;
    --tms-amber:  #d97706;
    --tms-purple: #7c3aed;
    --tms-gray:   #64748b;
}

.tms-page { padding: 20px 24px 48px; max-width: 1400px; margin: 0 auto; }

/* ── Pengepala Halaman ── */
.tms-page-header {
    display: flex; align-items: center; justify-content: space-between;
    flex-wrap: wrap; gap: 12px;
    margin-bottom: 24px;
}
.tms-page-title { font-size: 1.35rem; font-weight: 800; color: #0f172a; letter-spacing: -0.02em; }
.tms-page-title span { color: var(--tms-blue); }
.tms-page-subtitle { font-size: 0.78rem; color: #64748b; margin-top: 2px; font-weight: 500; }

/* ── Bar Penapis ── */
.filter-bar {
    display: flex; align-items: center; gap: 8px; flex-wrap: wrap;
    background: #fff; border: 1px solid #e2e8f0; border-radius: 10px;
    padding: 10px 14px; margin-bottom: 20px;
    box-shadow: 0 1px 4px rgba(15,23,42,0.05);
}
.filter-bar label { font-size: 0.72rem; font-weight: 700; color: #64748b; }
.filter-bar select, .filter-bar input[type=date] {
    font-size: 0.8rem; font-weight: 600;
    border: 1.5px solid #e2e8f0; border-radius: 7px;
    padding: 6px 10px; color: #0f172a; background: #f8fafc; outline: none;
    transition: border-color .2s;
}
.filter-bar select:focus, .filter-bar input[type=date]:focus { border-color: var(--tms-blue); }
.filter-btn {
    padding: 7px 16px; background: var(--tms-blue); color: #fff;
    border: none; border-radius: 7px; font-size: 0.78rem; font-weight: 700;
    cursor: pointer; transition: opacity .15s;
}
.filter-btn:hover { opacity: .9; }

/* ── Baris Kad KPI ── */
.kpi-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(175px, 1fr));
    gap: 12px; margin-bottom: 24px;
}
.kpi-card {
    background: #fff; border: 1px solid #e2e8f0;
    border-radius: 12px; padding: 16px;
    box-shadow: 0 1px 6px rgba(15,23,42,0.05);
    display: flex; flex-direction: column; gap: 6px;
    transition: box-shadow .2s, transform .15s;
}
.kpi-card:hover { box-shadow: 0 4px 14px rgba(15,23,42,0.1); transform: translateY(-1px); }

.kpi-label {
    font-size: 0.65rem; font-weight: 700; text-transform: uppercase;
    letter-spacing: 0.07em; color: #64748b;
    display: flex; align-items: center; gap: 5px;
}
.kpi-label i { font-size: 0.7rem; }
.kpi-value { font-size: 2rem; font-weight: 800; line-height: 1; color: #0f172a; letter-spacing: -0.03em; }
.kpi-sub   { font-size: 0.68rem; color: #94a3b8; font-weight: 500; }
.kpi-bar   { height: 4px; border-radius: 2px; background: #f1f5f9; overflow: hidden; }
.kpi-bar-fill { height: 100%; border-radius: 2px; transition: width .6s ease; }

.kpi-blue   .kpi-label { color: var(--tms-blue); }
.kpi-blue   .kpi-value { color: var(--tms-blue); }
.kpi-green  .kpi-label { color: var(--tms-green); }
.kpi-green  .kpi-value { color: var(--tms-green); }
.kpi-red    .kpi-label { color: var(--tms-red); }
.kpi-red    .kpi-value { color: var(--tms-red); }
.kpi-amber  .kpi-label { color: var(--tms-amber); }
.kpi-amber  .kpi-value { color: var(--tms-amber); }
.kpi-purple .kpi-label { color: var(--tms-purple); }
.kpi-purple .kpi-value { color: var(--tms-purple); }

/* ── Grid Papan Pemuka ── */
.dash-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
    margin-bottom: 16px;
}
.dash-grid.three { grid-template-columns: 1fr 1fr 1fr; }
.dash-grid.full  { grid-template-columns: 1fr; }

@media (max-width: 900px) {
    .dash-grid, .dash-grid.three { grid-template-columns: 1fr; }
}

/* ── Kad Panel ── */
.panel {
    background: #fff; border: 1px solid #e2e8f0;
    border-radius: 12px;
    box-shadow: 0 1px 6px rgba(15,23,42,0.05);
    overflow: hidden;
}
.panel-header {
    padding: 14px 18px; border-bottom: 1px solid #f1f5f9;
    display: flex; align-items: center; justify-content: space-between;
}
.panel-title {
    font-size: 0.82rem; font-weight: 800; color: #0f172a;
    display: flex; align-items: center; gap: 7px;
}
.panel-title i { color: var(--tms-blue); font-size: 0.85rem; }
.panel-badge {
    font-size: 0.65rem; font-weight: 800; padding: 2px 8px;
    border-radius: 20px; background: #f1f5f9; color: #64748b;
}
.panel-badge.red   { background: #fee2e2; color: var(--tms-red); }
.panel-badge.amber { background: #fef3c7; color: var(--tms-amber); }
.panel-badge.green { background: #dcfce7; color: var(--tms-green); }
.panel-body { padding: 14px 18px; }

/* ── Status TEE Donut (Berasaskan CSS) ── */
.tee-status-row { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; }
.tee-stat-box {
    text-align: center; padding: 14px 8px;
    border-radius: 10px; border: 1px solid #e2e8f0;
}
.tee-stat-num   { font-size: 1.6rem; font-weight: 800; }
.tee-stat-label { font-size: 0.65rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; margin-top: 3px; }
.tee-pending  { background: #fffbeb; border-color: #fcd34d; }
.tee-pending  .tee-stat-num { color: var(--tms-amber); }
.tee-overdue  { background: #fef2f2; border-color: #fca5a5; }
.tee-overdue  .tee-stat-num { color: var(--tms-red); }
.tee-complete { background: #f0fdf4; border-color: #86efac; }
.tee-complete .tee-stat-num { color: var(--tms-green); }

.tee-completion-bar {
    margin-top: 14px; padding: 10px 12px;
    background: #f8fafc; border-radius: 8px; border: 1px solid #e2e8f0;
}
.tee-bar-label {
    display: flex; justify-content: space-between; align-items: center;
    font-size: 0.72rem; font-weight: 700; color: #64748b; margin-bottom: 6px;
}
.tee-bar-label span { color: var(--tms-green); }
.tee-bar-track { height: 8px; background: #e2e8f0; border-radius: 4px; overflow: hidden; }
.tee-bar-fill  { height: 100%; background: linear-gradient(90deg, var(--tms-green), #22c55e); border-radius: 4px; transition: width .8s ease; }

/* ── Senarai Pengesahan Sijil ── */
.cert-list { display: flex; flex-direction: column; gap: 8px; }
.cert-item {
    display: flex; align-items: center; gap: 10px;
    padding: 10px 12px; border: 1px solid #e2e8f0;
    border-radius: 8px; background: #f8fafc;
    transition: background .15s;
}
.cert-item:hover { background: #eff6ff; border-color: #bfdbfe; }
.cert-icon { font-size: 1.2rem; color: #94a3b8; flex-shrink: 0; }
.cert-info { flex: 1; min-width: 0; }
.cert-emp  { font-size: 0.78rem; font-weight: 700; color: #0f172a; }
.cert-meta { font-size: 0.68rem; color: #64748b; font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.cert-actions { display: flex; gap: 5px; flex-shrink: 0; }
.cert-btn {
    padding: 5px 10px; border-radius: 6px; font-size: 0.68rem; font-weight: 700;
    border: none; cursor: pointer; transition: opacity .15s;
    display: flex; align-items: center; gap: 4px;
}
.cert-btn:hover { opacity: .85; }
.cert-btn-dl   { background: #eff6ff; color: var(--tms-blue); }
.cert-btn-ok   { background: #dcfce7; color: var(--tms-green); }

/* ── Makluman Ujian Semula ── */
.resit-list { display: flex; flex-direction: column; gap: 8px; }
.resit-item {
    display: flex; align-items: center; gap: 10px;
    padding: 10px 12px; border-radius: 8px;
    border: 1px solid #fca5a5; background: #fef2f2;
}
.resit-num   { min-width: 28px; height: 28px; border-radius: 6px; background: #fee2e2; color: var(--tms-red); font-size: 0.7rem; font-weight: 800; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.resit-info  { flex: 1; }
.resit-emp   { font-size: 0.78rem; font-weight: 700; color: #0f172a; }
.resit-meta  { font-size: 0.68rem; color: #64748b; }
.resit-badge { font-size: 0.62rem; font-weight: 800; padding: 2px 7px; border-radius: 20px; background: #fee2e2; color: var(--tms-red); white-space: nowrap; flex-shrink: 0; }

/* ── Jadual Modul ── */
.module-table { width: 100%; border-collapse: collapse; font-size: 0.78rem; }
.module-table th {
    font-size: 0.65rem; font-weight: 700; text-transform: uppercase;
    letter-spacing: 0.05em; color: #64748b;
    padding: 8px 10px; text-align: left;
    border-bottom: 2px solid #f1f5f9;
}
.module-table td { padding: 9px 10px; border-bottom: 1px solid #f8fafc; }
.module-table tr:last-child td { border-bottom: none; }
.module-table tr:hover td { background: #f8fafc; }
.rate-pill {
    display: inline-flex; align-items: center; gap: 4px;
    padding: 3px 8px; border-radius: 20px; font-size: 0.68rem; font-weight: 800;
}
.rate-great  { background: #dcfce7; color: #166534; }
.rate-good   { background: #fffbeb; color: #92400e; }
.rate-poor   { background: #fef2f2; color: #991b1b; }
.rate-none   { background: #f1f5f9; color: #64748b; }

/* ── Bendera GMP ── */
.gmp-table { width: 100%; border-collapse: collapse; font-size: 0.78rem; }
.gmp-table th { font-size: 0.65rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; padding: 8px 10px; text-align: left; border-bottom: 2px solid #f1f5f9; }
.gmp-table td { padding: 8px 10px; border-bottom: 1px solid #f8fafc; }
.gmp-table tr:last-child td { border-bottom: none; }
.gmp-status { display: inline-block; font-size: 0.62rem; font-weight: 800; padding: 2px 7px; border-radius: 4px; }
.gmp-failed  { background: #fee2e2; color: #991b1b; }
.gmp-resit   { background: #fef3c7; color: #92400e; }
.gmp-inc     { background: #f1f5f9; color: #64748b; }

/* ── Keadaan Kosong ── */
.empty-panel { text-align: center; padding: 24px 16px; color: #94a3b8; }
.empty-panel i { font-size: 1.8rem; margin-bottom: 8px; display: block; }
.empty-panel p { font-size: 0.78rem; }

/* ── Label Bahagian ── */
.section-label-inline {
    font-size: 0.68rem; font-weight: 700; text-transform: uppercase;
    letter-spacing: 0.07em; color: #94a3b8;
    margin-bottom: 14px; margin-top: 8px; display: block;
}

/* ── Butang Muat Semula ── */
.btn-refresh {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 6px 12px; border: 1.5px solid #e2e8f0;
    border-radius: 7px; font-size: 0.72rem; font-weight: 700;
    color: #64748b; background: #f8fafc; cursor: pointer;
    transition: all .15s;
}
.btn-refresh:hover { background: var(--tms-blue); color: #fff; border-color: var(--tms-blue); }
</style>

<div class="tms-page">

    {{-- ══ PENGEPALA HALAMAN ══ --}}
    <div class="tms-page-header">
        <div>
            <div class="tms-page-title"><span>TMS</span> — Compliance Dashboard</div>
            <div class="tms-page-subtitle">
                <i class="fas fa-calendar-alt"></i>
                {{ $dateFrom }} to {{ $dateTo }} &nbsp;&middot;&nbsp;
                Last refreshed: {{ now()->format('d M Y, H:i') }}
            </div>
        </div>
        <div style="display:flex; gap:8px; align-items:center;">
            <button class="btn-refresh" onclick="location.reload()">
                <i class="fas fa-sync-alt"></i> Refresh
            </button>
        </div>
    </div>

    {{-- ══ BAR PENAPIS ══ --}}
    <form method="GET" action="{{ route('tms.compliance') }}" class="filter-bar">
        <label>From</label>
        <input type="date" name="date_from" value="{{ $dateFrom }}">
        <label>To</label>
        <input type="date" name="date_to" value="{{ $dateTo }}">
        <button type="submit" class="filter-btn"><i class="fas fa-filter"></i> Apply</button>
        <a href="{{ route('tms.compliance') }}" class="filter-btn" style="background:#64748b; text-decoration:none;">Reset</a>
    </form>

    {{-- ══ KAD KPI ══ --}}
    <div class="kpi-grid">
        <div class="kpi-card kpi-blue">
            <div class="kpi-label"><i class="fas fa-users"></i> Total Trainees</div>
            <div class="kpi-value">{{ number_format($stats['total']) }}</div>
            <div class="kpi-sub">In selected period</div>
        </div>
        <div class="kpi-card kpi-green">
            <div class="kpi-label"><i class="fas fa-check-circle"></i> Passed</div>
            <div class="kpi-value">{{ number_format($stats['passed']) }}</div>
            <div class="kpi-sub">{{ $stats['passRate'] }}% pass rate</div>
            <div class="kpi-bar"><div class="kpi-bar-fill" style="width:{{ $stats['passRate'] }}%; background:#15803d;"></div></div>
        </div>
        <div class="kpi-card kpi-red">
            <div class="kpi-label"><i class="fas fa-times-circle"></i> Failed</div>
            <div class="kpi-value">{{ number_format($stats['failed']) }}</div>
            <div class="kpi-sub">Require retraining</div>
        </div>
        <div class="kpi-card kpi-amber">
            <div class="kpi-label"><i class="fas fa-redo"></i> Re-sit Required</div>
            <div class="kpi-value">{{ number_format($stats['resit']) }}</div>
            <div class="kpi-sub">Pending re-assessment</div>
        </div>
        <div class="kpi-card kpi-purple">
            <div class="kpi-label"><i class="fas fa-certificate"></i> Certificates</div>
            <div class="kpi-value">{{ number_format($stats['withCert']) }}</div>
            <div class="kpi-sub">{{ number_format($stats['verified']) }} verified</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label" style="color:var(--tms-blue);"><i class="fas fa-clipboard-check"></i> TEE Completed</div>
            <div class="kpi-value">{{ $teeStats['completed'] }}</div>
            <div class="kpi-sub">of {{ $teeStats['total'] }} total ({{ $teeStats['completionRate'] }}%)</div>
            <div class="kpi-bar"><div class="kpi-bar-fill" style="width:{{ $teeStats['completionRate'] }}%; background:var(--tms-blue);"></div></div>
        </div>
    </div>

    {{-- ══ BARIS 1: Status TEE + Sijil Belum Selesai ══ --}}
    <div class="dash-grid" style="margin-bottom:16px;">

        {{-- Panel Status TEE --}}
        <div class="panel">
            <div class="panel-header">
                <div class="panel-title"><i class="fas fa-chart-pie"></i> TEE Evaluation Status</div>
                @if($teeStats['overdue'] > 0)
                <span class="panel-badge red"><i class="fas fa-exclamation-triangle"></i> {{ $teeStats['overdue'] }} OVERDUE</span>
                @elseif($teeStats['upcoming'] > 0)
                <span class="panel-badge amber"><i class="fas fa-clock"></i> {{ $teeStats['upcoming'] }} due soon</span>
                @else
                <span class="panel-badge green">All clear</span>
                @endif
            </div>
            <div class="panel-body">
                <div class="tee-status-row">
                    <div class="tee-stat-box tee-pending">
                        <div class="tee-stat-num">{{ $teeStats['pending'] }}</div>
                        <div class="tee-stat-label">Pending</div>
                    </div>
                    <div class="tee-stat-box tee-overdue">
                        <div class="tee-stat-num">{{ $teeStats['overdue'] }}</div>
                        <div class="tee-stat-label">Overdue</div>
                    </div>
                    <div class="tee-stat-box tee-complete">
                        <div class="tee-stat-num">{{ $teeStats['completed'] }}</div>
                        <div class="tee-stat-label">Completed</div>
                    </div>
                </div>
                <div class="tee-completion-bar">
                    <div class="tee-bar-label">
                        <span>Completion Rate</span>
                        <span>{{ $teeStats['completionRate'] }}%</span>
                    </div>
                    <div class="tee-bar-track">
                        <div class="tee-bar-fill" style="width:{{ $teeStats['completionRate'] }}%"></div>
                    </div>
                </div>
                @if($teeStats['upcoming'] > 0)
                <div style="margin-top:10px; padding:8px 10px; background:#fffbeb; border:1px solid #fcd34d; border-radius:7px; font-size:0.72rem; font-weight:600; color:#92400e;">
                    <i class="fas fa-bell" style="margin-right:4px;"></i>
                    {{ $teeStats['upcoming'] }} TEE(s) due within the next 14 days.
                </div>
                @endif
            </div>
        </div>

        {{-- Pengesahan Sijil Belum Selesai --}}
        <div class="panel">
            <div class="panel-header">
                <div class="panel-title"><i class="fas fa-file-certificate"></i> Pending Cert Verifications</div>
                @if($pendingCerts->count() > 0)
                <span class="panel-badge amber">{{ $pendingCerts->count() }} awaiting</span>
                @else
                <span class="panel-badge green">All verified</span>
                @endif
            </div>
            <div class="panel-body">
                @if($pendingCerts->isEmpty())
                <div class="empty-panel">
                    <i class="fas fa-check-circle" style="color:#15803d;"></i>
                    <p>No certificates pending verification.</p>
                </div>
                @else
                <div class="cert-list">
                    @foreach($pendingCerts->take(8) as $cert)
                    <div class="cert-item">
                        <div class="cert-icon"><i class="fas fa-file-pdf"></i></div>
                        <div class="cert-info">
                            <div class="cert-emp">{{ $cert['emp_no'] }} &nbsp;<span style="color:#64748b; font-weight:500;">{{ $cert['legacy_trs'] }}</span></div>
                            <div class="cert-meta">{{ $cert['module_title'] }} &middot; Uploaded {{ $cert['uploaded_at'] }}</div>
                        </div>
                        <div class="cert-actions">
                            <a href="{{ $cert['download_url'] }}" class="cert-btn cert-btn-dl" target="_blank" title="Download">
                                <i class="fas fa-download"></i>
                            </a>
                            <button class="cert-btn cert-btn-ok" onclick="verifyCert({{ $cert['id'] }}, this)" title="Mark Verified">
                                <i class="fas fa-check"></i>
                            </button>
                        </div>
                    </div>
                    @endforeach
                    @if($pendingCerts->count() > 8)
                    <div style="text-align:center; font-size:0.72rem; color:#64748b; padding:6px;">
                        +{{ $pendingCerts->count() - 8 }} more pending
                    </div>
                    @endif
                </div>
                @endif
            </div>
        </div>

    </div>

    {{-- ══ BARIS 2: Makluman Ujian Semula + Bendera GMP ══ --}}
    <div class="dash-grid" style="margin-bottom:16px;">

        {{-- Makluman Ujian Semula --}}
        <div class="panel">
            <div class="panel-header">
                <div class="panel-title"><i class="fas fa-exclamation-circle"></i> Overdue Re-sit Alerts</div>
                @php $resitCount = count($resitAlert); @endphp
                @if($resitCount > 0)
                <span class="panel-badge red">{{ $resitCount }} overdue</span>
                @else
                <span class="panel-badge green">None overdue</span>
                @endif
            </div>
            <div class="panel-body">
                @if(count($resitAlert) === 0)
                <div class="empty-panel">
                    <i class="fas fa-smile-beam" style="color:#15803d;"></i>
                    <p>No overdue re-sits. All trainees are on track.</p>
                </div>
                @else
                <div class="resit-list">
                    @foreach($resitAlert as $r)
                    <div class="resit-item">
                        <div class="resit-num"><i class="fas fa-redo"></i></div>
                        <div class="resit-info">
                            <div class="resit-emp">{{ $r['emp_no'] }}</div>
                            <div class="resit-meta">{{ $r['module_title'] }} &middot; {{ $r['legacy_trs'] }}</div>
                            <div class="resit-meta">Re-sits: {{ $r['resit_count'] }}
                                @if($r['resit_deadline']) &middot; Was due: {{ $r['resit_deadline'] }} @endif
                            </div>
                        </div>
                        @if($r['days_overdue'] !== null && $r['days_overdue'] > 0)
                        <div class="resit-badge">{{ $r['days_overdue'] }}d overdue</div>
                        @endif
                    </div>
                    @endforeach
                </div>
                @endif
            </div>
        </div>

        {{-- Bendera Pematuhan GMP --}}
        <div class="panel">
            <div class="panel-header">
                <div class="panel-title"><i class="fas fa-shield-alt"></i> GMP Compliance Flags</div>
                @php $gmpCount = count($gmpFlags); @endphp
                @if($gmpCount > 0)
                <span class="panel-badge red">{{ $gmpCount }} flagged</span>
                @else
                <span class="panel-badge green">Compliant</span>
                @endif
            </div>
            <div class="panel-body">
                @if(count($gmpFlags) === 0)
                <div class="empty-panel">
                    <i class="fas fa-shield-check" style="color:#15803d;"></i>
                    <p>No GMP compliance issues detected.</p>
                </div>
                @else
                <div style="overflow-x:auto;">
                    <table class="gmp-table">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Module</th>
                                <th>Status</th>
                                <th>Re-sits</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($gmpFlags as $flag)
                            <tr>
                                <td style="font-weight:700;">{{ $flag['emp_no'] }}</td>
                                <td style="max-width:160px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">{{ $flag['module_title'] }}</td>
                                <td>
                                    <span class="gmp-status {{ match($flag['status']) { 'FAILED' => 'gmp-failed', 'RE_SIT_REQUIRED' => 'gmp-resit', default => 'gmp-inc' } }}">
                                        {{ $flag['status'] }}
                                    </span>
                                </td>
                                <td style="font-weight:700; color:var(--tms-red);">{{ $flag['resit_count'] }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </div>
        </div>

    </div>

    {{-- ══ BARIS 3: Kadar Kelulusan Setiap Modul ══ --}}
    <div class="panel dash-grid full" style="margin-bottom:16px;">
        <div class="panel-header">
            <div class="panel-title"><i class="fas fa-chart-bar"></i> Per-Module Performance</div>
            <span class="panel-badge">{{ $moduleStats->count() }} active module(s)</span>
        </div>
        <div class="panel-body">
            @if($moduleStats->isEmpty())
            <div class="empty-panel">
                <i class="fas fa-database"></i>
                <p>No training data found for the selected period.</p>
            </div>
            @else
            <div style="overflow-x:auto;">
                <table class="module-table">
                    <thead>
                        <tr>
                            <th>Module</th>
                            <th>Type</th>
                            <th>Sessions</th>
                            <th>Total</th>
                            <th>Passed</th>
                            <th>Failed</th>
                            <th>Re-sit</th>
                            <th>Pass Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($moduleStats as $m)
                        @php
                            $rate = $m['pass_rate'];
                            $rateCls = $rate === null ? 'rate-none' : ($rate >= 80 ? 'rate-great' : ($rate >= 60 ? 'rate-good' : 'rate-poor'));
                        @endphp
                        <tr>
                            <td style="font-weight:700; max-width:200px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">{{ $m['title'] }}</td>
                            <td style="font-size:0.7rem; color:#64748b;">{{ $m['sub_type'] }}</td>
                            <td style="text-align:center;">{{ $m['sessions_count'] }}</td>
                            <td style="text-align:center; font-weight:700;">{{ $m['total'] }}</td>
                            <td style="text-align:center; color:var(--tms-green); font-weight:700;">{{ $m['passed'] }}</td>
                            <td style="text-align:center; color:var(--tms-red); font-weight:700;">{{ $m['failed'] }}</td>
                            <td style="text-align:center; color:var(--tms-amber); font-weight:700;">{{ $m['resit'] }}</td>
                            <td>
                                @if($rate !== null)
                                <span class="rate-pill {{ $rateCls }}">
                                    <i class="fas {{ $rate >= 80 ? 'fa-check' : ($rate >= 60 ? 'fa-minus' : 'fa-times') }}"></i>
                                    {{ $rate }}%
                                </span>
                                @else
                                <span class="rate-pill rate-none">—</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>
    </div>

</div>

<script>
const CSRF = document.querySelector('meta[name=csrf-token]')?.content;

async function verifyCert(userTrainingId, btn) {
    if (!confirm('Mark this certificate as verified? This will update the training record to PASSED.')) return;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

    try {
        const res = await fetch(`/tms/certificates/${userTrainingId}/verify`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({ verification_remarks: '' }),
        });
        const data = await res.json();

        if (data.success) {
            const item = btn.closest('.cert-item');
            item.style.transition = 'opacity .4s';
            item.style.opacity = '0';
            setTimeout(() => item.remove(), 400);
        } else {
            alert(data.message || 'Verification failed.');
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-check"></i>';
        }
    } catch(e) {
        alert('Network error. Please try again.');
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-check"></i>';
    }
}
</script>
@endsection
