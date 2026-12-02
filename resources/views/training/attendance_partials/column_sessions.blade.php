<!-- COLUMN 1: Session Selector (Left, Width 27%) -->
@php $trainings = $trainings ?? collect(); @endphp
<div class="col-md-3 hg08-col-left" id="hg08SessionListing" data-listing-panel style="flex: 0 0 27% !important; max-width: 27% !important; overflow: hidden;">
    <div class="sap-card h-100 d-flex flex-column w-100" id="colListingCard" style="overflow: hidden; max-width: 100%;">
        <div class="sap-card-header py-1.5 px-3 d-flex justify-content-between align-items-center w-100 flex-shrink-0" style="background-color: #004085 !important; color: #ffffff !important; border-bottom: none !important;">
            <h5 class="sap-card-title mb-0" style="font-size: 12px; color: #ffffff;">
                <i class="bi bi-journal-bookmark-fill mr-1" style="color: #ffffff;"></i> LIST OF TRAINING SESSION
            </h5>
            <button type="button" class="listing-hide" aria-controls="hg08SessionListing" aria-expanded="true" title="Hide List of Training Session" aria-label="Hide List of Training Session">
                <i class="bi bi-chevron-double-left" aria-hidden="true"></i> Hide
            </button>
        </div>
        <div class="card-body p-0 d-flex flex-column flex-grow-1 w-100" style="overflow: hidden !important; min-height: 0; max-width: 100%;">
            <!-- Search & Filter Area -->
            <div class="p-2 bg-light w-100 flex-shrink-0" id="sessionFilterArea" style="flex: 0 0 auto !important; box-sizing: border-box; overflow: visible; border-bottom: 2px solid #000000 !important; padding-bottom: 10px !important; margin-bottom: 6px !important; box-shadow: 0 2px 5px rgba(0, 0, 0, 0.08);">
                <!-- Chrome Autofill Trap -->
                <div style="position: absolute; left: -9999px; top: -9999px; opacity: 0; width: 0; height: 0; overflow: hidden;" aria-hidden="true" tabindex="-1">
                    <input type="text" name="chrome_fake_user_trap" tabindex="-1" autocomplete="username">
                    <input type="password" name="chrome_fake_pass_trap" tabindex="-1" autocomplete="current-password">
                </div>

                <!-- Date Range & Refresh Button -->
                <div class="d-flex mb-1.5 w-100" style="gap: 6px; align-items: stretch;">
                    <div style="flex: 1 1 auto; min-width: 0;" class="d-flex flex-column justify-content-between">
                        <div class="d-flex align-items-center mb-1" style="gap: 4px;">
                            <label class="sap-label mb-0 font-weight-bold text-nowrap" style="font-size: 10px; width: 75px; min-width: 75px; color: #0f172a; text-transform: uppercase; white-space: nowrap;">Start Date</label>
                            <input type="date" id="filterStartDate" onchange="filterLocalSessions()" class="form-control sap-input font-weight-bold" style="font-size: 11px; height: 28px; padding: 2px 4px; width: 100%; min-width: 0; color: #0f172a; border-color: #94a3b8;">
                        </div>
                        <div class="d-flex align-items-center" style="gap: 4px;">
                            <label class="sap-label mb-0 font-weight-bold text-nowrap" style="font-size: 10px; width: 75px; min-width: 75px; color: #0f172a; text-transform: uppercase; white-space: nowrap;">End Date</label>
                            <input type="date" id="filterEndDate" onchange="filterLocalSessions()" class="form-control sap-input font-weight-bold" style="font-size: 11px; height: 28px; padding: 2px 4px; width: 100%; min-width: 0; color: #0f172a; border-color: #94a3b8;">
                        </div>
                    </div>
                    <div style="flex: 0 0 100px; width: 100px;" class="d-flex align-items-stretch">
                        <button type="button" id="btnRefreshList" onclick="resetListingFilters()" class="btn btn-primary font-weight-bold w-100 d-flex flex-column align-items-center justify-content-center" style="font-size: 11px; height: 100% !important; min-height: 60px !important; padding: 4px 6px; line-height: 1.1; border-radius: 4px; box-shadow: 0 2px 4px rgba(0,0,0,0.15); cursor: pointer;" title="Reset filters and refresh sessions">
                            <i class="bi bi-arrow-clockwise mb-1" style="font-size: 19px; line-height: 1;"></i>
                            <span style="font-weight: 800; letter-spacing: 0.5px;">REFRESH</span>
                        </button>
                    </div>
                </div>

                <!-- Unified Search Capsule (Search by TR, Title or OJT Code) -->
                <div class="mb-1.5 w-100" id="filterOjtRow">
                    <label class="sap-label mb-1 font-weight-bold" style="font-size: 10.5px; color: #004085; text-transform: uppercase;">
                        <i class="bi bi-search mr-0.5"></i> Search by TR, Title or OJT CODE NO.
                    </label>
                    <div class="d-flex align-items-stretch w-100 rounded" id="groupFilterSearch" style="height: 28px; min-height: 28px; max-height: 28px; border: 1.5px solid #94a3b8; background-color: #ffffff; overflow: hidden; box-sizing: border-box; transition: all 0.2s ease-in-out;">
                        <input type="text" id="filterOjtNo" name="filter_ojt_search_no_autofill" autocomplete="new-password" data-lpignore="true" data-form-type="other" autocorrect="off" autocapitalize="off" spellcheck="false" readonly onfocus="this.removeAttribute('readonly')" class="form-control dynamic-search-input font-weight-bold p-0 px-2" placeholder="Search TRS, Title, or OJT CODE NO...." onkeydown="if(event.key==='Enter') filterLocalSessions();" oninput="filterLocalSessions()" style="height: 100% !important; border: none !important; outline: none !important; box-shadow: none !important; background: transparent !important; font-size: 11.5px; font-weight: 700; color: #0f172a; flex: 1 1 auto; min-width: 0; border-radius: 0 !important; line-height: 26px;">
                        <button class="btn d-flex align-items-center justify-content-center" type="button" id="btnFilterList" onclick="filterLocalSessions()" title="Filter search results" style="height: 100% !important; border: none !important; border-left: 1.5px solid #94a3b8 !important; border-radius: 0 !important; margin: 0 !important; cursor: pointer; padding: 0 10px; gap: 5px; font-size: 11px; font-weight: 800; letter-spacing: 0.3px; background-color: #004085; color: #ffffff;">
                            <i class="bi bi-funnel-fill" style="font-size: 12px; line-height: 1;"></i>
                            <span>FILTER</span>
                        </button>
                    </div>
                </div>

                <!-- Status Filter Pill Buttons: ALL | OPEN | CLOSED -->
                <div class="w-100">
                    <label class="sap-label mb-1 font-weight-bold" style="font-size: 9.5px; color: #0f172a; text-transform: uppercase;">
                        <i class="bi bi-tag-fill mr-0.5"></i> Registration Status Filter:
                    </label>
                    <div class="d-flex align-items-center w-100" style="gap: 4px;" id="statusFilterBtnGroup">
                        <button type="button" class="status-filter-btn active-all" data-filter="ALL" onclick="setStatusFilter('ALL')">ALL</button>
                        <button type="button" class="status-filter-btn" data-filter="OPEN" onclick="setStatusFilter('OPEN')">
                            <i class="bi bi-unlock-fill mr-0.5"></i> OPEN (HAS SEAT)
                        </button>
                        <button type="button" class="status-filter-btn" data-filter="CLOSED" onclick="setStatusFilter('CLOSED')">
                            <i class="bi bi-lock-fill mr-0.5"></i> CLOSED (FULL)
                        </button>
                    </div>
                </div>
            </div>

            <!-- Scrollable Session list container -->
            <div class="flex-grow-1 w-100 pt-1" style="overflow-y: auto; overflow-x: hidden; width: 100%; max-width: 100%;" id="sessionListScroll">
                <div class="list-group list-group-flush" id="sessionList">
                    @forelse($trainings as $t)
                        @php
                            $trsVal = trim($t->TRS ?? '');
                            $titleVal = trim($t->TName ?? '');
                            $topicVal = trim($t->TopicNo ?? '');
                            $rawOjt = trim($t->OJTNo ?? '');
                            $isPlaceholder = in_array(strtoupper($rawOjt), ['', '-', 'N/A', 'NA', 'NONE', 'NULL', 'NOT APPLICABLE']) || preg_match('/^TR\d+/i', $rawOjt);
                            $hasOjt = !$isPlaceholder && str_starts_with(strtoupper($rawOjt), 'OJT-');
                            $ojtVal = $hasOjt ? $rawOjt : '';
                            
                            $dateVal = '-';
                            $dateRaw = '';
                            if (!empty($t->TSDate)) {
                                $dateVal = \Carbon\Carbon::parse($t->TSDate)->format('d/M/Y');
                                $dateRaw = \Carbon\Carbon::parse($t->TSDate)->format('Y-m-d');
                            }

                            $rawTrainerType = strtoupper(trim($t->TrainerType ?? ''));
                            if ($hasOjt) {
                                $typeVal = 'OJT';
                                $typeBadgeClass = 'badge-type-ojt';
                            } elseif (in_array($rawTrainerType, ['EX', 'EXI', 'EXTERNAL', 'EXT'])) {
                                $typeVal = 'EXTERNAL';
                                $typeBadgeClass = 'badge-type-external';
                            } else {
                                $typeVal = 'INTERNAL';
                                $typeBadgeClass = 'badge-type-internal';
                            }

                            $regCount = (int)($t->registered_count ?? 0);
                            $targetCount = (int)($t->Target ?? 0);
                            $availableSlots = $targetCount > 0 ? max(0, $targetCount - $regCount) : 0;
                            $isClosed = ($targetCount > 0 && $regCount >= $targetCount) || strtoupper(trim($t->Status ?? '')) === 'CLOSED';
                            $statusLabel = $isClosed ? 'CLOSED' : 'OPEN';
                            $statusBadgeClass = $isClosed ? 'badge-status-closed' : 'badge-status-open';
                            $isActive = (isset($activeTrs) && trim($activeTrs) === $trsVal);
                        @endphp
                        <a href="javascript:void(0)" onclick="selectSession('{{ $trsVal }}')" class="list-group-item list-group-item-action session-list-item py-1.5 px-2 border-bottom {{ $isActive ? 'active' : '' }}" data-trs="{{ $trsVal }}" data-date="{{ $dateRaw }}" data-status="{{ $statusLabel }}" data-available="{{ $availableSlots }}" data-title="{{ strtolower($titleVal) }}" data-topic="{{ strtolower($topicVal) }}" data-ojt="{{ strtolower($ojtVal) }}" style="cursor: pointer;">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <div class="d-flex align-items-center" style="gap: 6px; min-width: 0;">
                                    <span class="badge badge-trs">{{ $trsVal }}</span>
                                    @if($topicVal && $topicVal !== '-')
                                        <span class="tr-topic-no">{{ $topicVal }}</span>
                                    @endif
                                </div>
                                <div class="d-flex align-items-center" style="gap: 4px;">
                                    <span class="badge {{ $typeBadgeClass }} flex-shrink-0">{{ $typeVal }}</span>
                                    <span class="badge {{ $statusBadgeClass }} flex-shrink-0">{{ $statusLabel }}</span>
                                </div>
                            </div>
                            <div class="mb-1 text-truncate" style="width: 100%;">
                                <span class="text-truncate d-block session-training-title" style="font-size: 11.5px; line-height: 1.25;" title="{{ $titleVal }}">{{ $titleVal }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center text-muted" style="font-size: 9.5px; line-height: 1.2;">
                                <div class="d-flex align-items-center text-truncate" style="gap: 6px; min-width: 0;">
                                    @if($hasOjt)
                                        <span class="text-truncate session-ojt-tag"><i class="bi bi-gear-fill text-warning mr-0.5"></i> OJT: {{ $ojtVal }}</span>
                                    @endif
                                    <span class="session-date-val"><i class="bi bi-calendar-event"></i> {{ $dateVal }}</span>
                                </div>
                                <div class="d-flex align-items-center flex-shrink-0 ml-1" style="gap: 5px;">
                                    <span class="session-pax-info" style="font-size: 10px; font-weight: 700;">Pax: <strong class="session-pax-count {{ $isClosed ? 'text-danger' : 'text-primary' }}">{{ $regCount }}/{{ $targetCount }}</strong></span>
                                </div>
                            </div>
                        </a>
                    @empty
                        <div class="p-3 text-center text-muted font-italic" style="font-size: 11px;">No training sessions found.</div>
                    @endforelse
                </div>
            </div>

            <!-- Listview Footer -->
            <div class="p-2 border-top bg-light d-flex align-items-center justify-content-between flex-shrink-0" style="font-size: 11px; border-color: #cbd5e1 !important;">
                <div class="d-flex align-items-center text-muted" style="gap: 6px;">
                    <i class="bi bi-folder2-open text-primary" style="font-size: 14px;"></i>
                    <span class="text-secondary font-weight-bold" style="font-size: 11px; letter-spacing: 0.2px;">Free Scroll Sessions</span>
                </div>
                <div>
                    <span class="badge badge-primary font-weight-bold px-2 py-1" style="font-size: 10px; letter-spacing: 0.3px; background-color: #004085 !important;">
                        <span id="lblSessionTotalCount">{{ isset($trainings) ? count($trainings) : 0 }}</span> SESSIONS
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>
