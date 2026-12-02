@extends('layouts.app')

@section('title', 'Training Process Flowchart')

@section('styles')
<style>
    body {
        background: var(--bg-body) !important;
        color: var(--text-body) !important;
    }
    
    .wf-container {
        background-color: var(--bg-card);
        border: 1px solid var(--border-color);
        padding: 24px;
        border-radius: 6px;
        margin-top: 15px;
        box-shadow: var(--shadow);
    }

    /* Process Flow Timeline Styles */
    .flow-timeline {
        position: relative;
        padding: 20px 0;
    }
    
    /* Central vertical line linking steps */
    .flow-timeline::before {
        content: '';
        position: absolute;
        top: 0;
        bottom: 0;
        left: 40px;
        width: 4px;
        background: linear-gradient(180deg, #00d2ff 0%, #ff9f43 50%, #dc2626 100%);
        border-radius: 2px;
    }

    .flow-step-node {
        position: relative;
        margin-bottom: 40px;
        padding-left: 80px;
    }

    .flow-step-node:last-child {
        margin-bottom: 0;
    }

    /* Number badge indicating step */
    .flow-step-number {
        position: absolute;
        left: 15px;
        top: 0;
        width: 54px;
        height: 54px;
        border-radius: 50%;
        background-color: #0f172a;
        border: 3px solid #ff9f43;
        color: #ffffff;
        font-weight: 800;
        font-size: 18px;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 0 15px rgba(255, 159, 67, 0.4);
        z-index: 10;
        text-shadow: 0 1px 3px rgba(0,0,0,0.5);
    }

    .flow-step-content {
        background-color: rgba(0, 0, 0, 0.35);
        border: 1px solid var(--border-color);
        border-radius: 6px;
        padding: 20px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.15);
        transition: all 0.3s ease;
    }

    .flow-step-content:hover {
        border-color: #ff9f43;
        box-shadow: 0 0 20px rgba(255, 159, 67, 0.25);
    }

    .flow-step-title {
        font-size: 14px;
        font-weight: 800;
        color: #ff9f43;
        text-transform: uppercase;
        margin-bottom: 8px;
        letter-spacing: 0.5px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .flow-step-desc {
        font-size: 11px;
        color: var(--text-muted);
        margin-bottom: 15px;
        line-height: 1.4;
    }

    /* Grid layout for links inside each step */
    .flow-links-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 15px;
    }

    /* Interactive Action Cards */
    .flow-action-card {
        background-color: rgba(255, 255, 255, 0.03);
        border: 1px solid var(--border-color);
        border-radius: 4px;
        display: flex;
        align-items: stretch;
        min-height: 64px; /* Increased height by 15% */
        cursor: pointer;
        transition: all 0.2s ease;
        text-decoration: none !important;
        position: relative !important;
        overflow: visible !important;
    }

    [data-theme="light"] .flow-action-card {
        background-color: #f8fafc;
        border-color: #cbd5e1;
    }

    .flow-action-card:hover,
    [data-theme="light"] .flow-action-card:hover {
        border-color: #ef4444 !important;
        background-color: rgba(239, 68, 68, 0.05) !important;
        box-shadow: 0 0 18px rgba(239, 68, 68, 0.55), 0 4px 12px rgba(239, 68, 68, 0.25) !important;
        transform: translateY(-2.5px);
    }

    .flow-badge-code {
        background-color: rgba(255, 255, 255, 0.05);
        border-right: 4px solid #dc2626 !important;
        color: var(--text-body);
        font-weight: 800;
        font-size: 11px;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 55px;
        flex-shrink: 0;
    }

    [data-theme="light"] .flow-badge-code {
        background-color: #e2e8f0;
        border-right: 4px solid #dc2626 !important;
        color: #334155;
    }

    .flow-action-card:hover .flow-badge-code,
    [data-theme="light"] .flow-action-card:hover .flow-badge-code {
        background-color: #dc2626 !important;
        color: #ffffff !important;
        border-right: 4px solid #dc2626 !important;
    }

    .flow-card-body {
        padding: 13px 15px; /* Proportionally expanded for 15% card height */
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-grow: 1;
        gap: 10px;
    }

    .flow-card-text {
        display: flex;
        flex-direction: column;
    }

    .flow-card-title {
        font-size: 11.5px;
        font-weight: 700;
        color: var(--text-body);
        text-transform: uppercase;
        margin: 0;
        line-height: 1.2;
    }

    .flow-card-subtext {
        font-size: 9.5px;
        color: var(--text-muted);
        margin-top: 2px;
    }

    /* Disabled/Lock states */
    .flow-action-card.disabled-node {
        opacity: 0.45;
        cursor: not-allowed;
        pointer-events: none;
        background-color: rgba(0, 0, 0, 0.1);
    }
    
    [data-theme="light"] .flow-action-card.disabled-node {
        background-color: #f1f5f9;
        border-color: #cbd5e1;
    }

    /* Badges/Bubbles */
    .wf-bubble {
        font-size: 9px;
        font-weight: 700;
        background-color: rgba(0, 210, 255, 0.15);
        color: #00d2ff;
        padding: 1px 6px;
        border-radius: 10px;
        white-space: nowrap;
    }
    
    .wf-bubble-warning {
        background-color: rgba(255, 159, 67, 0.15);
        color: #ff9f43;
    }
    
    .wf-bubble-success {
        background-color: rgba(34, 197, 94, 0.15);
        color: #22c55e;
    }

    /* Development Status Badges */
    .wf-dev-status {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 3px 8px;
        border-radius: 4px;
        font-size: 9px;
        font-weight: 800;
        letter-spacing: 0.4px;
        text-transform: uppercase;
        white-space: nowrap;
        line-height: 1.1;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
    }
    .wf-dev-status-trial {
        background: #dcfce7;
        color: #15803d;
        border: 1px solid #86efac;
    }
    .wf-dev-status-progress {
        background: #fef3c7;
        color: #b45309;
        border: 1px solid #fde68a;
    }

    /* Floating App Notification Pill Badge (WhatsApp / Telegram Mobile Badge Standard) */
    .wf-notif-pill {
        position: absolute;
        top: -9px;
        right: -8px;
        z-index: 30;
        background: linear-gradient(135deg, #f87171 0%, #ef4444 100%);
        color: #ffffff !important;
        font-size: 11px;
        font-weight: 900;
        min-width: 24px;
        height: 22px;
        padding: 0 7px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 3px 8px rgba(239, 68, 68, 0.45), 0 2px 4px rgba(0, 0, 0, 0.25);
        border: 2px solid #ffffff;
        line-height: 1;
        letter-spacing: -0.2px;
        pointer-events: none;
        animation: notif-pill-pop 0.35s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }

    @keyframes notif-pill-pop {
        0% { transform: scale(0.3); opacity: 0; }
        100% { transform: scale(1); opacity: 1; }
    }

    /* ═══ HG10 Green Emerald Aero Glass Card (TND Task Center) ═══ */
    .flow-card-emerald:not(.disabled-node) {
        background: 
            linear-gradient(180deg, 
                rgba(255, 255, 255, 0.35) 0%, 
                rgba(255, 255, 255, 0.12) 48%, 
                rgba(4, 120, 87, 0.88) 50%, 
                rgba(6, 78, 59, 0.98) 100%
            ),
            radial-gradient(ellipse at 50% 0%, rgba(52, 211, 153, 0.45), transparent 75%),
            #047857 !important;
        border: 1.5px solid #10b981 !important;
        box-shadow: 
            inset 0 1px 1px rgba(255, 255, 255, 0.7),
            inset 0 -1px 2px rgba(0, 0, 0, 0.6),
            0 4px 14px rgba(6, 78, 59, 0.4) !important;
        position: relative !important;
        overflow: hidden !important;
        animation: pulse-emerald-card 2s infinite ease-in-out !important;
    }

    .flow-card-emerald:not(.disabled-node)::before {
        content: '' !important;
        position: absolute !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        height: 48% !important;
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.32) 0%, rgba(255, 255, 255, 0.04) 100%) !important;
        border-radius: 4px 4px 0 0 !important;
        pointer-events: none !important;
    }

    .flow-card-emerald:not(.disabled-node):hover {
        background: 
            linear-gradient(180deg, 
                rgba(255, 255, 255, 0.48) 0%, 
                rgba(255, 255, 255, 0.18) 48%, 
                rgba(5, 150, 105, 0.95) 50%, 
                rgba(4, 120, 87, 1) 100%
            ),
            radial-gradient(ellipse at 50% 0%, rgba(110, 231, 183, 0.6), transparent 75%),
            #059669 !important;
        border-color: #34d399 !important;
        box-shadow: 
            inset 0 1px 2px rgba(255, 255, 255, 0.9),
            inset 0 -1px 2px rgba(0, 0, 0, 0.7),
            0 0 28px rgba(16, 185, 129, 0.95),
            0 6px 20px rgba(6, 78, 59, 0.6) !important;
        transform: translateY(-2px) scale(1.01) !important;
        animation: none !important;
    }

    /* Luminous Gold-Yellow Title for High Readability on Emerald Green */
    .flow-card-emerald:not(.disabled-node) .flow-card-title {
        color: #fde047 !important; /* Vivid Gold-Yellow for optimal readability */
        font-weight: 900 !important;
        letter-spacing: 0.4px !important;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.95), 0 0 8px rgba(0, 0, 0, 0.7) !important;
    }

    .flow-card-emerald:not(.disabled-node) .flow-card-subtext {
        color: #ffffff !important;
        font-weight: 700 !important;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.85) !important;
    }

    /* Code Badge: Standard Thick Red Vertical Border (Matching All Other Menu Cards) */
    .flow-card-emerald:not(.disabled-node) .flow-badge-code {
        background: 
            linear-gradient(180deg, 
                rgba(255, 255, 255, 0.42) 0%, 
                rgba(255, 255, 255, 0.14) 48%, 
                rgba(2, 44, 34, 0.85) 50%, 
                rgba(6, 78, 59, 1) 100%
            ),
            #064e3b !important;
        border-right: 4px solid #dc2626 !important;
        color: #ffffff !important;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.95), 0 0 6px rgba(255, 255, 255, 0.5) !important;
        box-shadow: inset 0 1px 1px rgba(255, 255, 255, 0.7), inset -1px 0 2px rgba(0, 0, 0, 0.6) !important;
    }

    .flow-card-emerald:not(.disabled-node):hover .flow-badge-code {
        background: 
            linear-gradient(180deg, 
                rgba(255, 255, 255, 0.55) 0%, 
                rgba(255, 255, 255, 0.20) 48%, 
                rgba(4, 120, 87, 0.95) 50%, 
                rgba(5, 150, 105, 1) 100%
            ),
            #059669 !important;
        border-right: 4px solid #ef4444 !important;
        box-shadow: inset 0 1px 2px rgba(255, 255, 255, 0.9), 0 0 12px rgba(239, 68, 68, 0.8) !important;
    }

    @keyframes pulse-emerald-card {
        0% {
            border-color: #10b981;
            box-shadow: 
                inset 0 1px 1px rgba(255, 255, 255, 0.7),
                inset 0 -1px 2px rgba(0, 0, 0, 0.6),
                0 4px 14px rgba(6, 78, 59, 0.4),
                0 0 2px rgba(16, 185, 129, 0);
        }
        50% {
            border-color: #34d399;
            box-shadow: 
                inset 0 1px 1px rgba(255, 255, 255, 0.9),
                inset 0 -1px 2px rgba(0, 0, 0, 0.6),
                0 0 28px rgba(16, 185, 129, 0.95),
                0 0 14px rgba(52, 211, 153, 0.7);
        }
        100% {
            border-color: #10b981;
            box-shadow: 
                inset 0 1px 1px rgba(255, 255, 255, 0.7),
                inset 0 -1px 2px rgba(0, 0, 0, 0.6),
                0 4px 14px rgba(6, 78, 59, 0.4),
                0 0 2px rgba(16, 185, 129, 0);
        }
    }
