@php
    $emp = auth()->user()->employee ?? null;
    if (!$emp) {
        try {
            $emp = \App\Models\LegacyEmployee::where('empno', auth()->user()->EmpNo)->first()
                ?? \Illuminate\Support\Facades\DB::connection('mysql')->table('SY_0100')->where('EmpNo', auth()->user()->EmpNo)->first();
        } catch (\Exception $e) {}
    }

    $preferName = $emp && !empty(trim($emp->EmpName ?? $emp->empname ?? $emp->fullname ?? '')) ? trim($emp->EmpName ?? $emp->empname ?? $emp->fullname ?? '') : trim(auth()->user()->EmpName);
    
    $empGrade = ($emp && !empty(trim($emp->Grade ?? $emp->gradecode ?? $emp->grade ?? ''))) ? trim($emp->Grade ?? $emp->gradecode ?? $emp->grade ?? '') : 'GRADE4';
    $empPost  = ($emp && !empty(trim($emp->Post ?? $emp->post ?? $emp->postcode ?? '')))   ? trim($emp->Post ?? $emp->post ?? $emp->postcode ?? '') : 'OFFICER';
    $empDiv   = ($emp && !empty(trim($emp->Div ?? $emp->div ?? $emp->DivCode ?? '')))     ? trim($emp->Div ?? $emp->div ?? $emp->DivCode ?? '') : 'IFT';
    $empDept  = ($emp && !empty(trim($emp->Dept ?? $emp->dept ?? $emp->deptcode ?? '')))   ? trim($emp->Dept ?? $emp->dept ?? $emp->deptcode ?? '') : 'IFT';
    if ($empDept === 'IFS') $empDept = 'IFT';
    if ($empDiv === 'IFS') $empDiv = 'IFT';
    $empSec   = ($emp && !empty(trim($emp->seccode ?? $emp->Sec ?? $emp->sec ?? '')))     ? trim($emp->seccode ?? $emp->Sec ?? $emp->sec ?? '') : 'SDM';

    $clientIp = request()->ip();
    $host = gethostbyaddr($clientIp);
    $workstation = ($host !== $clientIp) ? explode('.', $host)[0] : $clientIp;
    if (in_array(strtolower($workstation), ['localhost', '127', '::1', '127.0.0.1'])) {
        $workstation = gethostname();
    }
    $workstation = strtoupper($workstation);

    $userLevel = auth()->user()->getALevel('TEVAL');
    $userLevelNumeric = substr(trim($userLevel), 0, 2);

    $lv = (int)$userLevelNumeric;
    $canAdd = in_array($lv, [4, 3, 2]);
    $canSave = in_array($lv, [4, 3, 2]);
    $canEdit = in_array($lv, [4, 3]);
    $canDelete = ($lv === 4);
    $canReport = in_array($lv, [4, 3, 2, 1, 5]);
@endphp


