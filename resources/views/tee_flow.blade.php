@extends('layouts.app')

@section('title', 'TEE Process Flow')

@section('styles')
<style>
    .flow-card {
        background-color: var(--bg-card) !important;
        border: 1px solid var(--border-color) !important;
        border-radius: 8px !important;
        box-shadow: var(--shadow) !important;
        overflow: hidden;
        transition: all 0.3s ease;
    }

    [data-theme="dark"] .flow-card {
        border-color: rgba(255, 159, 67, 0.25) !important;
        background-color: rgba(0, 0, 0, 0.6) !important;
        backdrop-filter: blur(10px);
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.8), 0 0 20px rgba(255, 159, 67, 0.05) !important;
    }

    [data-theme="light"] .flow-card {
        border-color: #cbd5e1 !important;
        background-color: #ffffff !important;
    }
    
    /* Elegant canvas matching the dashboard background gradient effect */
    .flow-image-container {
        display: flex;
        justify-content: center;
        align-items: center;
        background: var(--bg-body) !important; 
        padding: 30px;
        border-radius: 6px;
        border: 1px solid var(--border-color);
        overflow-x: auto;
        position: relative;
    }

    .flow-image-wrapper {
        position: relative;
        display: inline-block;
        max-width: 100%;
        user-select: none;
    }

    .flow-image {
        display: block;
        max-width: 100%;
        height: auto;
        border-radius: 4px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        transition: all 0.3s ease;
    }

    /* Interactive Menu Hotspots */
    .flow-hotspot {
        position: absolute;
        pointer-events: auto;
        border: 2px solid transparent;
        border-radius: 6px;
        transition: border-color 0.2s, background-color 0.2s, box-shadow 0.2s;
        cursor: pointer;
        z-index: 100;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .flow-hotspot:hover {
        border-color: #ff9f43 !important; /* Premium Orange Glow */
        background-color: rgba(255, 159, 67, 0.15) !important;
        box-shadow: 0 0 15px rgba(255, 159, 67, 0.6) !important;
    }

    /* Locked/Disabled Hotspot styling matching menu rules */
    .flow-hotspot.disabled-hotspot {
        opacity: 0.3 !important;
        cursor: not-allowed !important;
        background-color: rgba(0, 0, 0, 0.2) !important;
    }

    .flow-hotspot.disabled-hotspot:hover {
        border-color: #ef4444 !important;
        box-shadow: 0 0 15px rgba(239, 68, 68, 0.4) !important;
        background-color: rgba(239, 68, 68, 0.1) !important;
    }

    .flow-hotspot.disabled-hotspot::after {
        content: "\F471"; /* lock icon */
        font-family: "bootstrap-icons" !important;
        font-size: 1.2rem;
        color: #ff9f43;
        text-shadow: 0 0 5px rgba(0,0,0,0.5);
    }

    /* Editor visual aids */
    .editor-active .flow-hotspot {
        border: 2px dashed #00d2ff !important;
        background-color: rgba(0, 210, 255, 0.15) !important;
    }

    .editor-active .flow-hotspot.active-edit {
        border: 2px solid #ff9f43 !important;
        background-color: rgba(255, 159, 67, 0.3) !important;
    }

    /* Resize Handle */
    .resize-handle {
        display: none;
        position: absolute;
        width: 10px;
        height: 10px;
        background-color: #ff9f43;
        bottom: -2px;
        right: -2px;
        border-radius: 50%;
        cursor: se-resize;
        z-index: 110;
        border: 1px solid #ffffff;
    }

    .editor-active .flow-hotspot:hover .resize-handle,
    .editor-active .flow-hotspot.active-edit .resize-handle {
        display: block;
    }

    .btn-download-glow:hover {
        box-shadow: 0 0 15px rgba(255, 159, 67, 0.6) !important;
    }

    /* Live Coordinates Panel styling */
    #coordinates-editor-panel {
        background-color: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 8px;
        margin-top: 15px;
    }

    /* Permanent Hardcoded Hotspot Positions matching your diagram boxes */
    #hotspot-1 { left: 70.1%; top: 78.2%; width: 28.4%; height: 17.7%; }
    #hotspot-2 { left: 0.0%; top: 37.0%; width: 29.6%; height: 17.3%; }
    #hotspot-3 { left: 28.2%; top: 77.8%; width: 29.8%; height: 17.6%; }
    #hotspot-4 { left: 48.2%; top: 0.0%; width: 29.8%; height: 17.0%; }
    #hotspot-5 { left: 69.9%; top: 24.6%; width: 28.7%; height: 17.4%; }
    #hotspot-6 { left: 70.0%; top: 50.6%; width: 28.5%; height: 17.3%; }
