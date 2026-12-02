    @php
        $clientIp = request()->ip();
        $host = gethostbyaddr($clientIp);
        $workstation = ($host !== $clientIp) ? explode('.', $host)[0] : $clientIp;
        if (in_array(strtolower($workstation), ['localhost', '127', '::1', '127.0.0.1'])) {
            $workstation = gethostname();
        }
        $workstation = strtoupper($workstation);
    @endphp

    <!-- Legacy Welcome to AINTRIMS User Profile Panel -->
    <div class="card shadow-sm" style="background: rgba(255, 255, 255, 0.82) !important; backdrop-filter: blur(18px) saturate(180%); -webkit-backdrop-filter: blur(18px) saturate(180%); border: 1.5px solid rgba(100, 116, 139, 0.6) !important; border-radius: 6px !important; margin-bottom: 5px !important; box-shadow: 0 8px 24px rgba(0, 0, 0, 0.25) !important; flex-shrink: 0; overflow: hidden;">
        <div class="card-header gradient-card-header py-1.5 px-3 d-flex justify-content-between align-items-center" style="background: linear-gradient(90deg, #0f172a 0%, #004085 50%, #0f172a 100%) !important; border-bottom: 2px solid #ea580c !important; backdrop-filter: blur(10px); box-shadow: 0 2px 4px rgba(0, 0, 0, 0.15) !important;">
            <span class="font-weight-bold text-uppercase welcome-panel-title" style="color: #ffffff !important; font-size: 11.5px; letter-spacing: 0.5px; text-shadow: 0 1px 2px rgba(0,0,0,0.8); display: inline-flex; align-items: center;"><i class="bi bi-person-badge-fill text-info mr-1.5" style="color: #38bdf8 !important;"></i> Welcome to AINTRIMS</span>
            <div class="d-flex align-items-center" style="gap: 6px;">
                <span class="btn-hg08-view active-view-btn" style="width: 115px;">ADMIN VIEW</span>
                <a href="{{ route('dashboard.switch', 'user') }}" target="aintims_user_dashboard" class="btn-hg08-view" style="width: 115px;">PERSONAL VIEW</a>
                <a href="{{ route('flow_menu') }}" target="aintims_flow" class="btn-hg08-view" style="width: 165px;"><i class="bi bi-diagram-3-fill mr-1"></i> FLOW PROCESS MENU</a>
                <a href="{{ route('dashboard') }}" target="aintims_dashboard" class="sap-btn sap-btn-danger" style="font-size: 11px !important; height: 32px !important; min-height: 32px !important; padding: 0 16px; border-radius: 4px; line-height: 1;"><i class="bi bi-x-circle"></i> Close</a>
            </div>
        </div>
        <div class="card-body p-3 d-flex align-items-center flex-wrap" style="background: rgba(255, 255, 255, 0.72) !important; backdrop-filter: blur(18px);">
            <!-- Profile Photo -->
            <div class="profile-pic-container mr-4 mb-2 mb-md-0" style="width: 75px; height: 95px; border: 2px solid rgba(203, 213, 225, 0.8); background: rgba(255, 255, 255, 0.6); display: flex; align-items: center; justify-content: center; overflow: hidden; border-radius: 4px; box-shadow: inset 0 0 10px rgba(0,0,0,0.05);">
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
            
            <!-- Profile Information Table -->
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

                <!-- KPI Metric Bubbles -->
                <div class="d-flex align-items-center ml-auto" style="gap: 10px;">
                    <div onclick="$('#tab-tee-link').tab('show');" style="flex: 1 1 0; min-width: 0; background: #fef2f2 !important; border: 1px solid #fecaca !important; border-radius: 4px; padding: 6px 10px; display: flex; flex-direction: column; justify-content: space-between; height: 75px; cursor: pointer; box-shadow: 0 2px 4px rgba(0,0,0,0.03);">
                        <div class="d-flex justify-content-between align-items-center">
                            <span style="font-weight: 800 !important; font-size: 9.5px !important; color: #991b1b !important; text-transform: uppercase; white-space: nowrap !important;">PENDING TEE</span>
                            <i class="bi bi-award-fill text-danger" style="font-size: 11px !important;"></i>
                        </div>
                        <div>
                            <span class="profile-val profile-val-mono" style="font-size: 10px !important; font-weight: 800 !important; color: #dc2626 !important; border-color: #fca5a5 !important; padding: 2px 7px !important; background: #ffffff !important;">{{ $pendingTeeCount }}</span>
                        </div>
                        <div style="color: #991b1b !important; font-size: 8.5px !important; font-weight: 700; white-space: nowrap !important;">Action required</div>
                    </div>

                    <div onclick="$('#tab-quiz-link').tab('show');" style="flex: 1 1 0; min-width: 0; background: #f0fdf4 !important; border: 1px solid #bbf7d0 !important; border-radius: 4px; padding: 6px 10px; display: flex; flex-direction: column; justify-content: space-between; height: 75px; cursor: pointer; box-shadow: 0 2px 4px rgba(0,0,0,0.03);">
                        <div class="d-flex justify-content-between align-items-center">
                            <span style="font-weight: 800 !important; font-size: 9.5px !important; color: #166534 !important; text-transform: uppercase; white-space: nowrap !important;">QUIZ MARKS</span>
                            <i class="bi bi-pencil-square text-success" style="font-size: 11px !important;"></i>
                        </div>
                        <div>
                            <span class="profile-val profile-val-mono" style="font-size: 10px !important; font-weight: 800 !important; color: #16a34a !important; border-color: #86efac !important; padding: 2px 7px !important; background: #ffffff !important;">{{ $pendingQuizMarkingCount }}</span>
                        </div>
                        <div style="color: #166534 !important; font-size: 8.5px !important; font-weight: 700; white-space: nowrap !important;">Grade & verify</div>
                    </div>

                    <div style="flex: 1 1 0; min-width: 0; background: #ffffff !important; border: 1px solid #cbd5e1 !important; border-radius: 4px; padding: 6px 10px; display: flex; flex-direction: column; justify-content: space-between; height: 75px; box-shadow: 0 2px 4px rgba(0,0,0,0.03);">
                        <div class="d-flex justify-content-between align-items-center">
                            <span style="font-weight: 800 !important; font-size: 9.5px !important; color: #0f172a !important; text-transform: uppercase; white-space: nowrap !important;">COMPLETED EVALS</span>
                            <i class="bi bi-check-circle-fill text-primary" style="font-size: 11px !important;"></i>
                        </div>
                        <div>
                            <span class="profile-val profile-val-mono" style="font-size: 10px !important; font-weight: 800 !important; color: #004085 !important; background-color: #eff6ff !important; border: 1px solid #93c5fd !important; padding: 2px 7px !important;">{{ $completedEvaluationsCount }}</span>
                        </div>
                        <div style="color: #475569 !important; font-size: 8.5px !important; font-weight: 700; white-space: nowrap !important;">Total verified</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
