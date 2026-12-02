@extends('layouts.app')

@section('title', ($isTnDReview ? 'HG11 - FINAL TEE VERIFICATION - ' : 'HG10 - TRAINING EFFECTIVENESS EVALUATION - ') . $evaluation->refnum)

@section('program_code', $isTnDReview ? 'HG11' : 'HG10')

@section('styles')
<style>
    .tnd-review-badge {
        background-color: #ff9f43;
        color: #000;
        font-weight: 700;
        padding: 5px 15px;
        border-radius: 4px;
        font-size: 11pt;
        letter-spacing: 1px;
        box-shadow: 0 4px 10px rgba(255, 159, 67, 0.3);
        display: inline-block;
        margin-top: 10px;
    }
    .rating-row { border-bottom: 1px solid #e2e8f0; padding: 12px 0; }
    .rating-row:last-child { border-bottom: none; }
    
    /* Range Sliders for Evaluation Form */
    .custom-range.rating-range {
        height: 1.5rem;
        padding: 0;
        background: transparent;
        width: 100%;
        -webkit-appearance: none;
        appearance: none;
        opacity: 1 !important;
    }
    .custom-range.rating-range:disabled {
        opacity: 1 !important;
        cursor: default;
    }
    .custom-range.rating-range::-webkit-slider-runnable-track {
        height: 3px;
        background: #94a3b8;
        border-radius: 999px;
    }
    .custom-range.rating-range::-webkit-slider-thumb {
        -webkit-appearance: none;
        appearance: none;
        width: 16px;
        height: 16px;
        margin-top: -6.5px;
        border-radius: 50%;
        background: #004085;
        border: 2px solid #ffffff;
        box-shadow: 0 0 0 2px rgba(0, 64, 133, 0.35);
        cursor: pointer;
    }
    .custom-range.rating-range:disabled::-webkit-slider-thumb {
        cursor: default;
        background: #004085;
        box-shadow: 0 0 0 2px rgba(0, 64, 133, 0.25);
    }
    .custom-range.rating-range::-moz-range-track {
        height: 3px;
        background: #94a3b8;
        border-radius: 999px;
    }
    .custom-range.rating-range::-moz-range-thumb {
        width: 16px;
        height: 16px;
        border-radius: 50%;
        background: #004085;
        border: 2px solid #ffffff;
        box-shadow: 0 0 0 2px rgba(0, 64, 133, 0.35);
        cursor: pointer;
    }
    .rating-slider-wrap {
        width: calc(100% - 35px);
        min-width: 0;
    }
    .range-scale-labels {
        position: relative;
        height: 14px;
        margin-top: 4px;
        font-size: 10px;
        color: #64748b;
        font-weight: 700;
        letter-spacing: 0;
        padding: 0 1px;
    }
    .range-scale-labels span {
        position: absolute;
        top: 0;
        transform: translateX(-50%);
        line-height: 1;
    }
    .range-value {
        font-size: 12px;
        font-weight: 800;
        color: #004085;
        min-width: 25px;
        text-align: right;
    }
    
    /* Document Sheet Style - Forced White Paper Aesthetic */
    .official-document-sheet {
        background-color: #ffffff !important;
        color: #000000 !important;
        padding: 50px !important;
        border-radius: 4px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.3);
    }

    .official-document-sheet.tnd-document-sheet {
        padding-bottom: 0 !important;
    }
    
    .official-document-sheet .section-header { 
        background: #f8f9fa !important; 
        color: #000 !important;
        padding: 8px 15px; 
        margin: 25px 0 15px 0; 
        font-weight: 700; 
        border-left: 5px solid #333 !important;
        text-transform: uppercase;
        font-size: 0.85rem;
    }
    
    .official-document-sheet label, 
    .official-document-sheet .theme-label { 
        color: #333 !important; 
        font-weight: 700; 
    }

    .official-document-sheet .form-data-static { 
        padding: 0.25rem 0; 
        color: #000 !important; 
        border-bottom: 1px dashed #bbb !important; 
        font-weight: 700;
        min-height: 28px;
        font-size: 1rem;
    }

    .official-document-sheet .text-primary,
    .official-document-sheet .text-success,
    .official-document-sheet .text-info,
    .official-document-sheet .text-dark {
        color: #000 !important;
    }
    
    .official-document-sheet .text-muted {
        color: #666 !important;
    }
    
    .official-document-sheet .alert { border-radius: 0; border-width: 2px; }
    .official-document-sheet .alert-success { background-color: #e6fffa !important; color: #234e52 !important; border-color: #38b2ac !important; }
    .official-document-sheet .alert-danger { background-color: #fff5f5 !important; color: #742a2a !important; border-color: #feb2b2 !important; }

    /* Interactive Rating Styles */
    .clickable-rating { cursor: pointer; transition: all 0.2s; }
    .clickable-rating:hover { background: #eee; border-radius: 50%; }
    
    .rating-input:checked + .clickable-rating {
        color: #000 !important;
        border: 2px solid #000 !important;
        border-radius: 50%;
        width: 32px;
        height: 32px;
        background: #fff !important;
        box-shadow: 0 0 0 3px #fff;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        transform: scale(1.1);
        z-index: 5;
        position: relative;
    }

    /* Placeholder styling for the white input box */
    .tnd-remarks-input::placeholder {
        color: #888888 !important; /* Medium Grey */
        opacity: 1;
        font-weight: 500;
        font-style: italic;
        font-size: 12px !important;
    }

    .tnd-remarks-input {
        background-color: #ffffff !important;
        color: #000000 !important; /* User typing color: Black */
        font-weight: 600 !important;
        border: 2px solid #1e40af !important;
        height: auto !important;
        min-height: 120px !important;
        padding: 0.9rem 1rem !important;
        line-height: 1.6 !important;
        resize: vertical;
        font-size: 12px !important;
    }

    .tnd-review-section {
        background-color: #f8f9fa !important; /* Light Grey Background */
        color: #000000 !important; /* Black Text */
        border: 2px solid #333 !important; /* Dark Border */
        border-radius: 0;
        width: calc(100% + 100px); /* Match sheet width precisely */
        margin-left: -50px;
        margin-right: -50px;
        padding: 30px 50px !important;
        box-sizing: border-box;
    }

    .tnd-review-actions {
        background-color: #f8f9fa !important;
        color: #000000 !important;
        width: calc(100% + 100px);
        margin-left: -50px;
        margin-right: -50px;
        margin-top: 0 !important;
        padding: 0 50px 40px !important;
        box-sizing: border-box;
    }

    /* Return link styling in light footer */
    .tnd-return-link {
        color: #333 !important;
        text-decoration: none !important;
        font-weight: 700;
        transition: all 0.3s ease;
        opacity: 0.8;
    }
    .tnd-return-link:hover {
        color: #ff9f43 !important;
        text-shadow: 0 0 5px rgba(255, 159, 67, 0.3);
        opacity: 1;
        transform: translateX(-3px);
    }

    /* Hollow-to-Filled Green Action Button */
    .btn-officially-verify-green {
        background-color: #ffffff !important;
        border: 2px solid #16a34a !important;
        color: #16a34a !important;
        font-weight: 800 !important;
        font-size: 12px !important;
        padding: 9px 24px !important;
        border-radius: 6px !important;
        transition: all 0.25s ease-in-out !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 8px !important;
        letter-spacing: 0.3px !important;
    }
    .btn-officially-verify-green i {
        color: #16a34a !important;
        transition: color 0.25s ease-in-out !important;
    }
    .btn-officially-verify-green:hover,
    .btn-officially-verify-green:focus {
        background-color: #16a34a !important;
        border-color: #16a34a !important;
        color: #ffffff !important;
        box-shadow: 0 0 15px rgba(22, 163, 74, 0.4), 0 4px 12px rgba(22, 163, 74, 0.25) !important;
        transform: translateY(-1px) !important;
    }
    .btn-officially-verify-green:hover i,
    .btn-officially-verify-green:focus i {
        color: #ffffff !important;
    }

    .tnd-review-section .form-control {
        height: auto !important;
    }

    .tnd-instruction-text {
        color: #000 !important; /* Black Instruction */
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    /* Dark Mode Overrides for T&D Section */
    .tnd-verified-box {
        background-color: #ffffff;
        color: #000000;
        border-color: #000000;
    }

    [data-theme="dark"] .tnd-review-section {
        background-color: #000000 !important;
        color: #ffffff !important;
        border-color: #ff9f43 !important;
    }

    [data-theme="dark"] .tnd-verified-box {
        background-color: #1a1c2c !important;
        color: #ffffff !important;
        border-color: #ff9f43 !important;
    }

    [data-theme="dark"] .tnd-verified-box .text-muted {
        color: #94a3b8 !important; /* Lighter grey for dark BG */
    }

    [data-theme="dark"] .tnd-verified-box .border-bottom {
        border-bottom-color: rgba(255,159,67,0.3) !important;
    }

    [data-theme="dark"] .text-inherit {
        color: #ffffff !important;
    }

    [data-theme="dark"] .tnd-review-actions {
        background-color: #000000 !important;
        color: #ffffff !important;
    }

    [data-theme="dark"] .tnd-remarks-input {
        background-color: #1a1c2c !important;
        color: #ffffff !important;
        border-color: #ff9f43 !important;
    }

    [data-theme="dark"] .tnd-remarks-input::placeholder {
        color: rgba(255,255,255,0.4) !important;
    }

    [data-theme="dark"] .tnd-instruction-text {
        color: #ff9f43 !important;
    }

    [data-theme="dark"] .tnd-return-link {
        color: #cbd5e1 !important;
    }

    [data-theme="dark"] .tnd-return-link:hover {
        color: #ff9f43 !important;
    }


</style>
@endsection

@section('content')
@php
    $isTnDReview = $isTnDReview ?? false;
    $isEditMode = !$isTnDReview && in_array($evaluation->status, ['To Evaluate', 'Overdue']);
    $tndDefaultRemark = 'Verified by Training & Development Department';
    $legacyTndDefaultRemark = 'Review and close by Training & Development Department';
    $storedTndRemark = trim((string) old('remarkhr', $evaluation->remarkhr));
    $isLegacyTrainingMetadataRemark = preg_match('/^(TRS:\s.*,\sVenue:\s.*,\sTrainer:\s.*|Venue:\s.*,\sTime:\s.*,\sTrainer:\s.*)$/', $storedTndRemark) === 1;
@endphp

<div class="row justify-content-center pb-5">
    <div class="col-xl-6 col-lg-8 col-md-11">
        @include('layouts.user_profile_panel', [
            'code' => $isTnDReview ? 'HG11' : 'HG10',
            'title' => $isTnDReview ? 'FINAL TEE VERIFICATION' : 'TRAINING EFFECTIVENESS EVALUATION',
            'buttons' => '
                <button type="button" id="btnNew" class="sap-btn" disabled><i class="bi bi-file-earmark-plus"></i> New</button>
                <button type="button" id="btnEdit" class="sap-btn" disabled><i class="bi bi-pencil"></i> Edit</button>
                <button type="button" id="btnSave" class="sap-btn sap-btn-primary" onclick="document.querySelector(\'form\').submit()"><i class="bi bi-save"></i> Save</button>
                <button type="button" id="btnDelete" class="sap-btn" disabled><i class="bi bi-trash"></i> Delete</button>
                <button type="button" id="btnPrint" class="sap-btn" disabled><i class="bi bi-printer"></i> Print</button>
                <a href="' . route('dashboard') . '" class="sap-btn"><i class="bi bi-x-circle"></i> Close</a>
            '
        ])
        <div class="card bg-transparent border-0">
            @include('evaluations.partials.evaluate_inner')
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    // Handle Form Submit Feedback
    $('form').on('submit', function() {
        const $form = $(this);
        const isTnD = $('input[name="tnd_remarks_update"]').length > 0;
        const title = isTnD ? "VERIFYING RECORD..." : "SUBMITTING EVALUATION...";
        
        // Start Global Progress Overlay
        if (typeof window.startProcessing === 'function') {
            window.startProcessing(title, 'Please wait while we secure and update the records.');
        }

        const btn = $(this).find('button[type="submit"]');
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-2"></span> PROCESSING...');
        
        return true;
    });

    @if($isTnDReview)
    const tndRemarksField = document.getElementById('tnd-remarks-field');
    if (tndRemarksField) {
        const defaultRemark = tndRemarksField.dataset.defaultRemark || @json($tndDefaultRemark);
        const legacyDefaultRemark = tndRemarksField.dataset.legacyDefaultRemark || @json($legacyTndDefaultRemark);
        const ignoreMetadataRemark = tndRemarksField.dataset.ignoreMetadataRemark === '1';
        const existingRemark = tndRemarksField.dataset.existingRemark || '';
        const defaultRemarks = [defaultRemark, legacyDefaultRemark];
        const normalizeRemark = (value) => value.trim();
        const normalizedExistingRemark = normalizeRemark(existingRemark);

        tndRemarksField.placeholder = defaultRemark;

        if (!ignoreMetadataRemark && normalizedExistingRemark !== '' && !defaultRemarks.includes(normalizedExistingRemark)) {
            tndRemarksField.value = existingRemark;
        } else {
            tndRemarksField.value = '';
        }

        if (defaultRemarks.includes(normalizeRemark(tndRemarksField.value))) {
            tndRemarksField.value = '';
        }

        tndRemarksField.addEventListener('focus', function() {
            if (defaultRemarks.includes(normalizeRemark(this.value))) {
                this.value = '';
            }
        });

        tndRemarksField.addEventListener('input', function() {
            if (defaultRemarks.includes(normalizeRemark(this.value))) {
                this.value = '';
            }
        });
    }
    @endif

    @if($isEditMode)
    // Real-time calculation logic
    $('.rating-input').on('change', function() {
        calculateEffectiveness();
    });

    function calculateEffectiveness() {
        let total = 0;
        let count = 0;
        const ratings = ['range', 'range2', 'range3', 'range4', 'range5', 'range6'];
        
        ratings.forEach(name => {
            const val = parseInt($(`input[name="${name}"]:checked`).val());
            if (!isNaN(val)) {
                total += val;
                count++;
            }
        });

        if (count > 0) {
            const avg = total / count;
            const formattedAvg = avg.toFixed(2);
            
            // Update hidden input and display
            $('#totaleffective').val(formattedAvg);
            $('#final-score-display').text(formattedAvg);
            
            // Update effectiveness banner
            const banner = $('#effectiveness-banner');
            if (avg >= 5) {
                banner.html('<i class="bi bi-patch-check-fill mr-2"></i> HIGHLY EFFECTIVE — NO RE-TRAINING REQUIRED')
                    .css('background-color', '#28a745');
            } else {
                banner.html('<i class="bi bi-exclamation-triangle-fill mr-2"></i> NOT EFFECTIVE — RE-TRAINING REQUIRED')
                    .css('background-color', '#dc3545');
            }
        }
    }
    @endif

    @if(session('finalized'))
        // Create the post-finalization modal dynamically
        const modalHtml = `
            <div class="modal fade modal-obsidian modal-border-success" id="postFinalizeModal" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static" data-keyboard="false">
                <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="modal-content shadow-lg">
                        <div class="modal-header">
                            <h5 class="modal-title font-weight-bold"><i class="bi bi-patch-check-fill text-success mr-2"></i> Verification Complete</h5>
                        </div>
                        <div class="modal-body py-4 px-4 text-center">
                            <div class="mb-4">
                                <i class="bi bi-printer-fill text-info" style="font-size: 4rem; filter: drop-shadow(0 0 10px rgba(0,210,255,0.3));"></i>
                            </div>
                            <h5 class="font-weight-bold mb-2" style="font-size: 1.25rem; color: var(--text-body);">Record Officially Verified</h5>
                            <p class="text-muted small mb-0 px-3">The evaluation for <strong>{{ $evaluation->refnum }}</strong> has been updated and closed. What would you like to do next?</p>
                        </div>
                        <div class="modal-footer flex-column" style="gap: 10px;">
                            <button type="button" id="btn-preview-final" class="btn btn-glow-blue btn-block py-2 font-weight-bold shadow-sm">
                                <i class="bi bi-eye mr-2"></i> PREVIEW DOCUMENT
                            </button>
                            <a href="{{ route('evaluations.print', $evaluation->teid) }}" target="_blank" class="btn btn-glow-info btn-block py-2 font-weight-bold shadow-sm">
                                <i class="bi bi-file-earmark-pdf mr-2"></i> PRINT DOCUMENT TO PDF
                            </a>
                            <a href="{{ route('training.verification.evaluations') }}" class="btn btn-glow-green btn-block py-2 font-weight-bold shadow-sm text-center">
                                <i class="bi bi-list-check mr-2"></i> RETURN BACK TO THE LIST
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Full-Screen Preview Modal for Finalized Document -->
            <div class="modal fade modal-obsidian modal-border-info" id="finalPreviewModal" tabindex="-1" role="dialog" aria-hidden="true">
                <div class="modal-dialog modal-xl modal-dialog-centered" role="document" style="max-width: 98vw; margin: 1vh auto;">
                    <div class="modal-content shadow-lg" style="height: 98vh;">
                        <div class="modal-header">
                            <h6 class="modal-title font-weight-bold text-white mb-0">
                                <i class="bi bi-file-earmark-text mr-2 text-info"></i> Final TEE Document Preview: {{ $evaluation->refnum }}
                            </h6>
                            <button type="button" class="close" id="close-final-preview">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body p-0 overflow-hidden bg-white">
                            <iframe id="final-preview-iframe" src="" style="width: 100%; height: 100%; border: none;"></iframe>
                        </div>
                    </div>
                </div>
            </div>
        `;
        $('body').append(modalHtml);
        $('#postFinalizeModal').modal('show');

        // Post-Finalization Preview Button Logic
        $('#btn-preview-final').on('click', function() {
            const printUrl = "{{ route('evaluations.print', $evaluation->teid) }}";
            $('#final-preview-iframe').attr('src', printUrl);
            $('#postFinalizeModal').modal('hide');
            
            setTimeout(() => {
                $('#finalPreviewModal').modal('show');
            }, 400);
        });

        $('#close-final-preview').on('click', function() {
            $('#finalPreviewModal').modal('hide');
            setTimeout(() => {
                $('#postFinalizeModal').modal('show');
            }, 400);
        });
    @endif
});
</script>
@endsection