</style>
@endsection

@section('content')
@php 
    $userLevelNum = (int)substr(auth()->user()->getALevel('TEVAL'), 0, 2);
    $canTM = auth()->user()->hasPermission('training_management'); 
    $canEntry = auth()->user()->hasPermission('attendance_entry');
    $canEvalList = auth()->user()->hasPermission('evaluation_list');
    $canFinalVer = auth()->user()->hasPermission('tnd_final_verification');
    $canAdvTM = ($userLevelNum >= 4 && $canTM);
@endphp

<div class="container-fluid px-4 pt-2">
    <div class="row justify-content-center">
        <div class="col-lg-12 col-xl-10">
            <div class="card flow-card shadow-lg mb-2">
                <div class="card-header d-flex justify-content-between align-items-center py-2">
                    <h6 class="m-0 font-weight-bold text-uppercase d-flex align-items-center">
                        <i class="bi bi-diagram-3-fill mr-2 text-warning"></i> 
                        <span>TEE PROCESS FLOW INTERACTIVE MENU</span>
                        <span id="editor-badge" class="badge badge-info ml-2 py-1 px-2" style="font-size: 8px; display: none;">EDITOR MODE ACTIVE</span>
                    </h6>
                    <div class="d-flex align-items-center" style="gap: 8px;">
                        <button type="button" id="btn_toggle_editor" class="btn btn-xs btn-outline-info font-weight-bold px-3 py-1">
                            <i class="bi bi-sliders mr-1"></i> HOTSPOT EDITOR
                        </button>
                        <a href="{{ asset('TEE-Menu-Flow.png') }}" download="TEE_Process_Flow.png" class="btn btn-xs btn-outline-warning font-weight-bold btn-download-glow px-3 py-1">
                            <i class="bi bi-download mr-1"></i> Download
                        </a>
                        <a href="{{ url('/dashboard') }}" class="btn btn-xs btn-outline-danger font-weight-bold px-3 py-1">
                            <i class="bi bi-x-circle mr-1"></i> Close
                        </a>
                    </div>
                </div>
                <div class="card-body p-3">
                    <div class="flow-image-container">
                        <div class="flow-image-wrapper" id="imageWrapper">
                            <img src="{{ asset('TEE-Menu-Flow.png') }}" alt="TEE Process Flow Diagram" class="flow-image" id="flowImage">
                            
                            <!-- 1. Log-Out -->
                            <a href="javascript:void(0)" 
                               onclick="event.preventDefault(); document.getElementById('flow-logout-form').submit();"
                               class="flow-hotspot" 
                               id="hotspot-1"
                               data-step="1"
                               title="1. Log-Out">
                                <div class="resize-handle"></div>
                            </a>
                            <form id="flow-logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                                @csrf
                            </form>

                            <!-- 2. Create New Training Session -->
                            <a href="{{ $canEntry ? route('training.create') : 'javascript:void(0)' }}" 
                               class="flow-hotspot {{ !$canEntry ? 'disabled-hotspot' : '' }}" 
                               id="hotspot-2"
                               data-step="2"
                               title="{{ $canEntry ? '2. Create New Training Session' : 'Access Restricted' }}">
                                <div class="resize-handle"></div>
                            </a>

                            <!-- 3. Attendance Verification -->
                            <a href="{{ $canAdvTM ? route('training.verification.index') : 'javascript:void(0)' }}" 
                               class="flow-hotspot {{ !$canAdvTM ? 'disabled-hotspot' : '' }}" 
                               id="hotspot-3"
                               data-step="3"
                               title="{{ $canAdvTM ? '3. Attendance Verification' : 'Access Restricted' }}">
                                <div class="resize-handle"></div>
                            </a>

                            <!-- 4. TEE Evaluation -->
                            <a href="{{ $canEvalList ? ($userLevelNum === 4 ? route('evaluations.list', ['status' => 'To Evaluate']) : route('evaluations')) : 'javascript:void(0)' }}" 
                               class="flow-hotspot {{ !$canEvalList ? 'disabled-hotspot' : '' }}" 
                               id="hotspot-4"
                               data-step="4"
                               title="{{ $canEvalList ? '4. TEE Evaluation' : 'Access Restricted' }}">
                                <div class="resize-handle"></div>
                            </a>

                            <!-- 5. Final TEE Verification -->
                            <a href="{{ $canFinalVer ? route('training.verification.evaluations') : 'javascript:void(0)' }}" 
                               class="flow-hotspot {{ !$canFinalVer ? 'disabled-hotspot' : '' }}" 
                               id="hotspot-5"
                               data-step="5"
                               title="{{ $canFinalVer ? '5. Final TEE Verification' : 'Access Restricted' }}">
                                <div class="resize-handle"></div>
                            </a>

                            <!-- 6. TEE View & Print -->
                            <a href="{{ $canAdvTM ? route('training.all_records') : 'javascript:void(0)' }}" 
                               class="flow-hotspot {{ !$canAdvTM ? 'disabled-hotspot' : '' }}" 
                               id="hotspot-6"
                               data-step="6"
                               title="{{ $canAdvTM ? '6. TEE View & Print' : 'Access Restricted' }}">
                                <div class="resize-handle"></div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- HOTSPOT EDITOR CONTROL PANEL -->
            <div class="card shadow-lg p-3" id="coordinates-editor-panel" style="display: none;">
                <div class="d-flex justify-content-between align-items-center border-bottom border-secondary pb-2 mb-3">
                    <h6 class="m-0 font-weight-bold text-info"><i class="bi bi-gear mr-2"></i>FLOW HOTSPOT ALIGNER PANEL</h6>
                    <div>
                        <button type="button" id="btn_reset_hotspots" class="btn btn-xs btn-outline-secondary font-weight-bold mr-1">RESET DEFAULTS</button>
                        <button type="button" id="btn_save_hotspots" class="btn btn-xs btn-success font-weight-bold">SAVE ALIGNMENT</button>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-5 border-right border-secondary">
                        <p class="xx-small text-muted mb-2"><strong>INSTRUCTIONS:</strong> Drag and resize the boxes directly on the image to align them perfectly with the buttons inside your process flow PNG. Selected box parameters can be tweaked below.</p>
                        
                        <div class="form-group mb-2">
                            <label class="xx-small font-weight-bold text-uppercase text-muted mb-1">Active Element</label>
                            <select id="editor-active-element" class="form-control form-control-sm bg-dark text-white border-secondary xx-small font-weight-bold">
                                <option value="1">1. Log-Out</option>
                                <option value="2">2. Create New Training Session</option>
                                <option value="3">3. Attendance Verification</option>
                                <option value="4">4. TEE Evaluation</option>
                                <option value="5">5. Final TEE Verification</option>
                                <option value="6">6. TEE View & Print</option>
                            </select>
                        </div>

                        <div class="row">
                            <div class="col-6 mb-2">
                                <label class="xx-small text-muted font-weight-bold mb-0">LEFT (%)</label>
                                <input type="number" id="inp-left" step="0.1" class="form-control form-control-sm bg-dark text-white border-secondary xx-small">
                            </div>
                            <div class="col-6 mb-2">
                                <label class="xx-small text-muted font-weight-bold mb-0">TOP (%)</label>
                                <input type="number" id="inp-top" step="0.1" class="form-control form-control-sm bg-dark text-white border-secondary xx-small">
                            </div>
                            <div class="col-6 mb-2">
                                <label class="xx-small text-muted font-weight-bold mb-0">WIDTH (%)</label>
                                <input type="number" id="inp-width" step="0.1" class="form-control form-control-sm bg-dark text-white border-secondary xx-small">
                            </div>
                            <div class="col-6 mb-2">
                                <label class="xx-small text-muted font-weight-bold mb-0">HEIGHT (%)</label>
                                <input type="number" id="inp-height" step="0.1" class="form-control form-control-sm bg-dark text-white border-secondary xx-small">
                            </div>
                        </div>
                    </div>
                    <div class="col-md-7">
                        <label class="xx-small font-weight-bold text-uppercase text-muted mb-1 d-flex justify-content-between">
                            <span>CSS Coordinates Code</span>
                            <a href="javascript:void(0)" id="btn_copy_css" class="text-info font-weight-bold" style="text-decoration: none;">COPY CSS CODE</a>
                        </label>
                        <textarea id="output-css" class="form-control bg-dark text-success border-secondary font-weight-bold p-2" rows="6" readonly style="font-family: monospace; font-size: 10px; line-height: 1.3;"></textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    // Automatically clear old TEE_Flow.png hotspots once when upgraded to TEE-Menu-Flow.png
    const currentImage = 'TEE-Menu-Flow.png_v2';
    const lastImage = localStorage.getItem('tee_flow_active_image');
    if (lastImage !== currentImage) {
        localStorage.removeItem('tee_flow_hotspots');
        localStorage.setItem('tee_flow_active_image', currentImage);
    }

    // Default Hotspot Coordinates matching your custom diagram buttons perfectly
    const defaultCoords = {
        "1": { left: 70.1, top: 78.2, width: 28.4, height: 17.7 },
        "2": { left: 0.0, top: 37.0, width: 29.6, height: 17.3 },
        "3": { left: 28.2, top: 77.8, width: 29.8, height: 17.6 },
        "4": { left: 48.2, top: 0.0, width: 29.8, height: 17.0 },
        "5": { left: 69.9, top: 24.6, width: 28.7, height: 17.4 },
        "6": { left: 70.0, top: 50.6, width: 28.5, height: 17.3 }
    };

    let coords = {};

    // 1. Load Hotspots from LocalStorage or Fallback to Defaults
    function loadCoords() {
        const stored = localStorage.getItem('tee_flow_hotspots');
        let parsed = null;
        if (stored) {
            try {
                parsed = JSON.parse(stored);
            } catch(e) {}
        }
        
        // Verify that the configuration contains exactly 6 hotspots, otherwise force reset to defaults
        if (parsed && Object.keys(parsed).length === 6) {
            coords = parsed;
        } else {
            coords = $.extend(true, {}, defaultCoords);
            localStorage.setItem('tee_flow_hotspots', JSON.stringify(coords));
        }
        applyCoordinates();
    }

    function applyCoordinates() {
        Object.keys(coords).forEach(step => {
            const h = $(`#hotspot-${step}`);
            if (h.length) {
                const c = coords[step];
                h.css({
                    left: c.left + '%',
                    top: c.top + '%',
                    width: c.width + '%',
                    height: c.height + '%'
                });
            }
        });
        generateCSSOutput();
    }

    function generateCSSOutput() {
        let output = `/* Paste this into your next style override if you want these permanent */\n`;
        Object.keys(coords).forEach(step => {
            const c = coords[step];
            output += `#hotspot-${step} { left: ${c.left.toFixed(1)}%; top: ${c.top.toFixed(1)}%; width: ${c.width.toFixed(1)}%; height: ${c.height.toFixed(1)}%; }\n`;
        });
        $('#output-css').val(output);
    }

    loadCoords();

    // 2. Editor Mode Toggle
    let editorActive = false;
    let activeElementId = "1";

    $('#btn_toggle_editor').on('click', function() {
        editorActive = !editorActive;
        if (editorActive) {
            $(this).removeClass('btn-outline-info').addClass('btn-info text-dark');
            $('#imageWrapper').addClass('editor-active');
            $('#coordinates-editor-panel').slideDown(300);
            $('#editor-badge').fadeIn(200);
            
            // Inhibit default navigation clicks on hotspots
            $('.flow-hotspot').on('click.editor', function(e) {
                e.preventDefault();
                activeElementId = $(this).attr('data-step');
                $('#editor-active-element').val(activeElementId).change();
            });
            
            selectActiveHotspot(activeElementId);
        } else {
            $(this).removeClass('btn-info text-dark').addClass('btn-outline-info');
            $('#imageWrapper').removeClass('editor-active');
            $('#coordinates-editor-panel').slideUp(200);
            $('#editor-badge').fadeOut(200);
            $('.flow-hotspot').off('click.editor');
            $('.flow-hotspot').removeClass('active-edit');
        }
    });

    $('#editor-active-element').on('change', function() {
        activeElementId = $(this).val();
        selectActiveHotspot(activeElementId);
    });

    function selectActiveHotspot(step) {
        $('.flow-hotspot').removeClass('active-edit');
        const h = $(`#hotspot-${step}`);
        h.addClass('active-edit');
        
        const c = coords[step];
        $('#inp-left').val(c.left.toFixed(1));
        $('#inp-top').val(c.top.toFixed(1));
        $('#inp-width').val(c.width.toFixed(1));
        $('#inp-height').val(c.height.toFixed(1));
    }

    // 3. Inputs Manual Tweak
    $('#inp-left, #inp-top, #inp-width, #inp-height').on('input', function() {
        if (!editorActive) return;
        coords[activeElementId] = {
            left: parseFloat($('#inp-left').val()) || 0,
            top: parseFloat($('#inp-top').val()) || 0,
            width: parseFloat($('#inp-width').val()) || 0,
            height: parseFloat($('#inp-height').val()) || 0
        };
        applyCoordinates();
    });

    // 4. Drag & Resize Handlers in Pure JS for smooth responsive tracking
    let isDragging = false;
    let isResizing = false;
    let startX = 0, startY = 0;
    let origLeft = 0, origTop = 0, origWidth = 0, origHeight = 0;

    $(document).on('mousedown', '.flow-hotspot', function(e) {
        if (!editorActive) return;
        e.preventDefault();
        
        const $h = $(this);
        activeElementId = $h.attr('data-step');
        $('#editor-active-element').val(activeElementId).change();
        
        const wrapper = $('#imageWrapper');
        const wrapW = wrapper.width();
        const wrapH = wrapper.height();
        
        startX = e.clientX;
        startY = e.clientY;
        
        const c = coords[activeElementId];
        origLeft = (c.left / 100) * wrapW;
        origTop = (c.top / 100) * wrapH;
        origWidth = (c.width / 100) * wrapW;
        origHeight = (c.height / 100) * wrapH;

        if ($(e.target).hasClass('resize-handle')) {
            isResizing = true;
            isDragging = false;
        } else {
            isDragging = true;
            isResizing = false;
        }

        $(document).on('mousemove.hotspot', function(e) {
            const dx = e.clientX - startX;
            const dy = e.clientY - startY;
            
            if (isDragging) {
                let newLeft = origLeft + dx;
                let newTop = origTop + dy;
                
                // Bounds enforcement
                newLeft = Math.max(0, Math.min(wrapW - origWidth, newLeft));
                newTop = Math.max(0, Math.min(wrapH - origHeight, newTop));
                
                coords[activeElementId].left = (newLeft / wrapW) * 100;
                coords[activeElementId].top = (newTop / wrapH) * 100;
            } else if (isResizing) {
                let newWidth = origWidth + dx;
                let newHeight = origHeight + dy;
                
                newWidth = Math.max(15, Math.min(wrapW - origLeft, newWidth));
                newHeight = Math.max(10, Math.min(wrapH - origTop, newHeight));
                
                coords[activeElementId].width = (newWidth / wrapW) * 100;
                coords[activeElementId].height = (newHeight / wrapH) * 100;
            }
            
            applyCoordinates();
            selectActiveHotspot(activeElementId);
        });

        $(document).on('mouseup.hotspot', function() {
            $(document).off('mousemove.hotspot mouseup.hotspot');
            isDragging = false;
            isResizing = false;
        });
    });

    // 5. Action Buttons Logic
    $('#btn_save_hotspots').on('click', function() {
        localStorage.setItem('tee_flow_hotspots', JSON.stringify(coords));
        showAlert('success', 'Success', 'Hotspot Alignment Saved Locally!');
    });

    $('#btn_reset_hotspots').on('click', function() {
        showConfirm('Reset Alignment', 'Are you sure you want to revert to system default alignment coordinates?', function() {
            coords = $.extend(true, {}, defaultCoords);
            localStorage.removeItem('tee_flow_hotspots');
            applyCoordinates();
            if (editorActive) selectActiveHotspot(activeElementId);
            showAlert('info', 'Reset Done', 'Default coordinates restored.');
        });
    });

    $('#btn_copy_css').on('click', function(e) {
        e.preventDefault();
        const textarea = document.getElementById('output-css');
        textarea.select();
        document.execCommand('copy');
        showAlert('success', 'Copied', 'CSS Coordinates copied to clipboard!');
    });
});
</script>
@endsection