<!-- User Profile Card (Sticky Frozen Header) -->
<div class="card mb-2 shadow-sm user-profile-panel-sticky" style="position: sticky; top: 50px; z-index: 990; background: rgba(255, 255, 255, 0.80) !important; backdrop-filter: blur(18px) saturate(180%); -webkit-backdrop-filter: blur(18px) saturate(180%); border: 1.5px solid rgba(100, 116, 139, 0.5) !important; border-top: 3px solid #00d2ff !important; border-bottom: 3px solid #dc2626 !important; border-radius: 6px !important; text-transform: uppercase !important; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3) !important; overflow: hidden;">
    <div class="card-header py-1.5 px-3 d-flex justify-content-between align-items-center" style="background: linear-gradient(90deg, #0f172a 0%, #004085 50%, #0f172a 100%) !important; border-bottom: 2px solid #ea580c !important; backdrop-filter: blur(10px); box-shadow: 0 2px 4px rgba(0, 0, 0, 0.15) !important;">
        <span class="font-weight-bold text-uppercase text-white" style="font-size: 11px; letter-spacing: 0.5px; text-shadow: 0 1px 2px rgba(0,0,0,0.6); flex-shrink: 0;"><i class="bi bi-person-workspace text-info mr-1"></i> {{ $code }} : {{ $title }}</span>
        
        <!-- Language Switcher inside User Info Card Header -->
        <div class="d-flex align-items-center flex-shrink-0" style="gap: 4px;">
            <div style="display: inline-flex; background: rgba(0, 0, 0, 0.4); border: 1px solid rgba(255, 255, 255, 0.25); border-radius: 4px; padding: 2px; gap: 2px;">
                <a href="{{ route('lang.switch', 'en') }}" style="padding: 2px 8px; font-size: 9.5px; font-weight: 800; border-radius: 3px; text-decoration: none; transition: all 0.2s; {{ app()->getLocale() == 'en' ? 'background: #004085; color: #ffffff; box-shadow: 0 1px 3px rgba(0,0,0,0.3);' : 'color: #cbd5e1;' }}" title="English">
                    🇬🇧 EN
                </a>
                <a href="{{ route('lang.switch', 'ms') }}" style="padding: 2px 8px; font-size: 9.5px; font-weight: 800; border-radius: 3px; text-decoration: none; transition: all 0.2s; {{ app()->getLocale() == 'ms' ? 'background: #004085; color: #ffffff; box-shadow: 0 1px 3px rgba(0,0,0,0.3);' : 'color: #cbd5e1;' }}" title="Bahasa Melayu">
                    🇲🇾 BM
                </a>
            </div>
        </div>
    </div>
    <div class="card-body d-flex align-items-center justify-content-between flex-nowrap" style="padding: 6px 14px; background: rgba(255, 255, 255, 0.72) !important; backdrop-filter: blur(18px);">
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
        <div class="d-flex flex-wrap flex-grow-1" style="gap: 8px 24px; font-size: 10px; color: #0f172a;">
            <div>
                <table style="border-collapse: collapse;">
                    <tr>
                        <td style="font-weight: 800 !important; font-size: 10px !important; color: #0f172a !important; padding-right: 12px; padding-bottom: 5px; white-space: nowrap !important; text-transform: uppercase;">{{ __('ui.user_id_name') }}</td>
                        <td style="padding-bottom: 5px;">
                            <span class="profile-val profile-val-mono" style="min-width: 60px; width: auto; padding: 2px 7px !important; white-space: nowrap !important; display: inline-flex; align-items: center; justify-content: center; height: 21px; font-size: 10px !important; background-color: #0f172a !important; color: #ffffff !important; font-weight: 800 !important;">{{ Auth::user()->EmpNo }}</span>
                            <strong style="margin-left: 8px; color: #0f172a !important; font-size: 10px !important; font-weight: 800 !important;">{{ $preferName }}</strong>
                        </td>
                    </tr>
                    <tr>
                        <td style="font-weight: 800 !important; font-size: 10px !important; color: #0f172a !important; padding-right: 12px; padding-bottom: 5px; white-space: nowrap !important; text-transform: uppercase;">{{ __('ui.grade_position') }}</td>
                        <td style="padding-bottom: 5px;">
                            <span class="profile-val" style="min-width: 60px; width: auto; padding: 2px 7px !important; white-space: nowrap !important; display: inline-flex; align-items: center; justify-content: center; height: 21px; font-size: 10px !important; background-color: #f1f5f9 !important; border: 1px solid #cbd5e1 !important; color: #0f172a !important; font-weight: 800 !important;">{{ $empGrade }}</span>
                            <span class="profile-val" style="min-width: 75px; width: auto; margin-left: 4px; padding: 2px 7px !important; white-space: nowrap !important; display: inline-flex; align-items: center; justify-content: center; height: 21px; font-size: 10px !important; background-color: #f1f5f9 !important; border: 1px solid #cbd5e1 !important; color: #0f172a !important; font-weight: 800 !important;">{{ $empPost }}</span>
                        </td>
                    </tr>
                    <tr>
                        <td style="font-weight: 800 !important; font-size: 10px !important; color: #0f172a !important; padding-right: 12px; white-space: nowrap !important; text-transform: uppercase;">{{ __('ui.div_dept_sec') }}</td>
                        <td>
                            <span class="profile-val profile-val-navy" style="min-width: 42px; width: auto; padding: 2px 7px !important; white-space: nowrap !important; display: inline-flex; align-items: center; justify-content: center; height: 21px; font-size: 10px !important; background-color: #004085 !important; color: #ffffff !important; font-weight: 800 !important;">{{ $empDiv }}</span>
                            <span class="profile-val profile-val-navy" style="min-width: 42px; width: auto; margin-left: 4px; padding: 2px 7px !important; white-space: nowrap !important; display: inline-flex; align-items: center; justify-content: center; height: 21px; font-size: 10px !important; background-color: #004085 !important; color: #ffffff !important; font-weight: 800 !important;">{{ $empDept }}</span>
                            <span class="profile-val profile-val-navy" style="min-width: 42px; width: auto; margin-left: 4px; padding: 2px 7px !important; white-space: nowrap !important; display: inline-flex; align-items: center; justify-content: center; height: 21px; font-size: 10px !important; background-color: #004085 !important; color: #ffffff !important; font-weight: 800 !important;">{{ $empSec }}</span>
                        </td>
                    </tr>
                </table>
            </div>
            
            <div class="border-left pl-3 pl-md-4" style="border-color: #cbd5e1 !important;">
                <table style="border-collapse: collapse;">
                    <tr>
                        <td style="font-weight: 800 !important; font-size: 10px !important; color: #0f172a !important; padding-right: 12px; padding-bottom: 5px; white-space: nowrap !important; text-transform: uppercase;">{{ __('ui.workstation') }}</td>
                        <td style="padding-bottom: 5px;">
                            <span class="profile-val profile-val-black" style="min-width: 75px; width: auto; padding: 2px 7px !important; white-space: nowrap !important; display: inline-flex; align-items: center; justify-content: center; height: 21px; font-size: 10px !important; background-color: #0f172a !important; color: #ffffff !important; font-weight: 800 !important;">{{ $workstation }}</span>
                        </td>
                    </tr>
                    <tr>
                        <td style="font-weight: 800 !important; font-size: 10px !important; color: #0f172a !important; padding-right: 12px; padding-bottom: 5px; white-space: nowrap !important; text-transform: uppercase;">{{ __('ui.login_date_time') }}</td>
                        <td style="padding-bottom: 5px;">
                            <span class="profile-val profile-val-black profile-val-mono" style="min-width: 90px; width: auto; padding: 2px 7px !important; white-space: nowrap !important; display: inline-flex; align-items: center; justify-content: center; height: 21px; font-size: 10px !important; background-color: #0f172a !important; color: #ffffff !important; font-weight: 800 !important;">{{ date('d/M/Y') }}</span>
                            <span id="clock" style="font-family: monospace; font-weight: 800; color: #16a34a !important; font-size: 10px !important; margin-left: 8px;">00:00:00</span>
                        </td>
                    </tr>
                    <tr>
                        <td style="font-weight: 800 !important; font-size: 10px !important; color: #0f172a !important; padding-right: 12px; white-space: nowrap !important; text-transform: uppercase;">{{ __('ui.access_details') }}</td>
                        <td>
                            <div class="d-flex align-items-center flex-nowrap" style="gap: 5px;">
                                <span class="profile-val text-center" style="min-width: 46px; width: auto; padding: 2px 7px !important; background-color: #004085 !important; border-color: #004085 !important; color: #ffffff !important; font-weight: 800; height: 21px; font-size: 10px !important; display: inline-flex; align-items: center; justify-content: center; border-radius: 3px; text-transform: uppercase; white-space: nowrap !important;">{{ $code }}</span>
                                <span class="profile-val text-center" style="min-width: 52px; width: auto; padding: 2px 7px !important; background-color: #800000 !important; border-color: #800000 !important; color: #ffffff !important; font-weight: 800; height: 21px; font-size: 10px !important; display: inline-flex; align-items: center; justify-content: center; border-radius: 3px; white-space: nowrap !important;">LV: {{ $userLevelNumeric }}</span>
                            </div>
                        </td>
                    </tr>
                </table>
            </div>
            
            <div class="border-left pl-3 pl-md-4" style="border-color: #cbd5e1 !important;">
                <table style="border-collapse: collapse;">
                    <tr>
                        <td style="font-weight: 800 !important; font-size: 10px !important; color: #0f172a !important; padding-right: 12px; padding-bottom: 5px; white-space: nowrap !important; text-transform: uppercase;">{{ __('ui.work_schedule') }}</td>
                        <td style="padding-bottom: 5px;">
                            <span class="profile-val" style="min-width: 75px; width: auto; padding: 2px 7px !important; white-space: nowrap !important; display: inline-flex; align-items: center; justify-content: center; height: 21px; font-size: 10px !important; background-color: #f1f5f9 !important; border: 1px solid #cbd5e1 !important; color: #0f172a !important; font-weight: 800 !important;">C</span>
                        </td>
                    </tr>
                    <tr>
                        <td style="font-weight: 800 !important; font-size: 10px !important; color: #0f172a !important; padding-right: 12px; padding-bottom: 5px; white-space: nowrap !important; text-transform: uppercase;">{{ __('ui.work_in') }}</td>
                        <td style="padding-bottom: 5px;">
                            <span class="profile-val profile-val-mono" style="min-width: 80px; width: auto; padding: 2px 7px !important; white-space: nowrap !important; display: inline-flex; align-items: center; justify-content: center; height: 21px; font-size: 10px !important; background-color: #eff6ff !important; border: 1px solid #93c5fd !important; color: #004085 !important; font-weight: 800 !important;">8:12:18 AM</span>
                        </td>
                    </tr>
                    <tr>
                        <td style="font-weight: 800 !important; font-size: 10px !important; color: #0f172a !important; padding-right: 12px; white-space: nowrap !important; text-transform: uppercase;">{{ __('ui.m_parade') }}</td>
                        <td>
                            <span class="profile-val profile-val-mono" style="min-width: 80px; width: auto; padding: 2px 7px !important; white-space: nowrap !important; display: inline-flex; align-items: center; justify-content: center; height: 21px; font-size: 10px !important; background-color: #f0fdf4 !important; border: 1px solid #86efac !important; color: #15803d !important; font-weight: 800 !important;">8:12:38 AM</span>
                        </td>
                    </tr>
                </table>
            </div>


        </div>
        
        <!-- Action Control Panel (Far Right - Mode Badge & Action Toolbar Buttons) -->
        <div class="ml-auto mt-2 mt-lg-0 d-flex align-items-center justify-content-end" style="flex-shrink: 0; gap: 8px;">
            @if((isset($show_mode) && $show_mode) || in_array($code ?? '', ['HG01', 'HG02', 'HG03', 'HG05']))
                @php
                    $initMode = strtoupper($mode ?? 'NORMAL MODE');
                    $isEdit = str_contains($initMode, 'EDIT') || str_contains($initMode, 'UPDATE');
                    $isNew = str_contains($initMode, 'NEW');
                    $badgeBg = $isEdit ? '#dc2626' : ($isNew ? '#0284c7' : '#15803d');
                    $badgeBorder = $isEdit ? '#f87171' : ($isNew ? '#38bdf8' : '#22c55e');
                    $badgeIcon = $isEdit ? 'bi-pencil-square' : ($isNew ? 'bi-plus-circle' : 'bi-display');
                @endphp
                <!-- Dynamic Page / Transaction Mode Indicator Badge (NORMAL MODE / EDIT MODE / NEW MODE) -->
                <div id="page-mode-badge" class="page-mode-badge" 
                     style="display: inline-flex; align-items: center; justify-content: center; height: 28px; padding: 0 12px; border-radius: 4px; font-weight: 800; font-size: 11px; letter-spacing: 0.6px; text-transform: uppercase; background: {{ $badgeBg }} !important; border: 1.5px solid {{ $badgeBorder }} !important; color: #ffffff !important; box-shadow: 0 2px 4px rgba(0,0,0,0.25), inset 0 1px 1px rgba(255,255,255,0.3) !important; white-space: nowrap !important; user-select: none !important; transition: all 0.2s ease !important;" 
                     title="Active Transaction Mode">
                    <span style="opacity: 0.75; font-size: 8.5px; font-weight: 700; margin-right: 5px; letter-spacing: 0.5px;">MODE :</span>
                    <i class="bi {{ $badgeIcon }} mr-1.5" id="page-mode-icon" style="font-size: 11px;"></i>
                    <span id="page-mode-text">{{ $initMode }}</span>
                </div>
            @endif

            <!-- Action Toolbar Buttons -->
            <div class="sap-btn-group" style="display: flex; gap: 6px; align-items: center; justify-content: flex-start;">
                @if(isset($buttons))
                    {!! $buttons !!}
                @else
                    <button type="button" id="btnNew" class="sap-btn" disabled><i class="bi bi-file-earmark-plus"></i> {{ __('ui.new_btn') }}</button>
                    <button type="button" id="btnEdit" class="sap-btn" disabled><i class="bi bi-pencil"></i> {{ __('ui.edit_btn') }}</button>
                    <button type="button" id="btnSave" class="sap-btn" disabled><i class="bi bi-save"></i> {{ __('ui.save_btn') }}</button>
                    <button type="button" id="btnDelete" class="sap-btn sap-btn-danger" disabled><i class="bi bi-trash"></i> {{ __('ui.delete_btn') }}</button>
                    <button type="button" id="btnPrint" class="sap-btn" disabled><i class="bi bi-printer"></i> {{ __('ui.print_btn') }}</button>
                    <a href="{{ route('user.dashboard') }}" class="sap-btn sap-btn-danger"><i class="bi bi-x-circle"></i> {{ __('ui.close_btn') }}</a>
                @endif
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Live Clock for user details header
    function updateHeaderClock() {
        const now = new Date();
        const hrs = String(now.getHours()).padStart(2, '0');
        const mins = String(now.getMinutes()).padStart(2, '0');
        const secs = String(now.getSeconds()).padStart(2, '0');
        const timeStr = `${hrs}:${mins}:${secs}`;
        const clockEl = document.getElementById('clock');
        if (clockEl) {
            clockEl.innerText = timeStr;
        }
    }
    setInterval(updateHeaderClock, 1000);
    updateHeaderClock();
});
</script>
