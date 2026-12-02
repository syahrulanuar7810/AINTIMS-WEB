<script>
    function performFilter() {
        const sdate = $('#filterSDate').val();
        const edate = $('#filterEDate').val();
        const type = $('#filterType').val();
        const status = $('#filterStatus').val();
        
        const userEmpNo = @json(auth()->check() ? trim(auth()->user()->EmpNo) : '');
        let ojtNo = ($('#filterOjtNo').val() || '').trim();
        if (ojtNo.toUpperCase() === 'C2535' || (userEmpNo && ojtNo.toUpperCase() === userEmpNo.toUpperCase())) {
            ojtNo = '';
            $('#filterOjtNo').val('');
        }

        const div = $('#filterDiv').val() || '';
        const sect = $('#filterSect').val() || '';
        const dept = $('#filterDept').val() || '';

        $('#sessionList').html('<div class="text-center py-4 text-muted small"><span class="spinner-border spinner-border-sm mr-1"></span>Loading...</div>');
        
        let url = `/api/training/sessions-search?per_page=1000&start_date=${sdate}&end_date=${edate}&type=${type}&ojt_no=${encodeURIComponent(ojtNo)}&div=${div}&sect=${sect}&dept=${dept}`;
        
        fetch(url)
            .then(res => res.json())
            .then(data => {
                // Deduplicate sessions by TRS
                const rawList = Array.isArray(data) ? data : (data && data.data ? data.data : []);
                const seenTrs = new Set();
                const uniqueData = [];
                rawList.forEach(s => {
                    const trsKey = (s && s.TRS) ? s.TRS.trim() : '';
                    if (trsKey && !seenTrs.has(trsKey)) {
                        seenTrs.add(trsKey);
                        uniqueData.push(s);
                    }
                });

                let filtered = uniqueData;
                if (status) {
                    filtered = uniqueData.filter(s => {
                        const sStatusClean = (s.Status || '').trim().toUpperCase();
                        const tmsStat = s.tms_status ? s.tms_status.toUpperCase() : '';
                        let sNorm = 'OPEN';
                        if (tmsStat === 'CONFIRMED' || sStatusClean === 'CONFIRMED') {
                            sNorm = 'CONFIRMED';
                        } else if (tmsStat === 'CANCEL' || tmsStat === 'CANCELLED' || sStatusClean === 'CANCEL' || sStatusClean === 'CANCELLED' || sStatusClean === 'CANCELED' || sStatusClean === 'X') {
                            sNorm = 'CANCEL';
                        } else if (tmsStat === 'POSTPONED' || sStatusClean === 'POSTPONED' || sStatusClean === 'P') {
                            sNorm = 'POSTPONED';
                        } else if (tmsStat === 'IN_PROGRESS') {
                            sNorm = 'IN_PROGRESS';
                        } else if (tmsStat === 'COMPLETED' || sStatusClean === 'NO' || sStatusClean === 'CLOSED' || sStatusClean === 'CLOSE') {
                            sNorm = 'CLOSED';
                        }
                        return sNorm === status;
                    });
                }

                sessionsArray = filtered;

                if (sessionsArray.length === 0) {
                    $('#sessionList').html('<div class="text-center py-4 text-muted small font-italic">No sessions found.</div>');
                    $('#lblPageInfo').text('Page 1 of 1');
                    $('#btnPrevPage').prop('disabled', true);
                    $('#btnNextPage').prop('disabled', true);
                    return;
                }

                let activeIndex = sessionsArray.findIndex(s => s.TRS === currentSessionTRS);
                let targetPage = 1;
                if (activeIndex !== -1) {
                    targetPage = Math.floor(activeIndex / itemsPerPage) + 1;
                } else {
                    currentSessionTRS = '';
                    resetForm();
                }

                renderPage(targetPage);
            })
            .catch(err => {
                console.error(err);
                $('#sessionList').html('<div class="text-center py-4 text-danger small">Failed to load training sessions.</div>');
            });
    }

    function renderPage(page) {
        currentPage = page;
        const list = $('#sessionList');
        list.empty();

        const startIndex = (page - 1) * itemsPerPage;
        const endIndex = startIndex + itemsPerPage;
        const pageData = sessionsArray.slice(startIndex, endIndex);

        const totalItems = sessionsArray.length;
        const totalPages = Math.max(1, Math.ceil(totalItems / itemsPerPage));
        const startItem = totalItems > 0 ? startIndex + 1 : 0;
        const endItem = Math.min(endIndex, totalItems);

        $('#lblSessionPageSummary').text(totalItems > 0 ? `Showing ${startItem} to ${endItem} of ${totalItems} sessions` : 'No sessions found');
        $('#lblSessionPageBadge').text(`Page ${currentPage} of ${totalPages}`);

        const linksEl = $('#sessionPaginationLinks');
        linksEl.empty();
        if (totalPages > 1) {
            linksEl.append(currentPage > 1
                ? `<li class="page-item"><a class="page-link py-0 px-2" href="javascript:void(0)" onclick="prevPage()" style="font-size:10px;">&laquo;</a></li>`
                : `<li class="page-item disabled"><span class="page-link py-0 px-2" style="font-size:10px;">&laquo;</span></li>`
            );
            const psp = Math.max(1, currentPage - 2);
            const pep = Math.min(totalPages, currentPage + 2);
            for (let p = psp; p <= pep; p++) {
                linksEl.append(p === currentPage
                    ? `<li class="page-item active"><span class="page-link py-0 px-2 font-weight-bold" style="font-size:10px;background-color:#004085;border-color:#004085;color:#fff;">${p}</span></li>`
                    : `<li class="page-item"><a class="page-link py-0 px-2" href="javascript:void(0)" onclick="renderPage(${p})" style="font-size:10px;">${p}</a></li>`
                );
            }
            linksEl.append(currentPage < totalPages
                ? `<li class="page-item"><a class="page-link py-0 px-2" href="javascript:void(0)" onclick="nextPage()" style="font-size:10px;">&raquo;</a></li>`
                : `<li class="page-item disabled"><span class="page-link py-0 px-2" style="font-size:10px;">&raquo;</span></li>`
            );
        }

        if (pageData.length === 0) {
            list.html('<div class="text-center py-4 text-muted small font-italic">No sessions found.</div>');
            return;
        }

        pageData.forEach(s => {
            let statusVal = 'OPEN';
            let rawStatus = (s.Status || s.tms_status || 'OPEN').toString().trim().toUpperCase();

            if (rawStatus === 'IN_PROGRESS' || rawStatus === 'IN-PROGRESS') {
                statusVal = 'IN-PROGRESS';
            } else if (rawStatus === 'CLOSED' || rawStatus === 'CONCLUDED' || rawStatus === 'NO' || rawStatus === 'CLOSE') {
                statusVal = 'CLOSED';
            } else if (rawStatus === 'POSTPONED' || rawStatus === 'P') {
                statusVal = 'POSTPONED';
            } else if (rawStatus === 'CANCEL' || rawStatus === 'CANCELLED' || rawStatus === 'CANCELED' || rawStatus === 'X') {
                statusVal = 'CANCEL';
            } else {
                statusVal = 'OPEN';
            }

            const isActive = currentSessionTRS === s.TRS ? 'active' : '';

            const targetCount = parseInt(s.Target) || 0;
            const regCount = parseInt(s.Register) || 0;
            const isFull = (targetCount > 0 && regCount >= targetCount);

            let badgeHtml = '';
            if (statusVal === 'OPEN') {
                if (isFull) {
                    badgeHtml = '<span class="badge-vb6 badge-full">FULL</span>';
                } else {
                    badgeHtml = '<span class="badge-vb6 badge-open">OPEN</span>';
                }
            } else if (statusVal === 'IN-PROGRESS') {
                badgeHtml = '<span class="badge-vb6 badge-inprogress">IN-PROGRESS</span>';
            } else if (statusVal === 'CLOSED') {
                badgeHtml = '<span class="badge-vb6 badge-closed">CLOSED</span>';
            } else if (statusVal === 'POSTPONED') {
                badgeHtml = '<span class="badge-vb6 badge-postponed">POSTPONED</span>';
            } else if (statusVal === 'CANCEL' || statusVal === 'CANCELLED') {
                badgeHtml = '<span class="badge-vb6 badge-cancelled">CANCEL</span>';
            }

            const availSlots = targetCount > 0 ? Math.max(targetCount - regCount, 0) : '-';
            const availTxt = isFull ? '<strong class="text-danger">NO (FULL)</strong>' : (targetCount > 0 ? `<strong class="text-success">YES (${availSlots})</strong>` : `<strong class="text-success">OPEN</strong>`);

            const sd = s.formattedDate || (s.TSDate ? s.TSDate.substring(0, 10) : '-');
            const ed = s.formattedEndDate || (s.TEDate ? s.TEDate.substring(0, 10) : '-');
            const dt = (ed && ed !== '-' && ed !== sd) ? `${sd} - ${ed}` : sd;

            const rawOjt = (s.OJTNo || '').trim();
            const isPlaceholder = ['-', 'N/A', 'NA', 'NONE', 'NULL', 'NOT APPLICABLE', ''].includes(rawOjt.toUpperCase()) || /^TR\d+/i.test(rawOjt);
            const hasOjt = !isPlaceholder && rawOjt.toUpperCase().startsWith('OJT-');
            const isRealOjt = hasOjt && s.displayType === 'OJT';
            const isExt = (s.TrainerType === 'EX' || s.TrainerType === 'EXI' || s.TrainerType === 'EXTERNAL' || s.displayType === 'EXTERNAL');
            const typeLabel = s.displayType || (isRealOjt ? 'OJT' : (isExt ? 'EXTERNAL' : 'INTERNAL'));

            // Type Badge HTML
            let typeBadgeHtml = '';
            if (isRealOjt) {
                typeBadgeHtml = '<span class="badge badge-warning font-weight-bold" style="font-size: 8.5px; padding: 2px 6px; border-radius: 3px; background-color: #d97706; color: #ffffff;">OJT</span>';
            } else if (isExt) {
                typeBadgeHtml = '<span class="badge font-weight-bold" style="font-size: 8.5px; padding: 2px 6px; border-radius: 3px; background-color: #0284c7; color: #ffffff;">EXTERNAL</span>';
            } else {
                typeBadgeHtml = '<span class="badge font-weight-bold" style="font-size: 8.5px; padding: 2px 6px; border-radius: 3px; background-color: #004085; color: #ffffff;">INTERNAL</span>';
            }

            // Topic No badge from IN_0150 series tables (IN_0150H / IN_0150A) - HG05 standard
            const topicVal = (s.TopicNo || '').trim();
            const trTopicHtml = (topicVal && topicVal !== '-' && topicVal !== 'null') 
                ? `<span class="tr-topic-no">${topicVal}</span>` 
                : '';

            // OJT Number display for Row 3 if available from IN_0150H
            let ojtMetaHtml = '';
            if (hasOjt) {
                ojtMetaHtml = `<span class="ojt-label text-truncate mr-1" title="OJT No: ${rawOjt}"><i class="bi bi-gear-fill text-warning mr-0.5"></i>OJT: ${rawOjt}</span>`;
            }

            // Status border mapping (matching HG06 standard)
            let borderDataAttr = 'data-status="OPEN"';
            if (isFull && statusVal === 'OPEN') {
                borderDataAttr = 'data-full="1"';
            } else if (statusVal === 'IN-PROGRESS') {
                borderDataAttr = 'data-status="IN-PROGRESS"';
            } else if (statusVal === 'CLOSED' || statusVal === 'CANCEL' || statusVal === 'CANCELLED') {
                borderDataAttr = 'data-status="CLOSED"';
            } else if (statusVal === 'POSTPONED') {
                borderDataAttr = 'data-status="POSTPONED"';
            }

            const item = $(`
                <div class="list-group-item list-group-item-action p-2 session-list-item ${isActive}" style="cursor:pointer;" data-trs="${s.TRS}" ${borderDataAttr}>
                    <!-- Row 1: TRS, Topic No (IN_0150 series) & Status Badges -->
                    <div class="d-flex w-100 justify-content-between align-items-center mb-1">
                        <div class="d-flex align-items-center text-truncate mr-1" style="min-width: 0; gap: 6px;">
                            <strong class="text-primary font-monospace" style="font-size: 11.5px; letter-spacing: 0.2px;">${s.TRS}</strong>
                            ${trTopicHtml}
                        </div>
                        <div class="d-flex align-items-center flex-shrink-0" style="gap: 4px;">
                            ${typeBadgeHtml}
                            ${badgeHtml}
                        </div>
                    </div>
                    <!-- Row 2: Training Title (Full Row Width, 100% Black and Bold) -->
                    <div class="w-100 my-1" style="min-width: 0;">
                        <div class="training-title text-truncate" title="${s.TName || '-'}">${s.TName || '-'}</div>
                    </div>
                    <!-- Row 3: OJT No (if OJT), Dates & Pax Slots (No Trainer) -->
                    <div class="d-flex w-100 justify-content-between align-items-center text-muted mt-1" style="font-size: 9.5px; line-height: 1.2;">
                        <div class="d-flex align-items-center text-truncate mr-2" style="gap: 6px; min-width: 0;">
                            ${ojtMetaHtml}
                            <span class="text-nowrap"><i class="bi bi-calendar-event mr-0.5"></i>${dt}</span>
                        </div>
                        <div class="flex-shrink-0 text-nowrap">
                            <span>Pax: <strong class="text-primary font-weight-bold">${regCount}/${targetCount}</strong></span>
                        </div>
                    </div>
                </div>
            `);
            
            item.on('click', function() {
                if (isEditMode) {
                    if (!confirm('Discard unsaved changes?')) return;
                    disableEdit();
                }
                $('.session-list-item').removeClass('active');
                $(this).addClass('active');
                loadSessionDetails(s.TRS);
            });

            list.append(item);
        });

        if (currentSessionTRS) {
            const activeItem = $(`.session-list-item[data-trs="${currentSessionTRS}"]`);
            if (activeItem.length > 0) {
                activeItem.addClass('active');
            }
        }
    }

    window.prevPage = function() {
        if (currentPage > 1) {
            renderPage(currentPage - 1);
        }
    }

    window.nextPage = function() {
        const totalPages = Math.ceil(sessionsArray.length / itemsPerPage);
        if (currentPage < totalPages) {
            renderPage(currentPage + 1);
        }
    }


</script>
