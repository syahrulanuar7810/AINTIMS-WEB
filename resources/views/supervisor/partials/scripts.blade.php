<script>
    window.allTrainingAttendees = @json($allTrainingAttendees);
    window.latestTrainings = @json($latestTrainings);
    window.teeEvaluationsMap = @json($teeEvaluationsList->keyBy('teid'));
    window.currentSelectedTrs = null;

    window.filterSubordinates = function() {
        const query = $('#subordinateSearchBox').val().trim().toUpperCase();
        let visibleCount = 0;
        $('.subordinate-row').each(function() {
            const text = $(this).text().toUpperCase();
            const matches = text.indexOf(query) > -1;
            $(this).toggle(matches);
            if (matches) visibleCount++;
        });
        $('#lblSubordinatesFooterCount').text(visibleCount);
    };

    window.selectSubordinate = function(empNo, empName) {
        // Highlight active row in table
        $('.subordinate-row').removeClass('active-row');
        $(`#sub-row-${empNo}`).addClass('active-row');

        // Hide placeholder and show target records
        $('#selected-sub-placeholder').addClass('d-none');
        $('.staff-records-container').addClass('d-none').removeClass('d-flex');
        
        const container = $(`#records-${empNo}`);
        container.removeClass('d-none').addClass('d-flex');

        // Update header text
        $('#selected-sub-header').text(`TRAINING HISTORY: ${empName.toUpperCase()}`);

        // Update footer record count
        const count = container.attr('data-records-count') || 0;
        $('#lblStaffHistFooterCount').text(count);
    };

    $(function() {
        // Auto-select the first subordinate on load if exists
        const firstRow = $('.subordinate-row').first();
        if (firstRow.length) {
            firstRow.click();
        }
    });

    window.currentTrainingPage = 1;
    window.trainingPerPage = 7;

    window.renderTrainingPage = function() {
        const items = $('.training-session-item');
        const q = $('#trainingListSearchBox').val().toLowerCase().trim();
        
        let visibleItems = [];
        items.each(function() {
            const trs = ($(this).attr('data-trs') || '').toLowerCase();
            const topic = ($(this).attr('data-topic') || '').toLowerCase();
            const trainer = ($(this).attr('data-trainer') || '').toLowerCase();
            if (!q || trs.includes(q) || topic.includes(q) || trainer.includes(q)) {
                visibleItems.push(this);
            } else {
                $(this).addClass('d-none').css('display', 'none');
            }
        });

        const totalVisible = visibleItems.length;
        const totalPages = Math.ceil(totalVisible / window.trainingPerPage) || 1;

        if (window.currentTrainingPage > totalPages) window.currentTrainingPage = totalPages;
        if (window.currentTrainingPage < 1) window.currentTrainingPage = 1;

        const startIdx = (window.currentTrainingPage - 1) * window.trainingPerPage;
        const endIdx = startIdx + window.trainingPerPage;

        visibleItems.forEach((el, index) => {
            if (index >= startIdx && index < endIdx) {
                $(el).removeClass('d-none').css('display', 'flex');
            } else {
                $(el).addClass('d-none').css('display', 'none');
            }
        });

        $('#lblTrainingPageInfo').text(`Page ${window.currentTrainingPage} of ${totalPages} (${totalVisible} Sessions)`);
        $('#btnPrevTrainingPage').prop('disabled', window.currentTrainingPage <= 1);
        $('#btnNextTrainingPage').prop('disabled', window.currentTrainingPage >= totalPages);
    };

    window.prevTrainingPage = function() {
        if (window.currentTrainingPage > 1) {
            window.currentTrainingPage--;
            window.renderTrainingPage();
        }
    };

    window.nextTrainingPage = function() {
        window.currentTrainingPage++;
        window.renderTrainingPage();
    };

    window.filterTrainingList = function() {
        window.currentTrainingPage = 1;
        window.renderTrainingPage();
    };

    /* TEE Listings Free Scroll & Filtering Logic (No Pagination) */
    window.renderTeePage = function() {
        const searchInput = document.getElementById('teeListSearchBox');
        let q = (searchInput && searchInput.value) ? searchInput.value.trim().toLowerCase() : '';

        // AUTOFILTER PREVENTION: If browser auto-filled the user's Employee Number into search, ignore & clear it!
        const authUserEmp = '{{ trim(Auth::user()->EmpNo ?? "") }}'.toLowerCase();
        const profileEmp = '{{ trim($userProfile->emp_no ?? "") }}'.toLowerCase();
        if (q === 'c2535' || (authUserEmp && q === authUserEmp) || (profileEmp && q === profileEmp)) {
            q = '';
            if (searchInput) {
                searchInput.value = '';
            }
        }

        const items = $('#teeRosterList .tee-staff-card');
        let visibleCount = 0;
        items.each(function() {
            const name = ($(this).attr('data-name') || '').toLowerCase();
            const empno = ($(this).attr('data-empno') || '').toLowerCase();
            const topic = ($(this).attr('data-topic') || '').toLowerCase();
            const refnum = ($(this).attr('data-refnum') || '').toLowerCase();

            if (!q || name.includes(q) || empno.includes(q) || topic.includes(q) || refnum.includes(q)) {
                $(this).removeClass('d-none').css('display', 'flex');
                visibleCount++;
            } else {
                $(this).addClass('d-none').css('display', 'none');
            }
        });

        $('#lblTeeTotalBadge').text(`${visibleCount} RECORDS`);
    };

    window.prevTeePage = function() {};
    window.nextTeePage = function() {};

    window.filterTeeList = function() {
        window.renderTeePage();
    };

    $(function() {
        const initialTab = '{{ $initialTab ?? "tab-roster" }}';
        if (initialTab && initialTab !== 'tab-roster') {
            $(`#${initialTab}-link`).tab('show');
        }

        // Wipe any browser autofilled EmpNo / C2535 from TEE search box on initial page load
        const clearTeeSearchAutofill = function() {
            const teeSearch = document.getElementById('teeListSearchBox');
            if (teeSearch) {
                const val = (teeSearch.value || '').trim().toUpperCase();
                const authEmpUpper = '{{ trim(Auth::user()->EmpNo ?? "") }}'.toUpperCase();
                const profEmpUpper = '{{ trim($userProfile->emp_no ?? "") }}'.toUpperCase();
                if (val === 'C2535' || (authEmpUpper && val === authEmpUpper) || (profEmpUpper && val === profEmpUpper)) {
                    teeSearch.value = '';
                    window.renderTeePage();
                }
            }
        };

        clearTeeSearchAutofill();
        setTimeout(clearTeeSearchAutofill, 50);
        setTimeout(clearTeeSearchAutofill, 150);
        setTimeout(clearTeeSearchAutofill, 350);
        setTimeout(clearTeeSearchAutofill, 800);

        window.renderTeePage();
        window.renderTrainingPage();

        // Keep browser URL search param updated and sync form hidden inputs
        $('#masterDashboardTabs a[data-toggle="tab"]').on('shown.bs.tab', function(e) {
            const targetHref = $(e.target).attr('href');
            if (targetHref && targetHref.startsWith('#')) {
                const targetId = targetHref.substring(1);
                try {
                    const url = new URL(window.location.href);
                    url.searchParams.set('tab', targetId);
                    window.history.replaceState({}, '', url.toString());
                } catch (err) {}
                $('input[name="active_tab"]').val(targetId);
            }
        });

        $('#tab-tee-link').on('shown.bs.tab', function() {
            clearTeeSearchAutofill();
            window.renderTeePage();
        });
        $('#tab-quiz-link').on('shown.bs.tab', function() {
            window.renderTrainingPage();
        });
        $('#tab-personal-link').on('shown.bs.tab', function() {
            const searchInput = document.getElementById('historyFilterBox');
            if (searchInput && (searchInput.value.toUpperCase().trim() === '{{ trim(Auth::user()->EmpNo ?? "") }}'.toUpperCase() || searchInput.value.toUpperCase().trim() === '{{ trim($userProfile->emp_no ?? "") }}'.toUpperCase())) {
                searchInput.value = '';
            }
            if (typeof window.renderHistoryPage === 'function') {
                window.renderHistoryPage();
            }
        });
    });

    window.selectTrainingSession = function(trs, el) {
        window.currentSelectedTrs = trs;

        $('.training-session-item').removeClass('active-session');
        if (el) {
            $(el).addClass('active-session');
        } else {
            $(`.training-session-item[data-trs="${trs}"]`).addClass('active-session');
        }

        const session = (window.latestTrainings || []).find(t => t.refnum === trs);
        if (session) {
            $('#selectedTopicTitle').html(`<span class="text-primary font-monospace mr-1.5 font-weight-bold">[${session.refnum}]</span> ${session.topic}`);
            $('#selectedTopicMeta').html(`
                <div class="d-flex align-items-center mr-3">
                    <i class="bi bi-calendar-event text-primary mr-1.5" style="font-size: 13px;"></i>
                    <span class="text-muted mr-1 font-weight-bold" style="font-size: 11.5px;">Date:</span>
                    <strong class="text-slate-900 font-weight-extrabold" style="font-size: 11.5px;">${session.entryin || 'N/A'}</strong>
                </div>
                <div class="d-flex align-items-center mr-3">
                    <i class="bi bi-geo-alt text-danger mr-1.5" style="font-size: 13px;"></i>
                    <span class="text-muted mr-1 font-weight-bold" style="font-size: 11.5px;">Venue:</span>
                    <strong class="text-slate-900 font-weight-extrabold" style="font-size: 11.5px;">${session.Venue || 'Ain Training Room'}</strong>
                </div>
                <div class="d-flex align-items-center">
                    <i class="bi bi-person-badge text-success mr-1.5" style="font-size: 13px;"></i>
                    <span class="text-muted mr-1 font-weight-bold" style="font-size: 11.5px;">Trainer:</span>
                    <strong class="text-slate-900 font-weight-extrabold" style="font-size: 11.5px;">${session.Trainer || 'Internal'}</strong>
                </div>
            `);
        }

        const attendees = (window.allTrainingAttendees || {})[trs] || [];
        const tbody = $('#quizAttendeeTbody');
        tbody.empty();

        if (attendees.length === 0) {
            tbody.append(`
                <tr>
                    <td colspan="6" class="text-center py-4 text-muted font-weight-bold" style="font-size: 11.5px;">
                        <i class="bi bi-info-circle text-info mr-1"></i> No registered participants found for this training session.
                        <br><span class="xx-small text-secondary">Attendance registration is managed by TND / Coordinator in the registration tab.</span>
                    </td>
                </tr>
            `);
            return;
        }

        attendees.forEach((att, index) => {
            let scoreVal = '';
            if (att.quiz_score !== null && att.quiz_score !== undefined && att.quiz_score !== '') {
                if (typeof att.quiz_score === 'string' && att.quiz_score.includes('%')) {
                    const match = att.quiz_score.match(/^([\d.]+)/);
                    scoreVal = match ? parseFloat(match[1]) : '';
                } else {
                    scoreVal = parseFloat(att.quiz_score);
                    if (isNaN(scoreVal)) scoreVal = '';
                }
            }
            const remarksVal = att.quiz_remarks ? att.quiz_remarks : '';

            tbody.append(`
                <tr>
                    <td class="font-weight-bold text-muted">${index + 1}</td>
                    <td>
                        <div class="mb-0.5">
                            <span class="badge badge-primary font-monospace font-weight-extrabold" style="font-size: 11.5px !important; padding: 3px 8px !important; border-radius: 4px;">${att.emp_no}</span>
                        </div>
                        <div class="font-weight-extrabold text-slate-900 text-uppercase" style="font-size: 11.5px; line-height: 1.2;">${att.emp_name}</div>
                    </td>
                    <td>
                        <div class="mb-0.5">
                            <span class="badge font-weight-extrabold text-uppercase" style="background: #e0f2fe; color: #004085; border: 1px solid #7dd3fc; font-size: 9px; padding: 1.5px 5px; border-radius: 3px;">
                                ${att.department || 'PRODUCTION'}
                            </span>
                        </div>
                        <div class="font-weight-bold text-slate-700 text-uppercase" style="font-size: 10.5px; line-height: 1.2;">${att.position || 'STAFF'}</div>
                    </td>
                    <td class="text-center">
                        <input type="number" step="0.5" min="0" max="100" class="form-control form-control-sm text-center font-weight-extrabold text-primary"
                               id="qz_score_${att.emp_no}" value="${scoreVal}" placeholder="0-100" style="font-size: 11.5px; height: 28px; border-color: #94a3b8;">
                    </td>
                    <td>
                        <input type="text" class="form-control form-control-sm font-weight-bold"
                               id="qz_remarks_${att.emp_no}" value="${remarksVal}" placeholder="Enter remarks..." style="font-size: 11px; height: 28px; border-color: #cbd5e1;">
                    </td>
                    <td class="text-center">
                        <button type="button" class="btn btn-quiz-save" onclick="window.saveSingleQuizMark('${att.emp_no}', '${trs}')">
                            <i class="bi bi-check-lg"></i> Save
                        </button>
                    </td>
                </tr>
            `);
        });
    };

    function appAlert(msg, type = 'info', title = null) {
        if (typeof window.showSystemModal === 'function') {
            let t = title;
            if (!t) {
                if (type === 'success') t = 'SUCCESS';
                else if (type === 'danger' || type === 'error') t = 'ATTENTION REQUIRED';
                else if (type === 'warning') t = 'VALIDATION HINT';
                else t = 'SYSTEM INFORMATION';
            }
            window.showSystemModal({
                title: t,
                message: msg,
                type: (type === 'error' ? 'danger' : type),
                autoClose: (type === 'success')
            });
        } else {
            alert(msg);
        }
    }

    window.saveSingleQuizMark = function(empNo, trs) {
        const score = $(`#qz_score_${empNo}`).val();
        const remarks = $(`#qz_remarks_${empNo}`).val();

        if (score === '' || score === null) {
            appAlert('Please enter a quiz score (0-100).', 'warning', 'VALIDATION HINT');
            return;
        }

        if (parseFloat(score) < 0 || parseFloat(score) > 100) {
            appAlert('Quiz score must be between 0 and 100.', 'warning', 'VALIDATION HINT');
            return;
        }

        $.ajax({
            url: "{{ route('supervisor.update_quiz') }}",
            type: "POST",
            data: {
                _token: "{{ csrf_token() }}",
                emp_no: empNo,
                trs_code: trs,
                quiz_score: score,
                quiz_remarks: remarks
            },
            success: function(res) {
                if (res.success) {
                    appAlert(res.message || 'Quiz score saved successfully.', 'success');
                    const list = (window.allTrainingAttendees || {})[trs] || [];
                    const item = list.find(a => a.emp_no === empNo);
                    if (item) {
                        item.quiz_score = score;
                        item.quiz_remarks = remarks;
                    }
                } else {
                    appAlert(res.message || 'Error saving quiz marks.', 'danger');
                }
            },
            error: function() {
                appAlert('Server error saving quiz marks.', 'danger');
            }
        });
    };

    $(document).ready(function() {
        // Embedded Evaluation Form (TEE 6-Month Minimum) Slider Calculations
        function calculateRatings() {
            let sum = 0; let count = 0;
            $('.rating-range').each(function() {
                let v = parseInt($(this).val() || '1');
                sum += v; count++;
                $(`#${$(this).attr('id')}_val`).text(v);
            });
            let avg = (sum / count).toFixed(2);
            $('#totaleffective').text(avg);
            $('#totaleffective_input').val(avg);

            let alert = $('#ratingAlert');
            if (sum === 0) {
                alert.attr('class', 'text-slate-400 font-weight-bold').html('<i class="bi bi-info-circle mr-2"></i> Set ratings above.');
            } else if (avg >= 5) {
                alert.attr('class', 'text-success font-weight-bold').html('<i class="bi bi-patch-check-fill mr-2"></i> Highly Effective!! No Re-Training Required');
            } else {
                alert.attr('class', 'text-danger font-weight-bold').html('<i class="bi bi-exclamation-triangle-fill mr-2"></i> Not Effective!! Re-Training Required');
            }
        }

        // Initialize range inputs event listener
        $('.rating-range').on('input', function() {
            calculateRatings();
        });

        // Populate TEE Form from data object
        function populateTeeForm(data, id) {
            try {
                $('#evaluationEditForm').attr('action', `/evaluations/${id}`);
                
                $('#tee_refnum').text(data.refnum || '-');
                $('#tee_refnum_input').val(data.refnum || '');
                
                $('#tee_empno_val').text(data.empno || '-');
                $('#tee_empno_input').val(data.empno || '');
                
                $('#tee_fullname_val').text(data.fullname || '-');
                $('#tee_fullname_input').val(data.fullname || '');
                
                $('#tee_div_val').text(data.div || '-');
                $('#tee_div_input').val(data.div || '');
                
                $('#tee_dept_val').text(data.dept || '-');
                $('#tee_dept_input').val(data.dept || '');
                
                $('#tee_sec_val').text(data.sec || '-');
                $('#tee_sec_input').val(data.sec || '');
                
                $('#tee_topic_val').text(data.topic || '-');
                $('#tee_topic_input').val(data.topic || '');
                
                $('#tee_tcategory_val').text(data.tcategory || '-');
                $('#tee_tcategory_input').val(data.tcategory || '');
                
                $('#tee_trainer_val').text(data.trainer_name || 'N/A');
                $('#tee_trainer_name_input').val(data.trainer_name || '');
                $('#tee_trainer_type_input').val(data.trainer_type || '');
                $('#tee_trainer_id_input').val(data.trainer_id || '');
                
                $('#tee_radiocom_val').text(data.radiocom || '-');
                $('#tee_radiocom_input').val(data.radiocom || '');
                
                const formatDate = (dateStr) => {
                    if (!dateStr) return '-';
                    const d = new Date(dateStr);
                    if (isNaN(d.getTime())) return dateStr;
                    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                    const day = String(d.getDate()).padStart(2, '0');
                    return `${day}-${months[d.getMonth()]}-${d.getFullYear()}`;
                };
                
                $('#tee_entryin_val').text(formatDate(data.entryin));
                $('#tee_entryin_input').val(data.entryin || '');
                
                $('#tee_entryout_val').text(formatDate(data.entryout));
                $('#tee_entryout_input').val(data.entryout || '');
                
                $('#tee_tduration_val').text((data.tduration || '1') + ' Day(s)');
                $('#tee_tduration_input').val(data.tduration || '');
                
                $('#tee_tresult_val').text(data.tresult || '-');
                $('#tee_tresult_input').val(data.tresult || '');
                
                $('#tee_dtissued_input').val(data.dtissued || '');
                $('#tee_subsec_input').val(data.subsec || '');
                $('#tee_unit_input').val(data.unit || '');
                
                $('#tee_duedate').val(data.duedate ? data.duedate.substring(0, 10) : '');
                $('#tee_status_val').text(data.status ? data.status.toUpperCase() : '-');
                $('#tee_status_input').val(data.status || '');
                
                $('#tee_eemp').val(data.eemp || '');
                $('#tee_ename').val(data.ename || '');
                $('#tee_eemail').val(data.eemail || '');
                
                $('#range').val(data.range || 1);
                $('#range2').val(data.range2 || 1);
                $('#range3').val(data.range3 || 1);
                $('#range4').val(data.range4 || 1);
                $('#range5').val(data.range5 || 1);
                $('#range6').val(data.range6 || 1);
                
                $('#tee_evaluator').val(data.evaluator || '');
                $('#tee_remarkhr').val(data.remarkhr || '');
                
                calculateRatings();

                // Switch view side-by-side instantly (0ms)
                $('#teePlaceholderCard').hide();
                $('#teeFormContainer').show();

                // Scroll smoothly to evaluation rating inputs
                setTimeout(function() {
                    const $target = $('#teeFormContainer').find('.main-card, .section-header, #tee_evaluator').first();
                    if ($target.length) {
                        const container = $('#teeFormContainer')[0];
                        const targetPos = $target[0].offsetTop;
                        container.scrollTo({ top: Math.max(0, targetPos - 15), behavior: 'smooth' });
                    }
                }, 50);
            } catch (err) {
                console.error("TEE JS Error:", err);
                appAlert('Error rendering form details: ' + err.message, 'danger');
            }
        }

        // Open TEE Form: Instant from memory (0ms) or fallback AJAX
        $(document).on('click', '.btn-open-tee-form', function() {
            const id = $(this).data('id');
            const $card = $(this);
            
            // Add active class highlight
            $('.tee-staff-card').removeClass('active-card');
            $card.addClass('active-card');

            // 1. Check client memory for 0ms instantaneous load
            if (window.teeEvaluationsMap && window.teeEvaluationsMap[id]) {
                populateTeeForm(window.teeEvaluationsMap[id], id);
                return;
            }

            // 2. Fallback to API if not present in pre-loaded memory
            $.ajax({
                url: `/api/evaluations/${id}`,
                type: 'GET',
                success: function(data) {
                    populateTeeForm(data, id);
                },
                error: function(err) {
                    appAlert('Error retrieving TEE evaluation details.', 'danger');
                }
            });
        });

        // Close/Deselect TEE Form
        $(document).on('click', '.btn-close-tee-form', function() {
            $('.tee-staff-card').removeClass('active-card');
            $('#teeFormContainer').hide();
            $('#teePlaceholderCard').fadeIn(350);
        });

        // Submit form with status modification
        $('#evaluationEditForm').on('submit', function(e) {
            const $form = $(this);
            if ($form.data('signed')) return true;

            e.preventDefault();

            const statusInput = $form.find('input[name="status"]');
            if (statusInput.val() === 'To Evaluate' || statusInput.val() === 'Overdue') {
                statusInput.val('Evaluated');
            }

            const btn = $form.find('button[type="submit"]');
            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-2"></span> PROCESSING...');

            if (typeof window.startProcessing === 'function') {
                window.startProcessing('UPDATING EVALUATION...', 'Securing changes and synchronizing record status.');
            }

            $form.data('signed', true).submit();
        });

        // Initialize Training List Pagination
        window.renderTrainingPage();

        // Auto select 1st session when Quiz tab is shown
        if (window.latestTrainings && window.latestTrainings.length > 0) {
            const firstTrs = window.latestTrainings[0].refnum;
            window.selectTrainingSession(firstTrs, $('.training-session-item').first());
        }

        // Handle Add Attendee Form Submission via AJAX
        $('#frmAddAttendee').on('submit', function(e) {
            e.preventDefault();
            const trs = $('#add_att_trs_code').val();
            const empNo = $('#add_att_emp_no').val();
            const empText = $('#add_att_emp_no option:selected').text();

            if (!trs || !empNo) {
                appAlert('Please select a valid staff attendee.', 'warning');
                return;
            }

            $.ajax({
                url: "{{ route('supervisor.register_subordinate') }}",
                type: "POST",
                data: $(this).serialize(),
                success: function(res) {
                    if (res.success) {
                        appAlert(res.message || 'Attendee registered successfully.', 'success');
                        $('#addAttendeeModal').modal('hide');

                        if (!window.allTrainingAttendees[trs]) {
                            window.allTrainingAttendees[trs] = [];
                        }

                        const empName = empText.split(']')[1] ? empText.split(']')[1].split('—')[0].trim() : 'STAFF';
                        const pos = empText.split('—')[1] ? empText.split('—')[1].split('(')[0].trim() : 'STAFF';
                        const dept = empText.split('(')[1] ? empText.split('(')[1].replace(')', '').trim() : 'PRODUCTION';

                        window.allTrainingAttendees[trs].push({
                            refnum: trs,
                            emp_no: empNo,
                            emp_name: empName,
                            position: pos,
                            department: dept,
                            quiz_score: null,
                            quiz_remarks: null,
                            verification_status: 'REGISTERED'
                        });

                        window.selectTrainingSession(trs);
                    } else {
                        appAlert(res.message || 'Error registering attendee.', 'danger');
                    }
                },
                error: function() {
                    appAlert('Server error while registering attendee.', 'danger');
                }
            });
        });

        // Window helper: Open Register Subordinate Modal
        window.openRegisterSubordinateModal = function(empNo, empName) {
            $('#reg_emp_no').val(empNo);
            $('#reg_emp_name').val(empName + ' (' + empNo + ')');

            const testLevel = new URLSearchParams(window.location.search).get('test_level');
            let targetUrl = "{{ route('training.self_register') }}?emp_no=" + encodeURIComponent(empNo) + "&emp_name=" + encodeURIComponent(empName) + "&view=essential";
            if (testLevel) {
                targetUrl += "&test_level=" + encodeURIComponent(testLevel);
            }
            $('#lnk_open_hg06').attr('href', targetUrl);

            $('#registerSubordinateModal').modal('show');
        };

        // Window helper: Open Quiz Marking Modal
        window.openQuizMarkingModal = function(empNo, empName, trs, topic, score) {
            trs = (trs && String(trs).trim() !== '') ? trs : 'TRS2600037';
            topic = (topic && String(topic).trim() !== '') ? topic : 'Safety & Quality Training';

            $('#qz_emp_no').val(empNo);
            $('#qz_emp_name').val(empName + ' (' + empNo + ')');
            $('#qz_trs_code').val(trs);
            $('#qz_topic').val(topic + ' [' + trs + ']');
            $('#qz_score').val(score !== undefined && score !== null ? score : '');
            $('#quizMarkingModal').modal('show');
        };

        // Open HG06 Training Registration / Modal
        $(document).on('click', '.btn-register-sub', function(e) {
            e.stopPropagation();
            const empNo = $(this).data('empno');
            const empName = $(this).data('empname');
            window.openRegisterSubordinateModal(empNo, empName);
        });

        // Submit OJT Practical Assessment via AJAX
        $('#frmOjtAssessment').on('submit', function(e) {
            e.preventDefault();
            const btn = $(this).find('button[type="submit"]');
            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-2"></span> Saving...');

            $.ajax({
                url: "{{ route('supervisor.submit_ojt_eval') }}",
                type: "POST",
                data: $(this).serialize(),
                success: function(res) {
                    btn.prop('disabled', false).html('Submit OJT Evaluation');
                    if (res.success) {
                        $('#ojtAssessmentModal').modal('hide');
                        if (typeof appAlert === 'function') {
                            appAlert(res.message || 'OJT Evaluation saved successfully!', 'success');
                        } else {
                            alert(res.message || 'OJT Evaluation saved successfully!');
                        }
                        setTimeout(function() {
                            location.reload();
                        }, 600);
                    } else {
                        appAlert(res.message || 'Error saving evaluation.', 'danger');
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).html('Submit OJT Evaluation');
                    appAlert('Server error while saving evaluation.', 'danger');
                }
            });
        });

        // Submit Register Form via AJAX
        $('#frmRegisterSubordinate').on('submit', function(e) {
            e.preventDefault();
            $.ajax({
                url: "{{ route('supervisor.register_subordinate') }}",
                method: "POST",
                data: $(this).serialize(),
                success: function(resp) {
                    if (resp.success) {
                        appAlert(resp.message || 'Subordinate registered successfully.', 'success');
                        $('#registerSubordinateModal').modal('hide');
                        setTimeout(function() { location.reload(); }, 1200);
                    } else {
                        appAlert(resp.message || 'Error registering subordinate.', 'danger');
                    }
                },
                error: function() {
                    appAlert('Server error occurred during registration.', 'danger');
                }
            });
        });

        // Open Quiz Marking Modal
        $(document).on('click', '.btn-quiz-sub', function(e) {
            e.stopPropagation();
            const empNo = $(this).data('empno');
            const empName = $(this).data('empname');
            const trs = $(this).data('trs') || 'TRS2600037';
            const topic = $(this).data('topic') || 'Safety & Quality Training';
            const score = $(this).data('score');
            window.openQuizMarkingModal(empNo, empName, trs, topic, score);
        });

        // Submit Quiz Marking Form via AJAX
        $('#frmQuizMarking').on('submit', function(e) {
            e.preventDefault();
            $.ajax({
                url: "{{ route('supervisor.update_quiz') }}",
                method: "POST",
                data: $(this).serialize(),
                success: function(resp) {
                    if (resp.success) {
                        appAlert(resp.message || 'Quiz mark saved successfully.', 'success');
                        $('#quizMarkingModal').modal('hide');
                        setTimeout(function() { location.reload(); }, 1200);
                    } else {
                        appAlert(resp.message || 'Error updating quiz score.', 'danger');
                    }
                },
                error: function() {
                    appAlert('Server error occurred while saving quiz marks.', 'danger');
                }
            });
        });

        // Open OJT Assessment Modal
        $(document).on('click', '.btn-open-ojt-modal', function() {
            const empNo = $(this).data('empno');
            const empName = $(this).data('empname');
            const trs = $(this).data('trs');
            const topic = $(this).data('topic');
            const score = $(this).data('score');
            const supervisor = "{{ $userProfile->emp_no ?? '' }}";

            const obsPortalUrl = 'https://ainedu.ainmedicare.com.my/observation?trs=' + encodeURIComponent(trs) + '&supervisor=' + encodeURIComponent(supervisor) + '&trainee=' + encodeURIComponent(empNo);
            $('#btn_modal_open_obs_portal').attr('href', obsPortalUrl);

            $('#ojt_emp_no').val(empNo);
            $('#ojt_emp_name').val(empName + ' (' + empNo + ') — ' + topic);
            $('#ojt_trs_code').val(trs);
            $('#ojt_score').val(score !== undefined ? score : '');
            $('#ojtAssessmentModal').modal('show');
        });

        // Submit OJT Form via AJAX
        $('#frmOjtAssessment').on('submit', function(e) {
            e.preventDefault();
            const form = $(this);
            const empNo = $('#ojt_emp_no').val();
            const trs = $('#ojt_trs_code').val();
            const scoreVal = $('#ojt_score').val();
            const scoreNum = parseFloat(scoreVal);

            $.ajax({
                url: "{{ route('supervisor.submit_ojt') }}",
                method: "POST",
                data: form.serialize(),
                success: function(resp) {
                    if (resp.success) {
                        appAlert(resp.message || 'OJT evaluation submitted successfully.', 'success');
                        $('#ojtAssessmentModal').modal('hide');
                        
                        // Immediately update row in DOM for instant visual feedback
                        const row = $(`.ojt-row[data-trs="${trs}"][data-empno="${empNo}"]`);
                        if (row.length && !isNaN(scoreNum)) {
                            const isComp = scoreNum >= 60;
                            row.find('.cell-score').html(`<span class="badge font-weight-bold" style="background-color: #dcfce7 !important; color: #15803d !important; border: 1.5px solid #22c55e !important; font-size: 11px; padding: 4px 9px; border-radius: 4px; display: inline-flex; align-items: center; justify-content: center; gap: 4px;"><i class="bi bi-patch-check-fill text-success"></i> ${scoreNum.toFixed(2)}%</span>`);
                            row.find('.cell-status').html(isComp 
                                ? `<span class="badge font-weight-bold" style="background-color: #dcfce7 !important; color: #15803d !important; border: 1.5px solid #22c55e !important; font-size: 10px; padding: 4px 9px; border-radius: 4px; display: inline-flex; align-items: center; gap: 4px;"><i class="bi bi-shield-fill-check text-success"></i> COMPETENT</span>`
                                : `<span class="badge font-weight-bold" style="background-color: #fef2f2 !important; color: #dc2626 !important; border: 1.5px solid #fca5a5 !important; font-size: 10px; padding: 4px 9px; border-radius: 4px; display: inline-flex; align-items: center; gap: 4px;"><i class="bi bi-shield-fill-exclamation text-danger"></i> NOT YET COMPETENT</span>`
                            );
                            row.find('.ojt-action-state').html(`
                                    <span class="badge font-weight-bold" style="background-color: #f0fdf4 !important; color: #15803d !important; border: 1.5px solid #4ade80 !important; font-size: 10px; padding: 4px 8px; border-radius: 4px; display: inline-flex; align-items: center; gap: 4px;"><i class="bi bi-check-all text-success" style="font-size: 14px;"></i> EVALUATED</span>
                                    <button type="button" class="ojt-action ojt-action-glass btn-open-ojt-modal"
                                            data-empno="${empNo}"
                                            data-empname="${$('#ojt_emp_name').val()}"
                                            data-trs="${trs}"
                                            data-score="${scoreNum}"
                                            title="Edit Evaluation Score">
                                        <i class="bi bi-pencil" aria-hidden="true"></i> Edit
                                    </button>
                            `);
                        }

                        // Reload page with preserved tab=tab-ojt
                        setTimeout(function() {
                            let url = new URL(window.location.href);
                            url.searchParams.set('tab', 'tab-ojt');
                            window.location.href = url.toString();
                        }, 1000);
                    } else {
                        appAlert(resp.message || 'Error submitting OJT evaluation.', 'danger');
                    }
                },
                error: function() {
                    appAlert('Server error occurred during OJT submission.', 'danger');
                }
            });
        });

        // Open OJT QR Modal
        let activeOjtQr = null;
        $(document).on('click', '.btn-open-ojt-qr', function() {
            const trs = $(this).data('trs');
            const supervisor = $(this).data('supervisor');
            const trainee = $(this).data('trainee');
            const empName = $(this).data('empname');
            const topic = $(this).data('topic');

            // Point OJT Observation QR & Portal directly to AINEdu public portal
            const baseObservationUrl = 'https://ainedu.ainmedicare.com.my/observation';
            const url = baseObservationUrl + '?trs=' + encodeURIComponent(trs) + '&supervisor=' + encodeURIComponent(supervisor) + '&trainee=' + encodeURIComponent(trainee);

            $('#qr_trainee_badge').text('TRAINEE EMP NO: ' + trainee);
            $('#qr_trainee_name').text(empName);
            $('#qr_training_topic').text('Topic: ' + topic + ' (' + trs + ')');
            
            const qrImageSrc = 'https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=' + encodeURIComponent(url);
            $('#ojt_qr_img').attr('src', qrImageSrc);
            $('#qr_url_display').text(url).attr('href', url);
            $('#btn_open_obs_portal').attr('href', url);
            
            const printFormUrl = "{{ route('observation.print') }}" + '?mode=print&trs=' + encodeURIComponent(trs) + '&emp_no=' + encodeURIComponent(trainee);
            $('#btn_print_official_form').attr('href', printFormUrl);
            
            activeOjtQr = { trs: String(trs).trim(), empNo: String(trainee).trim() };
            $('#ojtQrModal').modal('show');
        });

        // Live polling for OJT On-Job Observe status updates
        let ojtPollInFlight = false;
        function pollOjtStatus() {
            if (document.hidden || ojtPollInFlight || !$('#tab-ojt').hasClass('active')) return;
            
            const queryParams = window.location.search || '';
            const targetUrl = "{{ route('supervisor.ojt_data') }}" + queryParams;

            ojtPollInFlight = true;
            $.ajax({
                url: targetUrl,
                method: "GET",
                cache: false,
                timeout: 10000,
                complete: function() { ojtPollInFlight = false; },
                success: function(resp) {
                    if (resp.success && Array.isArray(resp.data)) {
                        let pendingCount = 0;

                        resp.data.forEach(function(item) {
                            const trs = String(item.refnum).trim();
                            const empNo = String(item.emp_no).trim();
                            const row = $('.ojt-row').filter(function() {
                                return this.dataset.trs.trim() === trs && this.dataset.empno.trim() === empNo;
                            });
                            
                            const scoreNum = (item.ojt_score !== null && item.ojt_score !== '' && !isNaN(parseFloat(item.ojt_score)))
                                ? parseFloat(item.ojt_score)
                                : null;
                            const isEvaluated = scoreNum !== null;
                            const status = String(item.ojt_status || '').trim().toUpperCase();
                            const isCompetent = isEvaluated && (
                                ['COMPETENT', 'PASSED', 'C', '1', 'PASS', 'SATISFACTORY'].includes(status) ||
                                (status !== 'NOT_YET_COMPETENT' && scoreNum >= 60)
                            );

                            if (!isEvaluated) {
                                pendingCount++;
                            }

                            if (row.length) {
                                // 1. Update score cell
                                let scoreHtml = '';
                                if (isEvaluated) {
                                    scoreHtml = `<span class="badge font-weight-bold" style="background-color: #dcfce7 !important; color: #15803d !important; border: 1.5px solid #22c55e !important; font-size: 11px; padding: 4px 9px; border-radius: 4px; display: inline-flex; align-items: center; justify-content: center; gap: 4px;"><i class="bi bi-patch-check-fill text-success"></i> ${scoreNum.toFixed(2)}%</span>`;
                                } else if (item.verification_status === 'VERIFIED') {
                                    scoreHtml = `<span class="badge font-weight-bold pulse-warning" style="background-color: #fff7ed !important; color: #b45309 !important; border: 1.5px solid #f97316 !important; font-size: 10px; padding: 4px 9px; border-radius: 4px; display: inline-flex; align-items: center; justify-content: center; gap: 4px;" title="Awaiting Supervisor OJT Evaluation."><i class="bi bi-exclamation-triangle-fill text-warning"></i> PENDING ASSESSMENT</span>`;
                                } else {
                                    scoreHtml = `<span class="badge font-weight-bold" style="background-color: #f1f5f9 !important; color: #334155 !important; border: 1.5px solid #94a3b8 !important; font-size: 10px; padding: 4px 9px; border-radius: 4px; display: inline-flex; align-items: center; justify-content: center; gap: 4px;" title="Pending Assessment."><i class="bi bi-hourglass-split text-secondary"></i> PENDING ASSESSMENT</span>`;
                                }
                                row.find('.cell-score').html(scoreHtml);

                                // 2. Update status cell
                                let statusHtml = '';
                                if (isEvaluated) {
                                    if (isCompetent) {
                                        statusHtml = `<span class="badge font-weight-bold" style="background-color: #dcfce7 !important; color: #15803d !important; border: 1.5px solid #22c55e !important; font-size: 10px; padding: 4px 9px; border-radius: 4px; display: inline-flex; align-items: center; gap: 4px;"><i class="bi bi-shield-fill-check text-success"></i> COMPETENT</span>`;
                                    } else {
                                        statusHtml = `<span class="badge font-weight-bold" style="background-color: #fef2f2 !important; color: #dc2626 !important; border: 1.5px solid #fca5a5 !important; font-size: 10px; padding: 4px 9px; border-radius: 4px; display: inline-flex; align-items: center; gap: 4px;"><i class="bi bi-shield-fill-exclamation text-danger"></i> NOT YET COMPETENT</span>`;
                                    }
                                } else {
                                    statusHtml = `<span class="badge font-weight-bold" style="background-color: #f8fafc !important; color: #475569 !important; border: 1.5px solid #cbd5e1 !important; font-size: 10px; padding: 4px 9px; border-radius: 4px; display: inline-flex; align-items: center; gap: 4px;"><i class="bi bi-clock-history"></i> PENDING</span>`;
                                }
                                row.find('.cell-status').html(statusHtml);

                                // 3. Update action cell
                                if (isEvaluated) {
                                    row.find('.ojt-action-state').html(`
                                            <span class="badge font-weight-bold" style="background-color: #f0fdf4 !important; color: #15803d !important; border: 1.5px solid #4ade80 !important; font-size: 10px; padding: 4px 8px; border-radius: 4px; display: inline-flex; align-items: center; gap: 4px;"><i class="bi bi-check-all text-success" style="font-size: 14px;"></i> EVALUATED</span>
                                            <button type="button" class="ojt-action ojt-action-glass btn-open-ojt-modal"
                                                    data-empno="${escapeHtml(empNo)}"
                                                    data-empname="${escapeHtml(item.emp_name)}"
                                                    data-trs="${escapeHtml(trs)}"
                                                    data-topic="${escapeHtml(item.topic)}"
                                                    data-score="${scoreNum}"
                                                    title="Edit Evaluation Score">
                                                <i class="bi bi-pencil" aria-hidden="true"></i> Edit
                                            </button>
                                    `);
                                    
                                    // Auto-close QR modal if open for this specific trainee & session
                                    if ($('#ojtQrModal').hasClass('show') && activeOjtQr?.empNo === empNo && activeOjtQr.trs === trs) {
                                        activeOjtQr = null;
                                        $('#ojtQrModal').modal('hide');
                                        if (typeof appAlert === 'function') {
                                            appAlert(`OJT Evaluation completed for ${escapeHtml(item.emp_name)}!`, 'success');
                                        }
                                    }
                                }
                            }
                        });

                        // Update pending badge counter on tab & card header
                        $('#tab-ojt-badge').text(pendingCount);
                        $('#lblOjtPendingBadge').text(pendingCount + ' PENDING ASSESSMENTS');
                    }
                }
            });
        }

        setInterval(pollOjtStatus, 2500);
        $('#tab-ojt-link').on('shown.bs.tab', pollOjtStatus);
        document.addEventListener('visibilitychange', function() {
            if (!document.hidden) {
                pollOjtStatus();
            }
        });
        window.addEventListener('focus', pollOjtStatus);
        pollOjtStatus();
    });

    // Store all personal training records safely in global window array
    const rawTrainingsData = @json($personalTrainings);
    window.myPersonalTrainings = Array.isArray(rawTrainingsData) ? rawTrainingsData : Object.values(rawTrainingsData || {});
    const myEmpNo = '{{ trim($userProfile->emp_no ?? "") }}'.toUpperCase();
    const authEmpNo = '{{ trim(Auth::user()->EmpNo ?? "") }}'.toUpperCase();

    let currentHistoryPage = 1;
    let historyItemsPerPage = 10; // Standard 10 Rows Per Page

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatDateDisplay(dateStr) {
        if (!dateStr || dateStr === 'N/A') return 'N/A';
        try {
            const d = new Date(dateStr);
            if (isNaN(d.getTime())) return dateStr;
            const months = ["JAN", "FEB", "MAR", "APR", "MAY", "JUN", "JUL", "AUG", "SEP", "OCT", "NOV", "DEC"];
            const day = String(d.getDate()).padStart(2, '0');
            const month = months[d.getMonth()];
            const year = d.getFullYear();
            return `${day} ${month} ${year}`;
        } catch(e) {
            return dateStr;
        }
    }

    window.renderHistoryPage = function() {
        const searchInput = document.getElementById('historyFilterBox');
        let filter = (searchInput && searchInput.value) ? searchInput.value.trim().toUpperCase() : '';

        // AUTOFILTER PREVENTION: If browser auto-filled the user's Employee Number into search, ignore & clear it!
        if (filter === myEmpNo || filter === authEmpNo) {
            filter = '';
            if (searchInput) searchInput.value = '';
        }

        // Filter data from memory array
        const filtered = window.myPersonalTrainings.filter(item => {
            if (!filter) return true;
            const ref = String(item.refnum || '').toUpperCase();
            const top = String(item.topic || '').toUpperCase();
            const trn = String(item.Trainer || '').toUpperCase();
            return ref.includes(filter) || top.includes(filter) || trn.includes(filter);
        });

        const totalPages = Math.max(1, Math.ceil(filtered.length / historyItemsPerPage));
        
        currentHistoryPage = parseInt(currentHistoryPage, 10);
        if (isNaN(currentHistoryPage) || currentHistoryPage < 1) currentHistoryPage = 1;
        if (currentHistoryPage > totalPages) currentHistoryPage = totalPages;

        const startIndex = (currentHistoryPage - 1) * historyItemsPerPage;
        const endIndex = startIndex + historyItemsPerPage;
        const pageItems = filtered.slice(startIndex, endIndex);

        let html = '';
        if (pageItems.length === 0) {
            html = `
            <tr>
                <td colspan="8" class="text-center py-3 text-slate-700 font-weight-bold" style="font-size: 13px;">
                    <i class="bi bi-inbox text-secondary d-block mb-1" style="font-size: 1.8rem;"></i>
                    No matching personal training records found.
                </td>
            </tr>`;
        } else {
            pageItems.forEach((item, idx) => {
                const globalIndex = startIndex + idx;
                const isVerified = (item.is_verified || (item.verification_status && String(item.verification_status).toUpperCase() === 'VERIFIED'));
                const verBadge = isVerified ? 
                    `<span class="badge-verified"><i class="bi bi-check-circle-fill mr-1"></i> VERIFIED</span>` : 
                    `<span class="badge-pending"><i class="bi bi-hourglass-split mr-1"></i> PENDING</span>`;

                let evalBadge = `<span class="text-slate-600 font-weight-bold">—</span>`;
                const evStatus = String(item.eval_status || '').toUpperCase();
                if (['EVALUATED', 'VERIFIED BY TND', 'COMPLETED'].includes(evStatus)) {
                    evalBadge = `<span class="badge badge-success font-weight-bold px-2 py-0.5" style="font-size: 10.5px;"><i class="bi bi-check-all"></i> ${escapeHtml(evStatus)}</span>`;
                } else if (evStatus === 'TO EVALUATE') {
                    evalBadge = `<span class="badge badge-danger font-weight-bold px-2 py-0.5" style="font-size: 10.5px; background-color: #991b1b; color: #ffffff;">IN OBSERVATION</span>`;
                }

                const quizBadge = (item.quiz_score && Number(item.quiz_score) > 0) ? 
                    `<span class="badge-score">${item.quiz_score}%</span>` : 
                    `<span class="text-slate-500 font-italic font-weight-bold" style="font-size: 11px; color: #64748b;">N/A</span>`;

                // Map Category abbreviation to full name
                const isAinedu = (String(item.refnum || '').toUpperCase() === 'AINEDU');
                const typeRaw = String(item.TrainerType || 'INTERNAL').toUpperCase();
                let typeFull = 'INTERNAL';
                if (typeRaw === 'EX' || typeRaw === 'EXTERNAL') {
                    typeFull = 'EXTERNAL';
                } else if (typeRaw.includes('ONLINE') || typeRaw.includes('E-LEARNING') || isAinedu) {
                    typeFull = 'ONLINE (AINEDU)';
                }

                const isLegacyNoTrs = (String(item.refnum || '').toUpperCase() === 'HR-RECORD');

                const refBadge = isAinedu ?
                    `<span class="badge" style="background-color: #0284c7; color: #ffffff; font-weight: 800; font-family: monospace; font-size: 11px; padding: 2.5px 7px; border-radius: 4px; letter-spacing: 0.5px;"><i class="bi bi-laptop mr-1"></i>AINEDU</span>` :
                    (isLegacyNoTrs ?
                        `<span class="badge" style="background-color: #fef3c7; color: #92400e; border: 1px solid #f59e0b; font-weight: 800; font-family: monospace; font-size: 11px; padding: 2.5px 7px; border-radius: 4px; letter-spacing: 0.5px;" title="Legacy record without a TRS code"><i class="bi bi-exclamation-triangle-fill mr-1"></i>NO TRS</span>` :
                        `<span class="font-weight-bold text-primary font-monospace" style="font-size: 12.5px;">${escapeHtml(item.refnum || 'N/A')}</span>`);

                // Format date nicely (e.g. 30 JUL 2026)
                const formattedDate = formatDateDisplay(item.entryin);

                html += `
                <tr class="history-row">
                    <td>${refBadge}</td>
                    <td>
                        <div class="font-weight-bold text-slate-900 mb-0.5" style="font-size: 13.5px; font-weight: 800; color: #0f172a; line-height: 1.3;">${escapeHtml(item.topic || '')}</div>
                        <div style="font-size: 11px; font-weight: 600; color: #1e40af;">
                            <span style="color: #64748b; font-weight: 700;">Trainer:</span> ${escapeHtml(item.Trainer || 'Internal Staff Trainer')}
                        </div>
                    </td>
                    <td>
                        <div style="font-size: 13px; font-weight: 800; color: #0f172a; line-height: 1.3;"><i class="bi bi-calendar-event text-primary mr-1"></i> ${escapeHtml(formattedDate)}</div>
                        <div style="font-size: 11px; font-weight: 600; color: #1e40af;"><i class="bi bi-geo-alt mr-1" style="color: #64748b;"></i> ${escapeHtml(item.Venue || 'Ain Medicare Training Room')}</div>
                    </td>
                    <td><span class="badge-category">${escapeHtml(typeFull)}</span></td>
                    <td class="text-center">${quizBadge}</td>
                    <td class="text-center">${verBadge}</td>
                    <td class="text-center">${evalBadge}</td>
                    <td class="text-center">
                        ${isLegacyNoTrs && myEmpNo
                            ? `<button type="button" class="btn btn-sm btn-warning font-weight-bold btn-assign-legacy-trs" data-empno="${escapeHtml(myEmpNo)}" style="font-size: 10.5px; padding: 2px 8px; border-radius: 4px;" title="Assign a TRS to this legacy training record so it can be evaluated in the OJT / TEE flow"><i class="bi bi-magic"></i> Assign TRS</button>`
                            : `<button type="button" class="btn btn-detail btn-view-personal-details" data-index="${globalIndex}">
                            <i class="bi bi-eye"></i> Details
                        </button>`}
                    </td>
                </tr>`;
            });
        }

        const tableBody = document.getElementById('historyTableBody');
        if (tableBody) {
            tableBody.innerHTML = html;
        }

        const pageIndicator = document.getElementById('pageIndicator');
        if (pageIndicator) {
            pageIndicator.innerText = `Page ${currentHistoryPage} of ${totalPages}`;
        }

        const recordCountInfo = document.getElementById('recordCountInfo');
        if (recordCountInfo) {
            const currentShowing = pageItems.length;
            recordCountInfo.innerText = `Showing ${currentShowing > 0 ? (startIndex + 1) : 0}-${startIndex + currentShowing} of ${filtered.length} records`;
        }

        const btnPrev = document.getElementById('btnPrevPage');
        const btnNext = document.getElementById('btnNextPage');
        if (btnPrev) btnPrev.disabled = (currentHistoryPage <= 1);
        if (btnNext) btnNext.disabled = (currentHistoryPage >= totalPages);
    };

    window.changeHistoryPage = function(delta) {
        currentHistoryPage = parseInt(currentHistoryPage, 10) + parseInt(delta, 10);
        if (isNaN(currentHistoryPage) || currentHistoryPage < 1) {
            currentHistoryPage = 1;
        }
        window.renderHistoryPage();
    };

    window.filterTrainingHistory = function() {
        currentHistoryPage = 1;
        window.renderHistoryPage();
    };

    // View personal details action
    $(document).on('click', '.btn-view-personal-details', function(e) {
        e.preventDefault();
        try {
            const globalIdx = $(this).attr('data-index');
            const data = window.myPersonalTrainings[globalIdx];
            if (!data) return;

            $('#mdl_topic').text(data.topic || 'N/A');
            const isMdlAinedu = (String(data.refnum || '').toUpperCase() === 'AINEDU');
            if (isMdlAinedu) {
                $('#mdl_trs').html('<span class="badge" style="background-color: #0284c7; color: #ffffff; font-weight: 800; font-size: 13px; padding: 3px 8px; border-radius: 4px;"><i class="bi bi-laptop mr-1"></i>AINEDU ONLINE PORTAL</span>');
            } else {
                $('#mdl_trs').text(data.refnum || 'N/A');
            }
            
            const typeRaw = String(data.TrainerType || 'INTERNAL').toUpperCase();
            let typeFull = 'INTERNAL';
            if (typeRaw === 'EX' || typeRaw === 'EXTERNAL') {
                typeFull = 'EXTERNAL';
            } else if (typeRaw.includes('ONLINE') || typeRaw.includes('E-LEARNING') || isMdlAinedu) {
                typeFull = 'ONLINE (AINEDU)';
            }
            $('#mdl_category').text(typeFull);

            $('#mdl_date').text((data.entryin || 'N/A') + ' (' + (data.TSTime || '09:00 AM') + ')');
            $('#mdl_venue').text(data.Venue || 'Ain Medicare Training Room');
            $('#mdl_trainer').text(data.Trainer || 'Internal Staff Trainer');
            
            $('#mdl_quiz').html((data.quiz_score && data.quiz_score > 0) ? 
                '<span style="color: #15803d; font-weight: 800;">' + data.quiz_score + '%</span>' : 
                '<span style="color: #64748b; font-weight: 800;">N/A</span>');

            const isVer = (data.is_verified || (data.verification_status && String(data.verification_status).toUpperCase() === 'VERIFIED'));
            $('#mdl_verification').html(isVer ? 
                '<span class="badge px-3 py-1.5" style="background-color: #15803d; color: #ffffff; font-weight: 800; font-size: 12px;">VERIFIED</span>' : 
                '<span class="badge px-3 py-1.5" style="background-color: #d97706; color: #ffffff; font-weight: 800; font-size: 12px;">PENDING</span>');

            const evStatus = String(data.eval_status || '').toUpperCase();
            let evalHtml = '<span class="text-slate-600 font-weight-bold" style="font-size: 14px;">—</span>';
            if (['EVALUATED', 'VERIFIED BY TND', 'COMPLETED'].includes(evStatus)) {
                evalHtml = `<span class="badge px-3 py-1.5" style="background-color: #004085; color: #ffffff; font-weight: 800; font-size: 12px;"><i class="bi bi-check-all"></i> ${escapeHtml(evStatus)}</span>`;
            } else if (evStatus === 'TO EVALUATE') {
                evalHtml = `<span class="badge px-3 py-1.5" style="background-color: #b91c1c; color: #ffffff; font-weight: 800; font-size: 12px;">IN OBSERVATION</span>`;
            }
            $('#mdl_eval').html(evalHtml);

            $('#mdl_remarks').text(data.verification_remarks || 'No special remarks logged for this session.');

            $('#personalTrainingDetailModal').modal('show');
        } catch(err) {
            console.error('Error opening details modal:', err);
        }
    });

    // HG15: Assign TRS to legacy records (on-demand)
    $(document).on('click', '.btn-assign-legacy-trs', function(e) {
        e.preventDefault();
        const $btn = $(this);
        const empNo = $btn.attr('data-empno') || myEmpNo;

        if (!empNo) {
            appAlert('Unable to determine employee number.', 'danger');
            return;
        }

        if ($btn.data('busy')) return;
        $btn.data('busy', true).prop('disabled', true)
            .html('<span class="spinner-border spinner-border-sm mr-1" style="width: 11px; height: 11px;"></span> Assigning...');

        $.ajax({
            url: "{{ route('supervisor.assign_legacy_trs') }}",
            type: "POST",
            data: { _token: "{{ csrf_token() }}", emp_no: empNo },
            success: function(res) {
                if (res && res.success) {
                    const n = parseInt(res.assigned || 0, 10);
                    appAlert(res.message || (n + ' record(s) assigned.'), n > 0 ? 'success' : 'info');
                    if (n > 0) {
                        setTimeout(function() {
                            let url = new URL(window.location.href);
                            url.searchParams.set('tab', 'tab-personal');
                            window.location.href = url.toString();
                        }, 900);
                    } else {
                        $btn.data('busy', false).prop('disabled', false).html('<i class="bi bi-magic"></i> Assign TRS');
                    }
                } else {
                    appAlert((res && res.message) || 'Failed to assign legacy TRS.', 'danger');
                    $btn.data('busy', false).prop('disabled', false).html('<i class="bi bi-magic"></i> Assign TRS');
                }
            },
            error: function() {
                appAlert('Server error while assigning legacy TRS.', 'danger');
                $btn.data('busy', false).prop('disabled', false).html('<i class="bi bi-magic"></i> Assign TRS');
            }
        });
    });

    // Initialize personal history rendering
    $(document).ready(function() {
        const searchBox = document.getElementById('historyFilterBox');
        if (searchBox) {
            searchBox.value = '';
        }
        currentHistoryPage = 1;
        window.renderHistoryPage();
    });

    window.toggleDashboardLayout = function() {
        const card = document.getElementById('dashboardHubCard');
        const lbl = document.getElementById('lblToggleDashboardLayout');
        const btn = document.getElementById('btnToggleDashboardLayout');
        
        if (card.classList.contains('layout-vertical')) {
            card.classList.remove('layout-vertical');
            card.classList.add('layout-horizontal');
            lbl.innerText = 'Switch to Left Tabs';
            btn.querySelector('i').className = 'bi bi-layout-sidebar mr-1';
            localStorage.setItem('dashboard_layout', 'horizontal');
        } else {
            card.classList.remove('layout-horizontal');
            card.classList.add('layout-vertical');
            lbl.innerText = 'Switch to Top Tabs';
            btn.querySelector('i').className = 'bi bi-layout-three-columns mr-1';
            localStorage.setItem('dashboard_layout', 'vertical');
        }
    };

    // Load saved layout choice on page load
    document.addEventListener('DOMContentLoaded', function() {
        const savedLayout = localStorage.getItem('dashboard_layout') || 'vertical';
        const card = document.getElementById('dashboardHubCard');
        const lbl = document.getElementById('lblToggleDashboardLayout');
        const btn = document.getElementById('btnToggleDashboardLayout');
        
        if (savedLayout === 'horizontal') {
            if (card) {
                card.classList.remove('layout-vertical');
                card.classList.add('layout-horizontal');
            }
            if (lbl) lbl.innerText = 'Switch to Left Tabs';
            if (btn && btn.querySelector('i')) btn.querySelector('i').className = 'bi bi-layout-sidebar mr-1';
        } else {
            if (card) {
                card.classList.remove('layout-horizontal');
                card.classList.add('layout-vertical');
            }
            if (lbl) lbl.innerText = 'Switch to Top Tabs';
            if (btn && btn.querySelector('i')) btn.querySelector('i').className = 'bi bi-layout-three-columns mr-1';
        }
    });
