{{-- HG10: Bahagian Meja Kerja Sesi (Sesi OJT / Kuiz dari HR_0026) --}}
{{-- Dipaparkan melalui AJAX ke dalam panel kanan #detail-panel --}}

@php
    $pendingCount = $participantsData->filter(fn($p) => empty($p['verified_at']))->count();
    $verifiedCount = $participantsData->filter(fn($p) => !empty($p['verified_at']))->count();
    $totalCount = $participantsData->count();
    $sessionDate = \Carbon\Carbon::parse($session->TSDate)->format('d M Y');
    $sessionEnd  = !empty($session->TEDate) ? \Carbon\Carbon::parse($session->TEDate)->format('d M Y') : $sessionDate;
    $methodology = $session->methodology ?? 'Training';
    $ojtNo = trim($session->OJTNo ?? '');
    $isOjtBadge = $isOjt;
@endphp

<div id="session-workbench-wrapper" data-trs="{{ $trs }}" style="display: flex; flex-direction: column; height: 100%; min-height: 0; width: 100%;">

    {{-- Kad Ringkasan Sesi --}}
    <div style="background:#ffffff;border:1px solid #cbd5e1;border-radius:4px;margin-bottom:6px;overflow:hidden;flex-shrink:0;">
        <div style="background:linear-gradient(90deg,#004085 0%,#0f172a 100%);padding:6px 12px;display:flex;align-items:center;justify-content:space-between;">
            <div style="display:flex;align-items:center;gap:6px;">
                @if($isExi ?? false)
                    <i class="bi bi-building-check" style="color:#2dd4bf;font-size:15px;"></i>
                    <span style="color:#ffffff;font-weight:800;font-size:11.5px;letter-spacing:0.4px;text-transform:uppercase;">
                        In-House (External Trainer) Session
                    </span>
                    <span style="background:#0d9488;color:#fff;font-size:9.5px;font-weight:800;border-radius:3px;padding:2px 7px;border:1px solid #2dd4bf;letter-spacing:0.3px;">EXI</span>
                @elseif($isOjtBadge)
                    <i class="bi bi-clipboard-check-fill" style="color:#38bdf8;font-size:15px;"></i>
                    <span style="color:#ffffff;font-weight:800;font-size:11.5px;letter-spacing:0.4px;text-transform:uppercase;">
                        OJT On-Job Observation Session
                    </span>
                    @if($ojtNo && $ojtNo !== 'N/A')
                        <span style="background:#004085;color:#fff;font-size:9.5px;font-weight:800;border-radius:3px;padding:2px 7px;border:1px solid #38bdf8;letter-spacing:0.3px;">{{ $ojtNo }}</span>
                    @endif
                @else
                    <i class="bi bi-journal-check" style="color:#93c5fd;font-size:15px;"></i>
                    <span style="color:#ffffff;font-weight:800;font-size:11.5px;letter-spacing:0.4px;text-transform:uppercase;">
                        Training / Quiz Session
                    </span>
                @endif
            </div>
            <div style="display:flex;align-items:center;gap:6px;">
                <button type="button" id="btnSyncAinEduWorkbench" class="btn btn-xs sap-btn font-weight-bold" onclick="syncAinEduWorkbench('{{ $trs }}')" style="font-size:9.5px;height:24px;padding:2px 8px;background:#0284c7;color:#ffffff;border:1px solid #0369a1;border-radius:4px;display:inline-flex;align-items:center;gap:4px;white-space:nowrap;" title="Sync Attendance & Quiz from AINEdu">
                    <i class="bi bi-arrow-repeat"></i> Sync AINEdu
                </button>
                <span style="background:{{ $pendingCount > 0 ? '#004085' : '#15803d' }};color:#fff;font-size:10px;font-weight:800;border-radius:3px;padding:3px 8px;">
                    {{ $pendingCount }} PENDING &bull; {{ $verifiedCount }} DONE
                </span>
            </div>
        </div>
        <div style="padding:8px 12px;display:grid;grid-template-columns:1fr 1fr 1fr;gap:6px;">
            <div>
                <div style="font-size:9px;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:0.3px;margin-bottom:2px;">Training Title</div>
                <div style="font-size:11.5px;font-weight:800;color:#0f172a;">{{ $session->TName }}</div>
            </div>
            <div>
                <div style="font-size:9px;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:0.3px;margin-bottom:2px;">Session ID (TRS)</div>
                <div style="font-size:11.5px;font-weight:800;color:#004085;font-family:monospace;">{{ $trs }}</div>
            </div>
            <div>
                <div style="font-size:9px;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:0.3px;margin-bottom:2px;">Session Period</div>
                <div style="font-size:11.5px;font-weight:700;color:#0f172a;">{{ $sessionDate }} &mdash; {{ $sessionEnd }}</div>
            </div>
            <div>
                <div style="font-size:9px;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:0.3px;margin-bottom:2px;">Methodology</div>
                <div style="font-size:11px;font-weight:700;color:#0f172a;">{{ $methodology }}</div>
            </div>
            <div>
                <div style="font-size:9px;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:0.3px;margin-bottom:2px;">Trainer / Venue</div>
                <div style="font-size:11px;font-weight:700;color:#0f172a;">{{ $session->Trainer ?? '—' }} / {{ $session->Venue ?? '—' }}</div>
            </div>
            <div>
                <div style="font-size:9px;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:0.3px;margin-bottom:2px;">Total Participants</div>
                <div style="font-size:11.5px;font-weight:800;color:#0f172a;">{{ $totalCount }}</div>
            </div>
        </div>
    </div>

    {{-- Bar Alat Pengesahan Pukal --}}
    @if($pendingCount > 0)
    <div id="bulk-toolbar" style="background:#fff5f5;border:1px solid #fecaca;border-radius:4px;padding:6px 12px;margin-bottom:6px;display:flex;align-items:center;gap:8px;flex-wrap:wrap;flex-shrink:0;">
        <label style="display:flex;align-items:center;gap:6px;font-size:11px;font-weight:900;color:#dc2626;cursor:pointer;margin:0;letter-spacing:0.3px;text-transform:uppercase;">
            <input type="checkbox" id="select-all-participants" style="width:15px;height:15px;cursor:pointer;accent-color:#dc2626;">
            <span style="text-decoration:underline;text-underline-offset:2px;">SELECT ALL PENDING</span>
        </label>
        <div style="height:20px;width:1.5px;background:#fecaca;"></div>
        <input type="text" id="tnd-session-remark" placeholder="TnD Audit Remark (optional)..."
               style="flex:1;min-width:180px;font-size:11px;font-weight:600;border:1.5px solid #93c5fd;border-radius:4px;padding:5px 10px;color:#0f172a;background:#ffffff;">
        <button type="button" id="btn-bulk-verify" class="btn btn-primary font-weight-bold"
                style="font-size:11px;padding:6px 18px;display:inline-flex;align-items:center;gap:6px;text-transform:uppercase;cursor:pointer;letter-spacing:0.3px;"
                onclick="bulkVerifySelected()">
            <i class="bi bi-check2-all"></i> VERIFY SELECTED
        </button>
        <div id="bulk-spinner" style="display:none;align-items:center;gap:6px;">
            <span class="spinner-border spinner-border-sm text-primary" role="status"></span>
            <span style="font-size:11px;font-weight:700;color:#004085;">Processing...</span>
        </div>
    </div>
    @endif

    {{-- Gaya Hover Khusus Butang Dialog Modal (Filled -> Hollow White Fill on Hover) --}}
    <style>
        .btn-dialog-cancel {
            background-color: #dc2626 !important;
            border: 1.5px solid #dc2626 !important;
            color: #ffffff !important;
            font-size: 11px !important;
            font-weight: 800 !important;
            padding: 5px 18px !important;
            border-radius: 4px !important;
            letter-spacing: 0.3px !important;
            transition: all 0.2s ease-in-out !important;
            cursor: pointer !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 4px !important;
            box-shadow: 0 2px 4px rgba(220, 38, 38, 0.2) !important;
        }
        .btn-dialog-cancel:hover,
        .btn-dialog-cancel:focus {
            background-color: #ffffff !important;
            color: #dc2626 !important;
            border-color: #dc2626 !important;
            box-shadow: 0 0 12px rgba(220, 38, 38, 0.45) !important;
        }
        .btn-dialog-cancel:hover i,
        .btn-dialog-cancel:focus i {
            color: #dc2626 !important;
        }

        .btn-dialog-proceed {
            background-color: #004085 !important;
            border: 1.5px solid #004085 !important;
            color: #ffffff !important;
            font-size: 11px !important;
            font-weight: 800 !important;
            padding: 5px 20px !important;
            border-radius: 4px !important;
            letter-spacing: 0.3px !important;
            transition: all 0.2s ease-in-out !important;
            cursor: pointer !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 4px !important;
            box-shadow: 0 2px 4px rgba(0, 64, 133, 0.2) !important;
        }
        .btn-dialog-proceed:hover,
        .btn-dialog-proceed:focus {
            background-color: #ffffff !important;
            color: #004085 !important;
            border-color: #004085 !important;
            box-shadow: 0 0 12px rgba(0, 64, 133, 0.45) !important;
        }
        .btn-dialog-proceed:hover i,
        .btn-dialog-proceed:focus i {
            color: #004085 !important;
        }
    </style>

    {{-- Dialog Box: Peringatan Pengesahan Pukal (Modal dengan Butang Proceed dan Cancel) --}}
    <div class="modal fade" id="modalBulkVerifyConfirm" tabindex="-1" role="dialog" aria-labelledby="modalBulkVerifyConfirmLabel" aria-hidden="true" style="z-index: 1060;">
        <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 520px;">
            <div class="modal-content" style="border: 2px solid #004085; border-radius: 8px; box-shadow: 0 10px 25px rgba(0,0,0,0.25); background: #ffffff;">
                <div class="modal-header py-2.5 px-3 d-flex align-items-center justify-content-between" style="background: linear-gradient(90deg, #004085 0%, #0f172a 100%); color: #ffffff; border-bottom: 3px solid #ffcc00;">
                    <h6 class="modal-title font-weight-bold mb-0 d-flex align-items-center" id="modalBulkVerifyConfirmLabel" style="font-size: 12px; letter-spacing: 0.3px; color: #ffffff;">
                        <i class="bi bi-shield-fill-exclamation mr-2" style="font-size: 17px; color: #ef4444 !important;"></i>
                        BULK VERIFICATION &amp; EVALUATION REVIEW
                    </h6>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="opacity: 0.9; text-shadow: none;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-3 text-dark" style="background: #ffffff; font-size: 11.5px; color: #0f172a;">
                    {{-- Kotak Peringatan: Real Yellow (#ffcc00), Ikon Merah (#dc2626), Teks Hitam dengan Nombor/TRS Ditebalkan (Bold) --}}
                    <div class="d-flex align-items-start gap-3 mb-3 p-3 rounded" style="background-color: #ffcc00; border: 2px solid #000000; border-left: 6px solid #000000; box-shadow: 0 3px 8px rgba(0,0,0,0.12);">
                        <i class="bi bi-exclamation-triangle-fill mr-2" style="font-size: 26px; flex-shrink: 0; color: #dc2626 !important; line-height: 1;"></i>
                        <div style="font-size: 11.5px; line-height: 1.55; color: #000000;">
                            <div style="color: #000000; font-weight: 900; font-size: 12px; letter-spacing: 0.4px; text-transform: uppercase; margin-bottom: 2px;">
                                VERIFICATION REMINDER
                            </div>
                            <div style="color: #000000; font-weight: 500;">
                                You are about to bulk-verify <b id="lbl-dialog-verify-count" style="color: #000000; font-weight: 900; font-size: 12.5px;">0</b> participant(s) for session <b style="color: #000000; font-weight: 900; font-family: monospace; font-size: 12px;">{{ $trs }}</b>.
                            </div>
                        </div>
                    </div>
                    <div style="font-size: 11px; color: #0f172a; line-height: 1.6; font-weight: 600;">
                        <p class="mb-2">
                            Selecting <strong>"SELECT ALL PENDING"</strong> will bulk-verify all participants at once. Please ensure that all participant clock-in attendance records, quiz verdicts, and/or OJT scores have been properly reviewed before proceeding.
                        </p>
                        <p class="mb-0 text-muted" style="font-size: 10px;">
                            <i class="bi bi-lock-fill mr-1 text-primary"></i> <strong>Audit Compliance:</strong> This official sign-off will finalize training completion into <strong>HR_0020</strong> and will be logged to the immutable <strong>Audit Trail</strong> under your credentials.
                        </p>
                    </div>
                </div>
                <div class="modal-footer py-2 px-3 d-flex justify-content-end" style="background: #f8fafc; border-top: 1px solid #e2e8f0; gap: 8px;">
                    <button type="button" class="btn btn-dialog-cancel" data-dismiss="modal">
                        <i class="bi bi-x-circle mr-1"></i> Cancel
                    </button>
                    <button type="button" id="btn-dialog-proceed-verify" class="btn btn-dialog-proceed" onclick="executeBulkVerifyProceed()">
                        <i class="bi bi-check2-circle mr-1"></i> Proceed
                    </button>
                </div>
            </div>
        </div>
    </div>


    {{-- Jadual Senarai Peserta (HG06 Standard: border 1px, radius 4px) --}}
    <div style="background:#ffffff;border:1px solid #cbd5e1;border-radius:4px;overflow:hidden;flex:1 1 auto;min-height:0;display:flex;flex-direction:column;">
        <div style="background:#f1f5f9;padding:7px 14px;border-bottom:2px solid #cbd5e1;display:flex;align-items:center;justify-content:space-between;flex-shrink:0;">
            <span style="font-size:11px;font-weight:800;color:#0f172a;text-transform:uppercase;letter-spacing:0.3px;">
                <i class="bi bi-people-fill" style="color:#004085;margin-right:6px;"></i>PARTICIPANT VERIFICATION LIST
            </span>
            <span id="roster-summary-badge" style="font-size:10px;font-weight:800;background:#004085;color:#fff;border-radius:3px;padding:2px 8px;">
                {{ $pendingCount }} / {{ $totalCount }} PENDING
            </span>
        </div>
        <div style="overflow-x:auto; overflow-y:auto; flex:1 1 auto; min-height:0;">
            <table style="width:100%;border-collapse:collapse;font-size:11px;">
                <thead>
                    <tr style="background:#f8fafc; position:sticky; top:0; z-index:2; box-shadow:0 1px 2px rgba(0,0,0,0.06);">
                        <th style="padding:8px 10px;color:#000;font-weight:800;font-size:10px;text-transform:uppercase;border-bottom:2px solid #cbd5e1;width:36px;text-align:center;"></th>
                        <th style="padding:8px 10px;color:#000;font-weight:800;font-size:10px;text-transform:uppercase;border-bottom:2px solid #cbd5e1;">EMPLOYEE</th>
                        <th style="padding:8px 10px;color:#000;font-weight:800;font-size:10px;text-transform:uppercase;border-bottom:2px solid #cbd5e1;width:65px;">DEPT</th>
                        @if($isExi ?? false)
                            <th style="padding:8px 10px;color:#000;font-weight:800;font-size:10px;text-transform:uppercase;border-bottom:2px solid #cbd5e1;text-align:center;width:130px;">ATTENDANCE</th>
                            <th style="padding:8px 10px;color:#000;font-weight:800;font-size:10px;text-transform:uppercase;border-bottom:2px solid #cbd5e1;">TRAINER / ASSESSMENT</th>
                        @elseif($isOjtBadge)
                            <th style="padding:8px 10px;color:#000;font-weight:800;font-size:10px;text-transform:uppercase;border-bottom:2px solid #cbd5e1;">SUPERIOR / EVALUATOR</th>
                            <th style="padding:8px 10px;color:#000;font-weight:800;font-size:10px;text-transform:uppercase;border-bottom:2px solid #cbd5e1;width:125px;text-align:center;">EVALUATION DATE</th>
                            <th style="padding:8px 10px;color:#000;font-weight:800;font-size:10px;text-transform:uppercase;border-bottom:2px solid #cbd5e1;width:135px;text-align:center;">OJT OBSERVATION RESULT</th>
                        @else
                            <th style="padding:8px 10px;color:#000;font-weight:800;font-size:10px;text-transform:uppercase;border-bottom:2px solid #cbd5e1;width:100px;text-align:center;">QUIZ SCORE</th>
                            <th style="padding:8px 10px;color:#000;font-weight:800;font-size:10px;text-transform:uppercase;border-bottom:2px solid #cbd5e1;">VERDICT</th>
                        @endif
                        <th style="padding:8px 10px;color:#000;font-weight:800;font-size:10px;text-transform:uppercase;border-bottom:2px solid #cbd5e1;width:130px;text-align:center;">STATUS</th>
                    </tr>
                </thead>
                <tbody id="roster-tbody">
                    @forelse($participantsData as $p)
                    @php
                        $isVerified = !empty($p['verified_at']);
                        $scoreVal = $isOjt ? $p['ojt_score'] : $p['quiz_score'];
                        $verdictRaw = $isOjt
                            ? ($p['ojt_status'] ?: ($p['ojt_remarks'] ?: 'COMPETENT'))
                            : ($p['quiz_remarks'] ?: ($scoreVal !== null ? ($scoreVal >= 60 ? 'PASS' : 'FAIL') : 'N/A'));
                        $scoreColor = ($scoreVal !== null && $scoreVal >= 60) ? '#15803d' : ($scoreVal !== null ? '#dc2626' : '#64748b');
                        $vU = strtoupper($verdictRaw ?? '');
                        $verdictColor = (str_contains($vU,'PASS')||str_contains($vU,'COMP')) ? '#15803d' : ((str_contains($vU,'FAIL')||str_contains($vU,'NYC')) ? '#dc2626' : '#475569');
                    @endphp
                    <tr class="roster-row {{ $isVerified ? 'verified-row' : 'pending-row' }}"
                        data-emp="{{ $p['emp_no'] }}"
                        style="border-bottom:1px solid #e2e8f0;transition:background 0.15s;{{ $isVerified ? 'background:#f0fdf4;' : '' }}">
                        <td style="text-align:center;padding:8px 6px;vertical-align:middle;">
                            @if(!$isVerified)
                                <input type="checkbox" class="participant-checkbox" value="{{ $p['emp_no'] }}"
                                       style="width:15px;height:15px;cursor:pointer;accent-color:#004085;">
                            @else
                                <i class="bi bi-check-circle-fill" style="color:#16a34a;font-size:16px;"></i>
                            @endif
                        </td>
                        <td style="padding:8px 10px;vertical-align:middle;">
                            <div style="font-weight:800;font-size:11px;color:#004085;font-family:monospace;">{{ $p['emp_no'] }}</div>
                            <div style="font-weight:700;font-size:10.5px;color:#0f172a;text-transform:uppercase;">{{ $p['name'] }}</div>
                        </td>
                        <td style="padding:8px 10px;font-size:10.5px;font-weight:700;color:#475569;vertical-align:middle;">{{ $p['dept'] }}</td>
                        
                        @if($isExi ?? false)
                            {{-- Kehadiran Diakui --}}
                            <td style="text-align:center;padding:8px 10px;vertical-align:middle;">
                                <span style="display:inline-block;background:#15803d;color:#fff;font-size:9.5px;font-weight:800;border-radius:4px;padding:3px 8px;letter-spacing:0.3px;">
                                    <i class="bi bi-check-circle-fill"></i> ATTENDED
                                </span>
                            </td>
                            {{-- Penceramah Luar & Penilaian --}}
                            <td style="padding:8px 10px;vertical-align:middle;">
                                <div style="font-weight:800;font-size:11px;color:#0f172a;display:flex;align-items:center;gap:5px;">
                                    <i class="bi bi-person-workspace text-teal" style="color:#0d9488;font-size:13px;"></i>
                                    <span>{{ $session->Trainer ?? 'EXTERNAL TRAINER' }}</span>
                                </div>
                                <div style="font-size:8.5px;color:#64748b;font-weight:700;margin-top:1px;">NO EXAM / QUIZ REQUIRED &bull; IN-HOUSE (EXT)</div>
                            </td>
                        @elseif($isOjtBadge)
                            {{-- Nama Pegawai Atasan / Penilai --}}
                            <td style="padding:8px 10px;vertical-align:middle;">
                                <div style="font-weight:800;font-size:11px;color:#0f172a;display:flex;align-items:center;gap:5px;">
                                    <i class="bi bi-person-check-fill text-primary" style="font-size:13px;"></i>
                                    <span>{{ $p['supervisor_name'] ?? 'Supervisor' }}</span>
                                </div>
                                <div style="font-size:8.5px;color:#64748b;font-weight:700;margin-top:1px;">EVALUATED BY SUPERIOR</div>
                            </td>

                            {{-- Tarikh Penilaian Selesai --}}
                            <td style="text-align:center;padding:8px 10px;vertical-align:middle;">
                                @if(!empty($p['evaluation_date']))
                                    <span style="font-weight:800;font-size:10.5px;color:#004085;font-family:monospace;display:inline-flex;align-items:center;gap:4px;">
                                        <i class="bi bi-calendar2-check-fill text-success" style="font-size:11px;"></i>
                                        {{ $p['evaluation_date'] }}
                                    </span>
                                @else
                                    <span style="color:#94a3b8;font-size:10px;font-weight:600;">—</span>
                                @endif
                            </td>

                            {{-- Keputusan Pemerhatian OJT --}}
                            <td style="text-align:center;padding:8px 10px;vertical-align:middle;">
                                @php
                                    $ojtRes = strtoupper(trim($p['ojt_status'] ?? 'COMPETENT'));
                                    $isComp = str_contains($ojtRes, 'COMP') || str_contains($ojtRes, 'PASS');
                                    $ojtBadgeColor = $isComp ? '#15803d' : '#dc2626';
                                    $ojtScore = $p['ojt_score'];
                                @endphp
                                <span style="display:inline-block;background:{{ $ojtBadgeColor }};color:#fff;font-size:9.5px;font-weight:800;border-radius:4px;padding:3px 8px;letter-spacing:0.3px;">
                                    <i class="bi {{ $isComp ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill' }}"></i> {{ $ojtRes }}
                                </span>
                                @if($ojtScore !== null)
                                    <div style="font-size:9px;font-weight:800;color:#0f172a;margin-top:2px;">{{ number_format($ojtScore, 0) }}% SCORE</div>
                                @endif
                            </td>
                        @else
                            {{-- Skor Kuiz --}}
                            <td style="text-align:center;padding:8px 10px;vertical-align:middle;">
                                @if($scoreVal !== null)
                                    <span style="display:inline-block;background:{{ $scoreColor }};color:#fff;font-size:11px;font-weight:800;border-radius:4px;padding:2px 8px;">
                                        {{ number_format($scoreVal, 1) }} pts
                                    </span>
                                @else
                                    <span style="color:#94a3b8;font-size:10px;font-weight:600;">N/A</span>
                                @endif
                            </td>

                            {{-- Keputusan Kuiz --}}
                            <td style="padding:8px 10px;vertical-align:middle;">
                                <span style="font-size:10.5px;font-weight:700;color:{{ $verdictColor }};">{{ strtoupper($verdictRaw) }}</span>
                            </td>
                        @endif

                        <td style="text-align:center;padding:8px 10px;vertical-align:middle;" id="vstatus-{{ $p['emp_no'] }}">
                            @if($isVerified)
                                <span style="display:inline-flex;align-items:center;gap:4px;background:#dcfce7;border:1.5px solid #16a34a;color:#14532d;font-size:9.5px;font-weight:800;border-radius:4px;padding:3px 8px;">
                                    <i class="bi bi-patch-check-fill"></i> DONE
                                </span>
                                @if($p['verified_at'])
                                <div style="font-size:8.5px;color:#64748b;font-weight:600;margin-top:2px;">{{ \Carbon\Carbon::parse($p['verified_at'])->format('d/m/y H:i') }}</div>
                                @endif
                            @else
                                @if(($p['verification_status'] ?? '') === 'Ready For Final Verification By TnD')
                                    <div style="font-size:8px;color:#15803d;font-weight:700;margin-bottom:2px;"><i class="bi bi-patch-check-fill mr-0.5"></i> ACKNOWLEDGED</div>
                                @endif
                                <button type="button" class="btn btn-primary btn-xs btn-quick-verify font-weight-bold" data-emp="{{ $p['emp_no'] }}"
                                        style="font-size:9.5px;padding:4px 10px;text-transform:uppercase;cursor:pointer;display:inline-flex;align-items:center;gap:4px;letter-spacing:0.2px;"
                                        onclick="quickVerify('{{ $p['emp_no'] }}', this)">
                                    <i class="bi bi-check2-circle"></i> Final Verify
                                </button>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ $isOjtBadge ? 7 : 6 }}" style="text-align:center;padding:30px;color:#64748b;font-size:12px;">
                            <i class="bi bi-people" style="font-size:2rem;opacity:0.4;"></i>
                            <div style="margin-top:8px;font-weight:700;">No participants found for this session.</div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Listview Footer: Free Scroll Summary Footer (NO PAGINATION) --}}
        <div class="border-top d-flex justify-content-between align-items-center flex-shrink-0" style="height: 42px; min-height: 42px; padding: 6px 16px !important; border-color: #cbd5e1 !important; background-color: #f8fafc !important; box-sizing: border-box;">
            <div class="d-flex align-items-center" style="gap: 8px;">
                <i class="bi bi-list-check text-primary" style="font-size: 15px;"></i>
                <span id="lblRosterCountInfo" class="font-weight-bold" style="font-size: 11px; color: #334155;">Showing all {{ $totalCount }} participants (Free Scroll)</span>
            </div>
            <div class="d-flex align-items-center" style="gap: 8px;">
                <span class="badge font-weight-bold px-2 py-1" style="font-size: 10px; background-color: #004085 !important; color: #ffffff; letter-spacing: 0.3px;">
                    <span id="lblRosterTotalPax">{{ $totalCount }}</span> PARTICIPANTS
                </span>
            </div>
        </div>
    </div>

    {{-- Skrip meja kerja sebaris --}}
    <script>
    (function() {
        var TRS        = '{{ $trs }}';
        var CSRF       = '{{ $csrfToken }}';
        var VERIFY_URL = '{{ $verifyUrl }}';

        // Bersihkan sebarang modal lama pada aras badan dokumen jika wujud
        $('body > #modalBulkVerifyConfirm').remove();
        $('.modal-backdrop').remove();

        // --- SISTEM PAPARAN ROSTER (FREE SCROLL - TANPA PAGINATION) ---
        function getRosterRows() {
            return Array.from(document.querySelectorAll('#roster-tbody .roster-row'));
        }

        window.initRosterPagination = function() {
            var rows = getRosterRows();
            rows.forEach(function(row) {
                row.style.display = '';
            });

            var elInfo = document.getElementById('lblRosterCountInfo');
            if (elInfo) elInfo.textContent = 'Showing all ' + rows.length + ' participants (Free Scroll)';
            var elTotal = document.getElementById('lblRosterTotalPax');
            if (elTotal) elTotal.textContent = rows.length;
        };

        window.changeRosterPage = function(delta) {};
        window.initRosterPagination();

        // --- PENGENDALIAN PILIHAN KOTAK SEMAK (CHECKBOX) ---
        var selectAll = document.getElementById('select-all-participants');
        if (selectAll) {
            selectAll.addEventListener('change', function() {
                var isChecked = selectAll.checked;
                // Pilih atau nyahpilih semua kotak semak baris tertunggak merentasi SEMUA halaman
                document.querySelectorAll('.roster-row.pending-row .participant-checkbox').forEach(function(cb) {
                    cb.checked = isChecked;
                });
            });
        }

        // Kemas kini status "SELECT ALL PENDING" jika kotak semak individu ditukar
        $(document).off('change.rosterCb').on('change.rosterCb', '.participant-checkbox', function() {
            var allPending = document.querySelectorAll('.roster-row.pending-row .participant-checkbox');
            var checkedPending = document.querySelectorAll('.roster-row.pending-row .participant-checkbox:checked');
            if (selectAll) {
                selectAll.checked = (allPending.length > 0 && allPending.length === checkedPending.length);
            }
        });

        // Pengesahan Tunggal Pantas
        window.quickVerify = function(empNo, btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
            doVerify([empNo]);
        };

        // Pukal: Bila pengguna klik "VERIFY SELECTED", buka Modal Peringatan dengan butang Proceed & Cancel
        window.bulkVerifySelected = function() {
            var selected = [];
            document.querySelectorAll('.participant-checkbox:checked').forEach(function(cb) {
                selected.push(cb.value);
            });
            if (selected.length === 0) {
                if (typeof appAlert === 'function') appAlert('Please select at least one participant to verify.', 'warning');
                else alert('Please select at least one participant to verify.');
                return;
            }

            // Kemas kini bilangan peserta yang dipilih ke dalam teks dialog
            var lblCount = document.getElementById('lbl-dialog-verify-count');
            if (lblCount) {
                lblCount.textContent = selected.length;
            }

            // Paparkan Kotak Dialog Pengesahan Pukal
            var $modal = $('#modalBulkVerifyConfirm');
            if ($modal.length) {
                if (!$modal.parent().is('body')) {
                    $modal.appendTo('body');
                }
                $modal.modal('show');
            } else {
                if (confirm('Proceed to bulk-verify ' + selected.length + ' participant(s)?')) {
                    window.executeBulkVerifyProceed();
                }
            }
        };

        // Tindakan apabila butang "Proceed" dalam Dialog diklik
        window.executeBulkVerifyProceed = function() {
            var selected = [];
            document.querySelectorAll('.participant-checkbox:checked').forEach(function(cb) {
                selected.push(cb.value);
            });
            if (selected.length === 0) return;

            // Tutup Modal Dialog
            var $modal = $('#modalBulkVerifyConfirm');
            if ($modal.length) {
                $modal.modal('hide');
            }

            var btn = document.getElementById('btn-bulk-verify');
            var spinner = document.getElementById('bulk-spinner');
            if (btn) btn.style.display = 'none';
            if (spinner) spinner.style.display = 'flex';

            doVerify(selected);
        };

        function doVerify(empNos) {
            var remark = (document.getElementById('tnd-session-remark') || {}).value
                        || 'Verified by Training & Development Department';
            $.ajax({
                url: VERIFY_URL,
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': CSRF },
                data: { emp_nos: empNos, tnd_remark: remark, _token: CSRF },
                success: function(resp) {
                    if (resp.success) {
                        (resp.verified || []).forEach(function(emp) {
                            var row = document.querySelector('.roster-row[data-emp="' + emp + '"]');
                            if (row) {
                                row.style.background = '#f0fdf4';
                                var cbCell = row.querySelector('td:first-child');
                                if (cbCell) cbCell.innerHTML = '<i class="bi bi-check-circle-fill" style="color:#16a34a;font-size:16px;"></i>';
                                var vstatus = document.getElementById('vstatus-' + emp);
                                if (vstatus) vstatus.innerHTML = '<span style="display:inline-flex;align-items:center;gap:4px;background:#dcfce7;border:1.5px solid #16a34a;color:#14532d;font-size:9.5px;font-weight:800;border-radius:4px;padding:3px 8px;"><i class="bi bi-patch-check-fill"></i> DONE</span><div style="font-size:8.5px;color:#64748b;font-weight:600;margin-top:2px;">Just now</div>';
                                row.classList.remove('pending-row');
                                row.classList.add('verified-row');
                            }
                        });

                        // Kira baki yang belum disahkan dalam sesi ini
                        var remaining = document.querySelectorAll('.pending-row .participant-checkbox').length;
                        var total = {{ $totalCount }};
                        var badge = document.getElementById('roster-summary-badge');
                        if (badge) badge.textContent = remaining + ' / ' + total + ' PENDING';

                        // Kemas kini pagination selepas pengesahan
                        window.initRosterPagination();

                        // Periksa sama ada SEMUA peserta kini telah disahkan
                        if (remaining === 0) {
                            // 1. Sembunyikan bar alat pukal
                            var toolbar = document.getElementById('bulk-toolbar');
                            if (toolbar) toolbar.style.display = 'none';

                            // 2. Buang baris sesi dari senarai baris gilir pengesahan kiri
                            var sessionRow = document.querySelector('.session-row[data-trs="' + TRS + '"]');
                            if (sessionRow) {
                                $(sessionRow).fadeOut(350, function() {
                                    var parentTable = $(this).closest('table');
                                    $(this).remove();

                                    // Kurangkan kiraan lencana Tab
                                    var activeTabPane = parentTable.closest('.tab-pane');
                                    var tabId = activeTabPane.attr('id');
                                    var tabNav = document.querySelector('a[href="#' + tabId + '"] .badge, button[onclick*="' + tabId.replace('-pane','-tab') + '"] .tab-count-badge');
                                    if (tabNav) {
                                        var curTabCount = parseInt(tabNav.textContent.trim()) || 0;
                                        tabNav.textContent = Math.max(0, curTabCount - 1);
                                    }

                                    // Kurangkan Lencana Jumlah Belum Selesai Pengepala
                                    var totalPendingBadge = document.querySelector('.tnd-card .sap-card-header .badge');
                                    if (totalPendingBadge) {
                                        var match = totalPendingBadge.textContent.match(/\d+/);
                                        if (match) {
                                            var newTotal = Math.max(0, parseInt(match[0]) - 1);
                                            totalPendingBadge.textContent = newTotal + ' PENDING';
                                        }
                                    }

                                    // Jika jadual tiada lagi baris sesi, paparkan keadaan kosong
                                    var tbody = parentTable.find('tbody');
                                    if (tbody.find('.session-row').length === 0) {
                                        tbody.html(`
                                            <tr>
                                                <td colspan="2" class="text-center py-5 text-muted">
                                                    <i class="bi bi-check-all text-success" style="font-size: 2.5rem; opacity: 0.5;"></i>
                                                    <div class="font-weight-bold mt-2" style="font-size: 11px; color: #000000;">All Sessions in Queue Verified</div>
                                                </td>
                                            </tr>
                                        `);
                                    }
                                });
                            }

                            // 3. Paparkan sepanduk selesai di panel meja kerja kanan
                            var completeBanner = `
                                <div class="alert alert-success mt-3 d-flex align-items-center" style="border-left: 5px solid #15803d; background: #f0fdf4; color: #14532d; font-weight: 700; font-size: 11.5px; border-radius: 6px; box-shadow: 0 2px 6px rgba(0,0,0,0.05);">
                                    <i class="bi bi-check-circle-fill mr-2" style="font-size: 22px; color: #16a34a; flex-shrink: 0;"></i>
                                    <div>
                                        <div style="font-size: 12px; font-weight: 900; color: #14532d; text-transform: uppercase; letter-spacing: 0.3px;">
                                            Session Verification Completed
                                        </div>
                                        <div>
                                            All participants for session <span class="font-monospace text-primary" style="font-weight: 800;">${TRS}</span> have been fully verified and signed off.
                                            This session is officially completed and has been removed from the Verification Queue.
                                        </div>
                                    </div>
                                </div>
                            `;
                            $('#session-workbench-wrapper').prepend(completeBanner);

                        } else {
                            // Pengesahan separa: kemas kini lencana kiraan pada baris sesi sebelah kiri
                            var sessionRow = document.querySelector('.session-row[data-trs="' + TRS + '"]');
                            if (sessionRow) {
                                var countBadge = sessionRow.querySelector('td:last-child .badge');
                                if (countBadge) countBadge.textContent = remaining;
                            }
                        }

                        if (typeof appAlert === 'function') appAlert(resp.message || 'Verification complete!', 'success');
                    }
                    var b = document.getElementById('btn-bulk-verify');
                    var s = document.getElementById('bulk-spinner');
                    if (b) b.style.display = '';
                    if (s) s.style.display = 'none';
                    var sa = document.getElementById('select-all-participants');
                    if (sa) sa.checked = false;
                },
                error: function(xhr) {
                    var msg = 'Verification failed.';
                    try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
                    if (typeof appAlert === 'function') appAlert(msg, 'danger');
                    else alert(msg);
                    var b = document.getElementById('btn-bulk-verify');
                    var s = document.getElementById('bulk-spinner');
                    if (b) b.style.display = '';
                    if (s) s.style.display = 'none';
                    document.querySelectorAll('.btn-quick-verify[disabled]').forEach(function(btn) {
                        btn.disabled = false;
                        btn.innerHTML = '<i class="bi bi-check2-circle"></i> Verify';
                    });
                }
            });
        }
    })();
    </script>
</div>