</style>
@endsection

@section('content')
<div class="container-fluid px-4 pt-3">
    @php
        $emp = Auth::user()->employee;
        $preferName = $emp && !empty(trim($emp->prefername)) ? trim($emp->prefername) : trim(Auth::user()->EmpName);
        
        $clientIp = request()->ip();
        $host = gethostbyaddr($clientIp);
        $workstation = ($host !== $clientIp) ? explode('.', $host)[0] : $clientIp;
        if (in_array(strtolower($workstation), ['localhost', '127', '::1', '127.0.0.1'])) {
            $workstation = gethostname();
        }
        $workstation = strtoupper($workstation);

        $userLevelNum = (int)substr(auth()->user()->getALevel('TEVAL'), 0, 2);
        $canTM = auth()->user()->hasPermission('training_management'); 
        $canEntry = auth()->user()->hasPermission('attendance_entry');
        $canEvalList = auth()->user()->hasPermission('evaluation_list');
        $canFinalVer = auth()->user()->hasPermission('tnd_final_verification');
        $userLevel = (int)substr(auth()->user()->getALevel('TEVAL'), 0, 2);
        $canAdvTM = ($userLevel >= 4 && $canTM);
        $canSettings = auth()->user()->hasPermission('system_settings');
        $canAudit = auth()->user()->hasPermission('audit_trail');
        $canKIV = auth()->user()->hasPermission('kiv_dev_form');
        $canAD01 = auth()->user()->getNumericALevel('AD01') > 0 && auth()->user()->getNumericALevel('AD01') <= 5;
        $hasHg01 = auth()->user()->getNumericALevel('HG01') > 0 && auth()->user()->getNumericALevel('HG01') <= 5;
        $hasHg02 = auth()->user()->getNumericALevel('HG02') > 0 && auth()->user()->getNumericALevel('HG02') <= 5;
    @endphp
    
    <!-- Outer Fiori-style Layout Container -->
    <div class="wf-container">
        
        <!-- Legacy Welcome to AINTRIMS User Profile Panel -->
        <div class="card mb-4 shadow-sm" style="background: #ffffff !important; border: 1.5px solid #64748b !important; border-radius: 6px !important; margin-bottom: 10pt !important; box-shadow: 0 4px 14px rgba(15, 23, 42, 0.12) !important; overflow: hidden;">
            <div class="card-header py-1.5 px-3 d-flex justify-content-between align-items-center" style="background: linear-gradient(90deg, #0f172a 0%, #004085 50%, #0f172a 100%) !important; border-bottom: 2px solid #ea580c !important; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.15) !important;">
                <span class="font-weight-bold text-uppercase text-white" style="color: #ffffff !important; font-size: 11.5px; letter-spacing: 0.5px; text-shadow: 0 1px 2px rgba(0,0,0,0.8); display: inline-flex; align-items: center;"><i class="bi bi-person-badge-fill text-info mr-1.5" style="color: #38bdf8 !important;"></i> Welcome to AINTRIMS</span>
                <div class="d-flex align-items-center" style="gap: 5px;">
                    @if($userLevelNum >= 4)
                        <a href="{{ route('dashboard') }}" class="btn-hg08-view" style="width: 110px;">ADMIN VIEW</a>
                    @endif
                    <a href="{{ route('user.dashboard') }}" class="btn-hg08-view" style="width: 110px;">PERSONAL VIEW</a>
                    <span class="btn-hg08-view" style="width: 150px;">FLOW PROCESS MENU</span>
                </div>
            </div>
            <div class="card-body p-3 d-flex align-items-center flex-wrap" style="background: #ffffff !important;">
                <!-- Profile Photo -->
                <div class="profile-pic-container mr-4 mb-2 mb-md-0" style="width: 75px; height: 95px; border: 2px solid #cbd5e1; background: #ffffff; display: flex; align-items: center; justify-content: center; overflow: hidden; border-radius: 4px; box-shadow: inset 0 0 10px rgba(0,0,0,0.05);">
                    @php
                        $empNo = trim(Auth::user()->EmpNo);
                        $photoNetworkPath = "\\\\194.100.1.249\\TIME3\\Ain\\IMAGE\\" . $empNo . ".jpg";
                        $hasPhoto = false;
                        try {
                            $hasPhoto = file_exists($photoNetworkPath);
                        } catch (\Exception $e) {}
                    @endphp
                    @if($hasPhoto)
                        <img src="{{ route('employee.photo', $empNo) }}" style="width: 100%; height: 100%; object-fit: cover;">
                    @else
                        <svg width="100%" height="100%" viewBox="0 0 100 100" style="background-color: #0d8abc;">
                            <text x="50%" y="55%" font-size="34" font-family="'Segoe UI', Roboto, sans-serif" font-weight="bold" fill="#ffffff" dominant-baseline="middle" text-anchor="middle">
                                @php
                                    $words = explode(' ', preg_replace('/[^A-Za-z0-9 ]/', '', $preferName));
                                    $initials = substr($words[0] ?? '', 0, 1);
                                    if (count($words) > 1) {
                                        $initials .= substr($words[1] ?? '', 0, 1);
                                    }
                                @endphp
                                {{ strtoupper($initials) }}
                            </text>
                        </svg>
                    @endif
                </div>
                
                <!-- Profile Information Table -->
                <div class="d-flex flex-wrap flex-grow-1" style="gap: 15px 40px; font-size: 11px; color: #0f172a;">
                    <div>
                        <table style="border-collapse: collapse;">
                            <tr>
                                <td style="font-weight: 800 !important; color: #0f172a !important; width: 110px; padding-bottom: 6px;">User ID - Name</td>
                                <td style="padding-bottom: 6px;">
                                    <span class="profile-val profile-val-mono" style="width: 70px; background-color: #0f172a !important; color: #ffffff !important; font-weight: 800 !important;">{{ Auth::user()->EmpNo }}</span>
                                    <strong style="margin-left: 8px; color: #0f172a !important; font-weight: 800 !important;">{{ $preferName }}</strong>
                                </td>
                            </tr>
                            <tr>
                                <td style="font-weight: 800 !important; color: #0f172a !important; padding-bottom: 6px;">Grade - Position</td>
                                <td style="padding-bottom: 6px;">
                                    <span class="profile-val" style="width: 70px; background-color: #f1f5f9 !important; border: 1px solid #cbd5e1 !important; color: #0f172a !important; font-weight: 800 !important;">{{ $emp ? trim($emp->Grade) : 'GRADE4' }}</span>
                                    <span class="profile-val" style="width: 90px; margin-left: 4px; background-color: #f1f5f9 !important; border: 1px solid #cbd5e1 !important; color: #0f172a !important; font-weight: 800 !important;">{{ $emp ? trim($emp->postcode) : 'OFFICER' }}</span>
                                </td>
                            </tr>
                            <tr>
                                <td style="font-weight: 800 !important; color: #0f172a !important;">Div - Dept - Sec</td>
                                <td>
                                    <span class="profile-val profile-val-navy" style="width: 50px; background-color: #004085 !important; color: #ffffff !important; font-weight: 800 !important;">{{ $emp ? trim($emp->DivCode) : 'IFT' }}</span>
                                    <span class="profile-val profile-val-navy" style="width: 50px; margin-left: 4px; background-color: #004085 !important; color: #ffffff !important; font-weight: 800 !important;">{{ $emp ? (trim($emp->deptcode) === 'IFS' ? 'IFT' : trim($emp->deptcode)) : 'IFT' }}</span>
                                    <span class="profile-val profile-val-navy" style="width: 50px; margin-left: 4px; background-color: #004085 !important; color: #ffffff !important; font-weight: 800 !important;">{{ $emp ? trim($emp->seccode) : 'SDM' }}</span>
                                </td>
                            </tr>
                        </table>
                    </div>
                    
                    <div class="border-left pl-md-4 d-none d-md-block" style="border-color: #cbd5e1 !important;">
                        <table style="border-collapse: collapse;">
                            <tr>
                                <td style="font-weight: 800 !important; color: #0f172a !important; width: 110px; padding-bottom: 6px;">Workstation</td>
                                <td style="padding-bottom: 6px;">
                                    <span class="profile-val" style="width: 90px; background-color: #0f172a !important; color: #ffffff !important; font-weight: 800 !important;">{{ $workstation }}</span>
                                </td>
                            </tr>
                            <tr>
                                <td style="font-weight: 800 !important; color: #0f172a !important; padding-bottom: 6px;">Login Date/Time</td>
                                <td style="padding-bottom: 6px;">
                                    <span class="profile-val" style="width: 90px; background-color: #0f172a !important; color: #ffffff !important; font-weight: 800 !important;">{{ date('d/M/Y') }}</span>
                                    <span id="clock" style="font-family: monospace; font-weight: 800; color: #16a34a !important; margin-left: 8px;">00:00:00</span>
                                </td>
                            </tr>
                             <tr>
                                 <td style="font-weight: 800 !important; color: #0f172a !important;">Access Details</td>
                                 <td>
                                     <div class="d-flex align-items-center flex-wrap" style="gap: 4px;">
                                         <span class="profile-val text-center" style="width: 45px; background-color: #004085 !important; border-color: #004085 !important; color: #fff !important; font-weight: 800; height: 18px; line-height: 16px; font-size: 9px; display: inline-flex; align-items: center; justify-content: center; border-radius: 2px; text-transform: uppercase;">HG10</span>
                                         <span class="profile-val text-center mr-2" style="width: 45px; background-color: #800000 !important; border-color: #800000 !important; color: #ffffff !important; font-weight: 800; height: 18px; line-height: 16px; font-size: 9px; display: inline-flex; align-items: center; justify-content: center; border-radius: 2px;">LV: {{ $userLevelNum }}</span>
                                     </div>
                                 </td>
                             </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h4 class="mb-1 text-uppercase font-weight-bold" style="color: var(--text-body); font-size: 16px;"><i class="bi bi-diagram-3 mr-2"></i>AMS Training Process Flowchart</h4>
                <p class="text-muted small mb-0">Follow the sequential step-by-step processes to plan, execute, verify, and document OJT Training effectiveness.</p>
            </div>
            <a href="{{ route('tee_flow') }}" class="btn btn-sm btn-outline-info font-weight-bold">
                <i class="bi bi-image mr-1"></i> INTERACTIVE SCHEMATIC VIEW
            </a>
        </div>

        <hr style="border-color: var(--border-color); margin-top: 10px; margin-bottom: 30px;">

        <!-- The Flow Timeline -->
        <div class="flow-timeline">
            
            <!-- STEP 1: DEFINE TOPICS -->
            <div class="flow-step-node">
                <div class="flow-step-number">1</div>
                <div class="flow-step-content">
                    <h5 class="flow-step-title"><i class="bi bi-journal-bookmark-fill mr-1"></i> Step 1: Define Training Topics (HG03)</h5>
                    <p class="flow-step-desc">Register and define core OJT modules, criteria, syllabus, and SOP linkages. An existing topic must be defined before scheduling a session.</p>
                    <div class="flow-links-grid">
                        <a href="{{ $canTM ? route('training.topics.index') : 'javascript:void(0)' }}" class="flow-action-card {{ !$canTM ? 'disabled-node' : '' }}" {!! $canTM ? 'target="aintims_hg03"' : '' !!}>
                            <div class="flow-badge-code">HG03</div>
                            <div class="flow-card-body">
                                <div class="flow-card-text">
                                    <span class="flow-card-title">Training Topic Master</span>
                                </div>
                                <div class="d-flex align-items-center" style="gap: 6px; margin-left: auto; flex-shrink: 0;">
                                    <span class="wf-dev-status wf-dev-status-trial">READY FOR TRIAL</span>
                                    @if(!$canTM) <i class="bi bi-lock-fill text-danger"></i> @endif
                                </div>
                            </div>
                        </a>
                    </div>
                </div>
            </div>

            <!-- STEP 2: PLAN & SCHEDULE SESSIONS -->
            <div class="flow-step-node">
                <div class="flow-step-number">2</div>
                <div class="flow-step-content">
                    <h5 class="flow-step-title"><i class="bi bi-calendar-event mr-1"></i> Step 2: Training Session Registration (HG05)</h5>
                    <p class="flow-step-desc">Create a new scheduled session for an OJT training. Select the topic, assign trainers/locations, and generate the unique tracking TRS reference number.</p>
                    <div class="flow-links-grid">
                        <!-- HG05: Training Session Registration -->
                        <a href="{{ $canEntry ? route('training.create') : 'javascript:void(0)' }}" class="flow-action-card {{ !$canEntry ? 'disabled-node' : '' }}" {!! $canEntry ? 'target="aintims_hg05"' : '' !!}>
                            <div class="flow-badge-code">HG05</div>
                            <div class="flow-card-body">
                                <div class="flow-card-text">
                                    <span class="flow-card-title">Training Session Registration</span>
                                </div>
                                <div class="d-flex align-items-center" style="gap: 6px; margin-left: auto; flex-shrink: 0;">
                                    <span class="wf-dev-status wf-dev-status-trial">READY FOR TRIAL</span>
                                    @if(!$canEntry) <i class="bi bi-lock-fill text-danger"></i> @endif
                                </div>
                            </div>
                        </a>
                    </div>
                </div>
            </div>

            <!-- STEP 3: ENROLL & REGISTER PARTICIPANTS -->
            <div class="flow-step-node">
                <div class="flow-step-number">3</div>
                <div class="flow-step-content">
                    <h5 class="flow-step-title"><i class="bi bi-people-fill mr-1"></i> Step 3: Training Registration &amp; Enrollment (HG06)</h5>
                    <p class="flow-step-desc">Register subordinates or self-register to participate in scheduled training sessions.</p>
                    <div class="flow-links-grid">
                        <a href="{{ route('training.self_register') }}" class="flow-action-card" target="aintims_hg06">
                            <div class="flow-badge-code">HG06</div>
                            <div class="flow-card-body">
                                <div class="flow-card-text">
                                    <span class="flow-card-title">Training Registration (Participants)</span>
                                </div>
                                <div class="d-flex align-items-center" style="gap: 6px; margin-left: auto; flex-shrink: 0;">
                                    <span class="wf-dev-status wf-dev-status-trial">READY FOR TRIAL</span>
                                </div>
                            </div>
                        </a>
                    </div>
                </div>
            </div>

            <!-- STEP 4: ATTENDANCE & TRAINING MANAGEMENT -->
            <div class="flow-step-node">
                <div class="flow-step-number">4</div>
                <div class="flow-step-content">
                    <h5 class="flow-step-title"><i class="bi bi-ui-checks mr-1"></i> Step 4: Attendance &amp; Training Records Entry</h5>
                    <p class="flow-step-desc">Verify training management details and record which enrolled participants successfully attended the training.</p>
                    <div class="flow-links-grid">
                        <!-- HG01: Employee Training Record (Departmental) -->
                        <a href="{{ $hasHg01 ? route('hr.hg01.index') : 'javascript:void(0)' }}" class="flow-action-card {{ !$hasHg01 ? 'disabled-node' : '' }}" {!! $hasHg01 ? 'target="aintims_hg01"' : '' !!}>
                            {{-- Notification badge kept for future activation per user request:
                            @if(($stats['attend_records_count'] ?? 0) > 0)
                                <div class="wf-notif-pill" title="{{ $stats['attend_records_count'] }} records with status ATTEND submitted by Department">
                                    {{ $stats['attend_records_count'] > 999 ? '999+' : $stats['attend_records_count'] }}
                                </div>
                            @endif
                            --}}
                            <div class="flow-badge-code">HG01</div>
                            <div class="flow-card-body">
                                <div class="flow-card-text">
                                    <span class="flow-card-title">Employee Training Record (Departmental)</span>
                                </div>
                                <div class="d-flex align-items-center" style="gap: 6px; margin-left: auto; flex-shrink: 0;">
                                    <span class="wf-dev-status wf-dev-status-trial">READY FOR TRIAL</span>
                                    @if(!$hasHg01) <i class="bi bi-lock-fill text-danger"></i> @endif
                                </div>
                            </div>
                        </a>

                        <!-- HG02: Employee Training Record (Training Department) -->
                        <a href="{{ $hasHg02 ? route('hr.hg02.index') : 'javascript:void(0)' }}" class="flow-action-card {{ !$hasHg02 ? 'disabled-node' : '' }}" {!! $hasHg02 ? 'target="aintims_hg02"' : '' !!}>
                            {{-- Notification badge kept for future activation per user request:
                            @if(($stats['attend_records_count'] ?? 0) > 0)
                                <div class="wf-notif-pill" title="{{ $stats['attend_records_count'] }} records with status ATTEND requiring TND attention">
                                    {{ $stats['attend_records_count'] > 999 ? '999+' : $stats['attend_records_count'] }}
                                </div>
                            @endif
                            --}}
                            <div class="flow-badge-code">HG02</div>
                            <div class="flow-card-body">
                                <div class="flow-card-text">
                                    <span class="flow-card-title">Employee Training Record (Training Department)</span>
                                </div>
                                <div class="d-flex align-items-center" style="gap: 6px; margin-left: auto; flex-shrink: 0;">
                                    <span class="wf-dev-status wf-dev-status-trial">READY FOR TRIAL</span>
                                    @if(!$hasHg02) <i class="bi bi-lock-fill text-danger"></i> @endif
                                </div>
                            </div>
                        </a>

                        <a href="{{ $canTM ? route('training.index') : 'javascript:void(0)' }}" class="flow-action-card {{ !$canTM ? 'disabled-node' : '' }}" {!! $canTM ? 'target="aintims_hg07"' : '' !!}>
                            <div class="flow-badge-code">HG07</div>
                            <div class="flow-card-body">
                                <div class="flow-card-text">
                                    <span class="flow-card-title">Training Session Status</span>
                                </div>
                                <div class="d-flex align-items-center" style="gap: 6px; margin-left: auto; flex-shrink: 0;">
                                    <span class="wf-dev-status wf-dev-status-trial">READY FOR TRIAL</span>
                                    @if(!$canTM) <i class="bi bi-lock-fill text-danger"></i> @endif
                                </div>
                            </div>
                        </a>

                        <a href="{{ $canKIV ? route('training.attendance') : 'javascript:void(0)' }}" class="flow-action-card {{ !$canKIV ? 'disabled-node' : '' }}" {!! $canKIV ? 'target="aintims_hg08"' : '' !!}>
                            <div class="flow-badge-code">HG08</div>
                            <div class="flow-card-body">
                                <div class="flow-card-text">
                                    <span class="flow-card-title">Employee Training Attendance</span>
                                </div>
                                <div class="d-flex align-items-center" style="gap: 6px; margin-left: auto; flex-shrink: 0;">
                                    <span class="wf-dev-status wf-dev-status-trial">READY FOR TRIAL</span>
                                    @if($stats['trainings_to_notify'] > 0)
                                        <span class="wf-bubble wf-bubble-warning">{{ $stats['trainings_to_notify'] }} Pending</span>
                                    @endif
                                    @if(!$canKIV) <i class="bi bi-lock-fill text-danger"></i> @endif
                                </div>
                            </div>
                        </a>
                    </div>
                </div>
            </div>

            <!-- STEP 5: VERIFICATION & EFFECTIVENESS EVALUATION -->
            <div class="flow-step-node">
                <div class="flow-step-number">5</div>
                <div class="flow-step-content">
                    <h5 class="flow-step-title"><i class="bi bi-award-fill mr-1"></i> Step 5: Training Verification Status &amp; Evaluation</h5>
                    <p class="flow-step-desc">Verify assessments, evaluate trainee performance after the observation timeframe, and final approve the e-signature.</p>
                    <div class="flow-links-grid">
                        <a href="{{ route('supervisor.dashboard', ['test_level' => '03']) }}" class="flow-action-card" target="aintims_hg09">
                            <div class="flow-badge-code">HG09</div>
                            <div class="flow-card-body">
                                <div class="flow-card-text">
                                    <span class="flow-card-title">Training Verification Status</span>
                                </div>
                                <div class="d-flex align-items-center" style="gap: 6px; margin-left: auto; flex-shrink: 0;">
                                    <span class="wf-dev-status wf-dev-status-trial">READY FOR TRIAL</span>
                                </div>
                            </div>
                        </a>

                        <a href="{{ route('training.verification.evaluations') }}" class="flow-action-card flow-card-emerald" target="aintims_hg10">
                            <div class="flow-badge-code">HG10</div>
                            <div class="flow-card-body">
                                <div class="flow-card-text">
                                    <span class="flow-card-title"><i class="bi bi-shield-fill-check mr-1" style="color: #fde047;"></i> TRAINING AND DEVELOPMENT DEPARTMENT TASK CENTER - FINAL VERIFICATIONS</span>
                                </div>
                                <div class="d-flex align-items-center" style="gap: 6px; margin-left: auto; flex-shrink: 0;">
                                    <span class="wf-dev-status" style="background: rgba(255, 255, 255, 0.95); color: #047857; border: 1px solid #a7f3d0; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">READY FOR TRIAL</span>
                                </div>
                            </div>
                        </a>
                    </div>
                </div>
            </div>

            <!-- STEP 6: HISTORY RECORDS & AUDITING -->
            <div class="flow-step-node">
                <div class="flow-step-number">6</div>
                <div class="flow-step-content">
                    <h5 class="flow-step-title"><i class="bi bi-archive-fill mr-1"></i> Step 6: Records, Reports &amp; System Settings</h5>
                    <p class="flow-step-desc">Officially convert qualified results to permanent training folders. Generate reports and monitor compliance audits.</p>
                    <div class="flow-links-grid">
                        <a href="{{ $canAdvTM ? route('training.all_records') : 'javascript:void(0)' }}" class="flow-action-card {{ !$canAdvTM ? 'disabled-node' : '' }}" {!! $canAdvTM ? 'target="aintims_hg11"' : '' !!}>
                            <div class="flow-badge-code">HG11</div>
                            <div class="flow-card-body">
                                <div class="flow-card-text">
                                    <span class="flow-card-title">Training Records</span>
                                </div>
                                <div class="d-flex align-items-center" style="gap: 6px; margin-left: auto; flex-shrink: 0;">
                                    <span class="wf-dev-status wf-dev-status-progress">IN-PROGRESS</span>
                                    @if(!$canAdvTM) <i class="bi bi-lock-fill text-danger"></i> @endif
                                </div>
                            </div>
                        </a>

                        <a href="{{ $canAdvTM ? route('training.print_on_demand') : 'javascript:void(0)' }}" class="flow-action-card {{ !$canAdvTM ? 'disabled-node' : '' }}" {!! $canAdvTM ? 'target="aintims_hgr1"' : '' !!}>
                            <div class="flow-badge-code">HGR1</div>
                            <div class="flow-card-body">
                                <div class="flow-card-text">
                                    <span class="flow-card-title">Training Related Reports</span>
                                </div>
                                <div class="d-flex align-items-center" style="gap: 6px; margin-left: auto; flex-shrink: 0;">
                                    <span class="wf-dev-status wf-dev-status-progress">IN-PROGRESS : 6/17</span>
                                    @if(!$canAdvTM) <i class="bi bi-lock-fill text-danger"></i> @endif
                                </div>
                            </div>
                        </a>

                        <a href="{{ $userLevel >= 3 ? route('training.setup.master') : 'javascript:void(0)' }}" class="flow-action-card {{ $userLevel < 3 ? 'disabled-node' : '' }}" {!! $userLevel >= 3 ? 'target="aintims_hg13"' : '' !!}>
                            <div class="flow-badge-code">HG13</div>
                            <div class="flow-card-body">
                                <div class="flow-card-text">
                                    <span class="flow-card-title">Quiz, OJT Criteria &amp; Material Setup</span>
                                </div>
                                <div class="d-flex align-items-center" style="gap: 6px; margin-left: auto; flex-shrink: 0;">
                                    <span class="wf-dev-status wf-dev-status-trial">READY FOR TRIAL</span>
                                    @if($userLevel < 3) <i class="bi bi-lock-fill text-danger"></i> @endif
                                </div>
                            </div>
                        </a>
                        
                        <a href="{{ $canSettings ? route('admin.settings') : 'javascript:void(0)' }}" class="flow-action-card {{ !$canSettings ? 'disabled-node' : '' }}" {!! $canSettings ? 'target="aintims_settings"' : '' !!}>
                            <div class="flow-badge-code">SETT</div>
                            <div class="flow-card-body">
                                <div class="flow-card-text">
                                    <span class="flow-card-title">System Settings</span>
                                </div>
                                @if(!$canSettings) <i class="bi bi-lock-fill text-danger"></i> @endif
                            </div>
                        </a>

                        <a href="{{ $canAudit ? route('admin.audit') : 'javascript:void(0)' }}" class="flow-action-card {{ !$canAudit ? 'disabled-node' : '' }}" {!! $canAudit ? 'target="aintims_audit"' : '' !!}>
                            <div class="flow-badge-code">AUDT</div>
                            <div class="flow-card-body">
                                <div class="flow-card-text">
                                    <span class="flow-card-title">Audit Trail Log</span>
                                </div>
                                @if(!$canAudit) <i class="bi bi-lock-fill text-danger"></i> @endif
                            </div>
                        </a>
                                @if(!$canAudit) <i class="bi bi-lock-fill text-danger"></i> @endif
                            </div>
                        </a>
                    </div>
                </div>
            </div>

        </div>

    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Real-Time Clock
        function updateClock() {
            const now = new Date();
            const timeStr = now.toLocaleTimeString('en-GB', { hour12: false });
            const clockEl = document.getElementById('clock');
            if (clockEl) clockEl.innerText = timeStr;
        }
        setInterval(updateClock, 1000);
        updateClock();
    });
</script>
@endsection