</script>
<script>
window.supervisorMap = {
    @if(isset($supervisorList))
        @foreach($supervisorList as $sup)
            "{{ trim($sup->emp_no) }}": "{!! addslashes(trim($sup->name)) !!}",
        @endforeach
    @endif
};

window.supervisorNameMap = {
    @if(isset($supervisorList))
        @foreach($supervisorList as $sup)
            "{!! addslashes(trim(strtolower($sup->name))) !!}": "{{ trim($sup->emp_no) }}",
        @endforeach
    @endif
};

window.onSupervisorEmpNoType = function(val) {
    const cleanVal = (val || '').trim().toUpperCase();
    if (window.supervisorMap[cleanVal]) {
        $('#admin_sup_name').val(window.supervisorMap[cleanVal]);
    }
};

window.onSupervisorSelected = function(val) {
    const cleanVal = (val || '').trim().toUpperCase();
    if (cleanVal) {
        let url = new URL(window.location.href);
        url.searchParams.set('supervisor_empno', cleanVal);
        if (!url.searchParams.has('test_level')) {
            url.searchParams.set('test_level', '03');
        }
        window.location.href = url.toString();
    }
};

window.onSupervisorNameType = function(val) {
    const cleanVal = (val || '').trim().toLowerCase();
    if (window.supervisorNameMap[cleanVal]) {
        const empNo = window.supervisorNameMap[cleanVal];
        $('#admin_sup_empno').val(empNo);
    }
};

window.onSupervisorNameSelected = function(val) {
    const cleanVal = (val || '').trim().toLowerCase();
    if (window.supervisorNameMap[cleanVal]) {
        const empNo = window.supervisorNameMap[cleanVal];
        $('#admin_sup_empno').val(empNo);
        window.onSupervisorSelected(empNo);
    }
};
</script>
