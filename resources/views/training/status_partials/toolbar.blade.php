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

        // Get Numeric Access level
        $userLevelNum = (int)substr(auth()->user()->getALevel('TEVAL'), 0, 2);
        $canDelete = ($userLevelNum === 4);
        $canSave = ($userLevelNum >= 2 && $userLevelNum !== 5);
    @endphp

    @include('layouts.user_profile_panel', [
        'code' => 'HG07',
        'title' => 'TRAINING SESSION STATUS / ARRANGEMENT',
        'buttons' => '
            <button type="button" id="btnEdit" class="sap-btn" onclick="toggleEdit()"><i class="bi bi-pencil"></i> Edit</button>
            <button type="button" id="btnSave" class="sap-btn" onclick="submitStatusForm()" disabled><i class="bi bi-save"></i> Save</button>
            <button type="button" id="btnDelete" class="sap-btn sap-btn-danger" onclick="deleteCurrentSession()" ' . (!$canDelete ? 'disabled' : '') . '><i class="bi bi-trash"></i> Delete</button>
            <button type="button" id="btnPrint" class="sap-btn" onclick="printSessionReport()"><i class="bi bi-printer"></i> Print</button>
            <a href="' . route('dashboard') . '" class="sap-btn sap-btn-danger" onclick="if(typeof isEditMode !== \'undefined\' && isEditMode && !confirm(\'Discard unsaved changes?\')) return false;"><i class="bi bi-x-circle"></i> Close</a>
        '
    ])

    @if(session('success'))
        <div class="alert alert-success py-2 small mb-3 shadow-sm"><i class="bi bi-check-circle-fill mr-1"></i> {{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger py-2 small mb-3 shadow-sm"><i class="bi bi-exclamation-triangle-fill mr-1"></i> {{ session('error') }}</div>
    @endif
