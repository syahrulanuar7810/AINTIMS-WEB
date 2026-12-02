<script>
// Show QR Attendance Modal
function showQRModal() {
    const trs = String($('#display_trs').val() || '').trim();
    const title = $('#display_tname').val();
    if (!trs) {
        if (typeof showSystemAlert === 'function') {
            showSystemAlert('Please select a training session from the list on the left first.', 'SESSION REQUIRED', 'warning');
        } else {
            alert('Please select a training session first.');
        }
        return;
    }
    
    $('#qrModalTitle').text(title);
    $('#qrModalTrs').text('TRS CODE: ' + trs);

    $('#qrAttendancePortalLink').removeAttr('href').addClass('d-none');
    $('#qrModalImage').removeAttr('src');
    $('#qrModalImageFrame').removeClass('d-inline-block').addClass('d-none');
    $('#qrModalError').addClass('d-none');
    $('#btnPrintAttendanceQr').prop('disabled', true);

    try {
        const portalUrl = new URL(@js(config('services.ainedu.attendance_url')));
        portalUrl.searchParams.set('trs', trs);
        $('#qrAttendancePortalLink').attr('href', portalUrl.href).removeClass('d-none');

        const qr = qrcode(0, 'M');
        qr.addData(portalUrl.href);
        qr.make();
        $('#qrModalImage').attr('src', qr.createDataURL(8));
        $('#qrModalImageFrame').removeClass('d-none').addClass('d-inline-block');
        $('#btnPrintAttendanceQr').prop('disabled', false);
    } catch (error) {
        console.error('Attendance QR generation failed:', error);
        $('#qrModalError').removeClass('d-none');
    }

    $('#qrCodeModal').modal('show');
}

// Print QR Card layout
async function printQrCard() {
    if (!$('#qrModalImage').attr('src')) return;
    
    const printContent = document.getElementById('printableQrArea').innerHTML;
    
    const printWindow = window.open('', '', 'height=600,width=800');
    if (!printWindow) {
        alert('Allow pop-ups in your browser to print the attendance QR card.');
        return;
    }
    printWindow.document.write('<html><head><title>Print Attendance QR Card</title>');
    printWindow.document.write('<style>');
    printWindow.document.write('body { background: white !important; color: black !important; padding: 40px; font-family: sans-serif; text-align: center; }');
    printWindow.document.write('.qr-print-header { display: block !important; margin-bottom: 25px; }');
    printWindow.document.write('.qr-print-footer { display: block !important; }');
    printWindow.document.write('#qrModalError, #qrAttendancePortalLink { display: none; }');
    printWindow.document.write('#qrModalImage { width: 300px !important; height: 300px !important; }');
    printWindow.document.write('h4 { font-size: 20pt !important; font-weight: bold !important; margin-top: 20px; }');
    printWindow.document.write('p { font-size: 13pt !important; }');
    printWindow.document.write('</style></head><body>');
    printWindow.document.write(printContent);
    printWindow.document.write('</body></html>');
    printWindow.document.close();
    printWindow.document.title = $('#qrModalTrs').text().replace('TRS CODE: ', 'Print QR Card - ');
    try {
        await printWindow.document.getElementById('qrModalImage').decode();
        printWindow.focus();
        printWindow.print();
    } catch (error) {
        console.error('Attendance QR printing failed:', error);
        alert('The attendance QR image could not be loaded for printing.');
    } finally {
        printWindow.close();
    }
}

// Show Quiz QR Assessment Modal
function showQuizQRModal() {
    const trs = $('#display_trs').val();
    const title = $('#display_tname').val();
    if (!trs) {
        alert('Please select a training session first.');
        return;
    }
    
    $('#quizModalTitle').text(title);
    $('#quizModalTrs').text('TRS CODE: ' + trs);
    
    // Dedicated Quiz Portal URL (public, internet-reachable online portal).
    // Uses the server-resolved quiz base so QR codes point to the reachable portal
    // (e.g. https://ainedu.ainmedicare.com.my/quiz) rather than the LAN server IP.
    const quizBaseUrl = @js(\App\Support\PublicPortal::quizBaseUrl());
    const quizUrl = `${quizBaseUrl}?trs=${encodeURIComponent(trs)}`;
    $('#btnDirectQuizLink').attr('href', quizUrl);
    const qrImageSrc = 'https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=' + encodeURIComponent(quizUrl);
    
    $('#quizModalImage').attr('src', qrImageSrc);
    
    // Check if quiz exists
    $.get(`/api/quiz/${trs}`, function(res) {
        if (res.success && res.quiz) {
            if (res.quiz.title) {
                $('#quizModalTitle').text(res.quiz.title);
            }
            if (res.quiz_url) {
                $('#btnDirectQuizLink').attr('href', res.quiz_url);
                $('#quizModalImage').attr('src', 'https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=' + encodeURIComponent(res.quiz_url));
            }
            $('#quizStatusBadge').html(`<span class="badge badge-success font-weight-bold p-2"><i class="bi bi-check-circle-fill me-1"></i> Active Quiz (${res.quiz.questions ? res.quiz.questions.length : 0} Questions)</span>`);
        } else {
            $('#quizStatusBadge').html(`<span class="badge badge-warning text-dark font-weight-bold p-2"><i class="bi bi-exclamation-triangle-fill me-1"></i> No Questions Configured Yet (Click Edit to Setup)</span>`);
        }
    }).fail(function() {
        $('#quizStatusBadge').html(`<span class="badge badge-secondary font-weight-bold p-2">Quiz Not Configured</span>`);
    });

    $('#quizQrCodeModal').modal('show');
}

