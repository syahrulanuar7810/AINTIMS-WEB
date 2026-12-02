<!-- BOTTOM ROW (COLUMNS 2 & 3 FULL WIDTH): Participant List (Registered Attendees) -->
<div class="sap-card h-100 d-flex flex-column" id="colRosterDetails">
    <div class="sap-card-header d-flex justify-content-between align-items-center py-1.5 px-3" style="background-color: #004085; color: #ffffff;">
        <h5 class="sap-card-title mb-0" style="font-size: 12px; color: #ffffff;">
            <i class="bi bi-people-fill mr-1" style="color: #ffffff;"></i> PARTICIPANT LIST (REGISTERED ATTENDEES)
        </h5>
        <span id="rosterCountBadge" class="badge px-2 py-1 text-white" style="font-size: 10px; font-weight: 800; background-color: #002d5f !important; border-radius: 4px; border: 1px solid #38bdf8;">0 Participants</span>
    </div>
    <div class="card-body p-2 d-flex flex-column" style="overflow: hidden;">
        <!-- Participant Table (Expanded Full-Width Free Scroll Table) -->
        <div class="table-responsive ht05-list-wrapper">
            <table class="table table-sm sap-table w-100 mb-0" id="rosterTable">
                <thead>
                    <tr>
                        <th style="width: 90px; font-size: 9.5px;">Emp No</th>
                        <th style="min-width: 160px; font-size: 9.5px;">Name</th>
                        <th style="width: 80px; font-size: 9.5px;">Dept</th>
                        <th style="width: 65px; font-size: 9.5px;" class="text-center">Grade</th>
                        <th style="min-width: 130px; font-size: 9.5px;">Position</th>
                        <th style="width: 85px; font-size: 9.5px;" class="text-center">Status</th>
                        <th style="min-width: 120px; font-size: 9.5px;">Notes</th>
                        <th style="width: 45px; font-size: 9.5px;" class="text-center">Act</th>
                    </tr>
                </thead>
                <tbody id="rosterBody">
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted font-italic">Select a training session on the left to view details.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Listview Footer for Participant List (Direct child of sap-card, ALWAYS anchored at bottom) -->
    <div class="hg05-card-footer" style="flex: 0 0 auto; height: 36px !important; min-height: 36px !important; background: #f8fafc; border-top: 1.5px solid #cbd5e1; padding: 4px 12px !important; display: flex; align-items: center; justify-content: space-between; font-size: 11px; box-sizing: border-box !important;">
        <div class="d-flex align-items-center" style="gap: 8px;">
            <i class="bi bi-people-fill text-primary" style="font-size: 13px;"></i>
            <span class="text-secondary font-weight-bold" style="font-size: 11px; letter-spacing: 0.2px;">Free Scroll Attendees</span>
        </div>
        <span class="badge" style="background-color: #e0f2fe; color: #004085; border: 1.5px solid #93c5fd; font-weight: 800; font-size: 10.5px; padding: 3px 8px; border-radius: 4px;">
            <span id="lblRosterTotalCount">0</span> ATTENDEES
        </span>
    </div>
</div>
