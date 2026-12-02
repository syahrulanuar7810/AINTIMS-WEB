<script>
    let searchDebounceTimer = null;
    window.searchDebounceTimer = null;
    let currentSearchSeq = 0;
    let searchAbortController = null;

    // Handler debounce untuk carian input typeahead
    function debouncedPerformSearch() {
        const fi = document.getElementById('filterOjtNo');
        if (fi) fi.dataset.humanTyped = "1";
        if (searchDebounceTimer) clearTimeout(searchDebounceTimer);
        searchDebounceTimer = setTimeout(() => {
            performSearch(1);
        }, 250);
        window.searchDebounceTimer = searchDebounceTimer;
    }
    window.debouncedPerformSearch = debouncedPerformSearch;

    // Pastikan kotak carian filter bermula kosong dan sekat browser autofill daripada mengisi EmpNo (cth: C2535)
    document.addEventListener('DOMContentLoaded', function() {
        const userEmpNo = @json(auth()->check() ? trim(auth()->user()->EmpNo) : '');
        const filterInput = document.getElementById('filterOjtNo');
        if (filterInput) {
            const clearBrowserAutofill = function() {
                const cur = (filterInput.value || '').trim().toUpperCase();
                if ((cur === 'C2535' || (userEmpNo && cur === userEmpNo.toUpperCase())) && filterInput.dataset.humanTyped !== "1") {
                    filterInput.value = '';
                }
            };

            clearBrowserAutofill();
            setTimeout(clearBrowserAutofill, 50);
            setTimeout(clearBrowserAutofill, 150);
            setTimeout(clearBrowserAutofill, 300);
            setTimeout(clearBrowserAutofill, 600);
            setTimeout(clearBrowserAutofill, 1200);

            // Bersihkan secara automatik bila input mendapat focus jika ia mengandungi autofill
            filterInput.addEventListener('focus', function() {
                this.removeAttribute('readonly');
                const cur = (this.value || '').trim().toUpperCase();
                if ((cur === 'C2535' || (userEmpNo && cur === userEmpNo.toUpperCase())) && this.dataset.humanTyped !== "1") {
                    this.value = '';
                }
            });

            // Listener focus untuk pastikan typed data dicatat
            filterInput.addEventListener('focus', function() {
                this.dataset.humanTyped = "1";
            });
        }

        const sDate = document.getElementById('filterStartDate');
        if (sDate) sDate.addEventListener('change', () => performSearch(1));

        const eDate = document.getElementById('filterEndDate');
        if (eDate) eDate.addEventListener('change', () => performSearch(1));
    });

    // Reset semua filter carian dalam senarai training sessions
    function clearListingFilters() {
        if (searchDebounceTimer) clearTimeout(searchDebounceTimer);
        const fi = document.getElementById('filterOjtNo');
        if (fi) {
            fi.value = '';
            delete fi.dataset.humanTyped;
        }
        $('#filterStartDate').val('');
        $('#filterEndDate').val('');
        performSearch(1);
    }
    window.clearListingFilters = clearListingFilters;

    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }

    // Helper untuk sanitize teks HTML bagi mencegah kerentanan XSS
    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    // Pilih sesi latihan daripada senarai listing dan muat turun butiran terperinci
    function selectTrainingTopic(el, tNo, ojtNo, title) {
        document.querySelectorAll('.session-list-item').forEach(item => {
            item.classList.remove('active');
            item.style.backgroundColor = '';
            item.style.boxShadow = '';
        });
        if (el) {
            el.classList.add('active');
            el.style.backgroundColor = '#e0f2fe';
            el.style.boxShadow = 'inset 4px 0 0 #004085';
        }

        const targetCode = tNo || ojtNo;
        if (targetCode) {
            loadSessionDetails(targetCode);
        } else {
            initNewSession();
            lookupOjtTopicWithNo(tNo, ojtNo, title);
        }
    }

    // AJAX Filter & Carian Sesi Latihan (Training Sessions Free Scroll via API)
    function performSearch(targetTrsOrPage = null, explicitTrs = null) {
        if (searchDebounceTimer) clearTimeout(searchDebounceTimer);

        let targetTrsToSelect = null;
        if (typeof targetTrsOrPage === 'string' && targetTrsOrPage.trim().length > 1 && isNaN(targetTrsOrPage)) {
            targetTrsToSelect = targetTrsOrPage.trim();
        } else if (typeof explicitTrs === 'string' && explicitTrs.trim().length > 1) {
            targetTrsToSelect = explicitTrs.trim();
        }

        const startDate = document.getElementById('filterStartDate')?.value || '';
        const endDate = document.getElementById('filterEndDate')?.value || '';
        let search = (document.getElementById('filterOjtNo')?.value || '').trim();
        const userEmpNo = @json(auth()->check() ? trim(auth()->user()->EmpNo) : '');
        const filterEl = document.getElementById('filterOjtNo');

        // Pastikan tiada autofill nombor pekerja (cth. C2535) yang terselit ke dalam parameter carian jika bukan ditaip oleh user
        if (search.toUpperCase() === 'C2535' || (userEmpNo && search.toUpperCase() === userEmpNo.toUpperCase())) {
            if (!filterEl || filterEl.dataset.humanTyped !== "1") {
                if (filterEl) filterEl.value = '';
                search = '';
            }
        }

        if (searchAbortController) {
            try { searchAbortController.abort(); } catch (e) {}
        }
        searchAbortController = new AbortController();
        const thisSeq = ++currentSearchSeq;

        const listEl = document.getElementById('sessionList');
        if (listEl) {
            listEl.innerHTML = '<div class="p-4 text-center text-muted"><div class="spinner-border spinner-border-sm text-primary mr-2" role="status"></div> Loading training sessions...</div>';
        }

        const params = new URLSearchParams({
            start_date: startDate,
            end_date: endDate,
            search: search,
            per_page: 2000
        });

        const searchEndpoint = @json(url('/api/training/sessions-search')) + '?' + params.toString();

        fetch(searchEndpoint, {
            signal: searchAbortController.signal,
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
            .then(res => res.json())
            .then(data => {
                if (thisSeq !== currentSearchSeq) return;
                renderSessionListing(data, targetTrsToSelect);
            })
            .catch(err => {
                if (err.name === 'AbortError') return;
                console.error("performSearch error:", err);
                if (listEl && thisSeq === currentSearchSeq) {
                    listEl.innerHTML = '<div class="p-3 text-center text-danger small">Failed to load training sessions.</div>';
                }
            });
    }
    window.performSearch = performSearch;

    function renderSessionListing(data, targetTrsToSelect = null) {
        const listEl = document.getElementById('sessionList');
        const countEl = document.getElementById('lblSessionTotalCount');

        if (!listEl) return;

        const sessions = data.data || (Array.isArray(data) ? data : []);
        const total = data.total || sessions.length;

        if (countEl) {
            countEl.textContent = total;
        }

        if (sessions.length === 0) {
            listEl.innerHTML = '<div class="p-3 text-center text-muted font-italic" style="font-size: 11px;">No training sessions found matching filter criteria.</div>';
            return;
        } else {
            let html = '';
            sessions.forEach(t => {
                const trsVal = escapeHtml(t.TRS || '');
                const titleVal = escapeHtml(t.TName || '');
                const recordType = String(t.training_type || '').trim().toUpperCase();
                const isSkill = ['SKILL', 'SKILLS'].includes(recordType);
                const topicVal = isSkill ? '' : escapeHtml(t.TopicNo || '');
                const rawOjt = isSkill ? '' : (t.OJTNo || '').trim();
                const isPlaceholder = ['-', 'N/A', 'NA', 'NONE', 'NULL', 'NOT APPLICABLE', ''].includes(rawOjt.toUpperCase()) || /^TR\d+/i.test(rawOjt);
                const hasOjt = !isPlaceholder && (rawOjt.toUpperCase().startsWith('OJT-') || t.displayType === 'OJT');
                const ojtVal = hasOjt ? escapeHtml(rawOjt) : '';
                const dateVal = escapeHtml(t.formattedDate || '-');
                
                const teeStatus = (t.TEE_Status || 'NO').trim().toUpperCase();
                const teeBadgeClass = (teeStatus === 'YES') ? 'badge-tee-yes' : 'badge-tee-no';

                let typeVal = 'INTERNAL';
                let typeBadgeClass = 'badge-type-internal';
                const rawType = (t.TrainerType || '').trim().toUpperCase();
                if (isSkill) {
                    typeVal = 'SKILL';
                } else if (recordType === 'OJT' || hasOjt) {
                    typeVal = 'OJT';
                    typeBadgeClass = 'badge-type-ojt';
                } else if (rawType === 'EXI' || t.displayType === 'INHOUSE_EXT') {
                    typeVal = 'IN-HOUSE (EXT)';
                    typeBadgeClass = 'badge-type-inhouse-ext';
                } else if (teeStatus === 'YES') {
                    typeVal = 'TEE';
                    typeBadgeClass = 'badge-type-tee';
                } else {
                    const isExternal = (rawType === 'EX' || rawType === 'EXTERNAL' || t.displayType === 'EXTERNAL');
                    typeVal = isExternal ? 'EXTERNAL' : 'INTERNAL';
                    typeBadgeClass = isExternal ? 'badge-type-external' : 'badge-type-internal';
                }
                
                const regCount = t.Register || 0;
                const targetCount = t.Target || 0;

                const trTopicHtml = (topicVal && topicVal !== '-') 
                    ? `<span class="tr-topic-no">${topicVal}</span>` 
                    : '';

                let subMeta = '';
                if (hasOjt) {
                    subMeta = `<span class="text-truncate" style="color: #004085; font-weight: 700;"><i class="bi bi-gear-fill text-warning mr-0.5"></i> OJT: ${ojtVal}</span>`;
                }

                html += `
                    <a href="javascript:void(0)" onclick="loadSessionDetails('${trsVal}')" class="list-group-item list-group-item-action session-list-item py-1.5 px-2 border-bottom" data-trs="${trsVal}" data-tee="${teeStatus}" style="cursor: pointer; transition: all 0.15s ease;">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <div class="d-flex align-items-center" style="gap: 6px; min-width: 0;">
                                <span class="badge badge-trs">${trsVal}</span>
                                ${trTopicHtml}
                            </div>
                            <span class="badge ${typeBadgeClass} flex-shrink-0">${typeVal}</span>
                        </div>
                        <div class="mb-1 text-truncate" style="width: 100%;">
                            <span class="font-weight-bold text-dark text-truncate d-block" style="font-size: 11.5px; line-height: 1.25;" title="${titleVal}">${titleVal}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center text-muted" style="font-size: 9.5px; line-height: 1.2;">
                            <div class="d-flex align-items-center text-truncate" style="gap: 6px; min-width: 0;">
                                ${subMeta}
                                <span><i class="bi bi-calendar-event"></i> ${dateVal}</span>
                            </div>
                            <div class="d-flex align-items-center flex-shrink-0 ml-1" style="gap: 5px;">
                                ${teeStatus === 'YES' ? `<span class="badge ${teeBadgeClass}" style="font-size: 9px; padding: 1px 5px; border-radius: 2px;">TEE: YES</span>` : ''}
                                <span style="font-size: 10px; font-weight: 700;">Pax: <strong class="text-primary">${regCount}/${targetCount}</strong></span>
                            </div>
                        </div>
                    </a>
                `;
            });
            listEl.innerHTML = html;

            // Auto select targetTrsToSelect only if explicitly provided (e.g. after saving a session)
            if (targetTrsToSelect) {
                loadSessionDetails(String(targetTrsToSelect).trim());
            } else if (typeof currentSessionData !== 'undefined' && currentSessionData && currentSessionData.training && currentSessionData.training.TRS) {
                const curTrs = String(currentSessionData.training.TRS).trim();
                const activeLink = document.querySelector(`.session-list-item[data-trs="${curTrs}"]`);
                if (activeLink) {
                    activeLink.classList.add('active');
                    activeLink.style.backgroundColor = '#e0f2fe';
                    activeLink.style.boxShadow = 'inset 4px 0 0 #004085';
                }
            }
        }
    }

    const ojtTopics = [
        @foreach($ojtTopics as $ojt)
        {
            OJTNo: {!! json_encode(trim($ojt->OJTCodeNo ?? '')) !!},
            TopicNo: {!! json_encode(trim($ojt->TopicNo ?? '')) !!},
            Topic: {!! json_encode(trim($ojt->Topic ?? '')) !!}
        },
        @endforeach
    ];

    const venues = [
        @foreach($venues as $v)
        {!! json_encode(trim($v->name)) !!},
        @endforeach
    ];

    const externalTrainers = [
        @foreach($externalTrainers as $ext)
        {
            name: {!! json_encode(trim($ext->name)) !!},
            salutation: {!! json_encode(trim($ext->salutation ?? '')) !!},
            field: {!! json_encode(trim($ext->field ?? '')) !!}
        },
        @endforeach
    ];

</script>
