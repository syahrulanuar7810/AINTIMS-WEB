@extends('layouts.app')

@section('title', 'My Training Dashboard — Regular Staff View')

@section('styles')
<style>
    /* Papan Pemuka Logam Titanium Kontras Ultra Tinggi */
    body {
        background: linear-gradient(135deg, #cbd5e1 0%, #94a3b8 50%, #64748b 100%) !important;
        color: #0f172a !important;
        overflow-x: hidden;
        min-height: 100vh;
    }

    .user-db-wrapper {
        background: transparent;
        min-height: calc(100vh - 65px);
        padding: 0px 15px 15px 15px;
        margin-top: 3px;
        color: #0f172a;
        font-family: 'Roboto Condensed', 'Arial Narrow', Arial, sans-serif !important;
    }

    .user-db-wrapper input,
    .user-db-wrapper select,
    .user-db-wrapper textarea,
    .user-db-wrapper button,
    .user-db-wrapper table,
    .user-db-wrapper div,
    .user-db-wrapper span,
    .user-db-wrapper td,
    .user-db-wrapper th,
    .user-db-wrapper a {
        font-family: 'Roboto Condensed', 'Arial Narrow', Arial, sans-serif !important;
    }

    /* Bar Pengepala Ucapan Atas & Penukar Peranan - Pengepala Titanium */
    .user-top-bar {
        background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
        border: 1px solid #475569;
        border-radius: 8px;
        padding: 6px 14px;
        margin-bottom: 8px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        color: #f8fafc;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.25), inset 0 1px 0 rgba(255, 255, 255, 0.15);
    }

    /* Kad Profil — Kad Titanium */
    .profile-card-col1 {
        background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        border: 1px solid #94a3b8;
        border-radius: 8px;
        padding: 6px 12px;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08), inset 0 1px 0 rgba(255, 255, 255, 0.8);
        position: relative;
    }

    .profile-card-col1::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 4px;
        height: 100%;
        background: linear-gradient(180deg, #004085 0%, #002752 100%);
        border-top-left-radius: 8px;
        border-bottom-left-radius: 8px;
    }

    .info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 8px;
        margin-top: 10px;
        background: linear-gradient(180deg, #f8fafc 0%, #edf2f7 100%);
        padding: 10px 14px;
        border-radius: 6px;
        border: 1px solid #cbd5e1;
    }

    .info-item {
        display: flex;
        flex-direction: column;
    }

    .info-item .label {
        font-size: 10px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #334155;
        font-weight: 800;
        margin-bottom: 2px;
    }

    .info-item .value {
        font-size: 12.5px;
        font-weight: 800;
        color: #0f172a;
        word-break: break-word;
    }

    /* Kad Ringkasan KPI — Jubin Perak Titanium */
    .kpi-card {
        background: linear-gradient(135deg, #ffffff 0%, #f1f5f9 100%);
        border: 1px solid #94a3b8;
        border-radius: 8px;
        padding: 4px 8px;
        transition: all 0.25s ease-in-out;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
        max-width: 150px;
        min-height: 48px;
        margin: 0 auto;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .kpi-card:hover {
        border-color: #ef4444;
        transform: translateY(-2px);
        box-shadow: 0 0 15px rgba(239, 68, 68, 0.35), 0 4px 10px rgba(0,0,0,0.1);
    }

    .kpi-title {
        font-size: 10px !important;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        color: var(--text-muted, #64748b);
        font-weight: 700 !important;
        white-space: nowrap !important;
    }

    .kpi-value {
        font-size: 10px !important;
        font-weight: 700 !important;
        line-height: 1.2;
        margin-top: 1px;
    }

    /* Panel Jadual Sejarah Latihan — Panel Titanium */
    .history-card {
        background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        border: 1px solid #94a3b8;
        border-radius: 10px;
        padding: 14px 18px;
        box-shadow: 0 10px 25px rgba(15, 23, 42, 0.1), inset 0 1px 0 rgba(255, 255, 255, 0.9);
    }

    .history-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        margin-top: 8px;
    }

    .history-table th {
        background-color: #cbd5e1;
        color: #0f172a;
        font-size: 11.5px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        font-weight: 800;
        padding: 9px 12px;
        border-bottom: 2px solid #64748b;
    }

    .history-table td {
        padding: 9px 12px;
        font-size: 12.5px;
        color: #0f172a;
        border-bottom: 1px solid #cbd5e1;
        vertical-align: middle;
    }

    .history-table tbody tr {
        transition: all 0.15s ease-in-out;
        cursor: pointer;
    }

    .history-table tbody tr:hover {
        background-color: #e0f2fe !important;
        box-shadow: inset 4px 0 0 #004085 !important;
    }

    .history-table tbody tr:hover td {
        color: #004085 !important;
    }

    /* Lencana Status */
    .badge-verified {
        background: #d1fae5;
        color: #047857;
        border: 1px solid #6ee7b7;
        padding: 3px 8px;
        border-radius: 4px;
        font-size: 10.5px;
        font-weight: 800;
    }

    .badge-pending {
        background: #fef3c7;
        color: #b45309;
        border: 1px solid #fcd34d;
        padding: 3px 8px;
        border-radius: 4px;
        font-size: 10.5px;
        font-weight: 800;
    }

    .badge-category {
        background: #e0f2fe;
        color: #004085;
        border: 1px solid #7dd3fc;
        padding: 3px 8px;
        border-radius: 3px;
        font-size: 10px;
        font-weight: 800;
        text-transform: uppercase;
    }

    .badge-score {
        background: #f3e8ff;
        color: #6b21a8;
        border: 1px solid #c084fc;
        padding: 3px 8px;
        border-radius: 4px;
        font-size: 11.5px;
        font-weight: 900;
        font-family: monospace;
    }

    /* Butang Tindakan */
    .btn-detail {
        background-color: #e0f2fe;
        color: #004085;
        border: 1px solid #004085;
        padding: 3px 10px;
        font-size: 11px;
        font-weight: 800;
        border-radius: 4px;
        transition: all 0.2s ease;
    }

    .btn-detail:hover {
        background-color: #004085;
        color: #ffffff;
        border-color: #004085;
        box-shadow: 0 2px 6px rgba(2, 132, 199, 0.3);
    }

    /* Kawalan Penomboran Halaman */
    .pag-btn {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        color: #0f172a;
        font-size: 11px;
        font-weight: 700;
        padding: 3px 10px;
        border-radius: 4px;
        transition: all 0.2s ease;
    }

    .pag-btn:hover:not(:disabled) {
        background: #004085;
        color: #ffffff;
        border-color: #004085;
    }

    .pag-btn:disabled {
        opacity: 0.4;
        cursor: not-allowed;
    }

    /* Butang Tutup Modal — Bingkai Merah Berongga dengan Isian Merah Apabila Dituding */
    .btn-close-modal-danger {
        background-color: transparent !important;
        border: 2px solid #dc2626 !important;
        color: #dc2626 !important;
        font-weight: 800 !important;
        font-size: 13.5px !important;
        padding: 7px 28px !important;
        border-radius: 6px !important;
        transition: all 0.25s ease-in-out !important;
    }

    .btn-close-modal-danger:hover {
        background-color: #dc2626 !important;
        color: #ffffff !important;
        border-color: #dc2626 !important;
        box-shadow: 0 4px 14px rgba(220, 38, 38, 0.28) !important;
    }
</style>
@endsection

@section('content')
<div class="user-db-wrapper">
    @php
        $clientIp = request()->ip();
        $host = gethostbyaddr($clientIp);
        $workstation = ($host !== $clientIp) ? explode('.', $host)[0] : $clientIp;
        if (in_array(strtolower($workstation), ['localhost', '127', '::1', '127.0.0.1'])) {
            $workstation = gethostname();
        }
        $workstation = strtoupper($workstation);
    @endphp
    
    <!-- Panel Profil Pengguna Selamat Datang ke AINTRIMS Warisan -->
    <div class="card shadow-sm" style="background: #ffffff !important; border: 1.5px solid #64748b !important; border-radius: 6px !important; margin-bottom: 10pt !important; box-shadow: 0 4px 14px rgba(15, 23, 42, 0.12) !important; overflow: hidden;">
        <div class="card-header py-1.5 px-3 d-flex justify-content-between align-items-center" style="background: linear-gradient(90deg, #0f172a 0%, #004085 50%, #0f172a 100%) !important; border-bottom: 2px solid #ea580c !important; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.15) !important;">
            <span class="font-weight-bold text-uppercase text-white" style="font-size: 11px; letter-spacing: 0.5px; text-shadow: 0 1px 2px rgba(0,0,0,0.6);"><i class="bi bi-person-badge-fill text-info mr-1.5"></i> Welcome to AINTRIMS</span>
            <div class="d-flex align-items-center" style="gap: 5px;">
                @if(($userProfile->access_level ?? 1) >= 3 || (auth()->user()->getALevel('TEVAL') ?? 1) >= 3)
                    <a href="{{ route('dashboard.switch', 'admin') }}" target="aintims_dashboard" class="btn-hg08-view" style="width: 110px;">ADMIN VIEW</a>
                @endif
                <span class="btn-hg08-view" style="width: 110px;">PERSONAL VIEW</span>
                <a href="{{ route('flow_menu') }}" target="aintims_flow" class="btn-hg08-view" style="width: 150px;"><i class="bi bi-diagram-3-fill mr-1"></i> FLOW PROCESS MENU</a>
            </div>
        </div>
        <div class="card-body p-3 d-flex align-items-center flex-wrap" style="background: #ffffff !important;">
            <!-- Foto Profil -->
            <div class="profile-pic-container mr-4 mb-2 mb-md-0" style="width: 75px; height: 95px; border: 2px solid #cbd5e1; background: #ffffff; display: flex; align-items: center; justify-content: center; overflow: hidden; border-radius: 4px; box-shadow: inset 0 0 10px rgba(0,0,0,0.05);">
                @php
                    $empNo = trim($userProfile->emp_no);
                @endphp
                <img src="{{ route('employee.photo', $empNo) }}" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.style.display='none'; document.getElementById('avatar_fallback_{{ $empNo }}').style.display='flex';">
                <div id="avatar_fallback_{{ $empNo }}" style="display: none; width: 100%; height: 100%; background-color: #0d8abc; align-items: center; justify-content: center; color: #ffffff; font-weight: bold; font-size: 34px;">
                    @php
                        $words = explode(' ', preg_replace('/[^A-Za-z0-9 ]/', '', $userProfile->name));
                        $initials = substr($words[0] ?? '', 0, 1);
                        if (count($words) > 1) {
                            $initials .= substr($words[1] ?? '', 0, 1);
                        }
                    @endphp
                    {{ strtoupper($initials) }}
                </div>
            </div>
            
            <!-- Jadual Maklumat Profil -->
            <div class="d-flex flex-wrap flex-grow-1" style="gap: 15px 35px; font-size: 10px; color: #0f172a;">
                <div>
                    <table style="border-collapse: collapse;">
                        <tr>
                            <td style="font-weight: 800 !important; font-size: 10px !important; color: #0f172a !important; padding-right: 12px; padding-bottom: 5px; white-space: nowrap !important; text-transform: uppercase;">User ID - Name</td>
                            <td style="padding-bottom: 5px;">
                                <span class="profile-val profile-val-mono" style="min-width: 60px; width: auto; padding: 2px 7px !important; white-space: nowrap !important; display: inline-flex; align-items: center; justify-content: center; height: 21px; font-size: 10px !important; background-color: #0f172a !important; color: #ffffff !important; font-weight: 800 !important;">{{ $userProfile->emp_no }}</span>
                                <strong style="margin-left: 8px; color: #0f172a !important; font-size: 10px !important; font-weight: 800 !important;">{{ $userProfile->name }}</strong>
                            </td>
                        </tr>
                        <tr>
                            <td style="font-weight: 800 !important; font-size: 10px !important; color: #0f172a !important; padding-right: 12px; padding-bottom: 5px; white-space: nowrap !important; text-transform: uppercase;">Grade - Position</td>
                            <td style="padding-bottom: 5px;">
                                <span class="profile-val" style="min-width: 60px; width: auto; padding: 2px 7px !important; white-space: nowrap !important; display: inline-flex; align-items: center; justify-content: center; height: 21px; font-size: 10px !important; background-color: #f1f5f9 !important; border: 1px solid #cbd5e1 !important; color: #0f172a !important; font-weight: 800 !important;">{{ $userProfile->grade ?? 'GRADE4' }}</span>
                                <span class="profile-val" style="min-width: 75px; width: auto; margin-left: 4px; padding: 2px 7px !important; white-space: nowrap !important; display: inline-flex; align-items: center; justify-content: center; height: 21px; font-size: 10px !important; background-color: #f1f5f9 !important; border: 1px solid #cbd5e1 !important; color: #0f172a !important; font-weight: 800 !important;">{{ $userProfile->position }}</span>
                            </td>
                        </tr>
                        <tr>
                            <td style="font-weight: 800 !important; font-size: 10px !important; color: #0f172a !important; padding-right: 12px; white-space: nowrap !important; text-transform: uppercase;">Div - Dept - Sec</td>
                            <td>
                                <span class="profile-val profile-val-navy" style="min-width: 42px; width: auto; padding: 2px 7px !important; white-space: nowrap !important; display: inline-flex; align-items: center; justify-content: center; height: 21px; font-size: 10px !important; background-color: #004085 !important; color: #ffffff !important; font-weight: 800 !important;">{{ $userProfile->division }}</span>
                                <span class="profile-val profile-val-navy" style="min-width: 42px; width: auto; margin-left: 4px; padding: 2px 7px !important; white-space: nowrap !important; display: inline-flex; align-items: center; justify-content: center; height: 21px; font-size: 10px !important; background-color: #004085 !important; color: #ffffff !important; font-weight: 800 !important;">{{ $userProfile->department }}</span>
                                <span class="profile-val profile-val-navy" style="min-width: 42px; width: auto; margin-left: 4px; padding: 2px 7px !important; white-space: nowrap !important; display: inline-flex; align-items: center; justify-content: center; height: 21px; font-size: 10px !important; background-color: #004085 !important; color: #ffffff !important; font-weight: 800 !important;">{{ $userProfile->section }}</span>
                            </td>
                        </tr>
                    </table>
                </div>
                
                <div class="border-left pl-md-4 d-none d-md-block" style="border-color: #cbd5e1 !important;">
                    <table style="border-collapse: collapse;">
                        <tr>
                            <td style="font-weight: 800 !important; font-size: 10px !important; color: #0f172a !important; padding-right: 12px; padding-bottom: 5px; white-space: nowrap !important; text-transform: uppercase;">Workstation</td>
                            <td style="padding-bottom: 5px;">
                                <span class="profile-val" style="min-width: 75px; width: auto; padding: 2px 7px !important; white-space: nowrap !important; display: inline-flex; align-items: center; justify-content: center; height: 21px; font-size: 10px !important; background-color: #0f172a !important; color: #ffffff !important; font-weight: 800 !important;">{{ $workstation }}</span>
                            </td>
                        </tr>
                        <tr>
                            <td style="font-weight: 800 !important; font-size: 10px !important; color: #0f172a !important; padding-right: 12px; padding-bottom: 5px; white-space: nowrap !important; text-transform: uppercase;">Login Date/Time</td>
                            <td style="padding-bottom: 5px;">
                                <span class="profile-val profile-val-mono" style="min-width: 90px; width: auto; padding: 2px 7px !important; white-space: nowrap !important; display: inline-flex; align-items: center; justify-content: center; height: 21px; font-size: 10px !important; background-color: #0f172a !important; color: #ffffff !important; font-weight: 800 !important;">{{ date('d/M/Y') }}</span>
                                <span id="clock" style="font-family: monospace; font-weight: 800; color: #16a34a !important; font-size: 10px !important; margin-left: 8px;">00:00:00</span>
                            </td>
                        </tr>
                        <tr>
                            <td style="font-weight: 800 !important; font-size: 10px !important; color: #0f172a !important; padding-right: 12px; white-space: nowrap !important; text-transform: uppercase;">Access Details</td>
                            <td>
                                <div class="d-flex align-items-center flex-nowrap" style="gap: 5px;">
                                    <span class="profile-val text-center" style="min-width: 46px; width: auto; padding: 2px 7px !important; background-color: #004085 !important; border-color: #004085 !important; color: #ffffff !important; font-weight: 800; height: 21px; font-size: 10px !important; display: inline-flex; align-items: center; justify-content: center; border-radius: 3px; text-transform: uppercase; white-space: nowrap !important;">HG10</span>
                                    <span class="profile-val text-center" style="min-width: 52px; width: auto; padding: 2px 7px !important; background-color: #800000 !important; border-color: #800000 !important; color: #ffffff !important; font-weight: 800; height: 21px; font-size: 10px !important; display: inline-flex; align-items: center; justify-content: center; border-radius: 3px; white-space: nowrap !important;">LV: {{ $userProfile->access_level }}</span>
                                </div>
                            </td>
                        </tr>
                    </table>
                </div>
                
                <div class="border-left pl-md-4 d-none d-md-block" style="border-color: #cbd5e1 !important;">
                    <table style="border-collapse: collapse;">
                        <tr>
                            <td style="font-weight: 800 !important; font-size: 10px !important; color: #0f172a !important; padding-right: 12px; padding-bottom: 5px; white-space: nowrap !important; text-transform: uppercase;">Work Schedule</td>
                            <td style="padding-bottom: 5px;">
                                <span class="profile-val" style="min-width: 75px; width: auto; padding: 2px 7px !important; white-space: nowrap !important; display: inline-flex; align-items: center; justify-content: center; height: 21px; font-size: 10px !important; background-color: #f1f5f9 !important; border: 1px solid #cbd5e1 !important; color: #0f172a !important; font-weight: 800 !important;">C</span>
                            </td>
                        </tr>
                        <tr>
                            <td style="font-weight: 800 !important; font-size: 10px !important; color: #0f172a !important; padding-right: 12px; padding-bottom: 5px; white-space: nowrap !important; text-transform: uppercase;">Work In</td>
                            <td style="padding-bottom: 5px;">
                                <span class="profile-val profile-val-mono" style="min-width: 80px; width: auto; padding: 2px 7px !important; white-space: nowrap !important; display: inline-flex; align-items: center; justify-content: center; height: 21px; font-size: 10px !important; background-color: #eff6ff !important; border: 1px solid #93c5fd !important; color: #004085 !important; font-weight: 800 !important;">8:12:18 AM</span>
                            </td>
                        </tr>
                        <tr>
                            <td style="font-weight: 800 !important; font-size: 10px !important; color: #0f172a !important; padding-right: 12px; white-space: nowrap !important; text-transform: uppercase;">M/Parade</td>
                            <td>
                                <span class="profile-val profile-val-mono" style="min-width: 80px; width: auto; padding: 2px 7px !important; white-space: nowrap !important; display: inline-flex; align-items: center; justify-content: center; height: 21px; font-size: 10px !important; background-color: #f0fdf4 !important; border: 1px solid #86efac !important; color: #15803d !important; font-weight: 800 !important;">8:12:38 AM</span>
                            </td>
                        </tr>
                    </table>
                </div>

                <!-- Lajur 4: 4 Kad KPI Ringkasan (Mengisi baki ruang di sebelah kanan) -->
                <div class="border-left pl-md-4 d-none d-md-flex align-items-stretch flex-grow-1" style="border-color: #cbd5e1 !important; gap: 10px; margin-left: 5px;">
                    <div style="flex: 1 1 0; min-width: 0; background: #ffffff !important; border: 1px solid #cbd5e1 !important; border-radius: 4px; padding: 6px 10px; display: flex; flex-direction: column; justify-content: space-between; height: 75px; box-shadow: 0 2px 4px rgba(0,0,0,0.03);">
                        <div class="d-flex justify-content-between align-items-center">
                            <span style="font-weight: 800 !important; font-size: 9.5px !important; color: #0f172a !important; text-transform: uppercase; white-space: nowrap !important;">TRAININGS ATTENDED</span>
                            <i class="bi bi-journal-check text-primary" style="font-size: 11px !important;"></i>
                        </div>
                        <div>
                            <span class="profile-val profile-val-mono" style="font-size: 10px !important; font-weight: 800 !important; color: #004085 !important; background-color: #eff6ff !important; border: 1px solid #93c5fd !important; padding: 2px 7px !important;">{{ $totalAttended }}</span>
                        </div>
                        <div style="color: #475569 !important; font-size: 8.5px !important; font-weight: 700; white-space: nowrap !important;">Total completed</div>
                    </div>

                    <div style="flex: 1 1 0; min-width: 0; background: #ffffff !important; border: 1px solid #cbd5e1 !important; border-radius: 4px; padding: 6px 10px; display: flex; flex-direction: column; justify-content: space-between; height: 75px; box-shadow: 0 2px 4px rgba(0,0,0,0.03);">
                        <div class="d-flex justify-content-between align-items-center">
                            <span style="font-weight: 800 !important; font-size: 9.5px !important; color: #0f172a !important; text-transform: uppercase; white-space: nowrap !important;">VERIFIED SESSIONS</span>
                            <i class="bi bi-patch-check-fill text-success" style="font-size: 11px !important;"></i>
                        </div>
                        <div>
                            <span class="profile-val profile-val-mono" style="font-size: 10px !important; font-weight: 800 !important; color: #15803d !important; background-color: #f0fdf4 !important; border: 1px solid #86efac !important; padding: 2px 7px !important;">{{ $totalVerified }}</span>
                        </div>
                        <div style="color: #475569 !important; font-size: 8.5px !important; font-weight: 700; white-space: nowrap !important;">Verified by TND</div>
                    </div>

                    <div style="flex: 1 1 0; min-width: 0; background: #ffffff !important; border: 1px solid #cbd5e1 !important; border-radius: 4px; padding: 6px 10px; display: flex; flex-direction: column; justify-content: space-between; height: 75px; box-shadow: 0 2px 4px rgba(0,0,0,0.03);">
                        <div class="d-flex justify-content-between align-items-center">
                            <span style="font-weight: 800 !important; font-size: 9.5px !important; color: #0f172a !important; text-transform: uppercase; white-space: nowrap !important;">AVG QUIZ SCORE</span>
                            <i class="bi bi-trophy-fill text-warning" style="font-size: 11px !important;"></i>
                        </div>
                        <div>
                            <span class="profile-val profile-val-mono" style="font-size: 10px !important; font-weight: 800 !important; color: #b45309 !important; background-color: #fffbeb !important; border: 1px solid #fde68a !important; padding: 2px 7px !important;">{{ $avgQuizScore !== null ? $avgQuizScore . '%' : 'N/A' }}</span>
                        </div>
                        <div style="color: #475569 !important; font-size: 8.5px !important; font-weight: 700; white-space: nowrap !important;">Assessment grade</div>
                    </div>

                    <div style="flex: 1 1 0; min-width: 0; background: #ffffff !important; border: 1px solid #cbd5e1 !important; border-radius: 4px; padding: 6px 10px; display: flex; flex-direction: column; justify-content: space-between; height: 75px; box-shadow: 0 2px 4px rgba(0,0,0,0.03);">
                        <div class="d-flex justify-content-between align-items-center">
                            <span style="font-weight: 800 !important; font-size: 9.5px !important; color: #0f172a !important; text-transform: uppercase; white-space: nowrap !important;">EFFECTIVENESS RATING</span>
                            <i class="bi bi-star-fill" style="font-size: 11px !important; color: #7c3aed;"></i>
                        </div>
                        <div>
                            <span class="profile-val profile-val-mono" style="font-size: 10px !important; font-weight: 800 !important; color: #6d28d9 !important; background-color: #f5f3ff !important; border: 1px solid #ddd6fe !important; padding: 2px 7px !important;">{{ $avgEvalScore !== null ? $avgEvalScore . '%' : 'N/A' }}</span>
                        </div>
                        <div style="color: #475569 !important; font-size: 8.5px !important; font-weight: 700; white-space: nowrap !important;">6-Month TEE Rating</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Baris 2: Kad Sejarah Latihan Peribadi & Markah -->
    <div class="row row-compact">
        <div class="col-12 col-compact">
            <div class="history-card">
                <div class="d-flex justify-content-between align-items-center flex-wrap mb-1" style="gap: 8px;">
                    <div class="d-flex align-items-center flex-wrap" style="gap: 4px;">
                        <div>
                            <h6 class="font-weight-bold text-slate-900 mb-0" style="font-size: 14px; color: #0f172a;">
                                <i class="bi bi-clock-history text-primary mr-1.5"></i> PERSONAL TRAINING HISTORY & MARKS RECORD
                            </h6>
                            <span class="xx-small font-weight-bold" style="color: #334155; font-size: 10px;">Viewing all registered, attended, and verified training sessions</span>
                        </div>

                        <!-- Garisan Pemisah Menegak Tebal 3px -->
                        <div class="mx-3 d-none d-md-block" style="width: 3px; height: 26px; background-color: #94a3b8; border-radius: 2px;"></div>

                        <!-- Kotak Penapis Carian dengan Ikon Kanta Pembesar Sejajar Kanan -->
                        <div class="position-relative mt-1 mt-md-0" style="width: 230px;">
                            <input type="text" id="historyFilterBox" name="no_autofill_filter_search_rnd" autocomplete="new-password" autocorrect="off" autocapitalize="off" spellcheck="false" onkeyup="window.filterTrainingHistory()" oninput="window.filterTrainingHistory()" class="form-control form-control-sm pr-4 pl-2.5" style="background-color: #ffffff; border-color: #94a3b8; color: #0f172a; font-size: 11px; font-weight: 700; border-radius: 4px; height: 26px;" placeholder="Search topic or TRS code...">
                            <i class="bi bi-search text-muted position-absolute" style="right: 8px; top: 6px; font-size: 11px; pointer-events: none;"></i>
                        </div>
                    </div>
                </div>

                <!-- Jadual Sejarah Latihan (Hierarki Visual Standard HG08) -->
                <div class="table-responsive">
                    <table class="history-table" id="historyTable">
                        <thead>
                            <tr>
                                <th>REF / TRS CODE</th>
                                <th>TRAINING TITLE & TOPIC</th>
                                <th>DATE & VENUE</th>
                                <th>CATEGORY</th>
                                <th class="text-center">MARKS / QUIZ</th>
                                <th class="text-center">VERIFICATION STATUS</th>
                                <th class="text-center">TEE EVALUATION</th>
                                <th class="text-center">ACTIONS</th>
                            </tr>
                        </thead>
                        <tbody id="historyTableBody">
                            <!-- Diisi secara dinamik melalui JS daripada tatasusunan -->
                        </tbody>
                    </table>
                </div>

                <!-- Bar Penomboran Halaman Pengaki Kad -->
                <div class="d-flex justify-content-between align-items-center mt-2 pt-2" style="border-top: 1px solid #cbd5e1;">
                    <span class="xx-small font-weight-bold" style="color: #334155; font-size: 10.5px;" id="recordCountInfo">
                        Showing 10 records per page
                    </span>
                    <div class="d-flex align-items-center" style="gap: 6px;">
                        <button type="button" id="btnPrevPage" class="pag-btn" onclick="window.changeHistoryPage(-1)">
                            <i class="bi bi-chevron-left"></i> Prev
                        </button>
                        <span id="pageIndicator" class="font-weight-bold text-slate-800" style="font-size: 11px; padding: 0 6px;">
                            Page 1 of 1
                        </span>
                        <button type="button" id="btnNextPage" class="pag-btn" onclick="window.changeHistoryPage(1)">
                            Next <i class="bi bi-chevron-right"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Butiran Latihan Peribadi — Standard Kontras Tinggi & Kebolehbacaan Unggul -->
<div class="modal fade" id="personalTrainingDetailModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 780px;">
        <div class="modal-content" style="background-color: #ffffff; border: 2px solid #0f172a; color: #0f172a; border-radius: 12px; box-shadow: 0 16px 40px rgba(0,0,0,0.35);">
            <div class="modal-header p-3.5 px-4" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); color: #ffffff;">
                <h5 class="modal-title font-weight-extrabold d-flex align-items-center text-white" style="font-size: 17px; letter-spacing: 0.5px;">
                    <i class="bi bi-info-circle-fill text-warning mr-2.5" style="font-size: 1.3rem;"></i> TRAINING RECORD DETAILS
                </h5>
                <button type="button" class="close text-white opacity-90" data-dismiss="modal" aria-label="Close" style="outline: none;">
                    <span aria-hidden="true" style="font-size: 1.6rem;">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4.5" style="background-color: #ffffff; line-height: 1.6;">
                <div class="mb-4 border-bottom pb-3 border-slate-300">
                    <span class="text-slate-900 text-uppercase font-weight-extrabold d-block mb-1" style="color: #1e293b; font-size: 12px; letter-spacing: 0.6px;">TRAINING TOPIC</span>
                    <h5 class="font-weight-extrabold mb-0" id="mdl_topic" style="font-size: 20px; color: #004085; line-height: 1.35; letter-spacing: 0.2px;">-</h5>
                </div>

                <div class="row" style="row-gap: 20px;">
                    <div class="col-6">
                        <span class="text-slate-900 text-uppercase font-weight-extrabold d-block mb-1" style="color: #1e293b; font-size: 12px; letter-spacing: 0.6px;">TRS CODE</span>
                        <span class="font-weight-extrabold text-dark font-monospace" id="mdl_trs" style="font-size: 15.5px; color: #0f172a;">-</span>
                    </div>
                    <div class="col-6">
                        <span class="text-slate-900 text-uppercase font-weight-extrabold d-block mb-1" style="color: #1e293b; font-size: 12px; letter-spacing: 0.6px;">CATEGORY</span>
                        <span class="badge px-3 py-1.5" id="mdl_category" style="font-size: 12px; font-weight: 800; background-color: #004085; color: #ffffff;">-</span>
                    </div>
                    <div class="col-6">
                        <span class="text-slate-900 text-uppercase font-weight-extrabold d-block mb-1" style="color: #1e293b; font-size: 12px; letter-spacing: 0.6px;">DATE & TIME</span>
                        <span class="font-weight-extrabold" id="mdl_date" style="font-size: 15px; color: #0f172a;">-</span>
                    </div>
                    <div class="col-6">
                        <span class="text-slate-900 text-uppercase font-weight-extrabold d-block mb-1" style="color: #1e293b; font-size: 12px; letter-spacing: 0.6px;">VENUE</span>
                        <span class="font-weight-extrabold" id="mdl_venue" style="font-size: 15px; color: #0f172a;">-</span>
                    </div>
                    <div class="col-6">
                        <span class="text-slate-900 text-uppercase font-weight-extrabold d-block mb-1" style="color: #1e293b; font-size: 12px; letter-spacing: 0.6px;">TRAINER NAME</span>
                        <span class="font-weight-extrabold" id="mdl_trainer" style="font-size: 15px; color: #0f172a;">-</span>
                    </div>
                    <div class="col-6">
                        <span class="text-slate-900 text-uppercase font-weight-extrabold d-block mb-1" style="color: #1e293b; font-size: 12px; letter-spacing: 0.6px;">QUIZ SCORE / MARKS</span>
                        <span class="font-weight-extrabold" id="mdl_quiz" style="font-size: 15px; color: #15803d;">-</span>
                    </div>
                    <div class="col-6">
                        <span class="text-slate-900 text-uppercase font-weight-extrabold d-block mb-1" style="color: #1e293b; font-size: 12px; letter-spacing: 0.6px;">VERIFICATION STATUS</span>
                        <span id="mdl_verification" style="font-size: 14px;">-</span>
                    </div>
                    <div class="col-6">
                        <span class="text-slate-900 text-uppercase font-weight-extrabold d-block mb-1" style="color: #1e293b; font-size: 12px; letter-spacing: 0.6px;">TEE OBSERVATION STATUS</span>
                        <span id="mdl_eval" style="font-size: 14px;">-</span>
                    </div>
                </div>

                <div class="mt-4 p-3.5 rounded" style="background-color: #f1f5f9; border: 1.5px solid #94a3b8;">
                    <span class="text-slate-900 text-uppercase font-weight-extrabold d-block mb-1.5" style="color: #1e293b; font-size: 12px; letter-spacing: 0.6px;">REMARKS & VERIFICATION NOTES</span>
                    <span class="font-weight-bold" id="mdl_remarks" style="font-size: 14px; color: #0f172a; line-height: 1.5;">No special remarks logged for this session.</span>
                </div>
            </div>
            <div class="modal-footer p-3 px-4 justify-content-end" style="background-color: #f8fafc; border-top: 1px solid #cbd5e1;">
                <button type="button" class="btn btn-close-modal-danger" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    // Simpan semua rekod latihan peribadi dengan selamat dalam tatasusunan window global
    const rawTrainingsData = @json($personalTrainings);
    window.myPersonalTrainings = Array.isArray(rawTrainingsData) ? rawTrainingsData : Object.values(rawTrainingsData || {});
    const myEmpNo = '{{ trim($userProfile->emp_no) }}'.toUpperCase();

    let currentHistoryPage = 1;
    let historyItemsPerPage = 10; // Standard 10 Baris Setiap Halaman

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatDateDisplay(dateStr) {
        if (!dateStr || dateStr === 'N/A') return 'N/A';
        try {
            const d = new Date(dateStr);
            if (isNaN(d.getTime())) return dateStr;
            const months = ["JAN", "FEB", "MAR", "APR", "MAY", "JUN", "JUL", "AUG", "SEP", "OCT", "NOV", "DEC"];
            const day = String(d.getDate()).padStart(2, '0');
            const month = months[d.getMonth()];
            const year = d.getFullYear();
            return `${day} ${month} ${year}`;
        } catch(e) {
            return dateStr;
        }
    }

    window.renderHistoryPage = function() {
        const searchInput = document.getElementById('historyFilterBox');
        let filter = (searchInput && searchInput.value) ? searchInput.value.trim().toUpperCase() : '';

        // PENCEGAHAN PENAPISAN AUTO: Jika pelayar mengisi secara automatik Nombor Pekerja pengguna ke dalam carian, abaikan & kosongkannya!
        if (filter === myEmpNo) {
            filter = '';
            if (searchInput) searchInput.value = '';
        }

        // Tapis data daripada tatasusunan memori
        const filtered = window.myPersonalTrainings.filter(item => {
            if (!filter) return true;
            const ref = String(item.refnum || '').toUpperCase();
            const top = String(item.topic || '').toUpperCase();
            const trn = String(item.Trainer || '').toUpperCase();
            return ref.includes(filter) || top.includes(filter) || trn.includes(filter);
        });

        const totalPages = Math.max(1, Math.ceil(filtered.length / historyItemsPerPage));
        
        currentHistoryPage = parseInt(currentHistoryPage, 10);
        if (isNaN(currentHistoryPage) || currentHistoryPage < 1) currentHistoryPage = 1;
        if (currentHistoryPage > totalPages) currentHistoryPage = totalPages;

        const startIndex = (currentHistoryPage - 1) * historyItemsPerPage;
        const endIndex = startIndex + historyItemsPerPage;
        const pageItems = filtered.slice(startIndex, endIndex);

        let html = '';
        if (pageItems.length === 0) {
            html = `
            <tr>
                <td colspan="8" class="text-center py-3 text-slate-700 font-weight-bold" style="font-size: 13px;">
                    <i class="bi bi-inbox text-secondary d-block mb-1" style="font-size: 1.8rem;"></i>
                    No matching personal training records found.
                </td>
            </tr>`;
        } else {
            pageItems.forEach((item, idx) => {
                const globalIndex = startIndex + idx;
                const isVerified = (item.is_verified || (item.verification_status && String(item.verification_status).toUpperCase() === 'VERIFIED'));
                const verBadge = isVerified ? 
                    `<span class="badge-verified"><i class="bi bi-check-circle-fill mr-1"></i> VERIFIED</span>` : 
                    `<span class="badge-pending"><i class="bi bi-hourglass-split mr-1"></i> PENDING</span>`;

                let evalBadge = `<span class="text-slate-600 font-weight-bold">—</span>`;
                const evStatus = String(item.eval_status || '').toUpperCase();
                if (['EVALUATED', 'VERIFIED BY TND', 'COMPLETED'].includes(evStatus)) {
                    evalBadge = `<span class="badge badge-success font-weight-bold px-2 py-0.5" style="font-size: 10.5px;"><i class="bi bi-check-all"></i> ${escapeHtml(evStatus)}</span>`;
                } else if (evStatus === 'TO EVALUATE') {
                    evalBadge = `<span class="badge badge-danger font-weight-bold px-2 py-0.5" style="font-size: 10.5px; background-color: #991b1b; color: #ffffff;">IN OBSERVATION</span>`;
                }

                const quizBadge = (item.quiz_score && Number(item.quiz_score) > 0) ? 
                    `<span class="badge-score">${item.quiz_score}%</span>` : 
                    `<span class="text-slate-500 font-italic font-weight-bold" style="font-size: 11px; color: #64748b;">N/A</span>`;

                // Petakan singkatan Kategori kepada nama penuh
                const typeRaw = String(item.TrainerType || 'INTERNAL').toUpperCase();
                let typeFull = 'INTERNAL';
                if (typeRaw === 'EXI' || typeRaw.includes('IN-HOUSE')) {
                    typeFull = 'IN-HOUSE (EXT)';
                } else if (typeRaw === 'EX' || typeRaw === 'EXTERNAL') {
                    typeFull = 'EXTERNAL';
                }

                // Format tarikh dengan kemas (cth. 30 JUL 2026)
                const formattedDate = formatDateDisplay(item.entryin);

                html += `
                <tr class="history-row">
                    <td class="font-weight-bold text-primary" style="font-family: monospace; font-size: 13px;">${escapeHtml(item.refnum || 'N/A')}</td>
                    <td>
                        <div class="font-weight-bold text-slate-900 mb-0.5" style="font-size: 13.5px; font-weight: 800; color: #0f172a; line-height: 1.3;">${escapeHtml(item.topic || '')}</div>
                        <div style="font-size: 11px; font-weight: 600; color: #1e40af;">
                            <span style="color: #64748b; font-weight: 700;">Trainer:</span> ${escapeHtml(item.Trainer || 'Internal Staff Trainer')}
                        </div>
                    </td>
                    <td>
                        <div style="font-size: 13px; font-weight: 800; color: #0f172a; line-height: 1.3;"><i class="bi bi-calendar-event text-primary mr-1"></i> ${escapeHtml(formattedDate)}</div>
                        <div style="font-size: 11px; font-weight: 600; color: #1e40af;"><i class="bi bi-geo-alt mr-1" style="color: #64748b;"></i> ${escapeHtml(item.Venue || 'Ain Medicare Training Room')}</div>
                    </td>
                    <td><span class="badge-category">${escapeHtml(typeFull)}</span></td>
                    <td class="text-center">${quizBadge}</td>
                    <td class="text-center">${verBadge}</td>
                    <td class="text-center">${evalBadge}</td>
                    <td class="text-center">
                        <button type="button" class="btn btn-detail btn-view-details" data-index="${globalIndex}">
                            <i class="bi bi-eye"></i> Details
                        </button>
                    </td>
                </tr>`;
            });
        }

        const tableBody = document.getElementById('historyTableBody');
        if (tableBody) {
            tableBody.innerHTML = html;
        }

        const pageIndicator = document.getElementById('pageIndicator');
        if (pageIndicator) {
            pageIndicator.innerText = `Page ${currentHistoryPage} of ${totalPages}`;
        }

        const recordCountInfo = document.getElementById('recordCountInfo');
        if (recordCountInfo) {
            const currentShowing = pageItems.length;
            recordCountInfo.innerText = `Showing ${currentShowing > 0 ? (startIndex + 1) : 0}-${startIndex + currentShowing} of ${filtered.length} records`;
        }

        const btnPrev = document.getElementById('btnPrevPage');
        const btnNext = document.getElementById('btnNextPage');
        if (btnPrev) btnPrev.disabled = (currentHistoryPage <= 1);
        if (btnNext) btnNext.disabled = (currentHistoryPage >= totalPages);
    };

    window.changeHistoryPage = function(delta) {
        currentHistoryPage = parseInt(currentHistoryPage, 10) + parseInt(delta, 10);
        if (isNaN(currentHistoryPage) || currentHistoryPage < 1) {
            currentHistoryPage = 1;
        }
        window.renderHistoryPage();
    };

    window.filterTrainingHistory = function() {
        currentHistoryPage = 1;
        window.renderHistoryPage();
    };

    $(document).ready(function() {
        const searchBox = document.getElementById('historyFilterBox');
        if (searchBox) {
            searchBox.value = '';
        }
        
        // Jam Langsung untuk Panel Profil Pengguna
        function updatePanelClock() {
            const now = new Date();
            const hrs = String(now.getHours()).padStart(2, '0');
            const mins = String(now.getMinutes()).padStart(2, '0');
            const secs = String(now.getSeconds()).padStart(2, '0');
            const clockEl = document.getElementById('clock');
            if (clockEl) {
                clockEl.innerText = `${hrs}:${mins}:${secs}`;
            }
        }
        setInterval(updatePanelClock, 1000);
        updatePanelClock();

        currentHistoryPage = 1;
        window.renderHistoryPage();

        $(document).on('click', '.btn-view-details', function(e) {
            e.preventDefault();
            try {
                const globalIdx = $(this).attr('data-index');
                const data = window.myPersonalTrainings[globalIdx];
                if (!data) return;

                $('#mdl_topic').text(data.topic || 'N/A');
                $('#mdl_trs').text(data.refnum || 'N/A');
                
                const typeRaw = String(data.TrainerType || 'INTERNAL').toUpperCase();
                let typeFull = 'INTERNAL';
                if (typeRaw === 'EXI' || typeRaw.includes('IN-HOUSE')) {
                    typeFull = 'IN-HOUSE (EXT)';
                } else if (typeRaw === 'EX' || typeRaw === 'EXTERNAL') {
                    typeFull = 'EXTERNAL';
                }
                $('#mdl_category').text(typeFull);

                $('#mdl_date').text((data.entryin || 'N/A') + ' (' + (data.TSTime || '09:00 AM') + ')');
                $('#mdl_venue').text(data.Venue || 'Ain Medicare Training Room');
                $('#mdl_trainer').text(data.Trainer || 'Internal Staff Trainer');
                
                $('#mdl_quiz').html((data.quiz_score && data.quiz_score > 0) ? 
                    '<span style="color: #15803d; font-weight: 800;">' + data.quiz_score + '%</span>' : 
                    '<span style="color: #64748b; font-weight: 800;">N/A</span>');

                const isVer = (data.is_verified || (data.verification_status && String(data.verification_status).toUpperCase() === 'VERIFIED'));
                $('#mdl_verification').html(isVer ? 
                    '<span class="badge px-3 py-1.5" style="background-color: #15803d; color: #ffffff; font-weight: 800; font-size: 12px;">VERIFIED</span>' : 
                    '<span class="badge px-3 py-1.5" style="background-color: #d97706; color: #ffffff; font-weight: 800; font-size: 12px;">PENDING</span>');

                const evStatus = String(data.eval_status || '').toUpperCase();
                let evalHtml = '<span class="text-slate-600 font-weight-bold" style="font-size: 14px;">—</span>';
                if (['EVALUATED', 'VERIFIED BY TND', 'COMPLETED'].includes(evStatus)) {
                    evalHtml = `<span class="badge px-3 py-1.5" style="background-color: #004085; color: #ffffff; font-weight: 800; font-size: 12px;"><i class="bi bi-check-all"></i> ${escapeHtml(evStatus)}</span>`;
                } else if (evStatus === 'TO EVALUATE') {
                    evalHtml = `<span class="badge px-3 py-1.5" style="background-color: #b91c1c; color: #ffffff; font-weight: 800; font-size: 12px;">IN OBSERVATION</span>`;
                }
                $('#mdl_eval').html(evalHtml);

                $('#mdl_remarks').text(data.verification_remarks || 'No special remarks logged for this session.');

                $('#personalTrainingDetailModal').modal('show');
            } catch(err) {
                console.error('Error opening details modal:', err);
            }
        });
    });
</script>
@endsection