function printQuizQrCard() {
    const trs = $('#display_trs').val();
    if (!trs) return;
    const printContent = document.getElementById('printableQuizQrArea').innerHTML;
    const printWindow = window.open('', '', 'height=600,width=800');
    printWindow.document.write('<html><head><title>Print Quiz QR Card - ' + trs + '</title>');
    printWindow.document.write('<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">');
    printWindow.document.write('<style>');
    printWindow.document.write('body { background: white !important; color: black !important; padding: 40px; font-family: sans-serif; text-align: center; }');
    printWindow.document.write('.qr-print-header { display: block !important; margin-bottom: 25px; }');
    printWindow.document.write('.qr-print-footer { display: block !important; }');
    printWindow.document.write('#quizModalImage { width: 300px; height: 300px; }');
    printWindow.document.write('h4 { font-size: 20pt !important; font-weight: bold !important; margin-top: 20px; }');
    printWindow.document.write('p { font-size: 13pt !important; }');
    printWindow.document.write('</style></head><body>');
    printWindow.document.write(printContent);
    printWindow.document.write('</body></html>');
    printWindow.document.close();
    printWindow.focus();
    setTimeout(() => { printWindow.print(); printWindow.close(); }, 500);
}

let questionCounter = 0;
function openQuizBuilder() {
    const trs = $('#display_trs').val();
    const title = $('#display_tname').val();
    if (!trs) return;

    $('#quizQrCodeModal').modal('hide');
    $('#builder_title').val(`Quiz Assessment — ${title}`);
    $('#questionsList').empty();
    questionCounter = 0;

    $.get(`/api/quiz/${trs}`, function(res) {
        if (res.success && res.quiz) {
            $('#builder_title').val(res.quiz.title);
            $('#builder_passing_score').val(res.quiz.passing_score);
            $('#builder_time_limit').val(res.quiz.time_limit_minutes);
            
            if (res.quiz.questions && res.quiz.questions.length > 0) {
                res.quiz.questions.forEach(q => {
                    addQuestionRow(q);
                });
            } else {
                addQuestionRow();
            }
        } else {
            addQuestionRow();
        }
        $('#quizBuilderModal').modal('show');
    });
}

function addQuestionRow(qData = null) {
    questionCounter++;
    const qId = questionCounter;
    
    const qText = qData ? qData.question_text : '';
    const qCorrect = qData ? qData.correct_answer : '0';
    const qPoints = qData ? qData.points : 1;
    const options = (qData && qData.options) ? qData.options : ['Option A', 'Option B', 'Option C', 'Option D'];

    const html = `
        <div class="card bg-light text-dark border mb-3 question-row-card" id="q_row_${qId}">
            <div class="card-header d-flex justify-content-between align-items-center py-2 px-3 bg-white text-dark border-bottom">
                <span class="font-weight-bold small text-primary">QUESTION #${qId}</span>
                <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" onclick="$('#q_row_${qId}').remove()">&times; Remove</button>
            </div>
            <div class="card-body p-3 bg-white">
                <div class="form-group mb-2">
                    <label class="small text-muted font-weight-bold">Question Text</label>
                    <input type="text" class="form-control form-control-sm bg-white text-dark border q-text-input" value="${escapeAttr(qText)}" placeholder="Enter question..." required>
                </div>
                <div class="form-row mb-2">
                    <div class="col-8">
                        <label class="small text-muted font-weight-bold">Options (One per line)</label>
                        <textarea class="form-control form-control-sm bg-white text-dark border q-options-input" rows="3" placeholder="Option A\nOption B\nOption C\nOption D">${escapeAttr(options.join('\n'))}</textarea>
                    </div>
                    <div class="col-4">
                        <label class="small text-muted font-weight-bold">Correct Choice Index</label>
                        <select class="form-control form-control-sm bg-white text-dark border q-correct-input">
                            <option value="0" ${qCorrect == '0' ? 'selected' : ''}>Option 1 (First)</option>
                            <option value="1" ${qCorrect == '1' ? 'selected' : ''}>Option 2 (Second)</option>
                            <option value="2" ${qCorrect == '2' ? 'selected' : ''}>Option 3 (Third)</option>
                            <option value="3" ${qCorrect == '3' ? 'selected' : ''}>Option 4 (Fourth)</option>
                        </select>
                        <label class="small text-muted font-weight-bold mt-2">Points</label>
                        <input type="number" class="form-control form-control-sm bg-white text-dark border q-points-input" value="${qPoints}" min="1">
                    </div>
                </div>
            </div>
        </div>
    `;
    $('#questionsList').append(html);
}

