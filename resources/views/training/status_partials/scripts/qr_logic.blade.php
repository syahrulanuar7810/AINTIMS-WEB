<script>
    function getPortalBaseUrl() {
        const configuredUrl = "{{ config('app.public_portal_url') }}";
        if (configuredUrl && configuredUrl.trim() !== '') {
            return configuredUrl.replace(/\/+$/, '');
        }
        return "{{ url('') }}";
    }

    // Show QR Attendance Modal
    function showQRModal() {
        const trs = $('#TRS').val();
        const title = $('#TName').val();
        if (!trs) {
            showAlert('warning', 'Session Required', 'Please select a training session first.');
            return;
        }
        
        $('#qrModalTitle').text(title);
        $('#qrModalTrs').text('TRS CODE: ' + trs);
        
        const portalUrl = `${getPortalBaseUrl()}/self-attendance?trs=${encodeURIComponent(trs)}`;
        const qrImageSrc = 'https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=' + encodeURIComponent(portalUrl);
        
        $('#qrModalImage').attr('src', qrImageSrc);
        $('#qrCodeModal').modal('show');
    }

    // Print QR Card layout
    function printQrCard() {
        const trs = $('#TRS').val();
        if (!trs) return;
        
        const printContent = document.getElementById('printableQrArea').innerHTML;
        
        const printWindow = window.open('', '', 'height=600,width=800');
        printWindow.document.write('<html><head><title>Print QR Card - ' + trs + '</title>');
        printWindow.document.write('<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">');
        printWindow.document.write('<style>');
        printWindow.document.write('body { background: white !important; color: black !important; padding: 40px; font-family: sans-serif; text-align: center; }');
        printWindow.document.write('.qr-print-header { display: block !important; margin-bottom: 25px; }');
        printWindow.document.write('.qr-print-footer { display: block !important; }');
        printWindow.document.write('#qrModalImage { width: 300px; height: 300px; }');
        printWindow.document.write('h4 { font-size: 20pt !important; font-weight: bold !important; margin-top: 20px; }');
        printWindow.document.write('p { font-size: 13pt !important; }');
        printWindow.document.write('</style></head><body>');
        printWindow.document.write(printContent);
        printWindow.document.write('</body></html>');
        printWindow.document.close();
        printWindow.focus();
        
        setTimeout(function() {
            printWindow.print();
            printWindow.close();
        }, 850);
    }

    // Show Quiz QR Assessment Modal
    function showQuizQRModal() {
        const trs = $('#TRS').val() || $('#display_trs').val();
        const title = $('#TName').val() || $('#display_tname').val();
        if (!trs) {
            showAlert('warning', 'Session Required', 'Please select a training session first.');
            return;
        }
        
        $('#quizModalTitle').text(title);
        $('#quizModalTrs').text('TRS CODE: ' + trs);
        
        // Quiz QR must point to the internet-reachable online portal (AINEdu /quiz),
        // not the LAN server IP. Resolved server-side via App\Support\PublicPortal.
        const quizBaseUrl = @js(\App\Support\PublicPortal::quizBaseUrl());
        const quizUrl = `${quizBaseUrl}?trs=${encodeURIComponent(trs)}`;
        const qrImageSrc = 'https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=' + encodeURIComponent(quizUrl);
        
        $('#quizModalImage').attr('src', qrImageSrc);
        
        // Check if quiz exists
        $.get(`/api/quiz/${trs}`, function(res) {
            if (res.success && res.quiz) {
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
        const trs = $('#TRS').val() || $('#display_trs').val();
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
        const trs = $('#TRS').val() || $('#display_trs').val();
        const title = $('#TName').val() || $('#display_tname').val();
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
        const trs = $('#TRS').val() || $('#display_trs').val();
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
            showAlert('warning', 'No Questions', 'Please add at least one question before saving.');
            return;
        }

        $.ajax({
            url: `/api/quiz/${trs}`,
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
                    showSuccessCard('Quiz Saved', 'Quiz assessment has been successfully saved!');
                    $('#quizBuilderModal').modal('hide');
                    showQuizQRModal();
                } else {
                    showAlert('danger', 'Save Failed', res.message || 'Error occurred while saving quiz.');
                }
            },
            error: function(err) {
                showAlert('danger', 'Save Error', 'Failed to save quiz data. Please check your network connection.');
            }
        });
    }

</script>
