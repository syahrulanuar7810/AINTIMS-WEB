<!-- Active Directory Employee Lookup Modal -->
<div class="modal fade" id="staffLookupModal" tabindex="-1" role="dialog" aria-labelledby="staffLookupModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document" style="max-width: 800px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 6px; overflow: hidden;">
            <!-- Modal Header -->
            <div class="modal-header py-2 px-3 text-white d-flex align-items-center justify-content-between" style="background-color: #004085; border-bottom: 2px solid #002855;">
                <h5 class="modal-title font-weight-bold mb-0 text-white" id="staffLookupModalLabel" style="font-size: 13px; letter-spacing: 0.3px;">
                    <i class="bi bi-people-fill mr-1.5 text-warning"></i> ACTIVE STAFF DIRECTORY LOOKUP
                </h5>
                <button type="button" class="close text-white opacity-100 p-0 m-0" data-dismiss="modal" aria-label="Close" style="font-size: 20px; line-height: 1; outline: none; border: none; background: transparent;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <!-- Modal Search Controls -->
            <div class="modal-body p-3 bg-light border-bottom">
                <div class="row row-tight align-items-center">
                    <div class="col-8">
                        <div class="input-group input-group-sm">
                            <div class="input-group-prepend">
                                <span class="input-group-text font-weight-bold" style="background-color: #f1f5f9; color: #004085; font-size: 11px;">
                                    <i class="bi bi-search mr-1"></i> Filter Staff
                                </span>
                            </div>
                            <input type="text" id="modalStaffSearchInput" class="form-control font-weight-bold" placeholder="Search by Emp No, Name, or Department..." oninput="filterModalStaffDirectory()" autocomplete="off" style="font-size: 11.5px; height: 32px;">
                        </div>
                    </div>
                    <div class="col-4 text-right">
                        <span class="badge badge-light border font-weight-bold px-2 py-1" style="font-size: 11px; color: #004085; background-color: #ffffff;">
                            Total: <span id="modalStaffCount">0</span> Staff
                        </span>
                    </div>
                </div>
            </div>

            <!-- Modal Directory Table Body -->
            <div class="modal-body p-0" style="max-height: 420px; height: 420px; overflow-y: auto; background-color: #ffffff;">
                <table class="table table-sm table-hover sap-table mb-0" id="modalStaffTable" style="table-layout: fixed;">
                    <thead class="sticky-top bg-light" style="border-bottom: 2px solid #cbd5e1; z-index: 5;">
                        <tr>
                            <th style="width: 85px; font-size: 10px;">Emp No</th>
                            <th style="font-size: 10px;">Employee Name</th>
                            <th style="width: 110px; font-size: 10px;">Department</th>
                            <th style="width: 150px; font-size: 10px;">Position</th>
                            <th style="width: 75px; font-size: 10px; text-align: center;">Action</th>
                        </tr>
                    </thead>
                    <tbody id="modalStaffTableBody">
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted font-italic" style="font-size: 11px;">
                                <div class="spinner-border spinner-border-sm text-primary mr-1" role="status"></div> Loading staff directory...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Modal Footer -->
            <div class="modal-footer py-2 px-3 bg-light d-flex justify-content-between align-items-center" style="border-top: 1px solid #cbd5e1;">
                <span class="text-muted font-italic" style="font-size: 10px;">
                    <i class="bi bi-info-circle mr-1"></i> Click "Select" to fill the participant details.
                </span>
                <button type="button" class="btn btn-secondary btn-sm font-weight-bold px-3" data-dismiss="modal" style="font-size: 11px;">
                    Close
                </button>
            </div>
        </div>
    </div>
</div>
