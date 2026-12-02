<!-- Modal 1: Tambah Kebolehgunaan -->
<div class="modal fade" id="modalApp" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content sap-card">
            <div class="sap-card-header">
                <h5 class="sap-card-title"><i class="bi bi-plus-lg"></i> Add Applicability Mapping</h5>
            </div>
            <div class="modal-body">
                <div class="form-group mb-2">
                    <label class="sap-label">Division</label>
                    <select id="selDiv" class="form-control sap-input">
                        <option value="-">-</option>
                        @foreach($divisions as $d)
                            <option value="{{ trim($d->CODE) }}">{{ trim($d->CODE) }} - {{ trim($d->CODENAME) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group mb-2">
                    <label class="sap-label">Department</label>
                    <select id="selDept" class="form-control sap-input">
                        <option value="-">-</option>
                        @foreach($departments as $d)
                            <option value="{{ trim($d->CODE) }}">{{ trim($d->CODE) }} - {{ trim($d->CODENAME) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group mb-2">
                    <label class="sap-label">Section</label>
                    <select id="selSect" class="form-control sap-input">
                        <option value="-">-</option>
                        @foreach($sections as $s)
                            <option value="{{ trim($s->CODE) }}">{{ trim($s->CODE) }} - {{ trim($s->CODENAME) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary btn-sm px-4" onclick="addApplicability()">Add</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal 2: Tambah SOP -->
<div class="modal fade" id="modalSop" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 350px;">
        <div class="modal-content sap-card">
            <div class="sap-card-header">
                <h5 class="sap-card-title"><i class="bi bi-plus-lg"></i> Link SOP Document</h5>
            </div>
            <div class="modal-body">
                <div class="form-group mb-0">
                    <label class="sap-label">Search Master SOP Number / Title</label>
                    <input type="text" id="inputSOPNo" list="sopMasterListModal" class="form-control sap-input" placeholder="Type SOP No or Title...">
                    <datalist id="sopMasterListModal">
                        @foreach($sopMap as $sCode => $sTitle)
                            <option value="{{ $sCode }}">{{ $sCode }} - {{ $sTitle }}</option>
                        @endforeach
                    </datalist>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary btn-sm px-4" onclick="addSop()">Add</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal 2B: SOP/Document Master List (ACTIVE only) (QA_0070) -->
<div class="modal fade" id="modalSopMaster" tabindex="-1" role="dialog" aria-labelledby="modalSopMasterLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 750px; width: 95%;">
        <div class="modal-content sap-card border-0 shadow-lg" style="background: #ffffff; border-radius: 4px;">
            <div class="sap-card-header d-flex justify-content-between align-items-center py-2" style="background: #004085; color: #ffffff;">
                <h6 class="sap-card-title text-white mb-0" id="modalSopMasterLabel" style="font-size: 12.5px; font-weight: 700;">
                    <i class="bi bi-file-earmark-text mr-1 text-warning"></i> SOP/Document Master List (ACTIVE only): <span class="badge badge-light ml-1" style="font-size: 9.5px; font-weight: 800; color: #004085; padding: 2px 6px;">QA_0070</span>
                </h6>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="opacity: 0.9;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-2.5" style="background: #ffffff;">
                <!-- Search Frame matching legacy HG03 attachment -->
                <div class="border rounded p-2 mb-2" style="background: #f8fafc; border-color: #cbd5e1 !important;">
                    <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                        <span class="font-weight-extrabold text-dark" style="font-size: 11px; white-space: nowrap; color: #0f172a;">Search value :</span>
                        <div class="custom-control custom-radio custom-control-inline mb-0 ml-1">
                            <input type="radio" id="sopSearchTypeNo" name="sopSearchType" class="custom-control-input" value="no" checked onchange="triggerSopModalSearch()">
                            <label class="custom-control-label font-weight-bold text-dark" for="sopSearchTypeNo" style="font-size: 11px; cursor: pointer;">SOP No</label>
                        </div>
                        <div class="custom-control custom-radio custom-control-inline mb-0">
                            <input type="radio" id="sopSearchTypeName" name="sopSearchType" class="custom-control-input" value="title" onchange="triggerSopModalSearch()">
                            <label class="custom-control-label font-weight-bold text-dark" for="sopSearchTypeName" style="font-size: 11px; cursor: pointer;">SOP Name</label>
                        </div>
                        <div style="flex: 1 1 auto; min-width: 200px;">
                            <input type="text" id="modalSopSearchInput" class="form-control sap-input font-weight-bold" placeholder="Type search keyword..." style="height: 26px; font-size: 11px; padding: 2px 8px; border-color: #94a3b8;" autocomplete="off" oninput="debounceSopModalSearch()">
                        </div>
                        <div style="flex: 0 0 auto;">
                            <span id="modalSopCount" class="font-weight-extrabold text-danger" style="font-size: 13px; min-width: 28px; display: inline-block; text-align: right;" title="Matching active SOP count">0</span>
                        </div>
                    </div>
                </div>

                <!-- SOP Master Table -->
                <div class="table-responsive sap-scroll-panel border rounded" style="max-height: 300px; min-height: 180px; overflow-y: auto; background: #ffffff;">
                    <table class="table table-sm sap-table table-hover mb-0" id="tableSopMasterModal">
                        <thead class="sticky-top" style="background: #f8fafc; border-bottom: 2px solid #cbd5e1; z-index: 1;">
                            <tr>
                                <th style="font-size: 10.5px; width: 38px; text-align: center; padding: 4px 3px; color: #475569;">No</th>
                                <th style="font-size: 10.5px; width: 130px; padding: 4px 6px; color: #004085; font-weight: 800;">SOP/Doc No</th>
                                <th style="font-size: 10.5px; width: 55px; text-align: center; padding: 4px 3px; color: #0f172a;">Rev No</th>
                                <th style="font-size: 10.5px; padding: 4px 6px; color: #0f172a;">SOP/Doc Name</th>
                                <th style="font-size: 10.5px; width: 95px; text-align: center; padding: 4px 3px; color: #004085;">SOP Eff Date</th>
                                <th style="font-size: 10.5px; width: 65px; text-align: center; padding: 4px 3px; color: #004085;">Action</th>
                            </tr>
                        </thead>
                        <tbody id="tableSopMasterModalBody">
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4" style="font-size: 11.5px;">
                                    <div class="spinner-border spinner-border-sm text-primary mr-1" role="status"></div> Loading active SOP master list...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer border-0 bg-light py-2 d-flex justify-content-between align-items-center">
                <span style="font-size: 11px; color: #64748b;">
                    <i class="bi bi-info-circle mr-1"></i> Double-click any row or click <strong>Select</strong> to link SOP.
                </span>
                <div class="d-flex" style="gap: 8px;">
                    <button type="button" class="btn btn-outline-primary btn-sm px-3 font-weight-bold" id="btnRefreshSopModal" onclick="loadSopMasterList(true)" style="height: 28px; font-size: 11px;">
                        <i class="bi bi-arrow-clockwise mr-1"></i> Refresh
                    </button>
                    <button type="button" class="btn btn-secondary btn-sm px-4 font-weight-bold" data-dismiss="modal" style="height: 28px; font-size: 11px;">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal 3: Modal Carian Dinamik Tambah Pelatih / Pengajar -->
<div class="modal fade" id="modalTrainer" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document" style="max-width: 680px;">
        <div class="modal-content sap-card border-0 shadow-lg">
            <div class="sap-card-header d-flex justify-content-between align-items-center py-2" style="background: linear-gradient(135deg, #004085 0%, #002752 100%); color: #ffffff;">
                <h6 class="sap-card-title text-white mb-0" style="font-size: 13px; font-weight: 700;">
                    <i class="bi bi-person-search mr-1 text-warning"></i> Search &amp; Link Trainer
                </h6>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="opacity: 0.9;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-3">
                <!-- Bar Input Carian dengan penapis langsung semasa menaip -->
                <div class="form-group mb-2">
                    <label class="sap-label mb-1" style="font-size: 11px; font-weight: 700; color: #004085;">
                        <i class="bi bi-filter-left"></i> Search Staff by ID (EmpNo) or Name:
                    </label>
                    <div class="input-group">
                        <div class="input-group-prepend">
                            <span class="input-group-text bg-white border-right-0" style="height: 30px; font-size: 11px; color: #004085;">
                                <i class="bi bi-search"></i>
                            </span>
                        </div>
                        <input type="text" id="trainerSearchInput" class="form-control sap-input border-left-0" placeholder="Type EmpNo (e.g. 1024) or Name (e.g. Ahmad) to auto-filter..." style="font-size: 11.5px; height: 30px; padding: 2px 8px;" autocomplete="off" oninput="filterTrainerSearch()">
                        <div class="input-group-append">
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="clearTrainerSearch()" title="Clear search" style="height: 30px; font-size: 10.5px; padding: 0 10px;">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-1 px-1">
                        <span id="trainerSearchResultCount" style="font-size: 10px; color: #64748b; font-weight: 600;">Showing staff</span>
                        <span style="font-size: 9.5px; color: #94a3b8;"><i class="bi bi-info-circle"></i> Click <strong>Add</strong> or double-click row to link</span>
                    </div>
                </div>

                <!-- Jadual Penyenaraian Kakitangan Boleh Ditatal -->
                <div class="table-responsive sap-scroll-panel border rounded" style="max-height: 290px; overflow-y: auto; background: #ffffff;">
                    <table class="table table-sm sap-table table-hover mb-0" id="tableTrainerSearch">
                        <thead class="sticky-top" style="background: #f8fafc; border-bottom: 2px solid #cbd5e1; z-index: 1;">
                            <tr>
                                <th style="font-size: 10px; width: 110px; padding: 5px 8px; color: #004085;">Emp No</th>
                                <th style="font-size: 10px; padding: 5px 8px; color: #0f172a;">Staff Name</th>
                                <th style="font-size: 10px; width: 85px; text-align: center; padding: 5px 8px; color: #475569;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Ditapis secara dinamik semasa menaip -->
                        </tbody>
                    </table>
                </div>

                <!-- Pilihan tersembunyi untuk keserasian warisan -->
                <select id="selTrainer" style="display: none !important;">
                    <option value="">-- Choose Trainer --</option>
                    @foreach($employees as $e)
                        <option value="{{ trim($e->EmpNo) }}">{{ trim($e->EmpNo) }} - {{ trim($e->EmpName) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="modal-footer border-0 bg-light py-2 d-flex justify-content-between">
                <span class="text-muted small" style="font-size: 11px;">
                    Linked to this topic: <strong id="modalTrainerLinkedCount" class="text-primary font-weight-bold">0</strong> trainer(s)
                </span>
                <button type="button" class="btn btn-secondary btn-sm px-4 font-weight-bold" data-dismiss="modal">
                    <i class="bi bi-check2"></i> Done
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Kotak Mesej Sistem Standard -->
<div class="modal fade" id="modalAlert" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 400px;">
        <div class="modal-content sap-card border-0 shadow-lg">
            <div class="sap-card-header d-flex justify-content-between align-items-center py-2" style="background: linear-gradient(135deg, #004085 0%, #002752 100%); color: #ffffff;">
                <h6 class="sap-card-title text-white mb-0" id="alertModalTitle" style="font-size: 13px; font-weight: 700;"><i class="bi bi-info-circle-fill mr-2 text-warning"></i> System Notification</h6>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="opacity: 0.9;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4 text-center">
                <i class="bi bi-exclamation-triangle-fill text-warning mb-3 display-4 d-block" id="alertModalIcon" style="font-size: 2.5rem;"></i>
                <p id="alertModalMessage" class="font-weight-bold text-dark mb-0" style="font-size: 12.5px; line-height: 1.5;"></p>
            </div>
            <div class="modal-footer border-0 bg-light justify-content-center py-2">
                <button type="button" class="btn btn-primary btn-sm px-4 font-weight-bold" data-dismiss="modal">OK</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Dialog Pengesahan Sistem Standard -->
<div class="modal fade" id="modalConfirm" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 400px;">
        <div class="modal-content sap-card border-0 shadow-lg">
            <div class="sap-card-header d-flex justify-content-between align-items-center py-2" style="background: linear-gradient(135deg, #004085 0%, #002752 100%); color: #ffffff;">
                <h6 class="sap-card-title text-white mb-0" id="confirmModalTitle" style="font-size: 13px; font-weight: 700;"><i class="bi bi-question-circle-fill mr-2 text-warning"></i> Confirm Action</h6>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="opacity: 0.9;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4 text-center">
                <i class="bi bi-question-circle-fill text-primary mb-3 display-4 d-block" id="confirmModalIcon" style="font-size: 2.5rem;"></i>
                <p id="confirmModalMessage" class="font-weight-bold text-dark mb-0" style="font-size: 12.5px; line-height: 1.5;"></p>
            </div>
            <div class="modal-footer border-0 bg-light justify-content-center py-2" style="gap: 10px;">
                <button type="button" class="btn btn-secondary btn-sm px-4 font-weight-bold" data-dismiss="modal" id="btnConfirmCancel">Cancel</button>
                <button type="button" class="btn btn-primary btn-sm px-4 font-weight-bold" id="btnConfirmOk">Proceed</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Carian Induk Topik Latihan (Topic No / Title) -->
<div class="modal fade" id="modalTopicLookup" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content sap-card border-0 shadow-lg">
            <div class="sap-card-header d-flex justify-content-between align-items-center py-2" style="background: linear-gradient(135deg, #004085 0%, #002752 100%); color: #ffffff;">
                <h6 class="sap-card-title text-white mb-0" style="font-size: 13px; font-weight: 700;"><i class="bi bi-search mr-2 text-warning"></i> Select Topic Master (Search by Topic No or Title)</h6>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="opacity: 0.9;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-3">
                <div class="form-group mb-2">
                    <div class="input-group">
                        <div class="input-group-prepend">
                            <span class="input-group-text bg-white" style="height: 32px;"><i class="bi bi-search text-primary"></i></span>
                        </div>
                        <input type="text" id="topicSearchModalInput" class="form-control sap-input" placeholder="Type Topic No (e.g. TR0003) or Topic Title to search..." onkeyup="filterTopicLookupTable()" style="height: 32px; font-size: 12px;" autocomplete="off">
                    </div>
                </div>
                <div class="table-responsive sap-scroll-panel" style="max-height: 320px;">
                    <table class="table table-sm sap-table table-hover mb-0" id="tableTopicLookup">
                        <thead>
                            <tr>
                                <th style="width: 110px;">Topic No</th>
                                <th>Topic Title</th>
                                <th style="width: 110px; text-align: center;">Category</th>
                                <th style="width: 90px; text-align: center;">OJTs</th>
                                <th style="width: 70px; text-align: center;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Diisi secara dinamik -->
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer border-0 bg-light py-2">
                <button type="button" class="btn btn-secondary btn-sm px-4 font-weight-bold" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>


<!-- Modal Tambah Jawatan -->
<div class="modal fade" id="modalAddPosition" tabindex="-1" role="dialog" aria-labelledby="modalAddPositionLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content" style="background:#fff; border-radius:4px;">
      <div class="modal-header py-2" style="background:#004085; color:#fff;">
        <h6 class="modal-title" id="modalAddPositionLabel"><i class="bi bi-person-workspace mr-2"></i>Add Position Mapping (IN_0150H)</h6>
        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close"><span>&times;</span></button>
      </div>
      <div class="modal-body" style="font-size:12px;">
        <div class="row">
          <div class="col-md-6 mb-2">
            <label class="sap-label">Position / Designation <span class="text-danger">*</span></label>
            <select id="posPosition" class="form-control sap-input">
              <option value="">-- Select Position --</option>
              @foreach($positions as $pos)
                <option value="{{ trim($pos) }}">{{ trim($pos) }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-3 mb-2">
            <label class="sap-label">Grade</label>
            <select id="posGrade" class="form-control sap-input">
              <option value="">-- Any --</option>
              @for($i=1; $i<=12; $i++)
                <option value="G{{ $i }}">G{{ $i }}</option>
              @endfor
            </select>
          </div>
          <div class="col-md-3 mb-2">
            <label class="sap-label">Status</label>
            <select id="posStatus" class="form-control sap-input">
              <option value="ACTIVE">ACTIVE</option>
              <option value="INACTIVE">INACTIVE</option>
            </select>
          </div>
        </div>
        <div class="row">
          <div class="col-md-3 mb-2">
            <label class="sap-label">Division</label>
            <select id="posDiv" class="form-control sap-input">
              <option value="-">-- All --</option>
              @foreach($divisions as $div)
                <option value="{{ trim($div->CODE) }}">{{ trim($div->CODE) }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-3 mb-2">
            <label class="sap-label">Department</label>
            <select id="posDept" class="form-control sap-input">
              <option value="-">-- All --</option>
              @foreach($departments as $dept)
                <option value="{{ trim($dept->CODE) }}">{{ trim($dept->CODE) }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-3 mb-2">
            <label class="sap-label">Section</label>
            <select id="posSect" class="form-control sap-input">
              <option value="-">-- All --</option>
              @foreach($sections as $sect)
                <option value="{{ trim($sect->CODE) }}">{{ trim($sect->CODE) }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-3 mb-2">
            <label class="sap-label">Sub-Section</label>
            <select id="posSubSect" class="form-control sap-input">
              <option value="-">-- All --</option>
              @foreach($subsections as $sub)
                <option value="{{ trim($sub->CODE) }}">{{ trim($sub->CODE) }}</option>
              @endforeach
            </select>
          </div>
        </div>
        <div class="row">
          <div class="col-md-4 mb-2">
            <label class="sap-label">OJT CODE NO.</label>
            <select id="posOJTCode" class="form-control sap-input">
              <option value="">-- Select OJT CODE NO. --</option>
            </select>
          </div>
          <div class="col-md-4 mb-2">
            <label class="sap-label">OJT Effective Date</label>
            <input type="date" id="posEffDate" class="form-control sap-input">
          </div>
          <div class="col-md-4 mb-2">
            <label class="sap-label">Unit</label>
            <select id="posUnit" class="form-control sap-input">
              <option value="-">-- All --</option>
              @foreach($units as $unit)
                <option value="{{ trim($unit->CODE) }}">{{ trim($unit->CODE) }}</option>
              @endforeach
            </select>
          </div>
        </div>
      </div>
      <div class="modal-footer py-2">
        <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-sm btn-primary" onclick="addPositionToList()"><i class="bi bi-plus-circle mr-1"></i>Add to List</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal: Tambah Kod OJT Baharu (Executive Light Mode Theme Standard) -->
<div class="modal fade" id="modalNewOjtCode" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 440px;">
        <div class="modal-content sap-card border-0 shadow-lg" style="border-radius: 6px; overflow: hidden; background: #ffffff;">
            <div class="sap-card-header d-flex justify-content-between align-items-center py-2 px-3" style="background: linear-gradient(135deg, #004085 0%, #002752 100%); color: #ffffff;">
                <h6 class="sap-card-title text-white mb-0" style="font-size: 13px; font-weight: 700;">
                    <i class="bi bi-tag-fill mr-2 text-warning"></i> Add New OJT CODE NO.
                </h6>
                <button type="button" class="close text-white" aria-label="Close" onclick="cancelNewOjtModal()" style="opacity: 0.9;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-3" style="background: #ffffff;">
                <div class="p-2 mb-3 rounded d-flex align-items-center" style="background: #e0f2fe; border: 1px solid #bae6fd; font-size: 11.5px; color: #004085;">
                    <i class="bi bi-info-circle-fill mr-2 text-primary" style="font-size: 14px;"></i>
                    <div>
                        Current Topic: <strong id="newOjtTopicDisplay" class="font-weight-bold" style="color: #004085;">—</strong>
                    </div>
                </div>
                <div class="form-group mb-2">
                    <label class="sap-label mb-1 font-weight-bold" style="color: #0f172a; font-size: 11.5px;">
                        New OJT CODE NO. <span class="text-danger">*</span>
                    </label>
                    <input type="text" id="inputNewOjtCode" class="form-control sap-input font-weight-bold" placeholder="e.g. OJT-ADA-ACT-APY-001" style="font-size: 12px; height: 32px; color: #dc2626;" autocomplete="off" maxlength="60">
                    <small class="text-muted d-block mt-1" style="font-size: 10px;">
                        <i class="bi bi-shield-check mr-0.5 text-success"></i> Code will be appended to the OJT Code No. listbox and mapped to this topic.
                    </small>
                </div>
            </div>
            <div class="modal-footer border-0 bg-light py-2 px-3 d-flex justify-content-end" style="gap: 8px;">
                <button type="button" class="btn btn-secondary btn-sm px-3 font-weight-bold" onclick="cancelNewOjtModal()">
                    Cancel
                </button>
                <button type="button" class="btn btn-primary btn-sm px-4 font-weight-bold" onclick="confirmNewOjtCode()" style="background: #004085; border-color: #004085;">
                    <i class="bi bi-check-lg mr-1"></i> Add OJT
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal: SOP Search Lookup Modal (IN_0150F) -->
<div class="modal fade" id="sopSearchModal" tabindex="-1" role="dialog" aria-hidden="true" style="z-index: 2200;">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 860px;">
        <div class="modal-content shadow-lg border" style="border-radius: 8px; border-color: #004085 !important; background-color: #ffffff;">
            <div class="modal-header py-2 px-3" style="background-color: #004085; color: #ffffff;">
                <h6 class="modal-title font-weight-bold d-flex align-items-center" style="font-size: 13px; color: #ffffff;">
                    <i class="bi bi-file-earmark-code mr-2 text-warning"></i>SOP NO LOOKUP (mssql.IN_0150F CATALOG)
                </h6>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="opacity: 0.9;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-3" style="background-color: #ffffff;">
                <!-- Modal Search Bar -->
                <div class="p-2 mb-2" style="background-color: #f1f5f9; border-radius: 6px; border: 1.5px solid #cbd5e1;">
                    <div class="d-flex align-items-center mb-1" style="gap: 8px;">
                        <div class="input-group input-group-sm flex-grow-1">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-white text-primary font-weight-bold" style="border-color: #004085;"><i class="bi bi-search"></i></span>
                            </div>
                            <input type="text" id="modal-sop-search-input" class="form-control form-control-sm font-weight-bold" placeholder="SEARCH BY SOP NO (e.g. IO-LVP, BO-BFS) OR TRAINING TITLE..." autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" data-form-type="other" style="border-color: #004085; font-size: 12px; height: 32px;" oninput="modalSopDynamicFilter(this.value)">
                            <div class="input-group-append">
                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="$('#modal-sop-search-input').val(''); modalSopDynamicFilter(''); $('#modal-sop-search-input').focus();" title="Clear Search">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            </div>
                        </div>
                        <span id="modal-sop-count-badge" class="badge badge-primary px-2 font-monospace" style="font-size: 11px; white-space: nowrap; height: 32px; display: inline-flex; align-items: center; background-color: #004085;">
                            0 SOPS
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center px-1">
                        <span class="text-muted" style="font-size: 10.5px;"><i class="bi bi-info-circle mr-1 text-primary"></i>Live dynamic search filters by SOP Number from mssql.IN_0150F. Click any row or Select button to choose.</span>
                        <span class="text-muted" style="font-size: 10.5px;">Master Table: <strong class="text-dark">IN_0150F</strong></span>
                    </div>
                </div>

                <!-- Modal SOP Table -->
                <div class="scroll-table-container border" style="max-height: 380px; overflow-y: auto; border-radius: 4px; border-color: #cbd5e1 !important;" id="modal-sop-table-container">
                    <table class="table table-bordered table-hover mb-0 theme-table" id="modal-tbl-sop-results" style="font-size: 11.5px;">
                        <thead class="theme-thead" style="position: sticky; top: 0; z-index: 2;">
                            <tr>
                                <th style="width: 45px; min-width: 45px; text-align: center;">No</th>
                                <th style="width: 170px; min-width: 170px; text-align: center;">SOP No.</th>
                                <th style="width: 110px; min-width: 110px; text-align: center;">Topic No.</th>
                                <th>Training Title / Description</th>
                                <th style="width: 80px; min-width: 80px; text-align: center;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-3">LOADING SOP DIRECTORY...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer py-2 px-3 border-top" style="background-color: #f8fafc;">
                <button type="button" class="btn btn-secondary btn-sm px-3 font-weight-bold" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
