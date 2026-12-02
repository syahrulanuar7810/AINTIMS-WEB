<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Self-Attendance Registration — {{ $training->TName ?? 'AINTRIMS' }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --bg-page: #f1f5f9;
            --card-bg: #ffffff;
            --input-bg: #ffffff;
            --accent-blue: #1e40af; /* Corporate Blue */
            --accent-blue-glow: rgba(30, 64, 175, 0.15);
            --accent-red: #dc2626; /* Corporate Red */
            --accent-red-glow: rgba(220, 38, 38, 0.15);
            --text-main: #0f172a; /* Corporate Black */
            --text-muted: #4b5563; /* Slate/Gray */
            --border-color: #cbd5e1; /* Light gray */
            --success-green: #15803d; /* Dark Green */
            --danger-red: #dc2626; /* Corporate Red */
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            -webkit-tap-highlight-color: transparent;
        }

        body {
            background-color: var(--bg-page);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 12px;
        }

        .container {
            width: 100%;
            max-width: 480px;
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 18px 16px;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.06);
            transition: all 0.3s ease;
        }

        .header {
            text-align: center;
            margin-bottom: 16px;
            position: relative;
        }

        .logo-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: auto;
            height: 60px;
            padding: 6px 20px;
            background: #ffffff;
            border: 2px solid var(--accent-blue);
            border-radius: 12px;
            margin-bottom: 8px;
            box-shadow: 0 4px 10px var(--accent-blue-glow);
        }

        .header h1 {
            font-size: 1.15rem;
            font-weight: 800;
            color: var(--text-main);
            letter-spacing: -0.01em;
            margin-bottom: 2px;
        }

        .header p {
            font-size: 0.75rem;
            color: var(--text-muted);
            line-height: 1.4;
            font-weight: 500;
        }

        .training-card {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-left: 4px solid var(--accent-blue);
            border-radius: 8px;
            padding: 10px 12px;
            margin-bottom: 16px;
        }

        .training-card .trs-badge {
            display: inline-block;
            font-size: 9px;
            font-weight: 800;
            background: #dbeafe;
            color: #1e40af;
            padding: 2px 6px;
            border-radius: 4px;
            margin-bottom: 4px;
            letter-spacing: 0.5px;
        }

        .training-card .title {
            font-size: 0.85rem;
            font-weight: 700;
            color: #004085;
            margin-bottom: 2px;
            line-height: 1.35;
        }

        .training-card .meta {
            font-size: 0.7rem;
            color: #004085;
            font-weight: 500;
        }

        .form-group {
            margin-bottom: 14px;
        }

        .form-group label {
            display: block;
            font-size: 0.7rem;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
        }

        .input-control {
            width: 100%;
            background: #ffffff;
            border: 1.5px solid var(--border-color);
            border-radius: 8px;
            padding: 10px 12px;
            font-size: 0.875rem;
            color: var(--text-main);
            font-weight: 600;
            transition: all 0.2s ease;
        }

        .input-control:focus {
            outline: none;
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 3px var(--accent-blue-glow);
        }

        .btn-action {
            width: 100%;
            background: #ffffff;
            border: 2px solid var(--accent-blue);
            color: var(--accent-blue);
            padding: 10px 16px;
            font-size: 0.825rem;
            font-weight: 800;
            border-radius: 8px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.3s ease;
        }

        .btn-action:hover, .btn-action:focus {
            background: var(--accent-blue);
            color: #ffffff;
            box-shadow: 0 4px 12px var(--accent-blue-glow);
        }

        .btn-action:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            box-shadow: none !important;
        }

        .alert-box {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #dc2626;
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-bottom: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .alert-box.alert-warning {
            background: #fffbeb;
            border-color: #fde68a;
            color: #b45309;
        }

        .verified-card {
            background: #f8fafc;
            border: 1.5px solid #cbd5e1;
            border-left: 4px solid var(--success-green);
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 14px;
            font-size: 0.8rem;
            line-height: 1.5;
        }

        .verified-card .card-head {
            font-size: 0.75rem;
            font-weight: 800;
            color: var(--success-green);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .score-modal {
            text-align: center;
            padding: 8px 0;
        }

        .score-badge {
            width: 76px;
            height: 76px;
            border-radius: 50%;
            margin: 0 auto 12px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            border: 3px solid transparent;
        }

        .score-badge.passed {
            background: #ecfdf5;
            border-color: var(--success-green);
            color: #047857;
            font-size: 34px;
        }

        .hidden {
            display: none !important;
        }
    </style>
</head>
<body>

    <div class="container">
        <!-- Top Corporate Portal Header (AIN MEDICARE SDN. BHD.) -->
        <div class="corporate-portal-header" style="text-align: center; margin-top: 0 !important; margin-bottom: 12px !important; padding: 0;">
            <div style="margin-bottom: 3px;">
                <img src="{{ asset('Logo_Ain_Baru.png') }}" alt="AIN MEDICARE SDN. BHD." style="max-height: 44px; width: auto; display: inline-block;">
            </div>
            <div style="font-size: 12pt; font-weight: 900; color: #004085; text-transform: uppercase; letter-spacing: 0.5px; line-height: 1.2;">
                AIN MEDICARE SDN. BHD.
            </div>
            <div style="font-size: 8.5pt; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.5px; margin-top: 2px;">
                Administration &amp; Human Resource Division
            </div>
        </div>

        <!-- Attendance Card Header with Circular TND Logo -->
        <div class="header" style="text-align: center; background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 12px; padding: 16px; margin-bottom: 16px; box-shadow: 0 4px 14px rgba(15, 23, 42, 0.05);">
            <div style="margin-bottom: 8px;">
                <img src="{{ asset('TND_logo.jpg') }}" alt="Training and Development Department" style="display: inline-block; width: 58px; height: 58px; object-fit: cover; object-position: center; border-radius: 50%; clip-path: circle(50%); border: 2.5px solid #ffffff; box-shadow: 0 3px 8px rgba(0,40,133,0.18);">
            </div>
            <div style="font-size: 9.5pt; font-weight: 800; color: #475569; text-transform: uppercase; letter-spacing: 0.8px; margin-bottom: 4px;">
                Training And Development Department
            </div>
            <h1 style="font-size: 1.15rem; font-weight: 900; color: #004085; text-transform: uppercase; line-height: 1.35; margin-bottom: 6px;">
                Online Attendance Registration
            </h1>
            <div>
                <span style="display: inline-block; background: #e0f2fe; color: #004085; border: 1px solid #bae6fd; font-size: 7.5pt; font-weight: 800; padding: 2px 12px; border-radius: 999px; text-transform: uppercase; letter-spacing: 0.5px;">
                    ONLINE ATTENDANCE REGISTRATION PORTAL
                </span>
            </div>
        </div>

        @if(!empty($errorMessage))
            <div class="alert-box {{ $dateScenario === 'FUTURE_DATE' ? 'alert-warning' : '' }}">
                <i class="fa-solid fa-circle-exclamation fs-5"></i>
                <div>{{ $errorMessage }}</div>
            </div>
        @endif

        @if($training)
            <div class="training-card" id="trainingSessionCard">
                <span class="trs-badge">TRS: {{ $trs }}</span>
                <div class="title">{{ $training->TName ?? 'Training Session' }}</div>
                <div class="meta">
                    <i class="fa-regular fa-calendar me-1"></i> Date: {{ \Carbon\Carbon::parse($training->TSDate)->format('d/m/Y') }}
                    &nbsp;|&nbsp; <i class="fa-solid fa-location-dot me-1"></i> Venue: {{ $training->Venue ?: 'N/A' }}
                    @if(!empty($training->Trainer))
                        &nbsp;|&nbsp; <i class="fa-solid fa-user-tie me-1"></i> Trainer: {{ $training->Trainer }}
                    @endif
                </div>
            </div>
        @endif

        @if(!$dateMismatch && $training)
            <!-- STEP 1: VERIFICATION FORM -->
            <div id="stepVerify">
                <form id="verifyForm" onsubmit="event.preventDefault(); verifyStaffRegistration();">
                    <div class="form-group">
                        <label for="txtEmpNo"><i class="fa-solid fa-id-card me-1"></i> Staff Employee Number (EmpNo)</label>
                        <input type="text" id="txtEmpNo" class="input-control" placeholder="e.g. 10450 or A1234" required autocomplete="off" autofocus>
                    </div>

                    <div id="verifyError" class="alert-box hidden"></div>

                    <button type="button" id="btnVerify" class="btn-action" onclick="verifyStaffRegistration()">
                        <i class="fa-solid fa-user-check"></i> Verify Details
                    </button>
                </form>
            </div>

            <!-- STEP 2: EMPLOYEE CONFIRMATION -->
            <div id="stepRegister" class="hidden">
                <div class="verified-card">
                    <div class="card-head">
                        <i class="fa-solid fa-circle-check"></i> Verified Staff Profile
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 4px;">
                        <span style="color: var(--text-muted); font-weight: 600;">Staff No:</span>
                        <span id="lblEmpNo" style="font-weight: 800; font-family: monospace; color: var(--accent-blue);"></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 4px;">
                        <span style="color: var(--text-muted); font-weight: 600;">Employee Name:</span>
                        <span id="lblEmpName" style="font-weight: 700; color: var(--text-main); text-align: right; max-width: 65%;"></span>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: var(--text-muted); font-weight: 600;">Department:</span>
                        <span id="lblEmpDept" style="font-weight: 600; color: var(--text-muted);"></span>
                    </div>
                </div>

                <button type="button" id="btnCheckin" class="btn-action" style="background: #16a34a; color: #ffffff; border-color: #16a34a; margin-bottom: 8px;" onclick="submitAttendanceCheckin()">
                    <i class="fa-solid fa-check-double me-1"></i> Confirm & Record Attendance
                </button>

                <button type="button" class="btn-action" style="border-color: #cbd5e1; color: var(--text-muted);" onclick="resetForm()">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back / Change Emp No
                </button>
            </div>

            <!-- STEP 3: DEDICATED SUCCESS COMPLETION VIEW -->
            <div id="stepCompletedSuccess" class="hidden">
                <div class="score-modal">
                    <div class="score-badge passed">
                        <i class="fa-solid fa-check"></i>
                    </div>

                    <h2 id="successDirectionMain" style="font-weight: 800; margin-bottom: 4px; color: var(--text-main); font-size: 1.25rem;">ATTENDANCE RECORDED</h2>
                    <p style="font-size: 0.8rem; color: var(--text-muted); margin-bottom: 16px;">Your clocking scan has been recorded.</p>
                    <p id="successSyncWarning" class="hidden" style="color: #b45309; font-size: 0.8rem;"></p>

                    <div id="successTitleMain" class="training-card" style="text-align: left; margin-bottom: 12px; font-weight: 700;">
                        <!-- Training Title -->
                    </div>

                    <div style="background: #f8fafc; border: 1px solid var(--border-color); border-radius: 8px; padding: 12px; text-align: left; font-size: 0.8rem; margin-bottom: 16px;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 6px;">
                            <span style="color: var(--text-muted); font-weight: 600;">STAFF NAME:</span>
                            <span id="successEmpNameMain" style="font-weight: 800; color: var(--text-main);"></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 6px;">
                            <span style="color: var(--text-muted); font-weight: 600;">STAFF NO:</span>
                            <span id="successEmpNoMain" style="font-weight: 800; color: var(--accent-blue); font-family: monospace;"></span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-muted); font-weight: 600;">TIMESTAMP:</span>
                            <span id="successTimeMain" style="font-weight: 700; color: var(--success-green);"></span>
                        </div>
                    </div>

                    <div style="background: #f0fdf4; border: 1.5px solid #bbf7d0; color: #166534; padding: 10px; border-radius: 8px; font-size: 0.825rem; font-weight: 700; text-align: center; margin-bottom: 14px;">
                        <i class="fa-solid fa-circle-check me-1"></i> You Can Now Safely Close This Browser
                    </div>

                    <button type="button" class="btn-action" onclick="finishPortalSession()">
                        <i class="fa-solid fa-check me-1"></i> Done / Close Window
                    </button>
                </div>
            </div>
        @endif
    </div>

    <!-- jQuery & Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        const currentTrs = "{{ $trs }}";
        let activeEmpNo = '';
        let verifiedClock = null;
        let pendingScan = null;

        function newScanRequestId() {
            const bytes = new Uint8Array(16);
            window.crypto.getRandomValues(bytes);
            bytes[6] = (bytes[6] & 15) | 64;
            bytes[8] = (bytes[8] & 63) | 128;
            const hex = Array.from(bytes, b => b.toString(16).padStart(2, '0')).join('');
            return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
        }

        @if($dateMismatch)
            setTimeout(function() {
                try { window.close(); } catch(e) {}
            }, 5000);
        @endif

        function verifyStaffRegistration() {
            const empNo = $('#txtEmpNo').val().trim();
            if (!empNo) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Input Required',
                    text: 'Please enter your Staff Employee Number.',
                    confirmButtonColor: '#1e40af'
                });
                return;
            }

            const btn = $('#btnVerify');
            btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Verifying...');
            $('#verifyError').addClass('hidden').text('');

            $.ajax({
                url: "{{ url('/public/qr-attendance/verify') }}",
                type: 'POST',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    trs: currentTrs,
                    emp_no: empNo
                },
                success: function(res) {
                    if (res.success && res.registered) {
                        if (!res.clock || !['IN', 'OUT'].includes(res.clock.direction) || !res.clock.date
                            || !Object.prototype.hasOwnProperty.call(res.clock, 'last_event_id')
                            || (res.clock.direction === 'OUT' && !res.clock.clock_in_time)) {
                            btn.prop('disabled', false).html('<i class="fa-solid fa-user-check"></i> Verify Details');
                            Swal.fire({ icon: 'error', title: 'Unable to verify scan', text: 'Clocking status is unavailable. Please retry or contact T&D.' });
                            return;
                        }
                        const storageKey = `attendance-scan:${currentTrs}:${res.emp_no}`;
                        let saved;
                        try {
                            const stored = sessionStorage.getItem(storageKey);
                            saved = stored ? JSON.parse(stored) : null;
                            if (saved && (!saved.request_id || !saved.clock || !saved.clock.date || !saved.clock.direction)) {
                                throw new Error('Invalid pending scan');
                            }
                        } catch (error) {
                            btn.prop('disabled', false).html('<i class="fa-solid fa-user-check"></i> Verify Details');
                            Swal.fire({ icon: 'error', title: 'Unable to verify scan', text: 'A previous scan could not be recovered. Please contact T&D.' });
                            return;
                        }

                        function proceed() {
                            activeEmpNo = res.emp_no;
                            pendingScan = saved;
                            verifiedClock = saved ? saved.clock : res.clock;
                            $('#lblEmpNo').text(res.emp_no);
                            $('#lblEmpName').text(res.name);
                            $('#lblEmpDept').text(res.department);
                            $('#stepVerify').addClass('hidden');
                            $('#stepRegister').removeClass('hidden');
                        }

                        let confirmation = null;
                        if (saved) {
                            confirmation = {
                                title: 'Previous Scan Pending',
                                text: `Your previous CLOCK-${saved.clock.direction} attempt may already be recorded. Retry it to check the result?`
                            };
                        } else if (res.clock.direction === 'OUT') {
                            confirmation = {
                                title: 'Confirm Clock-Out',
                                text: `You have clocked in today at ${res.clock.clock_in_time}. This scan will be marked as Clock-Out.`
                            };
                        }
                        if (confirmation) {
                            Swal.fire({
                                icon: 'question',
                                ...confirmation,
                                showCancelButton: true,
                                confirmButtonText: 'Yes, proceed',
                                cancelButtonText: 'Cancel',
                                confirmButtonColor: '#1e40af'
                            }).then(result => {
                                btn.prop('disabled', false).html('<i class="fa-solid fa-user-check"></i> Verify Details');
                                if (result.isConfirmed) proceed();
                            });
                        } else {
                            btn.prop('disabled', false).html('<i class="fa-solid fa-user-check"></i> Verify Details');
                            proceed();
                        }
                    } else {
                        btn.prop('disabled', false).html('<i class="fa-solid fa-user-check"></i> Verify Details');
                        Swal.fire({
                            icon: 'error',
                            title: 'Not Registered',
                            text: res.message || 'You are not registered in this training. Please contact T&D.',
                            confirmButtonColor: '#1e40af'
                        });
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).html('<i class="fa-solid fa-user-check"></i> Verify Details');
                    const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Unable to verify your details. Please retry or contact T&D.';
                    Swal.fire({
                        icon: 'error',
                        title: xhr.status === 403 ? 'Not Registered' : 'Verification Error',
                        text: msg,
                        confirmButtonColor: '#1e40af'
                    });
                }
            });
        }

        function submitAttendanceCheckin() {
            if (!activeEmpNo || !verifiedClock) return;

            const storageKey = `attendance-scan:${currentTrs}:${activeEmpNo}`;
            try {
                pendingScan = pendingScan || { request_id: newScanRequestId(), clock: verifiedClock };
                sessionStorage.setItem(storageKey, JSON.stringify(pendingScan));
            } catch (error) {
                Swal.fire({ icon: 'error', title: 'Unable to record attendance', text: 'Browser storage and secure random number generation are required. Please contact T&D.' });
                return;
            }
            const btn = $('#btnCheckin');
            btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Recording...');

            $.ajax({
                url: "{{ url('/public/qr-attendance/checkin') }}",
                type: 'POST',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    trs: currentTrs,
                    emp_no: activeEmpNo,
                    request_id: pendingScan.request_id,
                    clock_date: pendingScan.clock.date,
                    expected_direction: pendingScan.clock.direction,
                    expected_last_event_id: pendingScan.clock.last_event_id
                },
                success: function(res) {
                    if (res.success) {
                        const details = res.details || {};
                        const title = details.title || "{{ $training->TName ?? '' }}";
                        const empName = details.emp_name || $('#lblEmpName').text();
                        const empNo = details.emp_no || activeEmpNo;
                        sessionStorage.removeItem(storageKey);
                        pendingScan = null;
                        $('#successDirectionMain').text(`CLOCK-${details.direction} RECORDED`);
                        $('#successSyncWarning').text(res.legacy_sync_pending ? res.message : '').toggleClass('hidden', !res.legacy_sync_pending);
                        $('#successTitleMain').text(title);
                        $('#successEmpNameMain').text(empName);
                        $('#successEmpNoMain').text(empNo);
                        $('#successTimeMain').text(details.time);

                        $('#trainingSessionCard, #stepVerify, #stepRegister').addClass('hidden');
                        $('#stepCompletedSuccess').removeClass('hidden');
                    } else {
                        btn.prop('disabled', false).html('<i class="fa-solid fa-check-double me-1"></i> Confirm & Record Attendance');
                        Swal.fire({
                            icon: 'error',
                            title: 'Registration Error',
                            text: res.message || 'Failed to record attendance.',
                            confirmButtonColor: '#1e40af'
                        });
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).html('<i class="fa-solid fa-check-double me-1"></i> Confirm & Record Attendance');
                    const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to record attendance. Retry to avoid a duplicate scan.';
                    if (xhr.status === 409 && xhr.responseJSON && xhr.responseJSON.code === 'CLOCK_STATE_CHANGED') {
                        sessionStorage.removeItem(storageKey);
                        pendingScan = null;
                        resetForm();
                    }
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: msg,
                        confirmButtonColor: '#1e40af'
                    });
                }
            });
        }

        function resetForm() {
            activeEmpNo = '';
            verifiedClock = null;
            pendingScan = null;
            $('#stepRegister').addClass('hidden');
            $('#stepVerify').removeClass('hidden');
            $('#txtEmpNo').val('').focus();
        }

        function finishPortalSession() {
            try {
                window.close();
            } catch(e) {
                location.reload();
            }
        }
    </script>
</body>
</html>
