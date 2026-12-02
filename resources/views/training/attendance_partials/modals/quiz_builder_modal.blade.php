<!-- Quiz Builder Modal -->
<div class="modal fade" id="quizBuilderModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content" style="background-color: #ffffff; color: #0f172a; border: 1px solid #cbd5e1; border-radius: 12px;">
            <div class="modal-header" style="border-bottom: 1px solid #e2e8f0; background: #f8fafc; border-top-left-radius: 12px; border-top-right-radius: 12px;">
                <h5 class="modal-title font-weight-bold" style="color: #c2410c; font-size: 14px;"><i class="bi bi-sliders mr-1"></i> Quiz Builder & Question Management</h5>
                <button type="button" class="close text-dark" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4 bg-white" style="max-height: 75vh; overflow-y: auto;">
                <form id="quizBuilderForm">
                    <div class="form-row">
                        <div class="form-group col-md-8">
                            <label class="small font-weight-bold text-muted">QUIZ TITLE</label>
                            <input type="text" id="builder_title" class="form-control form-control-sm bg-white text-dark border-secondary" required placeholder="e.g. Post-Training Assessment Quiz">
                        </div>
                        <div class="form-group col-md-4">
                            <div class="form-row">
                                <div class="col-6">
                                    <label class="small font-weight-bold text-muted">PASS SCORE (%)</label>
                                    <input type="number" id="builder_passing_score" class="form-control form-control-sm bg-white text-dark border-secondary" value="70" min="1" max="100">
                                </div>
                                <div class="col-6">
                                    <label class="small font-weight-bold text-muted">TIME (MIN)</label>
                                    <input type="number" id="builder_time_limit" class="form-control form-control-sm bg-white text-dark border-secondary" value="0" min="0" placeholder="0 = No limit">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-3 mt-3 pb-2" style="border-bottom: 1.5px solid #e2e8f0;">
                        <h6 class="font-weight-bold text-dark mb-0" style="font-size: 13px;"><i class="bi bi-list-task mr-1 text-warning"></i> Questions List</h6>
                        <button type="button" class="btn btn-outline-warning btn-sm font-weight-bold text-dark" onclick="addQuestionRow()"><i class="bi bi-plus-lg mr-1"></i> Add Question</button>
                    </div>

                    <div id="questionsList"></div>
                </form>
            </div>
            <div class="modal-footer" style="border-top: 1px solid #e2e8f0; background: #f8fafc; border-bottom-left-radius: 12px; border-bottom-right-radius: 12px;">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-warning btn-sm font-weight-bold text-white" onclick="saveQuizData()" style="background-color: #ff9f43; border-color: #ff9f43;"><i class="bi bi-check-lg mr-1"></i> Save Quiz & Questions</button>
            </div>
        </div>
    </div>
</div>