function escapeAttr(str) {
    return String(str).replace(/"/g, '&quot;');
}

function saveQuizData() {
    const trs = $('#display_trs').val();
    if (!trs) return;

    const title = $('#builder_title').val();
    const passingScore = $('#builder_passing_score').val();
    const timeLimit = $('#builder_time_limit').val();

    const questions = [];
    $('.question-row-card').each(function() {
        const qText = $(this).find('.q-text-input').val();
        const optionsText = $(this).find('.q-options-input').val();
        const correct = $(this).find('.q-correct-input').val();
        const points = $(this).find('.q-points-input').val();

        if (qText.trim() !== '') {
            questions.push({
                question_text: qText,
                options_text: optionsText,
                correct_answer: correct,
                points: points
            });
        }
    });

    if (questions.length === 0) {
        alert('Please add at least one question.');
        return;
    }

    const quizEndpoint = (typeof appUrl === 'function') ? appUrl(`/api/quiz/${encodeURIComponent(trs)}`) : `/api/quiz/${encodeURIComponent(trs)}`;
    $.ajax({
        url: quizEndpoint,
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        data: {
            title: title,
            passing_score: passingScore,
            time_limit_minutes: timeLimit,
            questions: questions
        },
        success: function(res) {
            if (res.success) {
                alert('Quiz assessment successfully saved!');
                $('#quizBuilderModal').modal('hide');
                showQuizQRModal();
            } else {
                alert(res.message || 'Error saving quiz.');
            }
        },
        error: function(err) {
            alert('Failed to save quiz data.');
        }
    });
}


// Sync Attendance & Quiz Results from AINEdu
function syncAinEduForActiveSession() {
    const trs = $('#display_trs').val();
    if (!trs) {
        if (typeof showSystemAlert === 'function') {
            showSystemAlert('Please select an active training session from the list first.', 'SESSION REQUIRED', 'warning');
        } else {
            alert('Please select an active training session first.');
        }
        return;
    }

    const btn = $('#btnSyncAinEdu');
    const originalHtml = btn.html();
    btn.prop('disabled', true).html('<i class="bi bi-arrow-repeat spin mr-1"></i> Syncing...');

    const syncEndpoint = (typeof appUrl === 'function') ? appUrl(`/api/training/session/${encodeURIComponent(trs)}/sync-ainedu`) : `/api/training/session/${encodeURIComponent(trs)}/sync-ainedu`;
    $.ajax({
        url: syncEndpoint,
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        success: function(res) {
            btn.prop('disabled', false).html(originalHtml);
            if (res.success) {
                if (typeof showSystemAlert === 'function') {
                    showSystemAlert(res.message, 'AINEDU SYNC COMPLETED', 'success');
                } else {
                    alert(res.message);
                }
                // Reload session details and refreshed roster
                if (typeof selectTraining === 'function') {
                    selectTraining(trs);
                } else if (typeof loadSessionDetails === 'function') {
                    loadSessionDetails(trs);
                }
            } else {
                if (typeof showSystemAlert === 'function') {
                    showSystemAlert(res.message || 'Sync failed.', 'SYNC FAILED', 'danger');
                } else {
                    alert(res.message || 'Sync failed.');
                }
            }
        },
        error: function(xhr) {
            btn.prop('disabled', false).html(originalHtml);
            const msg = xhr.responseJSON ? xhr.responseJSON.message : 'Failed to communicate with AINEdu.';
            if (typeof showSystemAlert === 'function') {
                showSystemAlert(msg, 'SYNC ERROR', 'danger');
            } else {
                alert(msg);
            }
        }
    });
}

</script>
