@extends('layouts.app')

@section('title', 'HG09 - TRAINING VERIFICATION STATUS / EVALUATION - ' . $training->TRS)

@section('program_code', 'HG09')

@section('styles')
<style>
    .x-small { font-size: 0.75rem; }
    .table-hover tbody tr:hover { background-color: rgba(0,0,0,.02); }
    [data-theme="dark"] .bg-light { background-color: #2d3748 !important; }
    
    /* Penggayaan & Kepadatan Modal */
    .modal-compact .modal-body { padding: 1.25rem !important; }
    .modal-compact .modal-header { padding: 0.75rem 1.25rem !important; }
    .modal-compact .modal-footer { padding: 0.5rem 1.25rem !important; }
    
    [data-theme="dark"] .modal-content {
        background-color: #0f111a !important;
        color: #ffffff !important;
        border: 1px solid rgba(255,255,255,0.1) !important;
    }
    [data-theme="dark"] .modal-header {
        background-color: #07080c !important;
        border-bottom: 1px solid rgba(255,255,255,0.1) !important;
    }
    [data-theme="dark"] .modal-footer {
        background-color: #07080c !important;
        border-top: 1px solid rgba(255,255,255,0.1) !important;
    }
    [data-theme="dark"] .modal-header .close { color: #fff !important; text-shadow: none; opacity: 0.7; }
    [data-theme="dark"] .modal-header .close:hover { opacity: 1; }
    [data-theme="dark"] .text-muted { color: #cbd5e1 !important; }
    [data-theme="dark"] .bg-light-soft { background: rgba(255,255,255,0.05) !important; }
    .text-dark-mode-white { color: #1a202c; }
    [data-theme="dark"] .text-dark-mode-white { color: #ffffff !important; }
    
    /* Sorot baris sahkan semasa tuding tetikus */
    .table-verify tbody tr:hover {
        border-left: 3px solid #ff9f43 !important;
    }
    


    /* Butang Garis Luar Biru Langit */
    .btn-outline-sky {
        color: #00d2ff !important;
        border: 1px solid #00d2ff !important;
        background: transparent !important;
        transition: all 0.3s ease;
    }
    .btn-outline-sky:hover {
        background-color: #00d2ff !important;
        color: #000 !important;
        box-shadow: 0 0 10px rgba(0, 210, 255, 0.5);
    }

    /* Bucu Bulat untuk Kad */
    .rounded-card-sys {
        border-radius: 12px !important;
        overflow: hidden !important;
        border: 1px solid var(--border-color) !important;
    }

    .tfoot-custom {
        background-color: var(--card-header-bg) !important;
        border-top: 2px solid var(--border-color);
    }

    .tfoot-custom td {
        padding-top: 8pt !important;
        padding-bottom: 8pt !important;
    }

    /* Baris Khas untuk Tindakan Pengepala */
    .header-action-row th {
        background-color: rgba(255, 255, 255, 0.05) !important;
        padding-top: 6px !important;
        padding-bottom: 6px !important;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1) !important;
    }

    .select-all-caption {
        font-size: 5.5pt !important;
        color: #ff9f43;
        font-weight: 800;
        text-transform: none;
        margin-top: 2px;
        display: block;
        line-height: 1;
    }

    /* Amaran Lebih Jelas untuk Mod Gelap */
    [data-theme="dark"] .footer-warning {
        background-color: rgba(255, 77, 77, 0.15) !important;
        color: #ff4d4d !important;
        border-left: 3px solid #ff4d4d !important;
    }
    [data-theme="dark"] .footer-warning i {
        color: #ff4d4d !important;
    }


</style>
@endsection

@section('content')
<div class="container py-4">
    @include('layouts.user_profile_panel', [
        'code' => 'HG09',
        'title' => 'TRAINING VERIFICATION STATUS / EVALUATION',
        'buttons' => '
            <button type="button" id="btnNew" class="sap-btn" disabled><i class="bi bi-file-earmark-plus"></i> New</button>
            <button type="button" id="btnEdit" class="sap-btn" disabled><i class="bi bi-pencil"></i> Edit</button>
            <button type="button" id="btnSave" class="sap-btn" disabled><i class="bi bi-save"></i> Save</button>
            <button type="button" id="btnDelete" class="sap-btn" disabled><i class="bi bi-trash"></i> Delete</button>
            <button type="button" id="btnPrint" class="sap-btn" disabled><i class="bi bi-printer"></i> Print</button>
            <a href="' . route('training.verification.index') . '" class="sap-btn"><i class="bi bi-x-circle"></i> Close</a>
        '
    ])
        <div class="d-flex justify-content-between align-items-end">
            <div>
                <h2 class="mb-1 text-primary font-weight-bold">{{ $training->TName }}</h2>
                <p class="text-muted mb-0">TRS: <strong class="text-dark">{{ $training->TRS }}</strong> | {{ __('ui.start_date') }}: {{ $training->TSDate }} | {{ __('ui.venue') }}: {{ $training->Venue }}</p>
            </div>
            <div class="text-end">
                <span class="badge badge-status-sys {{ $training->TEE_Status === 'Yes' ? 'bg-info' : 'bg-secondary' }} mb-2 d-inline-flex">
                    TEE: {{ $training->TEE_Status === 'Yes' ? 'REQUIRED' : 'N/A' }}
                </span>
                <span class="badge badge-status-sys {{ $training->Status === 'Yes' ? 'bg-success' : 'bg-secondary' }} d-inline-flex">
                    {{ __('ui.status') }}: {{ $training->Status === 'Yes' ? 'OPEN' : 'CLOSED' }}
                </span>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-4 rounded-card-sys">
        <div class="card-header py-3" style="background-color: var(--card-header-bg) !important;">
            <h5 class="mb-0 font-weight-bold text-primary"><i class="bi bi-people-fill mr-2"></i>{{ __('ui.participant_list') }} & {{ __('ui.verification') }}</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-verify align-middle mb-0" style="font-size: 12px;">
                    <thead class="theme-thead">
                        <!-- Baris 1: Label Standard -->
                        <tr>
                            <th class="ps-3">Employee</th>
                            <th>{{ __('ui.department') }}</th>
                            <th class="text-center">Attended</th>
                            <th class="text-center">Handout Collected</th>
                            <th class="text-center">Assessment</th>
                            <th class="text-center">Status</th>
                            <th class="text-end pe-3">{{ __('ui.action') }}</th>
                        </tr>
                        <!-- Baris 2: Kawalan Pukal (Susunan Menegak untuk Penjajaran Tengah) -->
                        <tr class="header-action-row">
                            <th colspan="2" class="border-0"></th>
                            <th class="border-0 text-center">
                                <div class="d-flex flex-column align-items-center">
                                    <input type="checkbox" id="selectAllAttended" 
                                           style="cursor: pointer; width: 14px; height: 14px; accent-color: #ff9f43;">
                                    <label for="selectAllAttended" class="select-all-caption mb-0">Select All</label>
                                </div>
                            </th>
                            <th class="border-0 text-center">
                                <div class="d-flex flex-column align-items-center">
                                    <input type="checkbox" id="selectAllHandout" 
                                           style="cursor: pointer; width: 14px; height: 14px; accent-color: #ff9f43;">
                                    <label for="selectAllHandout" class="select-all-caption mb-0">Select All</label>
                                </div>
                            </th>
                            <th colspan="3" class="border-0"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($participantsData as $p)
                        <tr id="row-{{ $p['emp_no'] }}">
                            <td class="ps-3 align-middle">
                                <span class="fw-bold">{{ $p['emp_no'] }}</span> - {{ $p['name'] }}
                            </td>
                            <td class="align-middle">{{ $p['dept'] }}</td>
                            <td class="text-center align-middle">
                                <input type="checkbox" class="participant-toggle attended-checkbox" 
                                       data-emp="{{ $p['emp_no'] }}" data-field="attended"
                                       {{ $p['attended'] ? 'checked' : '' }}
                                       {{ $p['verified_at'] ? 'disabled' : '' }}
                                       style="cursor: pointer; width: 14px; height: 14px; accent-color: #ff9f43;">
                            </td>
                            <td class="text-center align-middle">
                                <input type="checkbox" class="participant-toggle handout-checkbox" 
                                       data-emp="{{ $p['emp_no'] }}" data-field="handout_complete"
                                       {{ $p['handout_complete'] ? 'checked' : '' }}
                                       {{ $p['verified_at'] ? 'disabled' : '' }}
                                       style="cursor: pointer; width: 14px; height: 14px; accent-color: #ff9f43;">
                            </td>
                            <td class="text-center align-middle">
                                @if($p['verified_at'])
                                    @if(($p['assessment'] ?? 'PASS') === 'FAIL')
                                        <span class="badge bg-danger text-white shadow-sm" style="font-size: 11px;">FAIL</span>
                                    @else
                                        <span class="badge bg-success text-white shadow-sm" style="font-size: 11px;">PASS</span>
                                    @endif
                                @else
                                    <select class="form-control form-control-sm assessment-select sap-input mx-auto" data-emp="{{ $p['emp_no'] }}" style="font-size: 11px; height: 26px; padding: 2px 6px; width: 80px;">
                                        <option value="PASS" {{ ($p['assessment'] ?? 'PASS') === 'PASS' ? 'selected' : '' }}>PASS</option>
                                        <option value="FAIL" {{ ($p['assessment'] ?? 'PASS') === 'FAIL' ? 'selected' : '' }}>FAIL</option>
                                    </select>
                                @endif
                            </td>
                            <td class="text-center align-middle">
                                @if($p['verified_at'])
                                    <span class="badge bg-success shadow-sm" style="font-size: 12px;">{{ __('ui.verified') }}</span>
                                    <div class="x-small text-muted" style="font-size: 9px;">
                                        {{ \Carbon\Carbon::parse($p['verified_at'])->format('d/m/y H:i') }}
                                    </div>
                                @else
                                    <span class="badge badge-pending shadow-sm" style="font-size: 12px;">{{ __('ui.pending') }}</span>
                                @endif
                            </td>
                            <td class="text-end pe-3 align-middle">
                                @if(!$p['verified_at'])
                                    <div class="btn-group">
                                        <button class="btn btn-xs btn-outline-sky font-weight-bold btn-verify" 
                                                data-emp="{{ $p['emp_no'] }}"
                                                data-name="{{ $p['name'] }}">
                                            VERIFY
                                        </button>
                                        <button class="btn btn-xs btn-outline-danger font-weight-bold btn-remove" 
                                                data-emp="{{ $p['emp_no'] }}"
                                                data-name="{{ $p['name'] }}"
                                                title="Remove / Mark as Absent">
                                            <i class="bi bi-x-lg"></i>
                                        </button>
                                    </div>
                                @else
                                    <button class="btn btn-xs btn-light" disabled title="Verified by {{ $p['verified_by'] }}">
                                        <i class="bi bi-check-circle-fill text-success"></i>
                                    </button>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <i class="bi bi-check-circle-fill text-success" style="font-size: 3rem;"></i>
                                <h5 class="mt-3 font-weight-bold">All participants verified!</h5>
                                <p class="text-muted">There are no more participants pending verification for this session.</p>
                                <a href="{{ route('training.verification.index') }}" class="btn btn-primary mt-2 shadow-sm">
                                    <i class="bi bi-arrow-left"></i> Back to List
                                </a>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    @if(count($participantsData) > 0)
                    <tfoot class="tfoot-custom">
                        <tr>
                            <!-- Sel tunggal untuk kawalan penjajaran mutlak -->
                            <td colspan="7" class="py-4 align-middle">
                                <div class="d-flex align-items-center justify-content-between">
                                    <!-- Kiri: Nota Maklumat -->
                                    <div class="ps-3 d-flex flex-column">
                                        <span class="text-muted font-weight-bold" style="font-size: 11px !important;">
                                            <i class="bi bi-info-circle-fill text-info mr-1"></i>
                                            {{ __('ui.verify_all_note') }}
                                        </span>
                                        <span class="text-muted" style="font-size: 11px !important;">{{ __('ui.notification_auto_msg') }}</span>
                                    </div>

                                    <!-- Kumpulan Kanan: Amaran + Butang (Ditetapkan pada Lajur Tindakan) -->
                                    <div class="pe-3 d-flex align-items-center">
                                        <!-- Kad Amaran Lebih Terang -->
                                        <div class="alert alert-danger footer-warning mb-0 px-3 font-weight-bold border-0 shadow-sm d-flex align-items-center mr-3" style="background-color: rgba(220, 53, 69, 0.1); border-left: 3px solid #dc3545 !important; height: 50px !important; min-width: 210px; font-size: 11px !important;">
                                            <div class="d-flex align-items-center">
                                                <i class="bi bi-exclamation-triangle-fill mr-2" style="font-size: 1.1rem;"></i>
                                                <div class="text-left" style="line-height: 1.1;">
                                                    <div>{{ __('ui.before_bulk_action') }}</div>
                                                    <div>{{ __('ui.verify_details_first') }}</div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Butang Sahkan Tegap -->
                                        <button type="button" id="btn-verify-all" class="btn btn-success font-weight-bold btn-glow-orange d-flex align-items-center justify-content-center" style="height: 50px !important; min-width: 140px; line-height: 1.2; font-size: 0.75rem !important;">
                                            <div class="text-center">
                                                @if(app()->getLocale() == 'ms')
                                                    <div>Sahkan Semua &</div>
                                                    <div>Hantar Notifikasi</div>
                                                @else
                                                    <div>Verify All &</div>
                                                    <div>Send Notification</div>
                                                @endif
                                            </div>
                                        </button>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Pengesahan (Padat & Obsidian Mendalam) -->
<div class="modal fade modal-obsidian modal-border-orange" id="verifyModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm" role="document" style="max-width: 400px;">
        <div class="modal-content shadow-lg modal-compact">
            <div class="modal-header">
                <h6 class="modal-title font-weight-bold"><i class="bi bi-shield-check text-warning mr-2"></i> {{ __('ui.confirm_verification') }}</h6>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body pt-2 pb-3 px-4">
                <p class="mb-2 small font-weight-bold text-muted">{{ __('ui.are_you_sure_verify') }}:</p>
                <div class="p-3 rounded mb-3" style="background: rgba(255,255,255,0.05); border-left: 3px solid #ff9f43;">
                    <div class="font-weight-bold h6 mb-1" id="modal-emp-name" style="color: var(--text-body);"></div>
                    <div class="xx-small font-weight-bold text-info" id="modal-emp-no"></div>
                </div>
                
                <div class="d-flex align-items-start xx-small p-2 rounded" style="background: rgba(23, 162, 184, 0.1); color: #17a2b8;">
                    <i class="bi bi-info-circle-fill mr-2 mt-1"></i>
                    <span class="font-weight-bold">{{ __('ui.finalize_attendance_msg') }}</span>
                </div>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-secondary px-3 xx-small font-weight-bold" data-dismiss="modal">{{ __('ui.cancel') }}</button>
                <button type="button" class="btn btn-orange-glow px-4 font-weight-bold xx-small" id="btn-confirm-verify">
                    {{ __('ui.verify') }}
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Notifikasi Kejayaan Pengesahan -->
<div class="modal fade modal-obsidian modal-border-success" id="successModal" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 450px;">
        <div class="modal-content shadow-lg modal-compact">
            <div class="modal-header justify-content-center" style="background-color: #22c55e; border-bottom: none !important;">
                <h6 class="modal-title font-weight-bold text-uppercase text-black mb-0" style="letter-spacing: 1px; font-size: 11px; color: #000 !important;">{{ app()->getLocale() == 'ms' ? 'BERJAYA' : 'SUCCESS' }}</h6>
            </div>
            <div class="modal-body text-center py-4 px-4">
                <i class="bi bi-send-check-fill text-success mb-3 d-block" style="font-size: 2.5rem; filter: drop-shadow(0 0 10px rgba(34,197,94,0.15));"></i>
                <h6 class="font-weight-bold text-uppercase mb-2" style="color: var(--text-body); font-size: 13px;">
                    {{ app()->getLocale() == 'ms' ? 'Notifikasi Berjaya Dihantar!' : 'Notification Sent Successfully!' }}
                </h6>
                <p class="small mb-3 text-muted" style="font-size: 12px;">
                    {{ app()->getLocale() == 'ms' ? 'E-mel automatik telah dihantar kepada penyelia:' : 'An automated email has been sent to the supervisor:' }} 
                    <br><strong class="text-info" id="success-supervisor-name"></strong>
                </p>
                
                <div class="text-left p-3 rounded xx-small mb-3" style="background: rgba(255,255,255,0.03); border: 1px dashed rgba(255,255,255,0.1);">
                    <div class="font-weight-bold mb-2 text-success text-uppercase">
                        <i class="bi bi-info-circle-fill mr-1"></i> 
                        {{ app()->getLocale() == 'ms' ? 'Apa yang berlaku seterusnya?' : 'What happens next?' }}
                    </div>
                    <ul class="pl-3 mb-0 text-muted" style="line-height: 1.5; font-size: 11px;">
                        @if(app()->getLocale() == 'ms')
                            <li>Penyelia dimaklumkan mengenai penamat latihan.</li>
                            <li>Tempoh pemerhatian selama <strong class="text-white">{{ $obsMonths }} bulan</strong> bermula sekarang.</li>
                            <li>Selepas {{ $obsMonths }} bulan, penyelia akan diminta untuk menghantar penilaian keberkesanan rasmi.</li>
                        @else
                            <li>Supervisor is informed about the training completion.</li>
                            <li>A <strong class="text-white">{{ $obsMonths }}-month observation period</strong> starts now.</li>
                            <li>After {{ $obsMonths }} months, the supervisor will be requested to submit the formal effectiveness evaluation.</li>
                        @endif
                    </ul>
                </div>
                
                <button type="button" class="btn btn-glow-green btn-block font-weight-bold py-2 mt-2" id="btn-success-ok" style="font-size: 11px;">
                    {{ app()->getLocale() == 'ms' ? 'OK, SAYA FAHAM' : 'OK, UNDERSTOOD' }}
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const trs = "{{ $training->TRS }}";
    let activeEmpNo = null;
    let activeBtn = null;

    // 1. Pilih Semua Nota
    const selectAllHandout = document.getElementById('selectAllHandout');
    if (selectAllHandout) {
        selectAllHandout.addEventListener('change', function() {
            const isChecked = this.checked;
            document.querySelectorAll('.handout-checkbox:not(:disabled)').forEach(cb => {
                if (cb.checked !== isChecked) {
                    cb.checked = isChecked;
                    updateParticipant(cb.dataset.emp, 'handout_complete', isChecked ? 1 : 0);
                }
            });
        });
    }

    // 2. Pilih Semua Hadir
    const selectAllAttended = document.getElementById('selectAllAttended');
    if (selectAllAttended) {
        selectAllAttended.addEventListener('change', function() {
            const isChecked = this.checked;
            document.querySelectorAll('.attended-checkbox:not(:disabled)').forEach(cb => {
                if (cb.checked !== isChecked) {
                    cb.checked = isChecked;
                    updateParticipant(cb.dataset.emp, 'attended', isChecked ? 1 : 0);
                }
            });
        });
    }

    // Pembantu untuk memeriksa sama ada senarai kosong dan memaparkan keadaan kosong
    function checkEmptyList() {
        const tbody = document.querySelector('.table-verify tbody');
        if (!tbody) return;
        
        const rows = tbody.querySelectorAll('tr[id^="row-"]');
        if (rows.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" class="text-center py-5">
                        <i class="bi bi-check-circle-fill text-success" style="font-size: 3rem;"></i>
                        <h5 class="mt-3 font-weight-bold">All participants verified!</h5>
                        <p class="text-muted">There are no more participants pending verification for this session.</p>
                        <a href="{{ route('training.verification.index') }}" class="btn btn-primary mt-2 shadow-sm">
                            <i class="bi bi-arrow-left"></i> Back to List
                        </a>
                    </td>
                </tr>
            `;
            // Buang pengaki jika kosong
            const tfoot = document.querySelector('.tfoot-custom');
            if (tfoot) tfoot.remove();
        }
    }

    function updateParticipant(empNo, field, value) {
        const formData = new FormData();
        formData.append(field, value);
        formData.append('_token', '{{ csrf_token() }}');

        fetch(`/training/verification/${trs}/participant/${empNo}/update`, {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (!data.success) alert('Failed to update participant status');
        })
        .catch(err => console.error(err));
    }

    function verifyParticipant(empNo, btn) {
        const row = document.getElementById(`row-${empNo}`);
        const attended = row.querySelector('.attended-checkbox').checked;
        const handout = row.querySelector('.handout-checkbox').checked;
        
        if (!attended || !handout) {
            const title = "{{ app()->getLocale() == 'ms' ? 'Pengesahan Tidak Lengkap' : 'Incomplete Verification' }}";
            const msg = "{{ app()->getLocale() == 'ms' ? 'Kedua-dua Kehadiran dan Penyerahan Nota (Handout) mestilah ditanda sebelum pengesahan.' : 'Both Attended and Handout Collected must be ticked before verification.' }}";
            showAlert('warning', title, msg);
            return;
        }

        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

        const assessment = row.querySelector('.assessment-select').value;

        // Mulakan Lapisan Kemajuan Global
        if (typeof window.startProcessing === 'function') {
            window.startProcessing('VERIFYING ATTENDANCE...', 'Creating evaluation record and notifying supervisor.');
        }

        const formData = new FormData();
        formData.append('attended', attended ? 1 : 0);
        formData.append('handout_complete', handout ? 1 : 0);
        formData.append('assessment', assessment);
        formData.append('_token', '{{ csrf_token() }}');

        fetch(`/training/verification/${trs}/participant/${empNo}/verify`, {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            // Hentikan Lapisan Kemajuan Global
            if (typeof window.stopProcessing === 'function') {
                window.stopProcessing();
            }

            if (data.success) {
                // Tunjukkan Modal Berjaya dan bukannya muat semula
                document.getElementById('success-supervisor-name').innerText = data.supervisor || 'Unknown';
                $('#successModal').modal('show');

                // Kemas kini status baris disahkan dalam senarai UI
                if (row) {
                    row.querySelectorAll('input[type="checkbox"]').forEach(cb => cb.disabled = true);
                    const select = row.querySelector('.assessment-select');
                    if (select) {
                        const val = select.value;
                        select.parentNode.innerHTML = val === 'FAIL' 
                            ? '<span class="badge bg-danger text-white shadow-sm" style="font-size: 11px;">FAIL</span>'
                            : '<span class="badge bg-success text-white shadow-sm" style="font-size: 11px;">PASS</span>';
                    }
                    const statusCell = row.cells[5];
                    if (statusCell) {
                        statusCell.innerHTML = `
                            <span class="badge bg-success shadow-sm" style="font-size: 12px;">{{ __('ui.verified') }}</span>
                            <div class="x-small text-muted" style="font-size: 9px;">Just now</div>
                        `;
                    }
                    const actionCell = row.cells[6];
                    if (actionCell) {
                        actionCell.innerHTML = `
                            <button class="btn btn-xs btn-light" disabled>
                                <i class="bi bi-check-circle-fill text-success"></i>
                            </button>
                        `;
                    }
                }
            } else {
                showAlert('danger', 'Verification Failed', data.error || 'Unknown error occurred.');
                btn.disabled = false;
                btn.innerText = 'Verify';
            }
        })
        .catch(err => {
            // Hentikan Lapisan Kemajuan Global
            if (typeof window.stopProcessing === 'function') {
                window.stopProcessing();
            }
            console.error(err);
            btn.disabled = false;
            btn.innerText = 'Verify';
        });
    }

    function bulkVerify() {
        // Pemeriksaan pengesahan untuk sahkan pukal: semua yang belum selesai mesti mempunyai kedua-dua tanda
        const pendingRows = Array.from(document.querySelectorAll('tr[id^="row-"]')).filter(row => {
            return row.querySelector('.btn-verify');
        });

        const incomplete = pendingRows.some(row => {
            const attended = row.querySelector('.attended-checkbox').checked;
            const handout = row.querySelector('.handout-checkbox').checked;
            return !attended || !handout;
        });

        if (incomplete) {
            const title = "{{ app()->getLocale() == 'ms' ? 'Pengesahan Pukal Tidak Lengkap' : 'Incomplete Bulk Verification' }}";
            const msg = "{{ app()->getLocale() == 'ms' ? 'Semua peserta mestilah mempunyai kedua-dua tanda \"Hadir\" dan \"Nota Diambil\" sebelum pengesahan pukal boleh diteruskan.' : 'All participants must have both \"Attended\" and \"Handout Collected\" ticked before bulk verification can proceed.' }}";
            showAlert('warning', title, msg);
            return;
        }

        const btnVerifyAll = document.getElementById('btn-verify-all');
        btnVerifyAll.disabled = true;
        btnVerifyAll.innerHTML = '<span class="spinner-border spinner-border-sm mr-2"></span> Processing...';

        const participants = [];
        pendingRows.forEach(row => {
            const empNo = row.id.replace('row-', '');
            const assessment = row.querySelector('.assessment-select').value;
            participants.push({
                emp_no: empNo,
                assessment: assessment
            });
        });

        // Mulakan Lapisan Kemajuan Global
        if (typeof window.startProcessing === 'function') {
            window.startProcessing('BULK VERIFICATION...', 'Processing all participants and notifying respective supervisors.');
        }

        fetch(`/training/verification/${trs}/verify-all`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                participants: participants
            })
        })
        .then(res => res.json())
        .then(data => {
            // Hentikan Lapisan Kemajuan Global
            if (typeof window.stopProcessing === 'function') {
                window.stopProcessing();
            }

            if (data.success) {
                // Untuk pukal, tunjukkan kejayaan umum bagi penyelia
                document.getElementById('success-supervisor-name').innerText = 'Respective Supervisors';
                $('#successModal').modal('show');
            } else {
                alert('Bulk verification failed: ' + (data.error || 'Unknown error'));
                btnVerifyAll.disabled = false;
                btnVerifyAll.innerHTML = '<div class="text-center"><div>Verify All &</div><div>Send Notification</div></div>';
            }
        })
        .catch(err => {
            // Hentikan Lapisan Kemajuan Global
            if (typeof window.stopProcessing === 'function') {
                window.stopProcessing();
            }
            console.error(err);
            btnVerifyAll.disabled = false;
            btnVerifyAll.innerHTML = '<div class="text-center"><div>Verify All &</div><div>Send Notification</div></div>';
        });
    }

    // 3. Suis togol (Individu)
    document.querySelectorAll('.participant-toggle').forEach(el => {
        el.addEventListener('change', function() {
            const empNo = this.dataset.emp;
            const field = this.dataset.field;
            const value = this.checked ? 1 : 0;
            
            updateParticipant(empNo, field, value);
        });
    });

    // 4. Sahkan Peserta Tunggal (Buka Modal)
    document.querySelectorAll('.btn-verify').forEach(el => {
        el.addEventListener('click', function() {
            activeEmpNo = this.dataset.emp;
            activeBtn = this;

            const row = document.getElementById(`row-${activeEmpNo}`);
            const attended = row.querySelector('.attended-checkbox').checked;
            const handout = row.querySelector('.handout-checkbox').checked;
            
            if (!attended || !handout) {
                const title = "{{ app()->getLocale() == 'ms' ? 'Pengesahan Tidak Lengkap' : 'Incomplete Verification' }}";
                const msg = "{{ app()->getLocale() == 'ms' ? 'Kedua-dua Kehadiran dan Penyerahan Nota (Handout) mestilah ditanda sebelum pengesahan.' : 'Both Attended and Handout Collected must be ticked before verification.' }}";
                showAlert('warning', title, msg);
                return;
            }
            
            document.getElementById('modal-emp-name').innerText = this.dataset.name;
            document.getElementById('modal-emp-no').innerText = 'Employee No: ' + activeEmpNo;
            
            $('#verifyModal').modal('show');
        });
    });

    // Sahkan Tunggal Modal
    document.getElementById('btn-confirm-verify').addEventListener('click', function() {
        if (activeEmpNo) {
            $('#verifyModal').modal('hide');
            verifyParticipant(activeEmpNo, activeBtn);
        }
    });

    // Kendalikan butang OK Kejayaan
    document.getElementById('btn-success-ok').addEventListener('click', function() {
        $('#successModal').modal('hide');
        window.location.reload();
    });

    // 5. Sahkan Semua Secara Pukal
    const btnVerifyAll = document.getElementById('btn-verify-all');
    if (btnVerifyAll) {
        btnVerifyAll.addEventListener('click', function() {
            bulkVerify();
        });
    }
});
</script>
@endsection
