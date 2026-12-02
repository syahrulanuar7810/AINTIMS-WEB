        <!-- COLUMN 3: Participant Listing (Right, Width 4/12 Expanded) -->
        <div class="col-md-4">
            <!-- Participant roster -->
            <div class="sap-card">
                <div class="sap-card-header d-flex justify-content-between align-items-center" style="padding: 6px 12px !important; min-height: 38px !important;">
                    <h5 class="sap-card-title mb-0"><i class="bi bi-people-fill text-primary"></i> Participant Listing</h5>
                    <span id="rosterCountBadge" class="badge font-weight-bold text-white px-2 py-0.5" style="font-size: 9.5px; border-radius: 3px; background-color: #004085 !important; border: 1px solid #38bdf8;">0 Pax</span>
                </div>
                <div class="card-body p-2 d-flex flex-column" style="height: 100%; overflow: hidden;">

                    <!-- Scrollable Roster table -->
                    <div class="roster-list-wrapper border rounded flex-grow-1" style="border-color: #cbd5e1 !important; margin-bottom: 4px; overflow-y: auto;">
                        <table class="table table-sm sap-table w-100 mb-0" id="rosterTable">
                            <thead>
                                <tr>
                                    <th style="width: 75px;">Emp No</th>
                                    <th>Name</th>
                                    <th style="width: 90px;">Status</th>
                                    <th style="width: 40px;" class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody id="rosterBody">
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted font-italic">Select a training session on the left to view participants.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Participant Pagination Panel -->
                    <div class="p-2 border-top bg-light d-flex align-items-center justify-content-between mb-1" style="font-size: 10px; border-color: #cbd5e1 !important; flex-shrink: 0;" id="rosterPaginationPanel">
                        <span id="lblRosterPageSummary" class="font-weight-bold text-muted" style="font-size: 9.5px; text-transform: uppercase;">No participants</span>
                        <div class="d-flex align-items-center" style="gap: 6px;">
                            <ul class="pagination pagination-sm mb-0 justify-content-center" id="rosterPaginationLinks" style="gap: 2px;">
                            </ul>
                            <span id="lblRosterPageBadge" class="badge font-weight-bold text-white px-2" style="font-size: 9px; border-radius: 3px; background-color: #004085 !important;">Page 1 of 1</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
