<div class="sap-card w-100" id="cardTrainingOnSession">
    <div class="sap-card-header py-1.5 px-3 d-flex justify-content-between align-items-center w-100 flex-shrink-0" style="background-color: #004085 !important; color: #ffffff !important; border-bottom: none !important;">
        <h5 class="sap-card-title mb-0" style="font-size: 12px; color: #ffffff;">
            <i class="bi bi-broadcast text-warning mr-1"></i> TRAINING ON SESSION
        </h5>
        <label class="d-flex align-items-center mb-0" style="font-size: 10px; cursor: pointer; font-weight: normal; text-transform: none !important; color: #ffffff;">
            <input type="checkbox" id="chkShowAgainTips" class="mr-1" style="transform: scale(0.95);">
            Help Tips
        </label>
    </div>
    <div class="card-body p-2 flex-grow-1 d-flex flex-column" style="background: #ffffff !important; border-top: none !important; overflow: visible;">
        @php $canAttendance = auth()->user()->hasPermission('attendance_entry'); @endphp
        <div class="d-flex flex-grow-1 h-100 {{ !$canAttendance ? 'disabled-action' : '' }}" style="gap: 6px; min-height: 0;">

            <!-- LEFT SUB-COLUMN: Session Code, Type, Target, Reg Status, Held, & QR Buttons (~26% width) -->
            <div style="flex: 0 0 26%; min-width: 0; align-self: stretch;" class="d-flex flex-column">
                <!-- Row 1: Session code, Type, Target -->
                <div class="row row-tight mb-1 flex-shrink-0">
                    <div class="col-5">
                        <label class="sap-label mb-0" style="font-size: 9.5px; font-weight: 700; color: #0f172a;">Session (TRS)</label>
                        <input type="text" id="display_trs" class="form-control sap-input sap-input-readonly font-weight-bold text-primary" readonly value="{{ $training ? $training->TRS : '' }}" style="font-size: 11px; height: 26px; padding: 2px 6px;">
                    </div>
                    <div class="col-4">
                        <label class="sap-label mb-0" style="font-size: 9.5px; font-weight: 700; color: #0f172a;">Type</label>
                        <input type="text" id="display_training_type" class="form-control sap-input sap-input-readonly font-weight-bold" readonly value="{{ $training ? ($training->training_type ? (['OJT'=>'OJT','GENERAL_F2F'=>'GENERAL (F2F)','GENERAL_AINEDU'=>'GENERAL (AINEDU)','BRIEFING'=>'BRIEFING','INHOUSE_EXT'=>'IN-HOUSE (EXT)','PUBLIC'=>'PUBLIC (EXT)','WEBINAR'=>'WEBINAR'][$training->training_type] ?? $training->training_type) : ($training->OJTNo ? 'OJT' : ($training->TrainerType === 'EXI' ? 'IN-HOUSE (EXT)' : ($training->TrainerType === 'IN' || $training->TrainerType === 'INTERNAL' ? 'INTERNAL' : 'EXTERNAL')))) : '' }}" style="font-size: 11px; height: 26px; padding: 2px 6px;">
                    </div>
                    <div class="col-3">
                        <label class="sap-label mb-0" style="font-size: 9.5px; font-weight: 700; color: #0f172a;">Target</label>
                        <input type="number" id="display_target" class="form-control sap-input sap-input-readonly font-weight-bold" readonly required min="1" value="{{ $training ? $training->Target : '' }}" style="font-size: 11px; height: 26px; padding: 2px 6px;">
                    </div>
                </div>

                <!-- Row 2: Reg Status & Training Held? -->
                <div class="row row-tight mb-1 flex-shrink-0">
                    <div class="col-6">
                        <label class="sap-label font-weight-bold mb-0" style="font-size: 9.5px; color: #004085 !important;">Reg. Status</label>
                        <select id="display_status" name="display_status" class="form-control sap-input sap-input-readonly font-weight-bold" disabled style="border-color: #004085 !important; font-size: 10.5px; height: 26px; padding: 1px 6px;">
                            <option value="OPEN">OPEN</option>
                            <option value="CLOSED">CLOSED</option>
                            <option value="CANCEL">CANCEL</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label id="lbl_display_held" class="sap-label font-weight-bold mb-0" style="font-size: 9.5px; color: #14532d !important;"><i class="bi bi-check-circle-fill"></i> Held?</label>
                        <select id="display_held" name="display_held" class="form-control sap-input font-weight-bold" style="border-color: #15803d !important; color: #14532d !important; background-color: #f0fdf4 !important; font-size: 10.5px; height: 26px; padding: 1px 6px;" onchange="updateHeldStatusUI(this.value)">
                            <option value="YES">YES - HELD</option>
                            <option value="NO">NO - CANCEL</option>
                        </select>
                    </div>
                </div>

                <!-- Lower Focus Area: Full-Height Prominent QR Buttons as Primary Action Items -->
                <div class="d-flex align-items-stretch justify-content-center flex-grow-1 w-100 pt-2 pb-0.5" style="min-height: 65px;">
                    <div class="row row-tight w-100 h-100 align-items-stretch">
                        <div class="col-6 pr-1 h-100 d-flex flex-column">
                            <button type="button" id="btnQR" class="btn btn-primary w-100 h-100 font-weight-bold d-flex flex-column align-items-center justify-content-center shadow-sm" onclick="showQRModal()" {{ $training ? '' : 'disabled' }} style="height: 100% !important; min-height: 65px; margin: 0; padding: 6px 4px; border-radius: 5px; box-shadow: 0 3px 8px rgba(0, 64, 133, 0.25);" title="Attendance QR Registration">
                                <i class="bi bi-qr-code mb-1" style="font-size: 24px; line-height: 1;"></i>
                                <span style="font-size: 11px; font-weight: 800; letter-spacing: 0.3px; text-transform: uppercase; line-height: 1.1;">Attendance QR</span>
                            </button>
                        </div>
                        <div class="col-6 pl-1 h-100 d-flex flex-column">
                            <button type="button" id="btnQuizQR" class="btn btn-primary w-100 h-100 font-weight-bold d-flex flex-column align-items-center justify-content-center shadow-sm" onclick="showQuizQRModal()" {{ $training ? '' : 'disabled' }} style="height: 100% !important; min-height: 65px; margin: 0; padding: 6px 4px; border-radius: 5px; box-shadow: 0 3px 8px rgba(0, 64, 133, 0.25);" title="Online Quiz Assessment QR">
                                <i class="bi bi-patch-question-fill text-warning mb-1" style="font-size: 24px; line-height: 1;"></i>
                                <span style="font-size: 11px; font-weight: 800; letter-spacing: 0.3px; text-transform: uppercase; line-height: 1.1;">Quiz QR</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RIGHT SUB-COLUMN: Structured in 4 aligned rows matching HG05 standard (~74% width) -->
            <div style="flex: 1 1 0; min-width: 0; border-left: 1px solid #cbd5e1 !important; padding-left: 12px;" class="d-flex flex-column justify-content-between">
                
                <!-- ROW 1: Training Title (50%), OJT CODE NO. (28%), Topic Number (22%) inline -->
                <div class="row row-tight mb-1">
                    <div class="col-6">
                        <label class="sap-label mb-0" style="font-size: 9.5px; font-weight: 700; color: #0f172a;">Training Title</label>
                        <input type="text" id="display_tname" class="form-control sap-input sap-input-readonly font-weight-bold" readonly required value="{{ $training ? $training->TName : '' }}" style="font-size: 11px; height: 26px; padding: 2px 6px;" title="{{ $training ? $training->TName : '' }}">
                    </div>
                    <div class="col-3" style="flex: 0 0 28%; max-width: 28%;">
                        <label class="sap-label mb-0" style="font-size: 9.5px; font-weight: 700; color: #0f172a;">OJT CODE NO.</label>
                        <input type="text" id="display_ojt_no" class="form-control sap-input sap-input-readonly font-weight-bold" readonly value="{{ $training ? $training->OJTNo : '' }}" style="font-size: 11px; height: 26px; padding: 2px 6px;" title="{{ $training ? $training->OJTNo : '' }}">
                    </div>
                    <div class="col-3" style="flex: 0 0 22%; max-width: 22%;">
                        <label class="sap-label mb-0" style="font-size: 9.5px; font-weight: 700; color: #0f172a;">Topic Number</label>
                        <input type="text" id="display_topic_no" class="form-control sap-input sap-input-readonly font-weight-bold" readonly value="{{ $training && isset($training->TopicNo) ? $training->TopicNo : '' }}" style="font-size: 11px; height: 26px; padding: 2px 6px;">
                    </div>
                </div>

                <!-- ROW 2: Trainer Type (18%), Trainer Emp No (17%), Trainer Employee Name (40%), Venue (25%) inline -->
                <div class="row row-tight mb-1">
                    <div class="col-2" style="flex: 0 0 18%; max-width: 18%;">
                        <label class="sap-label mb-0" style="font-size: 9.5px; font-weight: 700; color: #0f172a;">Trainer Type</label>
                        @php
                            $rawTrType = strtoupper(trim($training->TrainerType ?? ''));
                            $normTrType = 'INTERNAL';
                            if (in_array($rawTrType, ['EX', 'EXTERNAL', 'EXT'])) {
                                $normTrType = 'EXTERNAL';
                            } elseif (in_array($rawTrType, ['EXI']) || str_contains($rawTrType, 'INHOUSE') || str_contains($rawTrType, 'EXT')) {
                                $normTrType = 'INHOUSE WITH EXT';
                            }
                        @endphp
                        <select id="display_trainer_type" class="form-control sap-input sap-input-readonly font-weight-bold" disabled style="font-size: 10px; height: 26px; padding: 1px 4px;">
                            <option value="INTERNAL" {{ $normTrType === 'INTERNAL' ? 'selected' : '' }}>INTERNAL</option>
                            <option value="EXTERNAL" {{ $normTrType === 'EXTERNAL' ? 'selected' : '' }}>EXTERNAL</option>
                            <option value="INHOUSE WITH EXT" {{ $normTrType === 'INHOUSE WITH EXT' ? 'selected' : '' }}>INHOUSE WITH EXT</option>
                        </select>
                    </div>
                    <div class="col-2" style="flex: 0 0 17%; max-width: 17%;">
                        <label class="sap-label mb-0" style="font-size: 9.5px; font-weight: 700; color: #004085;">Trainer Emp No</label>
                        <input type="text" id="display_trainer_emp_no" class="form-control sap-input sap-input-readonly font-weight-bold" readonly placeholder="Emp No..." value="{{ $training ? ($training->TrainerCode ?? $training->TrainerEmpNo ?? '') : '' }}" style="font-size: 11px; height: 26px; padding: 2px 6px; font-family: monospace;">
                    </div>
                    <div class="col-5" style="flex: 0 0 40%; max-width: 40%;">
                        <label class="sap-label mb-0" style="font-size: 9.5px; font-weight: 700; color: #0f172a;">Trainer Employee Name</label>
                        <input type="text" id="display_trainer" class="form-control sap-input sap-input-readonly font-weight-bold" readonly value="{{ $training ? ($training->Trainer ?? $training->TrainerName ?? '') : '' }}" style="font-size: 11px; height: 26px; padding: 2px 6px;" title="{{ $training ? ($training->Trainer ?? $training->TrainerName ?? '') : '' }}">
                    </div>
                    <div class="col-3" style="flex: 0 0 25%; max-width: 25%;">
                        <label class="sap-label mb-0" style="font-size: 9.5px; font-weight: 700; color: #0f172a;">Venue</label>
                        <input type="text" id="display_tvenue" class="form-control sap-input sap-input-readonly font-weight-bold" readonly value="{{ $training ? $training->Venue : '' }}" style="font-size: 11px; height: 26px; padding: 2px 6px;" title="{{ $training ? $training->Venue : '' }}">
                    </div>
                </div>

                <!-- ROW 3: Start Date (16%), End Date (16%), Start Time (15%), End Time (15%), Budget Category (23%), Fee (RM) (15%) inline -->
                <div class="row row-tight mb-1">
                    <div class="col-2" style="flex: 0 0 16%; max-width: 16%;">
                        <label class="sap-label mb-0" style="font-size: 9.5px; font-weight: 700; color: #0f172a;">Start Date</label>
                        <input type="date" id="display_tstart" class="form-control sap-input sap-input-readonly font-weight-bold" readonly required value="{{ $training ? $training->TSDate : '' }}" style="font-size: 10.5px; height: 26px; padding: 2px 3px;">
                    </div>
                    <div class="col-2" style="flex: 0 0 16%; max-width: 16%;">
                        <label class="sap-label mb-0" style="font-size: 9.5px; font-weight: 700; color: #0f172a;">End Date</label>
                        <input type="date" id="display_tend" class="form-control sap-input sap-input-readonly font-weight-bold" readonly required value="{{ $training ? $training->TEDate : '' }}" style="font-size: 10.5px; height: 26px; padding: 2px 3px;">
                    </div>
                    <div class="col-2" style="flex: 0 0 15%; max-width: 15%;">
                        <label class="sap-label mb-0" style="font-size: 9.5px; font-weight: 700; color: #0f172a;">Start Time</label>
                        <input type="time" id="display_tstarttime" class="form-control sap-input sap-input-readonly font-weight-bold" readonly value="{{ $training ? $training->TSTime : '' }}" style="font-size: 10.5px; height: 26px; padding: 2px 3px;">
                    </div>
                    <div class="col-2" style="flex: 0 0 15%; max-width: 15%;">
                        <label class="sap-label mb-0" style="font-size: 9.5px; font-weight: 700; color: #0f172a;">End Time</label>
                        <input type="time" id="display_tendtime" class="form-control sap-input sap-input-readonly font-weight-bold" readonly value="{{ $training ? $training->TETime : '' }}" style="font-size: 10.5px; height: 26px; padding: 2px 3px;">
                    </div>
                    <div class="col-2" style="flex: 0 0 23%; max-width: 23%;">
                        <label class="sap-label mb-0" style="font-size: 9.5px; font-weight: 700; color: #0f172a;">Budget Category</label>
                        <select id="display_budget_category" class="form-control sap-input sap-input-readonly font-weight-bold" disabled style="font-size: 10px; height: 26px; padding: 1px 4px;">
                            <option value="">- SELECT -</option>
                            <option value="MAN, QMC, ENG, MATW">MAN, QMC, ENG, MATW</option>
                            <option value="BSS">BSS</option>
                            <option value="ADP, FIN, IFT">ADP, FIN, IFT</option>
                            <option value="HRD_CLAIMABLE">HRD Claimable</option>
                            <option value="NON_CLAIMABLE">Non-Claimable</option>
                            <option value="OJT_SUBSIDIZED">OJT Subsidized</option>
                        </select>
                    </div>
                    <div class="col-2" style="flex: 0 0 15%; max-width: 15%;">
                        <label class="sap-label mb-0" style="font-size: 9.5px; font-weight: 700; color: #0f172a;">Fee (RM)</label>
                        <input type="number" id="display_trainer_fee" class="form-control sap-input sap-input-readonly font-weight-bold" readonly placeholder="0.00" step="0.01" min="0" value="{{ $training ? $training->TrainerFee : '' }}" style="font-size: 10.5px; height: 26px; padding: 2px 4px;">
                    </div>
                </div>

                <!-- ROW 4: TEE Required (18%) and HG05-Style Evaluation Type (Assessment) (82%) inline -->
                <div class="row row-tight align-items-stretch">
                    <div class="col-2 mb-0 d-flex flex-column" style="flex: 0 0 18%; max-width: 18%;">
                        <label class="sap-label mb-0" style="font-size: 9.5px; font-weight: 700; color: #0f172a;">TEE Required?</label>
                        <select id="display_tee_status" class="form-control sap-input sap-input-readonly font-weight-bold mt-auto" disabled style="font-size: 10.5px; height: 42px; padding: 1px 6px;">
                            <option value="Yes" {{ ($training && strtoupper($training->TEE_Status ?? '') === 'YES') ? 'selected' : '' }}>YES</option>
                            <option value="No" {{ (!$training || strtoupper($training->TEE_Status ?? '') !== 'YES') ? 'selected' : '' }}>NO</option>
                        </select>
                    </div>
                    <div class="col-10 mb-0 d-flex flex-column" style="flex: 0 0 82%; max-width: 82%;">
                        @php
                            $initMethStr = strtoupper(trim(($training->methodology ?? '') . ' ' . ($training->EvaluationType ?? '')));
                            $initHasNr = ($training && (!empty($training->Eva_NR) || str_contains($initMethStr, 'NOT REQUIRED') || $initMethStr === 'NR'));
                            $initHasPrac = ($training && (!empty($training->Eva_Practical) || str_contains($initMethStr, 'PRACTICAL') || str_contains($initMethStr, 'PRAC')));
                            $initHasPaper = ($training && (!empty($training->Eva_Paper) || !empty($training->has_quiz) || str_contains($initMethStr, 'PAPER')));
                            $initHasOjt = ($training && (!empty($training->Eva_OJob) || str_contains($initMethStr, 'OJOB') || str_contains($initMethStr, 'ON JOB') || str_contains($initMethStr, 'OBSERVATION')));
                            $initHasTee = ($training && (!empty($training->Eva_TEE) || str_contains($initMethStr, 'TEE') || str_contains($initMethStr, '6M') || strtoupper($training->TEE_Status ?? '') === 'YES'));

                            if ($training && !empty($training->evaluations) && is_array($training->evaluations)) {
                                foreach ($training->evaluations as $evItem) {
                                    $evUpper = strtoupper(trim($evItem));
                                    if (str_contains($evUpper, 'PAPER') || str_contains($evUpper, 'QUIZ') || str_contains($evUpper, 'TEST')) $initHasPaper = true;
                                    if (str_contains($evUpper, 'PRACTICAL')) $initHasPrac = true;
                                    if (str_contains($evUpper, 'JOB') || str_contains($evUpper, 'OBSERV') || str_contains($evUpper, 'OJT')) $initHasOjt = true;
                                    if (str_contains($evUpper, 'TEE') || str_contains($evUpper, '6M')) $initHasTee = true;
                                }
                            }

                            if ($initHasTee || $initHasOjt || $initHasPaper || $initHasPrac) {
                                $initHasNr = false;
                            } elseif ($training && !$initHasNr) {
                                $initHasOjt = true;
                            }

                            $initBadgeArr = [];
                            if ($initHasOjt) $initBadgeArr[] = 'On Job Observ.';
                            if ($initHasPaper) $initBadgeArr[] = 'Paper Test';
                            if ($initHasPrac) $initBadgeArr[] = 'Practical Test';
                            if ($initHasTee) $initBadgeArr[] = '6M TEE';
                            if ($initHasNr && empty($initBadgeArr)) $initBadgeArr[] = 'Not Required';

                            $initBadgeText = '- SELECT SESSION -';
                            $initBadgeClass = 'badge-info';
                            if ($training) {
                                $initTargetPax = (int)($training->Target ?? 0);
                                $initTType = $training->training_type ?? '';
                                $formLabel = ($initTargetPax === 1 && ($initTType === 'OJT' || $initTType === 'BRIEFING')) ? ' [F-Y-016 Ind.]' : ' [F-Y-002 Group]';
                                if ($initHasNr && empty($initBadgeArr)) {
                                    $initBadgeText = 'NOT REQUIRED' . $formLabel;
                                    $initBadgeClass = 'badge-danger';
                                } elseif (!empty($initBadgeArr)) {
                                    $initBadgeText = implode(' + ', $initBadgeArr) . $formLabel;
                                    $initBadgeClass = 'badge-success';
                                } else {
                                    $initBadgeText = 'ATTENDANCE ONLY' . $formLabel;
                                    $initBadgeClass = 'badge-secondary';
                                }
                            }
                        @endphp
                        <!-- Evaluation Type (Assessment) Exact HG05 Look & Feel -->
                        <div class="bg-light border rounded h-100 d-flex flex-column justify-content-center" id="assessment_method_box" style="border-color: #cbd5e1 !important; padding: 4px 10px !important; min-height: 42px;">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="sap-label mb-0" style="font-size: 9px; color: #004085; font-weight: 700; display: block; line-height: 1;">Evaluation Type (Assessment)</label>
                                <span id="display_assessment_summary" class="badge {{ $initBadgeClass }}" style="font-size: 8.5px; font-weight: 700; padding: 1px 5px;">{{ $initBadgeText }}</span>
                            </div>
                            <div class="d-flex align-items-center flex-wrap" style="gap: 3px 12px; font-size: 9.5px; font-weight: 700;">
                                <div class="custom-control custom-checkbox custom-control-inline m-0">
                                    <input type="checkbox" class="custom-control-input" id="chk_method_nr" {{ $initHasNr ? 'checked' : '' }} disabled onclick="return false;">
                                    <label class="custom-control-label" for="chk_method_nr" id="lbl_method_nr" style="color: {{ $initHasNr ? '#dc2626' : '#94a3b8' }} !important; cursor: default; font-weight: 700;">Not Required</label>
                                </div>
                                <div class="custom-control custom-checkbox custom-control-inline m-0">
                                    <input type="checkbox" class="custom-control-input" id="chk_method_prac" {{ $initHasPrac ? 'checked' : '' }} disabled onclick="return false;">
                                    <label class="custom-control-label" for="chk_method_prac" id="lbl_method_prac" style="color: {{ $initHasPrac ? '#0369a1' : '#94a3b8' }} !important; cursor: default; font-weight: 700;">Practical Test</label>
                                </div>
                                <div class="custom-control custom-checkbox custom-control-inline m-0">
                                    <input type="checkbox" class="custom-control-input" id="chk_method_paper" {{ $initHasPaper ? 'checked' : '' }} disabled onclick="return false;">
                                    <label class="custom-control-label" for="chk_method_paper" id="lbl_method_paper" style="color: {{ $initHasPaper ? '#004085' : '#94a3b8' }} !important; cursor: default; font-weight: 700;">Paper Test</label>
                                </div>
                                <div class="custom-control custom-checkbox custom-control-inline m-0">
                                    <input type="checkbox" class="custom-control-input" id="chk_method_tee" {{ $initHasTee ? 'checked' : '' }} disabled onclick="return false;">
                                    <label class="custom-control-label" for="chk_method_tee" id="lbl_method_tee" style="color: {{ $initHasTee ? '#0284c7' : '#94a3b8' }} !important; cursor: default; font-weight: 700;" title="6 Month Training Effectiveness Evaluation (F-Y-020)">6M TEE</label>
                                </div>
                                <div class="custom-control custom-checkbox custom-control-inline m-0">
                                    <input type="checkbox" class="custom-control-input" id="chk_method_ojt" {{ $initHasOjt ? 'checked' : '' }} disabled onclick="return false;">
                                    <label class="custom-control-label" for="chk_method_ojt" id="lbl_method_ojt" style="color: {{ $initHasOjt ? '#0d9488' : '#94a3b8' }} !important; cursor: default; font-weight: 700;">On Job Observation</label>
                                </div>
                                <input type="hidden" name="EvaluationType" id="EvaluationType" value="">
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
