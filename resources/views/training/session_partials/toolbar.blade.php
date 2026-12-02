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
    @endphp

    @include('layouts.user_profile_panel', [
        'code' => 'HG05',
        'title' => 'TRAINING SESSION REGISTRATION',
        'mode' => 'NORMAL MODE',
        'show_mode' => true,
        'buttons' => '
            <button type="button" id="btnCancel" class="sap-btn sap-btn-warning font-weight-bold" style="display: none;" onclick="cancelEditMode()"><i class="bi bi-x-circle"></i> Cancel</button>
            <button type="button" id="btnNew" class="sap-btn" onclick="initNewSession()"><i class="bi bi-file-earmark-plus"></i> New</button>
            <button type="button" id="btnEdit" class="sap-btn" onclick="enableEditMode()" disabled><i class="bi bi-pencil"></i> Edit</button>
            <button type="button" id="btnSave" class="sap-btn sap-btn-primary" onclick="submitSessionForm()" disabled><i class="bi bi-save"></i> Save</button>
            <button type="button" id="btnDelete" class="sap-btn sap-btn-danger" onclick="deleteSession()" disabled><i class="bi bi-trash"></i> Delete</button>
            <button type="button" id="btnPrint" class="sap-btn" onclick="printSession()" disabled><i class="bi bi-printer"></i> Print</button>
            <a href="' . route('dashboard') . '" class="sap-btn sap-btn-danger"><i class="bi bi-x-circle"></i> Close</a>
        '
    ])

    @if(session('success'))
        <div class="alert alert-success py-2 small mb-2 shadow-sm"><i class="bi bi-check-circle-fill mr-1"></i> {{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger py-2 small mb-2 shadow-sm"><i class="bi bi-exclamation-triangle-fill mr-1"></i> {{ session('error') }}</div>
    @endif

