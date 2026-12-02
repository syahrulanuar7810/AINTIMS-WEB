<script>
    function renderRoster() {
        renderRosterPage(rosterCurrentPage);
    }

    window.goToRosterPage = function(page) {
        rosterCurrentPage = page;
        renderRosterPage(page);
    };

    function renderRosterPage(page) {
        const body = $('#rosterBody');
        body.empty();

        const countTarget = parseInt($('#Target').val()) || 0;
        const countReg = sessionRoster.length;
        const countActual = sessionRoster.filter(p => p.status === 'YES' || p.status === 'Verified').length;

        $('#lblTarget').text(countTarget);
        $('#lblRegistered').text(countReg);
        $('#lblActual').text(countActual);
        $('#rosterCountBadge').text(`${countReg} Pax`);

        if (countReg === 0) {
            body.html('<tr><td colspan="4" class="text-center py-4 text-muted font-italic">No participants registered for this session.</td></tr>');
            $('#lblRosterPageSummary').text('No participants');
            $('#lblRosterPageBadge').text('Page 1 of 1');
            $('#rosterPaginationLinks').empty();
            return;
        }

        const totalPages = Math.max(1, Math.ceil(countReg / ROSTER_PER_PAGE));
        if (page < 1) page = 1;
        if (page > totalPages) page = totalPages;
        rosterCurrentPage = page;

        const startIndex = (page - 1) * ROSTER_PER_PAGE;
        const endIndex = Math.min(startIndex + ROSTER_PER_PAGE, countReg);
        const pagedItems = sessionRoster.slice(startIndex, endIndex);

        pagedItems.forEach((p, idx) => {
            let statusBadge = 'badge-open';
            if (p.status === 'NO' || p.status === 'Absent') statusBadge = 'badge-closed';
            else if (p.status === 'Verified') statusBadge = 'badge-other';

            const removeBtn = isEditMode
                ? `<button class="btn btn-danger btn-xs py-0 px-1.5" type="button" onclick="removePaxRoster('${p.empno}')" style="font-size: 10px; line-height:1;"><i class="bi bi-trash"></i></button>`
                : `<button class="btn btn-outline-danger btn-xs py-0 px-1.5" type="button" onclick="removePaxRoster('${p.empno}')" style="font-size: 10px; line-height:1;" disabled><i class="bi bi-trash"></i></button>`;

            const pName = p.name || p.empname || '-';

            body.append(`
                <tr>
                    <td class="text-monospace font-weight-bold" style="font-size: 11px; color:#0f172a;">${p.empno}</td>
                    <td class="text-truncate text-dark font-weight-bold" style="max-width: 170px;" title="${pName}">${pName}</td>
                    <td>
                        <span class="badge ${statusBadge} font-weight-bold" style="font-size: 9.5px !important; padding: 2px 6px;">${p.status}</span>
                        ${p.fee > 0 ? `<div style="font-size: 8.5px; color: #047857;" class="font-italic mt-0.5 font-weight-bold">Fee: RM ${parseFloat(p.fee).toFixed(2)}</div>` : ''}
                    </td>
                    <td class="text-center d-flex align-items-center justify-content-center">
                        ${removeBtn}
                    </td>
                </tr>
            `);
        });

        // Update pagination summary
        $('#lblRosterPageSummary').text(`Showing ${startIndex + 1} to ${endIndex} of ${countReg} participants`);
        $('#lblRosterPageBadge').text(`Page ${page} of ${totalPages}`);

        // Build pagination links
        const ul = $('#rosterPaginationLinks');
        ul.empty();

        if (totalPages > 1) {
            const prevDisabled = (page === 1) ? 'disabled' : '';
            const prevClick = (page > 1) ? `onclick="goToRosterPage(${page - 1})"` : '';
            ul.append(`<li class="page-item ${prevDisabled}"><a class="page-link py-0 px-2" href="javascript:void(0)" ${prevClick} style="font-size:10px;">&laquo;</a></li>`);

            let startP = Math.max(1, page - 2);
            let endP = Math.min(totalPages, startP + 4);
            if (endP - startP < 4) {
                startP = Math.max(1, endP - 4);
            }

            for (let pNum = startP; pNum <= endP; pNum++) {
                const isActive = (pNum === page);
                const activeStyle = isActive ? 'background-color:#004085;border-color:#004085;color:#fff;font-weight:bold;' : '';
                const clickAction = isActive ? '' : `onclick="goToRosterPage(${pNum})"`;
                ul.append(`<li class="page-item ${isActive ? 'active' : ''}"><a class="page-link py-0 px-2" href="javascript:void(0)" ${clickAction} style="font-size:10px; ${activeStyle}">${pNum}</a></li>`);
            }

            const nextDisabled = (page === totalPages) ? 'disabled' : '';
            const nextClick = (page < totalPages) ? `onclick="goToRosterPage(${page + 1})"` : '';
            ul.append(`<li class="page-item ${nextDisabled}"><a class="page-link py-0 px-2" href="javascript:void(0)" ${nextClick} style="font-size:10px;">&raquo;</a></li>`);
        }
    }


    function showAddPax() {
        $('#addParticipantSection').toggleClass('d-none');
        $('#paxEmpNo').val('').focus();
        $('#paxEmpName').val('');
        $('#paxFeedback').text('');
    }

    // Add Pax to roster
    function addPaxToRoster() {
        const targetVal = parseInt($('#Target').val()) || 0;
        if (sessionRoster.length >= targetVal) {
            showAlert('warning', 'Capacity Limit Reached', `The participant count has reached the target PAX limit (${targetVal}). Please increase target limit first.`);
            return;
        }

        const empNo = $('#paxEmpNo').val().trim();
        if (!empNo) return;

        fetch(`/employee/details/${empNo}`)
            .then(res => res.json())
            .then(data => {
                if (data.error) {
                    $('#paxFeedback').text('Employee not found.');
                    return;
                }

                // Check duplicate
                const exists = sessionRoster.some(p => p.empno === data.empno);
                if (exists) {
                    $('#paxFeedback').text('Trainee already registered.');
                    return;
                }

                sessionRoster.push({
                    empno: data.empno,
                    name: data.name,
                    empname: data.name,
                    deptcode: data.department || '-',
                    status: 'Registered',
                    budget_category: '',
                    fee: 0,
                    notes: '',
                    registered: 'YES'
                });

                // Clear
                $('#paxEmpNo').val('');
                $('#paxEmpName').val('');
                $('#paxFeedback').text('');

                rosterCurrentPage = Math.max(1, Math.ceil(sessionRoster.length / ROSTER_PER_PAGE));
                renderRoster();
            })
            .catch(() => $('#paxFeedback').text('Lookup error.'));
    }

    // Remove Pax from roster
    function removePaxRoster(empNo) {
        sessionRoster = sessionRoster.filter(p => p.empno !== empNo);
        const totalPages = Math.max(1, Math.ceil(sessionRoster.length / ROSTER_PER_PAGE));
        if (rosterCurrentPage > totalPages) {
            rosterCurrentPage = totalPages;
        }
        renderRoster();
    }

    // Pax Auto-Complete
    let activePaxSearch = null;
    function autocompletePax(triggerSource) {
        const inputEl = triggerSource === 'no' ? $('#paxEmpNo') : $('#paxEmpName');
        const term = inputEl.val().trim();
        
        if (term.includes(' - ')) {
            const parts = term.split(' - ');
            const empNo = parts[0].trim();
            const empName = parts[1].trim();
            
            $('#paxEmpNo').val(empNo);
            $('#paxEmpName').val(empName);
            $('#paxFeedback').text('');
            return;
        }
        
        if (term.length < 2) return;
        
        clearTimeout(activePaxSearch);
        activePaxSearch = setTimeout(() => {
            fetch(`/employee/search?term=${encodeURIComponent(term)}`)
                .then(res => res.json())
                .then(data => {
                    const listEl = $('#paxEmpList');
                    listEl.empty();
                    data.forEach(emp => {
                        const opt = $('<option>');
                        opt.val(`${emp.empno} - ${emp.empname}`);
                        listEl.append(opt);
                    });
                })
                .catch(err => console.error(err));
        }, 200);
    }




</script>
