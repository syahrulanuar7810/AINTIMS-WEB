<!-- Card 1.1: Topic Listings & Selection (Aligned to VB6 Frame4) -->
<div class="hg02-card" style="flex: 1 1 100%; height: 100%; min-height: 0; display: flex; flex-direction: column;">
    <div class="hg02-card-header d-flex justify-content-between align-items-center" style="flex: 0 0 auto; padding: 0 8px 0 10px !important;">
        <div class="d-flex align-items-center" style="gap: 6px;">
            <span class="sap-card-title"><i class="bi bi-list-ul text-warning"></i> Topic Listing</span>
            <span id="topic-count-badge" class="badge badge-warning text-dark font-weight-bold" style="font-size: 9.5px;">0 TOPICS</span>
        </div>
        <button type="button" class="btn-topic-toggle-collapse" onclick="toggleTopicListing()" title="Hide Topic Listing (Maximize View)">
            <i class="bi bi-chevron-double-left mr-1"></i><span>HIDE</span>
        </button>
    </div>

    <!-- Fast Search Bar & 4 Filters Aligned to Legacy VB6 (Training Type, Selection, Option, Search By) -->
    <div style="flex: 0 0 auto; padding: 6px 8px; background-color: #f8fafc; border-bottom: 1.5px solid #cbd5e1;">
        <!-- Row 1: Training Type & Action Button -->
        <div class="form-row-dense d-flex align-items-center" style="gap: 6px; min-height: 33px;">
            <label class="lbl-dense mb-0" style="width: 85px; min-width: 85px; flex-shrink: 0; font-weight: 800; line-height: 33px;"><i class="bi bi-tag-fill mr-1 text-primary"></i>Training Type :</label>
            <select id="cboTypeQuery" class="form-control theme-input font-weight-bold" onchange="setTrainingType(this.value, false, true)" style="width: 85px; min-width: 85px; max-width: 95px; height: 33px !important; min-height: 33px !important; font-size: 11.5px !important; flex-shrink: 0;">
                <option value="OJT" selected>OJT</option>
                <option value="SKILL">SKILL</option>
            </select>
            <!-- OJT: Standard Refresh Button (Visible in OJT mode, hidden in SKILL mode) -->
            <button type="button" id="btnTopicRefresh" class="sap-btn flex-grow-1 font-weight-bold" onclick="performTopicSearch()" title="Refresh Topic List" style="white-space: nowrap; font-size: 11px !important; height: 33px !important; min-height: 33px !important; padding: 4px 10px !important; display: inline-flex !important; align-items: center; justify-content: center; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                <i class="bi bi-arrow-clockwise mr-1" style="font-size: 13px;"></i> Refresh
            </button>
            <!-- SKILL: View Training with Attend Status Button (Visible in SKILL mode, hidden in OJT mode) -->
            <button type="button" id="btnViewSkillAttend" class="sap-btn sap-btn-blue font-weight-bold flex-grow-1 d-none" onclick="loadPendingSkillTrainings()" title="Query and view SKILL training records with ATTEND status" style="white-space: nowrap; font-size: 10.5px !important; padding: 4px 6px !important; text-transform: uppercase; letter-spacing: 0.3px; height: 33px !important; min-height: 33px !important; display: none !important; align-items: center; justify-content: center; box-shadow: 0 2px 5px rgba(0, 64, 133, 0.25);">
                <i class="bi bi-funnel-fill mr-1 text-warning" style="font-size: 12px;"></i> View Training with ATTEND Status
            </button>
        </div>

        <!-- Row 2: Selection Dropdown -->
        <div class="form-row-dense">
            <label class="lbl-dense mb-0" style="width: 85px; min-width: 85px; flex-shrink: 0;">Selection :</label>
            <select id="search-topic-option" class="form-control theme-input flex-grow-1 font-weight-bold" onchange="toggleSearchOption(this.value); performTopicSearch();">
                <option value="TOPIC" selected>TOPIC</option>
                <option value="SOPNO">SOPNO</option>
            </select>
        </div>

        <!-- Row 3: Option Value Lookup (Active on SOPNO, Disabled on TOPIC) -->
        <div class="form-row-dense" id="row-topic-option">
            <label class="lbl-dense mb-0" style="width: 85px; min-width: 85px; flex-shrink: 0;">Option :</label>
            <div class="flex-grow-1 d-none" id="opt-select-container">
                <select id="search-topic-opt-select" class="form-control theme-input input-pure-yellow flex-grow-1 font-weight-bold" onchange="$('#search-topic-query').val(''); performTopicSearch();">
                    <option value="">SELECT...</option>
                </select>
            </div>
            <div class="flex-grow-1" id="opt-text-container">
                <div class="input-group input-group-sm">
                    <input type="text" id="search-topic-opt-text" class="form-control theme-input theme-input-readonly font-weight-bold" placeholder="Disabled for TOPIC" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" data-form-type="other" disabled readonly onkeydown="if(event.key==='Enter'){ event.preventDefault(); performTopicSearch(); }">
                    <div class="input-group-append">
                        <button type="button" id="btn-topic-opt-browse" class="btn btn-sm btn-outline-dark px-2 py-0" onclick="handleOptionBrowseClick()" title="Disabled for TOPIC" style="height: 25px; opacity: 0.5; pointer-events: none;" disabled><i class="bi bi-three-dots"></i></button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 4: Instant Table Filter -->
        <div class="form-row-dense mb-0" id="topic-search-controls">
            <label class="lbl-dense mb-0" style="width: 85px; min-width: 85px; flex-shrink: 0;">Search By :</label>
            <input type="text" id="search-topic-query" name="filter_query_topic_instant" class="form-control theme-input flex-grow-1 font-weight-bold" placeholder="TYPE TO FILTER TOPIC ROWS..." autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-form-type="other" role="searchbox" readonly onfocus="this.removeAttribute('readonly');" oninput="dynamicTopicFilter(this.value)" onkeydown="if(event.key==='Enter'){ event.preventDefault(); performTopicSearch(); }">
        </div>
    </div>

    <!-- Full-Height Topic Listing Grid (NO Card 1.2 below) -->
    <div class="scroll-table-container" id="topic-scroll-container" style="flex: 1 1 auto; height: 100%; min-height: 0; overflow-y: auto;">
        <table class="table table-bordered table-hover mb-0 theme-table" id="tbl-topic-search-results">
            <thead class="theme-thead">
                <tr>
                    <th style="width: 45px; min-width: 45px; text-align: center; white-space: nowrap;">No</th>
                    <th style="width: 140px; min-width: 140px; text-align: center; white-space: nowrap;">Topic No.</th>
                    <th style="white-space: nowrap;">Training Title</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td colspan="3" class="text-center text-muted py-3">LOADING TOPICS DIRECTORY...</td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Card Footer for Topic Listing (Matches Right Column Footer Height 44px with 5px Top/Bottom Padding) -->
    <div class="hg02-card-footer" style="flex: 0 0 auto; height: 44px !important; min-height: 44px !important; background: #f8fafc; border-top: 1.5px solid #cbd5e1; padding: 5px 16px !important; display: flex; align-items: center; justify-content: space-between; font-size: 11px; box-sizing: border-box !important;">
        <div class="d-flex align-items-center" style="gap: 10px;">
            <i class="bi bi-cursor-fill text-primary" style="font-size: 14px;"></i>
            <span class="text-secondary font-weight-bold" style="font-size: 11px; letter-spacing: 0.2px;">Click row to load topic session</span>
        </div>
        <div class="d-flex align-items-center" style="gap: 8px;">
            <span class="badge" style="background-color: #e0f2fe; color: #004085; border: 1.5px solid #93c5fd; font-weight: 800; font-size: 11px; padding: 3px 10px; border-radius: 4px;">
                <i class="bi bi-card-checklist mr-1"></i> TOPIC DIRECTORY
            </span>
        </div>
    </div>
</div>
