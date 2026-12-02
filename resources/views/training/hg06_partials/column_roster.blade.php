<!-- BOTTOM ROW: Participant List (Registered Attendees) expanding to occupy full width of Column 2 & 3 -->
<div class="sap-card h-100 d-flex flex-column w-100" id="colRosterDetails" style="max-width: 100%; overflow: hidden;">
    <div class="sap-card-header py-1.5 px-3 d-flex justify-content-between align-items-center w-100 flex-shrink-0" style="background-color: #004085; color: #ffffff;">
        <h5 class="sap-card-title mb-0" style="font-size: 12px; color: #ffffff;">
            <i class="bi bi-people-fill mr-1" style="color: #ffffff;"></i> PARTICIPANT LIST (REGISTERED ATTENDEES)
        </h5>
        <span class="badge" id="lblRosterPaxBadge" style="font-size: 9px; font-weight: 800; background-color: #e0f2fe; color: #004085; border: 1px solid #93c5fd; padding: 2px 7px;">
            <span id="lblRosterPaxCount">0</span> PARTICIPANTS
        </span>
    </div>

    <div class="card-body p-0 d-flex flex-column flex-grow-1 w-100" style="overflow: hidden; background-color: #ffffff; min-height: 0;">
        <div class="table-responsive flex-grow-1 mb-0 w-100" id="sessionRosterTableScroll" style="flex: 1 1 auto; overflow-y: auto; overflow-x: hidden; min-height: 0; height: 100%; max-width: 100%;">
            <table class="table table-sm sap-table w-100 mb-0" id="sessionRosterTable" style="table-layout: fixed;">
                <thead class="sticky-top bg-light" style="border-bottom: 2px solid #cbd5e1; z-index: 5;">
                    <tr>
                        <th style="width: 35px; font-size: 9.5px; text-align: center;">#</th>
                        <th style="width: 85px; font-size: 9.5px;">Emp No</th>
                        <th style="font-size: 9.5px;">Employee Name</th>
                        <th style="width: 85px; font-size: 9.5px;">Dept</th>
                        <th style="width: 65px; font-size: 9.5px; text-align: center;">Grade</th>
                        <th style="width: 130px; font-size: 9.5px;">Position</th>
                        <th style="width: 85px; font-size: 9.5px; text-align: center;">Status</th>
                    </tr>
                </thead>
                <tbody id="sessionRosterTableBody">
                    <tr id="rosterInitialRow">
                        <td colspan="7" class="text-center py-4 text-muted font-italic font-weight-bold" style="font-size: 11px;">
                            <i class="bi bi-hand-index-thumb mr-1"></i> Select a training session on the left to view registered participants
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Roster Footer -->
        <div class="d-flex align-items-center justify-content-between px-3 py-1 border-top flex-shrink-0" style="background-color: #f8fafc; border-color: #cbd5e1 !important; height: 28px; min-height: 28px; font-size: 10px; box-sizing: border-box;">
            <div class="d-flex align-items-center" style="gap: 6px; color: #475569; font-weight: 700;">
                <i class="bi bi-person-check text-primary" style="font-size: 12px;"></i>
                <span>Free Scroll Attendees</span>
            </div>
            <span class="badge" style="font-size: 9.5px; font-weight: 800; background-color: #e0f2fe; color: #004085; border: 1px solid #93c5fd; padding: 2px 8px;">
                <span id="lblRosterFooterCount">0</span> ATTENDEES
            </span>
        </div>
    </div>
</div>
