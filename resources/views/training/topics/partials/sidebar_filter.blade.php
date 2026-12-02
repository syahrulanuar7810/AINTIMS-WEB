<div class="col-md-3 d-flex flex-column hg03-col-left" id="hg03TopicListing" data-listing-panel style="flex: 0 0 27% !important; max-width: 27% !important; height: 100%; overflow: hidden;">
    <div class="sap-card d-flex flex-column hg02-card" style="flex: 1 1 100%; height: 100%; min-height: 0; overflow: hidden; display: flex; flex-direction: column;">
        <!-- Header -->
        <div class="sap-card-header d-flex justify-content-between align-items-center" style="flex: 0 0 auto; height: 32px !important; background: linear-gradient(90deg, #0f172a 0%, #004085 50%, #0f172a 100%) !important; border-bottom: 2px solid #ea580c !important; padding: 0 10px !important;">
            <span class="sap-card-title text-white font-weight-bold" style="font-size: 11px; letter-spacing: 0.5px; text-transform: uppercase;">
                <i class="bi bi-list-ul text-warning mr-1"></i> REGISTERED TRAINING TOPICS :
            </span>
            <div class="d-flex align-items-center" style="gap: 6px;">
                <span id="topic-count-badge" class="badge font-weight-bold" style="background-color: #dc2626; color: #ffffff; font-size: 10px; padding: 3px 8px; border-radius: 3px;">
                    {{ count($topics) }} TOPICS
                </span>
                <button type="button" class="listing-hide" aria-controls="hg03TopicListing" aria-expanded="true" title="Hide Registered Training Topics" aria-label="Hide Registered Training Topics">
                    <i class="bi bi-chevron-double-left" aria-hidden="true"></i> Hide
                </button>
            </div>
        </div>

        <!-- Filter Controls (DIV-DEPT-SEC-CAT at top, followed by Selection, Option, Search By as in HG02) -->
        <div style="flex: 0 0 auto; padding: 10px 10px 8px 10px; background-color: #f8fafc; border-bottom: 1.5px solid #cbd5e1;">
            <!-- Row 1: DIV-DEPT-SEC-CAT remain at the Top with vertical gap -->
            <div class="d-flex align-items-center" style="gap: 4px; margin-bottom: 8px !important;">
                <div style="flex: 1; min-width: 0;">
                    <select id="filterDiv" class="form-control form-control-sm theme-input w-100 font-weight-bold"
                        style="font-size: 11.5px !important; height: 28px !important; min-height: 28px !important; padding: 2px 4px !important;"
                        onchange="performTopicSearch()">
                        <option value="">-- DIV --</option>
                        @foreach($divisions as $d)
                            @php
                                $rawCode = is_object($d) ? ($d->CODE ?? '') : ($d['CODE'] ?? '');
                                $safeCode = trim(is_array($rawCode) ? ($rawCode[0] ?? '') : (string)$rawCode);
                                $divCode = substr($safeCode, 0, 3);
                            @endphp
                            <option value="{{ $divCode }}" {{ isset($div) && $div === $divCode ? 'selected' : '' }}>
                                {{ $divCode }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div style="flex: 1; min-width: 0;">
                    <select id="filterDept" class="form-control form-control-sm theme-input w-100 font-weight-bold" 
                        style="font-size: 11.5px !important; height: 28px !important; min-height: 28px !important; padding: 2px 4px !important;"
                        onchange="performTopicSearch()">
                        <option value="">-- DEPT --</option>
                        @foreach($departments as $dp)
                            @php
                                $rawDpCode = is_object($dp) ? ($dp->CODE ?? '') : ($dp['CODE'] ?? '');
                                $safeDpCode = trim(is_array($rawDpCode) ? ($rawDpCode[0] ?? '') : (string)$rawDpCode);
                            @endphp
                            <option value="{{ $safeDpCode }}" {{ isset($dept) && $dept === $safeDpCode ? 'selected' : '' }}>
                                {{ $safeDpCode }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div style="flex: 1; min-width: 0;">
                    <select id="filterSect" class="form-control form-control-sm theme-input w-100 font-weight-bold" 
                        style="font-size: 11.5px !important; height: 28px !important; min-height: 28px !important; padding: 2px 4px !important;"
                        onchange="performTopicSearch()">
                        <option value="">-- SECT --</option>
                        @foreach($sections as $s)
                            @php
                                $rawSCode = is_object($s) ? ($s->CODE ?? '') : ($s['CODE'] ?? '');
                                $safeSCode = trim(is_array($rawSCode) ? ($rawSCode[0] ?? '') : (string)$rawSCode);
                            @endphp
                            <option value="{{ $safeSCode }}" {{ isset($sect) && $sect === $safeSCode ? 'selected' : '' }}>
                                {{ $safeSCode }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div style="flex: 1; min-width: 0;">
                    <select id="filterCat" class="form-control form-control-sm theme-input w-100 font-weight-bold" 
                        style="font-size: 11.5px !important; height: 28px !important; min-height: 28px !important; padding: 2px 4px !important;"
                        onchange="performTopicSearch()">
                        <option value="">-- CAT --</option>
                        <option value="OJT" {{ isset($category) && $category === 'OJT' ? 'selected' : '' }}>OJT</option>
                        <option value="GMP" {{ isset($category) && $category === 'GMP' ? 'selected' : '' }}>GMP</option>
                        <option value="General" {{ isset($category) && $category === 'General' ? 'selected' : '' }}>General</option>
                        <option value="Quality" {{ isset($category) && $category === 'Quality' ? 'selected' : '' }}>Quality</option>
                        <option value="Engineering" {{ isset($category) && $category === 'Engineering' ? 'selected' : '' }}>Engineering</option>
                        <option value="Labiratory" {{ isset($category) && $category === 'Labiratory' ? 'selected' : '' }}>Labiratory</option>
                        <option value="Micro Biology" {{ isset($category) && $category === 'Micro Biology' ? 'selected' : '' }}>Micro Biology</option>
                        <option value="Chemical" {{ isset($category) && $category === 'Chemical' ? 'selected' : '' }}>Chemical</option>
                        <option value="Computer" {{ isset($category) && $category === 'Computer' ? 'selected' : '' }}>Computer</option>
                        <option value="ISO" {{ isset($category) && $category === 'ISO' ? 'selected' : '' }}>ISO</option>
                    </select>
                </div>
            </div>

            <!-- Row 2: Selection & Refresh (Shortened Selection Combobox giving room for Refresh button as in HG02) -->
            <div class="form-row-dense d-flex align-items-center" style="gap: 6px; margin-bottom: 8px !important;">
                <label class="lbl-dense mb-0" style="width: 85px; min-width: 85px; flex-shrink: 0; font-size: 11.5px !important;">SELECTION :</label>
                <select id="search-topic-option" class="form-control theme-input font-weight-bold" onchange="toggleSearchOption(this.value); performTopicSearch();" style="width: 90px !important; min-width: 90px !important; max-width: 98px !important; height: 28px !important; min-height: 28px !important; font-size: 11.5px !important; flex-shrink: 0; padding: 2px 6px !important;">
                    <option value="TOPIC" selected>TOPIC</option>
                    <option value="OJT">OJT</option>
                    <option value="SOPNO">SOPNO</option>
                </select>
                <button type="button" id="btnTopicRefresh" class="sap-btn flex-grow-1 font-weight-bold" onclick="resetTopicFilters()" title="Refresh Topic List" style="white-space: nowrap; font-size: 11px !important; height: 28px !important; min-height: 28px !important; padding: 2px 10px !important; display: inline-flex !important; align-items: center; justify-content: center; box-shadow: 0 1px 3px rgba(0,0,0,0.1); text-transform: uppercase; letter-spacing: 0.3px;">
                    <i class="bi bi-arrow-clockwise mr-1" style="font-size: 13px;"></i> REFRESH
                </button>
            </div>

            <!-- Row 3: Option (Lookup for SOPNO with yellow background & 3-dot modal browse, Disabled for TOPIC) -->
            <div class="form-row-dense d-flex align-items-center" id="row-topic-option" style="gap: 6px; margin-bottom: 8px !important;">
                <label class="lbl-dense mb-0" style="width: 85px; min-width: 85px; flex-shrink: 0; font-size: 11.5px !important;">OPTION :</label>
                <div class="flex-grow-1" id="opt-text-container">
                    <div class="input-group input-group-sm">
                        <input type="text" id="search-topic-opt-text" class="form-control theme-input theme-input-readonly font-weight-bold" placeholder="DISABLED FOR TOPIC" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" data-form-type="other" readonly disabled style="font-size: 11.5px !important; height: 28px !important; min-height: 28px !important; text-transform: uppercase; border-radius: 3px 0 0 3px;" onkeydown="if(event.key==='Enter'){ event.preventDefault(); performTopicSearch(); }">
                        <div class="input-group-append">
                            <button type="button" id="btn-topic-opt-browse" class="btn btn-sm btn-outline-dark px-2 py-0" onclick="handleOptionBrowseClick()" title="Disabled for TOPIC" style="height: 28px !important; width: 34px !important; opacity: 0.5; pointer-events: none; border: 1.5px solid #94a3b8; border-left: none; border-radius: 0 3px 3px 0; display: inline-flex; align-items: center; justify-content: center; background-color: #e2e8f0;" disabled>
                                <i class="bi bi-three-dots"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Row 4: Search By (Instant Dynamic Filter & Topic/TR# Autofill Prevention 100% like HG02) -->
            <div class="form-row-dense d-flex align-items-center mb-0" id="topic-search-controls" style="gap: 6px;">
                <label class="lbl-dense mb-0" style="width: 85px; min-width: 85px; flex-shrink: 0; font-size: 11.5px !important;">SEARCH BY :</label>
                <input type="text" id="search-topic-query" name="filter_query_topic_instant" class="form-control theme-input flex-grow-1 font-weight-bold" placeholder="TYPE TO FILTER TOPIC ROWS..." autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-form-type="other" role="searchbox" readonly onfocus="this.removeAttribute('readonly');" oninput="dynamicTopicFilter(this.value)" onkeydown="if(event.key==='Enter'){ event.preventDefault(); performTopicSearch(); }" style="font-size: 11.5px !important; height: 28px !important; min-height: 28px !important; text-transform: uppercase; padding: 2px 8px;">
            </div>
        </div>

        <!-- Table Listing Grid (Displays all registered topics by default) -->
        <div class="scroll-table-container" id="topic-scroll-container" style="flex: 1 1 auto; height: 100%; min-height: 0; overflow-y: auto; background-color: #ffffff;">
            <table class="table table-bordered table-hover mb-0 theme-table" id="tbl-topic-search-results">
                <thead class="theme-thead">
                    <tr>
                        <th style="width: 45px; min-width: 45px; text-align: center; white-space: nowrap; font-size: 11px !important;">NO</th>
                        <th style="width: 130px; min-width: 130px; text-align: center; white-space: nowrap; font-size: 11px !important;">TOPIC NO.</th>
                        <th style="white-space: nowrap; font-size: 11px !important;">TRAINING TITLE</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($topics as $idx => $t)
                        @php
                            $tNo = trim(is_object($t) ? ($t->TopicNo ?? '') : ($t['TopicNo'] ?? ''));
                            $oNo = trim(is_object($t) ? ($t->OJTCodeNo ?? '') : ($t['OJTCodeNo'] ?? ''));
                            $title = trim(is_object($t) ? ($t->Topic ?? '') : ($t['Topic'] ?? '-'));
                        @endphp
                        <tr class="topic-row" data-topic-no="{{ $tNo }}" data-ojt-code="{{ $oNo }}" onclick="selectListItem(this, '{{ $tNo }}', '{{ $oNo }}')" style="cursor: pointer;">
                            <td style="width: 45px; min-width: 45px; text-align: center; font-weight: 700; font-size: 11.5px;">{{ $idx + 1 }}</td>
                            <td style="width: 130px; min-width: 130px; text-align: center; font-size: 12px;" class="font-weight-bold text-primary font-monospace">{{ $tNo }}</td>
                            <td title="{{ $title }}" style="font-size: 11.5px;">{{ $title }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="text-center text-muted py-3 font-weight-bold" style="font-size: 11.5px;">NO TOPICS FOUND</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Footer -->
        <div class="hg02-card-footer" style="flex: 0 0 auto; height: 36px !important; min-height: 36px !important; background: #f8fafc; border-top: 1.5px solid #cbd5e1; padding: 2px 12px !important; display: flex; align-items: center; justify-content: space-between; font-size: 11.5px;">
            <div class="d-flex align-items-center" style="gap: 8px;">
                <i class="bi bi-cursor-fill text-primary" style="font-size: 13px;"></i>
                <span class="text-secondary font-weight-bold" style="font-size: 11px;">Click row to load topic details</span>
            </div>
            <span class="badge" style="background-color: #e0f2fe; color: #004085; border: 1.5px solid #93c5fd; font-weight: 800; font-size: 10.5px; padding: 2px 8px; border-radius: 4px;">
                <i class="bi bi-card-checklist mr-1"></i> TOPIC DIRECTORY
            </span>
        </div>
    </div>
</div>
