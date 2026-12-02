        <!-- COLUMN 1: Training List (Left, Width 27%) -->
        <div class="col-md-3 ht05-col" id="hg05SessionListing" data-listing-panel style="flex: 0 0 27% !important; max-width: 27% !important; overflow: hidden;">
            <div class="sap-card h-100 d-flex flex-column w-100" id="colListingCard" style="overflow: hidden; max-width: 100%;">
                <div class="sap-card-header py-1.5 px-3 d-flex justify-content-between align-items-center w-100 flex-shrink-0" style="background-color: #004085 !important; color: #ffffff !important; border-bottom: none !important;">
                    <h5 class="sap-card-title mb-0" style="font-size: 12px; color: #ffffff;">
                        <i class="bi bi-journal-bookmark-fill mr-1" style="color: #ffffff;"></i> LIST OF TRAINING SESSION
                    </h5>
                    <button type="button" class="listing-hide" aria-controls="hg05SessionListing" aria-expanded="true" title="Hide List of Training Session" aria-label="Hide List of Training Session">
                        <i class="bi bi-chevron-double-left" aria-hidden="true"></i> Hide
                    </button>
                </div>
                <div class="card-body p-0 d-flex flex-column flex-grow-1 w-100" style="overflow: hidden !important; min-height: 0; max-width: 100%;">
                    <!-- Bahagian Carian & Filter (Search & Filter Area) -->
                    <div class="p-2 border-bottom bg-light w-100 flex-shrink-0" id="sessionFilterArea" style="flex: 0 0 auto !important; box-sizing: border-box; overflow: visible;">
                        <!-- Perangkap Chrome Autofill: Halang browser autofill daripada mengisi username/EmpNo ke dalam input carian -->
                        <div style="position: absolute; left: -9999px; top: -9999px; opacity: 0; width: 0; height: 0; overflow: hidden;" aria-hidden="true" tabindex="-1">
                            <input type="text" name="chrome_fake_user_trap" tabindex="-1" autocomplete="username">
                            <input type="password" name="chrome_fake_pass_trap" tabindex="-1" autocomplete="current-password">
                        </div>

                        <!-- Julat Tarikh & Butang Refresh (Date Range & Refresh Button) -->
                        <div class="d-flex mb-1 w-100" style="gap: 6px; align-items: stretch;">
                            <div style="flex: 1 1 auto; min-width: 0;" class="d-flex flex-column justify-content-between">
                                <div class="d-flex align-items-center mb-1" style="gap: 4px;">
                                    <label class="sap-label mb-0 font-weight-bold" style="font-size: 10px; width: 62px; min-width: 62px; color: #0f172a; text-transform: uppercase;">Start Date</label>
                                    <input type="date" id="filterStartDate" onchange="performSearch()" class="form-control sap-input font-weight-bold" style="font-size: 11.5px; height: 28px; padding: 2px 6px; width: 100%; min-width: 0; color: #0f172a; border-color: #94a3b8;">
                                </div>
                                <div class="d-flex align-items-center" style="gap: 4px;">
                                    <label class="sap-label mb-0 font-weight-bold" style="font-size: 10px; width: 62px; min-width: 62px; color: #0f172a; text-transform: uppercase;">End Date</label>
                                    <input type="date" id="filterEndDate" onchange="performSearch()" class="form-control sap-input font-weight-bold" style="font-size: 11.5px; height: 28px; padding: 2px 6px; width: 100%; min-width: 0; color: #0f172a; border-color: #94a3b8;">
                                </div>
                            </div>
                            <div style="flex: 0 0 115px; width: 115px;" class="d-flex align-items-stretch">
                                <button type="button" id="btnRefreshList" onclick="performSearch()" class="btn btn-primary font-weight-bold w-100 d-flex flex-column align-items-center justify-content-center" style="font-size: 11px; height: 100% !important; min-height: 60px !important; padding: 4px 6px; line-height: 1.1; border-radius: 4px; box-shadow: 0 2px 4px rgba(0,0,0,0.15); cursor: pointer;" title="Refresh sessions based on date range and search">
                                    <i class="bi bi-arrow-clockwise mb-1" style="font-size: 19px; line-height: 1;"></i>
                                    <span style="font-weight: 800; letter-spacing: 0.5px;">REFRESH</span>
                                </button>
                            </div>
                        </div>

                        <!-- Carian mengikut TR, Title atau OJT Code No (Search by TR, Title or OJT) -->
                        <div class="mt-1 w-100" id="filterOjtRow">
                            <label class="sap-label mb-1 font-weight-bold" style="font-size: 10.5px; color: #004085; text-transform: uppercase;">
                                <i class="bi bi-search mr-0.5"></i> Search by TR, Title or OJT CODE NO.
                            </label>
                            <div class="d-flex align-items-stretch w-100 rounded" id="groupFilterSearch" style="height: 28px; min-height: 28px; max-height: 28px; border: 1.5px solid #94a3b8; background-color: #ffffff; overflow: hidden; box-sizing: border-box; transition: all 0.2s ease-in-out;">
                                <input type="text" id="filterOjtNo" name="filter_ojt_search_no_autofill" autocomplete="new-password" data-lpignore="true" data-form-type="other" autocorrect="off" autocapitalize="off" spellcheck="false" class="form-control dynamic-search-input font-weight-bold p-0 px-2" placeholder="Search TRS, Title, or OJT CODE NO...." onkeydown="if(event.key==='Enter') { this.dataset.humanTyped='1'; if(window.searchDebounceTimer) clearTimeout(window.searchDebounceTimer); performSearch(1); }" oninput="this.dataset.humanTyped='1'; debouncedPerformSearch();" style="height: 100% !important; border: none !important; outline: none !important; box-shadow: none !important; background: transparent !important; font-size: 11.5px; font-weight: 700; color: #0f172a; flex: 1 1 auto; min-width: 0; border-radius: 0 !important; line-height: 26px;">
                                <button class="btn d-flex align-items-center justify-content-center" type="button" id="btnFilterList" onclick="const fi = document.getElementById('filterOjtNo'); if(fi) fi.dataset.humanTyped='1'; performSearch(1);" title="Filter search results" style="height: 100% !important; border: none !important; border-left: 1.5px solid #94a3b8 !important; border-radius: 0 !important; margin: 0 !important; cursor: pointer; padding: 0 10px; gap: 5px; font-size: 11px; font-weight: 800; letter-spacing: 0.3px; background-color: #004085; color: #ffffff;">
                                    <i class="bi bi-funnel-fill" style="font-size: 12px; line-height: 1;"></i>
                                    <span>FILTER</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Scrollable list container -->
                    <div class="ht05-list-wrapper w-100" style="overflow-y: auto; overflow-x: hidden; width: 100%; max-width: 100%;">
                        <div class="list-group list-group-flush" id="sessionList">
                            @forelse($recentTrainings as $t)
                                @php
                                    $trsVal = trim($t->TRS ?? '');
                                    $titleVal = trim($t->TName ?? '');
                                    $recordType = strtoupper(trim($t->training_type ?? ''));
                                    $isSkill = in_array($recordType, ['SKILL', 'SKILLS'], true);
                                    $topicVal = $isSkill ? '' : trim($t->TopicNo ?? '');
                                    $rawOjt = $isSkill ? '' : trim($t->OJTNo ?? '');
                                    $isPlaceholder = in_array(strtoupper($rawOjt), ['', '-', 'N/A', 'NA', 'NONE', 'NULL', 'NOT APPLICABLE']) || preg_match('/^TR\d+/i', $rawOjt);
                                    $hasOjt = !$isPlaceholder && str_starts_with(strtoupper($rawOjt), 'OJT-');
                                    $ojtVal = $hasOjt ? $rawOjt : '';
                                    $dateVal = $t->formattedDate ?? '-';
                                    
                                    $teeStatus = (strtoupper(trim($t->TEE_Status ?? '')) === 'YES') ? 'YES' : 'NO';
                                    $teeBadgeClass = ($teeStatus === 'YES') ? 'badge-tee-yes' : 'badge-tee-no';

                                    $rawTrainerType = strtoupper(trim($t->TrainerType ?? ''));
                                    if ($isSkill) {
                                        $typeVal = 'SKILL';
                                        $typeBadgeClass = 'badge-type-internal';
                                    } elseif ($recordType === 'OJT') {
                                        $typeVal = 'OJT';
                                        $typeBadgeClass = 'badge-type-ojt';
                                    } elseif ((isset($t->displayType) && $t->displayType === 'INHOUSE_EXT') || $rawTrainerType === 'EXI') {
                                        $typeVal = 'IN-HOUSE (EXT)';
                                        $typeBadgeClass = 'badge-type-inhouse-ext';
                                    } elseif (isset($t->displayType) && $t->displayType === 'INTERNAL') {
                                        $typeVal = 'INTERNAL';
                                        $typeBadgeClass = 'badge-type-internal';
                                    } elseif (isset($t->displayType) && $t->displayType === 'EXTERNAL') {
                                        $typeVal = 'EXTERNAL';
                                        $typeBadgeClass = 'badge-type-external';
                                    } elseif (isset($t->displayType) && $t->displayType === 'OJT') {
                                        $typeVal = 'OJT';
                                        $typeBadgeClass = 'badge-type-ojt';
                                    } elseif ($hasOjt) {
                                        $typeVal = 'OJT';
                                        $typeBadgeClass = 'badge-type-ojt';
                                    } elseif ($teeStatus === 'YES') {
                                        $typeVal = 'TEE';
                                        $typeBadgeClass = 'badge-type-tee';
                                    } else {
                                        $isExternal = in_array($rawTrainerType, ['EX', 'EXTERNAL']);
                                        $typeVal = $isExternal ? 'EXTERNAL' : 'INTERNAL';
                                        $typeBadgeClass = $isExternal ? 'badge-type-external' : 'badge-type-internal';
                                    }
                                    
                                    $regCount = $t->Register ?? 0;
                                    $targetCount = $t->Target ?? 0;
                                @endphp
                                <a href="javascript:void(0)" onclick="loadSessionDetails('{{ $trsVal }}')" class="list-group-item list-group-item-action session-list-item py-1.5 px-2 border-bottom" data-trs="{{ $trsVal }}" data-tee="{{ $teeStatus }}" style="cursor: pointer; transition: all 0.15s ease;">
                                    {{-- Baris 1: Lencana TRS (Merah Gelap/Maroon dengan teks Putih) + Nombor Topik TR (teks Merah) di sebelah kiri, Lencana Jenis di sebelah kanan --}}
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <div class="d-flex align-items-center" style="gap: 6px; min-width: 0;">
                                            <span class="badge badge-trs">{{ $trsVal }}</span>
                                            @if(!empty($topicVal) && $topicVal !== '-')
                                                <span class="tr-topic-no">{{ $topicVal }}</span>
                                            @endif
                                        </div>
                                        <span class="badge {{ $typeBadgeClass }} flex-shrink-0">{{ $typeVal }}</span>
                                    </div>
                                    {{-- Baris 2: Tajuk Penuh Latihan --}}
                                    <div class="mb-1 text-truncate" style="width: 100%;">
                                        <span class="font-weight-bold text-dark text-truncate d-block" style="font-size: 11.5px; line-height: 1.25;" title="{{ $titleVal }}">{{ $titleVal }}</span>
                                    </div>
                                    {{-- Baris 3: Maklumat Meta (No OJT jika OJT, Tarikh, Lencana TEE, Bilangan Peserta) --}}
                                    <div class="d-flex justify-content-between align-items-center text-muted" style="font-size: 9.5px; line-height: 1.2;">
                                        <div class="d-flex align-items-center text-truncate" style="gap: 6px; min-width: 0;">
                                            @if($hasOjt)
                                                <span class="text-truncate" style="color: #004085; font-weight: 700;"><i class="bi bi-gear-fill text-warning mr-0.5"></i> OJT: {{ $ojtVal }}</span>
                                            @endif
                                            <span><i class="bi bi-calendar-event"></i> {{ $dateVal }}</span>
                                        </div>
                                        <div class="d-flex align-items-center flex-shrink-0 ml-1" style="gap: 5px;">
                                            @if($teeStatus === 'YES')
                                                <span class="badge {{ $teeBadgeClass }}" style="font-size: 9px; padding: 1px 5px; border-radius: 2px;">TEE: YES</span>
                                            @endif
                                            <span style="font-size: 10px; font-weight: 700;">Pax: <strong class="text-primary">{{ $regCount }}/{{ $targetCount }}</strong></span>
                                        </div>
                                    </div>
                                </a>
                            @empty
                                <div class="p-3 text-center text-muted font-italic" style="font-size: 11px;">No training sessions found.</div>
                            @endforelse
                        </div>
                    </div>

                    <!-- Listview Footer for Training Sessions (Matches Free Scroll Directory Standard) -->
                    <div class="hg05-card-footer w-100" style="flex: 0 0 auto; height: 38px !important; min-height: 38px !important; background: #f8fafc; border-top: 1.5px solid #cbd5e1; padding: 4px 12px !important; display: flex; align-items: center; justify-content: space-between; font-size: 11px; box-sizing: border-box !important;">
                        <div class="d-flex align-items-center" style="gap: 8px;">
                            <i class="bi bi-collection-play-fill text-primary" style="font-size: 13px;"></i>
                            <span class="text-secondary font-weight-bold" style="font-size: 11px; letter-spacing: 0.2px;">Free Scroll Sessions</span>
                        </div>
                        <span class="badge" style="background-color: #e0f2fe; color: #004085; border: 1.5px solid #93c5fd; font-weight: 800; font-size: 10.5px; padding: 3px 8px; border-radius: 4px;">
                            <span id="lblSessionTotalCount">{{ count($recentTrainings) }}</span> SESSIONS
                        </span>
                    </div>
                </div>
            </div>
        </div>
