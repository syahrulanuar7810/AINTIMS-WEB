@include('layouts.user_profile_panel', [
    'code' => 'HG08',
    'title' => 'EMPLOYEE TRAINING ATTENDANCE',
    'buttons' => '
        <button type="button" id="btnNew" class="sap-btn" disabled><i class="bi bi-file-earmark-plus"></i> New</button>
        <button type="button" id="btnEdit" class="sap-btn" disabled><i class="bi bi-pencil"></i> Edit</button>
        <button type="button" id="btnSave" class="sap-btn sap-btn-blue font-weight-bold" onclick="submitAttendanceSave()"><i class="bi bi-save"></i> Save</button>
        <button type="button" id="btnDelete" class="sap-btn sap-btn-danger" disabled><i class="bi bi-trash"></i> Delete</button>
        <button type="button" id="btnPrint" class="sap-btn" disabled><i class="bi bi-printer"></i> Print</button>
        <a href="' . route('dashboard') . '" class="sap-btn sap-btn-danger font-weight-bold"><i class="bi bi-x-circle"></i> Close</a>
    '
])
