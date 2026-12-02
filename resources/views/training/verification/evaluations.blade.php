@extends('layouts.app')

@section('title', 'HG10 - FINAL TRAINING VERIFICATION BY TND')

@section('program_code', 'HG10')

@section('styles')
<style>
    /* Bekas Tepi Penuh Standard HG06 */
    .sap-container {
        padding-top: 0 !important;
        padding-left: 0px !important;
        padding-right: 0px !important;
        margin-bottom: 30px;
    }

    /* Susun Atur Paparan Ketinggian Penuh HG06 Standard */
    .hg10-viewport-row {
        height: calc(var(--aintims-vh, 100vh) - 195px) !important;
        min-height: calc(var(--aintims-vh, 100vh) - 195px) !important;
        display: flex !important;
        flex-direction: row !important;
        align-items: stretch !important;
        margin-bottom: 8px !important;
        margin-top: 0px !important;
        margin-left: -3px !important;
        margin-right: -3px !important;
    }

    .row-tight > [class*="col-"] {
        padding-left: 3px !important;
        padding-right: 3px !important;
    }
    .row-tight {
        margin-left: -3px !important;
        margin-right: -3px !important;
    }

    .hg10-col-left {
        height: 100% !important;
        display: flex !important;
        flex-direction: column !important;
        padding-left: 3px !important;
        padding-right: 3px !important;
        min-width: 0 !important;
    }

    .hg10-col-right {
        height: 100% !important;
        display: flex !important;
        flex-direction: column !important;
        padding-left: 3px !important;
        padding-right: 3px !important;
        min-width: 0 !important;
    }

    @media (min-width: 992px) {
        .hg10-col-left {
            flex: 0 0 40% !important;
            max-width: 40% !important;
            width: 40% !important;
        }
        .hg10-col-right {
            flex: 0 0 60% !important;
            max-width: 60% !important;
            width: 60% !important;
        }
    }

    /* Kad Eksekutif Padu (Matching HG06 Standard) */
    .tnd-card {
        background: #ffffff !important;
        border: 1px solid #cbd5e1 !important;
        border-radius: 4px !important;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06) !important;
        height: 100% !important;
        display: flex !important;
        flex-direction: column !important;
        overflow: hidden !important;
        margin-bottom: 0 !important;
    }

    .detail-container {
        background: #ffffff !important;
        border: 1px solid #cbd5e1 !important;
        border-radius: 4px !important;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06) !important;
        height: 100% !important;
        display: flex !important;
        flex-direction: column !important;
        overflow: hidden !important;
        margin-bottom: 0 !important;
    }

    /* Pengepala Kad Kecerunan Standard HG06 */
    .sap-card-header {
        height: 32px !important;
        min-height: 32px !important;
        padding: 0 12px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        background: linear-gradient(90deg, #0f172a 0%, #004085 50%, #0f172a 100%) !important;
        border-bottom: 2px solid #ea580c !important;
        border-top-left-radius: 4px !important;
        border-top-right-radius: 4px !important;
        flex-shrink: 0 !important;
    }

    .sap-card-title {
        font-size: 11px !important;
        font-weight: 800 !important;
        color: #ffffff !important;
        margin: 0 !important;
        text-transform: uppercase !important;
        display: flex !important;
        align-items: center !important;
        gap: 8px !important;
        letter-spacing: 0.5px !important;
    }

    /* ═══ Bar Tab Menegak Kiri (Piawaian Tepat HG06 / 6px gap) ═══ */
    .hg10-vertical-nav {
        display: flex !important;
        flex-direction: column !important;
        gap: 6px !important;
        flex: 0 0 215px !important;
        width: 215px !important;
        max-width: 215px !important;
    }

    .btn-hg10-tab {
        color: #0f172a !important;
        font-weight: 800 !important;
        font-size: 10.5px !important;
        padding: 8px 12px !important;
        border: 1.5px solid #475569 !important;
        border-radius: 4px !important;
        /* Aero Glass & Titanium Marble Gradient (Piawaian Tepat HG15 Standard) */
        background:
            linear-gradient(180deg,
                rgba(255, 255, 255, 0.95) 0%,
                rgba(241, 245, 249, 0.85) 48%,
                rgba(226, 232, 240, 0.75) 50%,
                rgba(203, 213, 225, 0.95) 100%
            ) !important;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
        cursor: pointer !important;
        display: flex !important;
        align-items: center !important;
        gap: 12px !important;
        line-height: 1.2 !important;
        box-shadow:
            inset 0 1px 1px rgba(255, 255, 255, 0.95),
            inset 0 -1px 1px rgba(0, 0, 0, 0.08),
            0 4px 12px rgba(15, 23, 42, 0.08) !important;
        min-height: 60px !important;
        position: relative !important;
        overflow: hidden !important;
        text-align: left !important;
        text-decoration: none !important;
        width: 100% !important;
        box-sizing: border-box !important;
    }

    .btn-hg10-tab i {
        font-size: 20px !important;
        line-height: 1 !important;
        flex-shrink: 0 !important;
    }

    .btn-hg10-tab::before {
        content: '' !important;
        position: absolute !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        height: 48% !important;
        background: linear-gradient(180deg, rgba(255,255,255,0.6) 0%, rgba(255,255,255,0.05) 100%) !important;
        pointer-events: none !important;
    }

    /* Tudingan: Kilauan Merah HG15, Teks Bersih, TIADA Washout pada Badge */
    .btn-hg10-tab:hover:not(.active) {
        background: linear-gradient(180deg, #ffffff 0%, #fff1f2 100%) !important;
        border-color: #ef4444 !important;
        transform: translateY(-2px) scale(1.008) !important;
        box-shadow:
            0 0 22px rgba(239, 68, 68, 0.4),
            0 8px 18px rgba(0, 0, 0, 0.12),
            inset 0 1px 1px rgba(255, 255, 255, 0.95) !important;
        text-decoration: none !important;
    }

    .btn-hg10-tab:hover:not(.active) .tab-main-title {
        color: #dc2626 !important;
    }

    .btn-hg10-tab:hover:not(.active) .tab-sub-title {
        color: #ef4444 !important;
    }

    .btn-hg10-tab:hover:not(.active) i {
        color: #dc2626 !important;
    }

    /* Aktif: Marmar Hitam Obsidian + Kilauan Biru Langit (Piawaian Tepat HG15) */
    .btn-hg10-tab.active,
    .btn-hg10-tab.active:hover,
    .btn-hg10-tab.active:focus {
        background:
            linear-gradient(180deg,
                rgba(255, 255, 255, 0.38) 0%,
                rgba(255, 255, 255, 0.12) 48%,
                rgba(0, 0, 0, 0.65) 50%,
                rgba(15, 23, 42, 0.98) 100%
            ),
            radial-gradient(ellipse at 50% 0%, rgba(56, 189, 248, 0.35), transparent 75%),
            #090d16 !important;
        color: #ffffff !important;
        border: 2px solid #38bdf8 !important;
        box-shadow:
            inset 0 1px 1px rgba(255, 255, 255, 0.85),
            inset 0 -1px 2px rgba(0, 0, 0, 0.9),
            0 0 22px rgba(56, 189, 248, 0.7),
            0 8px 18px rgba(0, 0, 0, 0.4) !important;
        transform: none !important;
    }

    .btn-hg10-tab.active i {
        color: #38bdf8 !important;
        text-shadow: 0 0 10px rgba(56, 189, 248, 0.8) !important;
    }

    .btn-hg10-tab.active .tab-main-title {
        color: #ffffff !important;
    }

    .btn-hg10-tab.active .tab-sub-title {
        color: #cbd5e1 !important;
    }

    .btn-hg10-tab .tab-main-title {
        font-size: 11.5px !important;
        font-weight: 800 !important;
        letter-spacing: 0.3px !important;
        display: block !important;
        color: #0f172a;
        line-height: 1.15;
    }

    .btn-hg10-tab .tab-sub-title {
        font-size: 9.5px !important;
        font-weight: 800 !important;
        letter-spacing: 0.2px !important;
        display: block !important;
        margin-top: 1px !important;
        color: #64748b;
        line-height: 1.15;
    }

    /* Lencana Kiraan Tab: Sentiasa Jelas Teks Putih Solid, Sifar Washout */
    .tab-count-badge {
        font-size: 9.5px !important;
        font-weight: 800 !important;
        border-radius: 4px !important;
        padding: 2px 7px !important;
        color: #ffffff !important;
        flex-shrink: 0 !important;
        display: inline-block !important;
        line-height: 1.2 !important;
        box-shadow: 0 1px 3px rgba(0,0,0,0.25) !important;
        margin-left: auto !important;
    }

    .btn-hg10-tab:hover:not(.active) .tab-count-badge,
    .btn-hg10-tab.active .tab-count-badge {
        color: #ffffff !important;
    }

    .badge-inhouse { background-color: #0d9488 !important; }
    .badge-quiz    { background-color: #0284c7 !important; }
    .badge-ojt     { background-color: #004085 !important; }
    .badge-tee     { background-color: #dc2626 !important; }

    /* Pemejalan Kontras Tinggi Jadual (Standard HG15 / HG08) */
    .table-tnd {
        border-collapse: collapse !important;
        width: 100% !important;
    }

    .table-tnd thead th {
        background-color: #f1f5f9 !important;
        color: #000000 !important;
        font-weight: 800 !important;
        font-size: 10.5px !important;
        text-transform: uppercase !important;
        border-bottom: 2px solid #cbd5e1 !important;
        border-top: none !important;
        padding: 8px 10px !important;
        letter-spacing: 0.3px !important;
    }

    .table-tnd td {
        font-size: 11px !important;
        color: #000000 !important;
        border-bottom: 1px solid #e2e8f0 !important;
        vertical-align: middle !important;
        padding: 8px 10px !important;
    }

    /* Standard Tudingan Tetikus Baris Jadual HG08 / HG15 */
    .clickable-row {
        cursor: pointer;
        transition: all 0.15s ease !important;
    }

    .clickable-row:hover td {
        background-color: #e0f2fe !important;
        color: #004085 !important;
    }

    .clickable-row:hover {
        box-shadow: inset 4px 0 0 #004085 !important;
    }

    .clickable-row.selected-row td {
        background-color: #e0f2fe !important;
        color: #004085 !important;
        font-weight: 700 !important;
    }

    .clickable-row.selected-row {
        box-shadow: inset 4px 0 0 #004085 !important;
    }

    /* Standard Butang Bar Alat */
    .sap-btn-group { display: flex; gap: 6px; }

    .sap-btn {
        background-color: #ffffff;
        border: 1px solid #cbd5e1;
        color: #0f172a;
        font-weight: 700;
        font-size: 11px;
        padding: 4px 12px;
        border-radius: 4px;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-transform: uppercase !important;
        height: 28px !important;
        line-height: 1 !important;
    }

    .sap-btn:hover {
        background-color: #f1f5f9;
        color: #004085;
        border-color: #004085;
        text-decoration: none;
    }

    .sap-btn:disabled {
        border-color: #e2e8f0 !important;
        color: #94a3b8 !important;
        background-color: #f8fafc !important;
        cursor: not-allowed;
    }

    .sap-btn-danger { border-color: #dc2626; color: #dc2626; }
    .sap-btn-danger:hover { background-color: #dc2626; color: #ffffff; }

    /* Butang Tindakan */
    .btn-officially-verify-green {
        background-color: #16a34a !important;
        border: 2px solid #16a34a !important;
        color: #ffffff !important;
        font-weight: 800 !important;
        font-size: 12px !important;
        padding: 9px 24px !important;
        border-radius: 6px !important;
        transition: all 0.2s ease-in-out !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 8px !important;
        letter-spacing: 0.3px !important;
        text-transform: uppercase !important;
    }
    .btn-officially-verify-green:hover {
        background-color: transparent !important;
        color: #16a34a !important;
        box-shadow: 0 0 12px rgba(22, 163, 74, 0.3) !important;
    }

    /* Gaya Helaian Dokumen - Kertas Putih Jelas Ditetapkan */
    .official-document-sheet {
        background-color: #ffffff !important;
        color: #000000 !important;
        padding: 30px !important;
        border: 1px solid #cbd5e1 !important;
        border-radius: 4px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.06);
        max-width: 880px;
        margin: 10px auto 25px auto !important;
        box-sizing: border-box;
    }

    .official-document-sheet .section-header { 
        background: #f1f5f9 !important; 
        color: #000000 !important;
        padding: 8px 14px; 
        margin: 20px 0 12px 0; 
        font-weight: 800; 
        border-left: 4px solid #004085 !important;
        text-transform: uppercase;
        font-size: 0.82rem;
        letter-spacing: 0.3px;
    }

    .official-document-sheet label, 
    .official-document-sheet .theme-label { 
        color: #000000 !important; 
        font-weight: 800 !important; 
        font-size: 10.5px !important;
        text-transform: uppercase;
    }

    .official-document-sheet .form-data-static { 
        padding: 0.25rem 0; 
        color: #000000 !important; 
        border-bottom: 1px dashed #94a3b8 !important; 
        font-weight: 700;
        min-height: 26px;
        font-size: 0.92rem;
    }

    .tnd-review-section {
        background-color: #f8fafc !important;
        color: #000000 !important;
        border: 1px solid #cbd5e1 !important;
        border-radius: 4px;
        padding: 20px !important;
        margin-top: 20px !important;
    }

    .tnd-remarks-input {
        background-color: #ffffff !important;
        color: #000000 !important;
        font-weight: 600 !important;
        border: 1.5px solid #004085 !important;
        border-radius: 4px;
        min-height: 100px !important;
        padding: 0.8rem 1rem !important;
        font-size: 12px !important;
    }
    .tnd-remarks-input::placeholder {
        color: #94a3b8 !important;
        font-weight: 400 !important;
        font-style: italic;
    }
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
    .rating-row {
        border-bottom: 1px solid #e2e8f0;
        padding: 10px 0;
    }
    .rating-row:last-child {
        border-bottom: none;
    }
</style>
@endsection

@section('content')
<div class="sap-container">
    @include('layouts.user_profile_panel', [
        'code' => 'HG10',
        'title' => 'FINAL TRAINING VERIFICATION BY TND',

        'buttons' => '
            <button type="button" id="btnRegister" class="sap-btn" disabled><i class="bi bi-person-check-fill"></i> Register</button>
            <button type="button" id="btnNew" class="sap-btn" disabled><i class="bi bi-file-earmark-plus"></i> New</button>
            <button type="button" id="btnEdit" class="sap-btn" disabled><i class="bi bi-pencil"></i> Edit</button>
            <button type="button" id="btnSave" class="sap-btn" disabled><i class="bi bi-save"></i> Save</button>
            <button type="button" id="btnDelete" class="sap-btn sap-btn-danger" disabled><i class="bi bi-trash"></i> Delete</button>
            <button type="button" id="btnPrint" class="sap-btn" disabled><i class="bi bi-printer"></i> Print</button>
            <a href="' . route('dashboard') . '" class="sap-btn sap-btn-danger"><i class="bi bi-x-circle"></i> Close</a>
        '
    ])

    @php
        $inhouseList = $inhouseExtSessions ?? collect();
        $ojtList = $evaluations->filter(function($e) {
            $method = strtoupper(trim($e->radiocom ?? ''));
            return strpos($method, 'JOB') !== false || strpos($method, 'OBSERVATION') !== false;
        });
        $teeList = $evaluations->filter(function($e) {
            $method = strtoupper(trim($e->radiocom ?? ''));
            return strpos($method, 'JOB') === false && strpos($method, 'OBSERVATION') === false;
        });
        $totalPending = $inhouseList->count() + $ojtSessions->count() + ($quizSessions ?? collect())->count() + $teeList->count();

        // Tentukan tab aktif permulaan
        if ($inhouseList->count() > 0) {
            $activeTab = 'inhouse';
        } elseif ($ojtSessions->count() > 0) {
            $activeTab = 'ojt';
        } elseif (($quizSessions ?? collect())->count() > 0) {
            $activeTab = 'quiz';
        } else {
            $activeTab = 'tee';
        }
    @endphp

    <div class="row row-tight hg10-viewport-row">
        <!-- LAJUR KIRI: Senarai Induk (Pembahagian 40% / hg10-col-left) -->
        <div class="col-12 hg10-col-left">
            <div class="card tnd-card">
                <!-- Pengepala Kad Kecerunan HG15 -->
                <div class="sap-card-header">
                    <div class="sap-card-title">
                        <i class="bi bi-shield-check" style="color: #38bdf8;"></i>
                        <span>VERIFICATION QUEUE (HG10)</span>
                    </div>
                    <span class="badge" style="font-size: 10px; background-color: #004085; color: #ffffff; font-weight: 800; border-radius: 4px; padding: 3px 8px; letter-spacing: 0.3px;">
                        {{ $totalPending }} PENDING
                    </span>
                </div>

                <!-- Badan Kad: Susun Atur Tab Menegak Kiri (HG06 Standard: gap 6px) + Jadual Baris Kanan -->
                <div class="card-body p-2" style="flex: 1 1 auto; display: flex; flex-direction: row; gap: 6px; overflow: hidden; background: #f8fafc;">
                    
                    <!-- KIRI: Bar Navigasi Tab Menegak HG15 -->
                    <div class="hg10-vertical-nav" role="tablist">
                        <!-- Tab 1: IN-HOUSE (EXT) -->
                        <button type="button" class="btn-hg10-tab {{ $activeTab === 'inhouse' ? 'active' : '' }}" id="inhouse-tab" onclick="switchVerificationTab('inhouse-tab')" title="In-House Training with External Trainer">
                            <i class="bi bi-building-check" style="color: #0d9488;"></i>
                            <div class="tab-text-container" style="line-height: 1.25; flex-grow: 1; min-width: 0;">
                                <span class="tab-main-title">IN-HOUSE</span>
                                <span class="tab-sub-title">EXT TRAINER</span>
                            </div>
                            <span class="tab-count-badge badge-inhouse">{{ $inhouseList->count() }}</span>
                        </button>

                        <!-- Tab 2: WITH QUIZ -->
                        <button type="button" class="btn-hg10-tab {{ $activeTab === 'quiz' ? 'active' : '' }}" id="quiz-tab" onclick="switchVerificationTab('quiz-tab')" title="Internal Training with Quiz Assessment">
                            <i class="bi bi-journal-check" style="color: #0284c7;"></i>
                            <div class="tab-text-container" style="line-height: 1.25; flex-grow: 1; min-width: 0;">
                                <span class="tab-main-title">WITH QUIZ</span>
                                <span class="tab-sub-title">CLASSROOM</span>
                            </div>
                            <span class="tab-count-badge badge-quiz">{{ $quizSessions->count() }}</span>
                        </button>

                        <!-- Tab 3: OJT ON-JOB -->
                        <button type="button" class="btn-hg10-tab {{ $activeTab === 'ojt' ? 'active' : '' }}" id="ojt-tab" onclick="switchVerificationTab('ojt-tab')" title="On-the-Job Observation Assessment">
                            <i class="bi bi-clipboard-check-fill" style="color: #004085;"></i>
                            <div class="tab-text-container" style="line-height: 1.25; flex-grow: 1; min-width: 0;">
                                <span class="tab-main-title">OJT ON-JOB</span>
                                <span class="tab-sub-title">OBSERVATION</span>
                            </div>
                            <span class="tab-count-badge badge-ojt">{{ $ojtSessions->count() }}</span>
                        </button>

                        <!-- Tab 4: TEE 6-MTH -->
                        <button type="button" class="btn-hg10-tab {{ $activeTab === 'tee' ? 'active' : '' }}" id="tee-tab" onclick="switchVerificationTab('tee-tab')" title="Training Effectiveness Evaluation (6-Month)">
                            <i class="bi bi-chat-left-text-fill" style="color: #dc2626;"></i>
                            <div class="tab-text-container" style="line-height: 1.25; flex-grow: 1; min-width: 0;">
                                <span class="tab-main-title">TEE 6-MTH</span>
                                <span class="tab-sub-title">EVALUATION</span>
                            </div>
                            <span class="tab-count-badge badge-tee">{{ $teeList->count() }}</span>
                        </button>
                    </div>

                    <!-- KANAN: Bekas Jadual Bersama Kotak Carian -->
                    <div class="flex-grow-1 d-flex flex-column" style="min-width: 0; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 4px; overflow: hidden;">
                        
                        <!-- Bar Penapis Pantas (Piawaian HG15 Standard) -->
                        <div class="p-2 border-bottom d-flex align-items-center justify-content-between" style="flex-shrink: 0; height: 38px; min-height: 38px; background-color: #f8fafc !important;">
                            <span class="font-weight-bold text-slate-900 mb-0" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.3px;">
                                <i class="bi bi-list-task text-primary mr-1"></i> QUEUE SESSIONS
                            </span>
                            <!-- Kotak Carian Penapis (Anti-autofill standard) -->
                            <div class="position-relative" style="width: 190px;">
                                <input type="text" id="filterSessionInput" name="no_autofill_queue_filter" 
                                       autocomplete="off" autocomplete="new-password" autocorrect="off" autocapitalize="off" spellcheck="false"
                                       readonly onfocus="this.removeAttribute('readonly');"
                                       value=""
                                       class="form-control form-control-sm pr-4 pl-2 font-weight-bold" 
                                       style="background-color: #ffffff; border: 1.5px solid #94a3b8; color: #0f172a; font-size: 10.5px; border-radius: 4px; height: 26px;" 
                                       placeholder="Filter session / topic...">
                                <i class="bi bi-search text-muted position-absolute" style="right: 8px; top: 6px; font-size: 11px; pointer-events: none;"></i>
                            </div>
                        </div>

                        <!-- Panel Kandungan Tab (Boleh Ditatal) -->
                        <div class="flex-grow-1 overflow-auto p-0" style="background: #ffffff;">
                            <div class="tab-content h-100" id="verificationTabsContent">
                                
                                <!-- TAB 1: IN-HOUSE EXT TRAINER (sesi HR_0026) -->
                                <div class="tab-pane fade {{ $activeTab === 'inhouse' ? 'show active' : '' }}" id="inhouse-pane" role="tabpanel">
                                    <div class="p-1">
                                        <table class="table table-tnd compact-list-table mb-0" id="inhouseVerificationTable" style="width:100%;">
                                            <thead>
                                                <tr>
                                                    <th class="ps-2">SESSION &amp; TRAINING</th>
                                                    <th class="text-center" style="width: 85px;">PENDING</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($inhouseList as $s)
                                                <tr class="clickable-row session-row" data-trs="{{ $s->TRS }}" data-url="{{ route('training.verification.session.workbench', $s->TRS) }}">
                                                    <td class="ps-2">
                                                        <div class="d-flex align-items-center justify-content-between">
                                                            <span class="font-weight-bold font-monospace text-primary" style="font-size: 10px;">{{ $s->TRS }}</span>
                                                            <span class="badge" style="background: #0d9488; color: #fff; font-size: 8px; padding: 2px 5px; font-weight: 800;">IN-HOUSE (EXT)</span>
                                                        </div>
                                                        <div style="color: #0f172a; font-size: 11px; font-weight: 800; margin-top: 1px; line-height: 1.2;">{{ Str::limit($s->TName, 32) }}</div>
                                                        <div class="mt-1" style="font-size: 9.5px; line-height: 1.2;">
                                                            <span class="font-weight-bold text-dark"><i class="bi bi-person-workspace" style="color: #0d9488; font-size: 10px;"></i> {{ $s->Trainer ?: 'External Trainer' }}</span>
                                                        </div>
                                                        <div class="d-flex align-items-center mt-0.5" style="gap: 5px; font-size: 8.5px;">
                                                            <span class="badge badge-success px-1.5 py-0.5 font-weight-extrabold" style="font-size: 8px; background: #0d9488; color: #fff;">
                                                                <i class="bi bi-check-circle-fill"></i> ATTENDANCE VERIFIED
                                                            </span>
                                                            <span class="text-muted font-weight-bold">
                                                                <i class="bi bi-calendar2-check text-secondary"></i> {{ \Carbon\Carbon::parse($s->TSDate)->format('d M Y') }}
                                                            </span>
                                                        </div>
                                                    </td>
                                                    <td class="text-center align-middle">
                                                        <span class="badge" style="font-size: 11px; font-weight: 800; background: #0d9488; color: #fff; border-radius: 4px; padding: 3px 8px;">{{ $s->pending_count }}</span>
                                                        <div style="font-size: 8.5px; font-weight: 700; color: #64748b; margin-top: 3px;">PENDING</div>
                                                    </td>
                                                </tr>
                                                @empty
                                                <tr>
                                                    <td colspan="2" class="text-center py-5 text-muted">
                                                        <i class="bi bi-check-all text-success" style="font-size: 2.5rem; opacity: 0.5;"></i>
                                                        <div class="font-weight-bold mt-2" style="font-size: 11px; color: #000000;">All In-House (Ext) Sessions Verified</div>
                                                    </td>
                                                </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- TAB 2: Latihan bersama Kuiz (sesi HR_0026) -->
                                <div class="tab-pane fade {{ $activeTab === 'quiz' ? 'show active' : '' }}" id="quiz-pane" role="tabpanel">
                                    <div class="p-1">
                                        <table class="table table-tnd compact-list-table mb-0" id="quizVerificationTable" style="width:100%;">
                                            <thead>
                                                <tr>
                                                    <th class="ps-2">SESSION &amp; TRAINING</th>
                                                    <th class="text-center" style="width: 85px;">PENDING</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($quizSessions as $s)
                                                <tr class="clickable-row session-row" data-trs="{{ $s->TRS }}" data-url="{{ route('training.verification.session.workbench', $s->TRS) }}">
                                                    <td class="ps-2">
                                                        <div class="font-weight-bold" style="font-size: 10px; font-family: monospace; color: #0284c7;">{{ $s->TRS }}</div>
                                                        <div style="color: #0f172a; font-size: 11px; font-weight: 800; margin-top: 1px;">{{ Str::limit($s->TName, 30) }}</div>
                                                        <div class="small text-muted mt-1" style="font-size: 9.5px;">
                                                            {{ \Carbon\Carbon::parse($s->TSDate)->format('d M Y') }}
                                                            @if($s->TEE_Status === 'Yes') &bull; <span style="color: #dc2626; font-weight: 700;">TEE REQ.</span> @endif
                                                        </div>
                                                    </td>
                                                    <td class="text-center align-middle">
                                                        <span class="badge badge-info" style="font-size: 11px; font-weight: 800; background: #0284c7; color: #fff; border-radius: 4px; padding: 3px 8px;">{{ $s->pending_count }}</span>
                                                        <div style="font-size: 8.5px; font-weight: 700; color: #64748b; margin-top: 3px;">PENDING</div>
                                                    </td>
                                                </tr>
                                                @empty
                                                <tr>
                                                    <td colspan="2" class="text-center py-5 text-muted">
                                                        <i class="bi bi-check-all text-success" style="font-size: 2.5rem; opacity: 0.5;"></i>
                                                        <div class="font-weight-bold mt-2" style="font-size: 11px; color: #000000;">All Training Sessions Verified</div>
                                                    </td>
                                                </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- TAB 3: Pemerhatian Di Tempat Kerja OJT (sesi HR_0026) -->
                                <div class="tab-pane fade {{ $activeTab === 'ojt' ? 'show active' : '' }}" id="ojt-pane" role="tabpanel">
                                    <div class="p-1">
                                        <table class="table table-tnd compact-list-table mb-0" id="ojtVerificationTable" style="width:100%;">
                                            <thead>
                                                <tr>
                                                    <th class="ps-2">SESSION &amp; TRAINING</th>
                                                    <th class="text-center" style="width: 85px;">PENDING</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($ojtSessions as $s)
                                                <tr class="clickable-row session-row" data-trs="{{ $s->TRS }}" data-url="{{ route('training.verification.session.workbench', $s->TRS) }}">
                                                    <td class="ps-2">
                                                        <div class="d-flex align-items-center justify-content-between">
                                                            <span class="font-weight-bold font-monospace text-primary" style="font-size: 10px;">{{ $s->TRS }}</span>
                                                            @if(!empty($s->OJTNo) && $s->OJTNo !== 'N/A')
                                                                <span class="badge badge-light border text-dark font-monospace" style="font-size: 8.5px; padding: 1px 4px;">{{ $s->OJTNo }}</span>
                                                            @endif
                                                        </div>
                                                        <div style="color: #0f172a; font-size: 11px; font-weight: 800; margin-top: 1px; line-height: 1.2;">{{ Str::limit($s->TName, 32) }}</div>
                                                        
                                                        <!-- Pegawai Atasan & Keputusan Pemerhatian OJT -->
                                                        <div class="mt-1" style="font-size: 9.5px; line-height: 1.2;">
                                                            <span class="font-weight-bold text-dark" title="Evaluated by Superior">
                                                                <i class="bi bi-person-check-fill text-primary" style="font-size: 10px;"></i>
                                                                {{ $s->supervisor_name ?? 'Supervisor Evaluated' }}
                                                            </span>
                                                        </div>
                                                        <div class="d-flex align-items-center mt-0.5" style="gap: 5px; font-size: 8.5px;">
                                                            <span class="badge badge-success px-1.5 py-0.5 font-weight-extrabold" style="font-size: 8px; letter-spacing: 0.2px;">
                                                                <i class="bi bi-check-circle-fill"></i> {{ $s->observation_result ?? 'COMPETENT' }}
                                                            </span>
                                                            <span class="text-muted font-weight-bold">
                                                                <i class="bi bi-calendar2-check text-secondary"></i> {{ $s->evaluation_date ?? \Carbon\Carbon::parse($s->TSDate)->format('d M Y') }}
                                                            </span>
                                                        </div>
                                                    </td>
                                                    <td class="text-center align-middle">
                                                        <span class="badge" style="font-size: 11px; font-weight: 800; background: #004085; color: #fff; border-radius: 4px; padding: 3px 8px;">{{ $s->pending_count }}</span>
                                                        <div style="font-size: 8.5px; font-weight: 700; color: #64748b; margin-top: 3px;">PENDING</div>
                                                    </td>
                                                </tr>
                                                @empty
                                                <tr>
                                                    <td colspan="2" class="text-center py-5 text-muted">
                                                        <i class="bi bi-check-all text-success" style="font-size: 2.5rem; opacity: 0.5;"></i>
                                                        <div class="font-weight-bold mt-2" style="font-size: 11px; color: #000000;">All OJT Sessions Verified</div>
                                                    </td>
                                                </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- TAB 4: Semakan Keberkesanan TEE -->
                                <div class="tab-pane fade {{ $activeTab === 'tee' ? 'show active' : '' }}" id="tee-pane" role="tabpanel">
                                    <div class="p-1">
                                        <table class="table table-tnd compact-list-table mb-0" id="teeVerificationTable" style="width:100%;">
                                            <thead>
                                                <tr>
                                                    <th class="ps-2">REF &amp; TRAINEE</th>
                                                    <th class="text-center" style="width: 90px;">RATING</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($teeList as $e)
                                                <tr class="clickable-row tee-row" data-teid="{{ $e->teid }}" data-url="{{ route('evaluations.evaluate', $e->teid) }}?mode=tnd_review&ajax=1">
                                                    <td class="ps-2">
                                                        <div class="font-weight-bold text-info" style="font-size: 11px;">{{ $e->refnum }}</div>
                                                        <div style="color: #0f172a; font-size: 11px; margin-top: 2px;">
                                                            <strong style="color: #000000;">{{ $e->empno }}</strong> <span class="text-muted mx-1">|</span> <span class="text-uppercase text-dark font-weight-bold" style="font-size: 10.5px;">{{ Str::limit($e->fullname, 22) }}</span>
                                                        </div>
                                                        <div class="small text-muted text-truncate mt-1" style="max-width: 230px; font-size: 10px;">{{ $e->topic }}</div>
                                                    </td>
                                                    <td class="text-center align-middle">
                                                        @php
                                                            $score = $e->totaleffective;
                                                            $badgeClass = $score >= 5 ? 'badge-success' : 'badge-danger';
                                                        @endphp
                                                        <span class="badge {{ $badgeClass }} px-2 py-1" style="font-size: 9px; font-weight: 700;">{{ $score }} / 10</span>
                                                        <div style="font-size: 8.5px; font-weight: 800; margin-top: 4px;" class="{{ $score >= 5 ? 'text-success' : 'text-danger' }}">
                                                            {{ $score >= 5 ? 'EFFECTIVE' : 'NOT EFFECTIVE' }}
                                                        </div>
                                                        <div class="xx-small text-muted mt-1" style="font-size: 8px;">{{ \Carbon\Carbon::parse($e->dtevaluate)->format('d/m/y') }}</div>
                                                    </td>
                                                </tr>
                                                @empty
                                                <tr>
                                                    <td colspan="2" class="text-center py-5 text-muted">
                                                        <i class="bi bi-check-all text-success" style="font-size: 2.5rem; opacity: 0.5;"></i>
                                                        <div class="font-weight-bold mt-2" style="font-size: 11px; color: #000000;">All TEE Verified</div>
                                                    </td>
                                                </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                            </div>
                        </div>

                        <!-- Listview Footer for Verification Queue (Free Scroll - All Tabs) -->
                        <div class="p-2 border-top d-flex align-items-center justify-content-between flex-shrink-0" style="height: 42px; min-height: 42px; background-color: #f8fafc !important; border-color: #cbd5e1 !important; box-sizing: border-box;">
                            <div class="d-flex align-items-center text-muted" style="gap: 6px;">
                                <i class="bi bi-folder2-open text-primary" style="font-size: 14px;"></i>
                                <span class="text-secondary font-weight-bold" id="lblTabScrollHint" style="font-size: 11px; letter-spacing: 0.2px;">Free Scroll Sessions</span>
                            </div>
                            <div>
                                <span class="badge font-weight-bold px-2 py-1" id="lblQueueTabBadge" style="font-size: 10px; letter-spacing: 0.3px; background-color: #004085 !important; color: #ffffff;">
                                    <span id="lblQueueTabCount">{{ $inhouseList->count() }}</span> <span id="lblQueueTabUnit">SESSIONS</span>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- LAJUR KANAN: Borang Semakan Terperinci (Pembahagian 60% / hg10-col-right) -->
        <div class="col-12 hg10-col-right">
            <div class="card detail-container">
                <!-- Pengepala Kad Kecerunan HG15 -->
                <div class="sap-card-header">
                    <div class="sap-card-title">
                        <i class="bi bi-file-earmark-check-fill text-info"></i>
                        <span>FINAL VERIFICATION REVIEW &bull; TnD AUDIT WORKBENCH</span>
                    </div>
                    <span class="badge badge-info" style="font-size: 10px; background-color: #0284c7; color: #ffffff; font-weight: 800; border-radius: 4px; padding: 3px 8px; letter-spacing: 0.3px;">
                        GAMP 5 COMPLIANT
                    </span>
                </div>

                <!-- Permukaan Meja dengan Kertas Putih Padu (HG06 Standard: p-2) -->
                <div class="card-body p-2 overflow-auto" id="detail-panel" style="flex: 1 1 auto; background: #f8fafc;">
                    
                    <!-- Pemegang Tempat Lalai Dinamik -->
                    @if($activeTab === 'inhouse')
                        <div class="card shadow-sm mx-auto my-5 p-5 text-center" id="detail-placeholder" style="max-width: 520px; background: #ffffff !important; border: 1px solid #cbd5e1 !important; border-radius: 4px;">
                            <div class="mb-3">
                                <span style="display: inline-flex; align-items: center; justify-content: center; width: 64px; height: 64px; border-radius: 50%; background: #f0fdfa; border: 2px solid #5eead4;">
                                    <i class="bi bi-building-check" style="font-size: 30px; color: #0d9488;"></i>
                                </span>
                            </div>
                            <h5 class="font-weight-extrabold mb-2" style="font-size: 14px; letter-spacing: 0.3px; color: #000000 !important;">SELECT AN IN-HOUSE (EXT) RECORD TO VERIFY</h5>
                            <p class="small mb-0" style="color: #475569; font-weight: 500; font-size: 11.5px; line-height: 1.5;">
                                Click on an In-House External Trainer session from the left queue to load the participant list and execute TnD final verification.
                            </p>
                        </div>
                    @elseif($activeTab === 'quiz')
                        <div class="card shadow-sm mx-auto my-5 p-5 text-center" id="detail-placeholder" style="max-width: 520px; background: #ffffff !important; border: 1px solid #cbd5e1 !important; border-radius: 4px;">
                            <div class="mb-3">
                                <span style="display: inline-flex; align-items: center; justify-content: center; width: 64px; height: 64px; border-radius: 50%; background: #eff6ff; border: 2px solid #93c5fd;">
                                    <i class="bi bi-journal-check" style="font-size: 30px; color: #0284c7;"></i>
                                </span>
                            </div>
                            <h5 class="font-weight-extrabold mb-2" style="font-size: 14px; letter-spacing: 0.3px; color: #000000 !important;">SELECT A TRAINING SESSION TO VERIFY</h5>
                            <p class="small mb-0" style="color: #475569; font-weight: 500; font-size: 11.5px; line-height: 1.5;">
                                Click on a Training / Quiz session from the left queue to load the participant list and execute TnD final verification.
                            </p>
                        </div>
                    @elseif($activeTab === 'tee')
                        <div class="card shadow-sm mx-auto my-5 p-5 text-center" id="detail-placeholder" style="max-width: 520px; background: #ffffff !important; border: 1px solid #cbd5e1 !important; border-radius: 4px;">
                            <div class="mb-3">
                                <span style="display: inline-flex; align-items: center; justify-content: center; width: 64px; height: 64px; border-radius: 50%; background: #eff6ff; border: 2px solid #93c5fd;">
                                    <i class="bi bi-chat-left-text-fill" style="font-size: 30px; color: #004085;"></i>
                                </span>
                            </div>
                            <h5 class="font-weight-extrabold mb-2" style="font-size: 14px; letter-spacing: 0.3px; color: #000000 !important;">SELECT A TEE RECORD TO VERIFY</h5>
                            <p class="small mb-0" style="color: #475569; font-weight: 500; font-size: 11.5px; line-height: 1.5;">
                                Please select a TEE record from the left queue to load the completed training effectiveness evaluation form and execute TnD verification.
                            </p>
                        </div>
                    @else
                        <div class="card shadow-sm mx-auto my-5 p-5 text-center" id="detail-placeholder" style="max-width: 520px; background: #ffffff !important; border: 1px solid #cbd5e1 !important; border-radius: 4px;">
                            <div class="mb-3">
                                <span style="display: inline-flex; align-items: center; justify-content: center; width: 64px; height: 64px; border-radius: 50%; background: #eff6ff; border: 2px solid #93c5fd;">
                                    <i class="bi bi-clipboard-check-fill" style="font-size: 30px; color: #004085;"></i>
                                </span>
                            </div>
                            <h5 class="font-weight-extrabold mb-2" style="font-size: 14px; letter-spacing: 0.3px; color: #000000 !important;">SELECT AN OJT RECORD TO VERIFY</h5>
                            <p class="small mb-0" style="color: #475569; font-weight: 500; font-size: 11.5px; line-height: 1.5;">
                                Please select an OJT Observation record from the left queue to load its completed practical assessment details and execute TnD verification.
                            </p>
                        </div>
                    @endif

                </div>
            </div>
        </div>
    </div>

    <!-- Modal Kejayaan Statik -->
    <div class="modal fade modal-border-success" id="postFinalizeModal" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static" data-keyboard="false">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content shadow-2xl" style="background: #0f172a !important; color: #ffffff !important; border: 2px solid #22c55e !important; border-radius: 12px; box-shadow: 0 20px 40px rgba(0,0,0,0.5);">
                <div class="modal-header py-3 px-4" style="border-bottom: 1px solid #1e293b; background: #090d16;">
                    <h5 class="modal-title font-weight-bold text-white d-flex align-items-center mb-0" style="font-size: 1rem;">
                        <i class="bi bi-patch-check-fill text-success mr-2.5" style="font-size: 1.25rem;"></i> Verification Complete
                    </h5>
                </div>
                <div class="modal-body py-4 px-4 text-center">
                    <div class="mb-3">
                        <div style="width: 68px; height: 68px; background: rgba(34, 197, 94, 0.15); border: 2px solid #22c55e; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; box-shadow: 0 0 20px rgba(34, 197, 94, 0.25);">
                            <i class="bi bi-check-circle-fill" style="font-size: 34px; color: #22c55e;"></i>
                        </div>
                    </div>
                    <h5 class="font-weight-extrabold mb-3 text-white" style="font-size: 1.2rem; letter-spacing: -0.3px;">Record Verified &amp; Closed</h5>
                    <p style="font-size: 0.875rem; color: #e2e8f0 !important; line-height: 1.6; font-weight: 500;" class="mb-0 px-2">
                        The <span id="success-type-display" style="color: #38bdf8 !important; font-weight: 800;"></span> (<strong id="success-refnum-display" style="color: #fbbf24 !important; font-weight: 800; font-family: monospace;"></strong>) has been successfully verified and recorded as official training history by Training &amp; Development.
                    </p>
                </div>
                <div class="modal-footer flex-column p-4" style="gap: 10px; border-top: 1px solid #1e293b; background: #090d16;">
                    <button type="button" id="btn-preview-final" class="btn btn-primary btn-block py-2.5 font-weight-bold" style="border-radius: 6px; font-size: 12px; letter-spacing: 0.3px;">
                        <i class="bi bi-eye mr-2"></i> PREVIEW FINAL DOCUMENT
                    </button>
                    <a href="" id="btn-print-pdf-link" target="_blank" class="btn btn-secondary btn-block py-2.5 font-weight-bold text-center" style="border-radius: 6px; font-size: 12px; letter-spacing: 0.3px;">
                        <i class="bi bi-file-earmark-pdf mr-2"></i> PRINT DOCUMENT TO PDF
                    </a>
                    <button type="button" class="btn btn-success btn-block py-2.5 font-weight-bold text-center" data-dismiss="modal" style="border-radius: 6px; font-size: 12px; letter-spacing: 0.3px;">
                        <i class="bi bi-list-check mr-2"></i> RETURN TO SCREEN
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Pratonton Dokumen Penuh -->
    <div class="modal fade modal-obsidian" id="finalPreviewModal" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static">
        <div class="modal-dialog modal-xl modal-dialog-centered" role="document" style="max-width: 90vw;">
            <div class="modal-content shadow-2xl" style="background-color: #0b0f19 !important; border: 1px solid #1e293b !important; height: 90vh;">
                <div class="modal-header py-2.5 px-4" style="background: #0f172a; border-bottom: 1px solid #334155;">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-file-earmark-text-fill text-info fs-5"></i>
                        <h6 class="modal-title font-weight-bold text-white mb-0" style="font-size: 14px;">
                            FINAL DOCUMENT PREVIEW &mdash; <span id="preview-refnum-display" class="text-warning font-mono"></span>
                        </h6>
                    </div>
                    <button type="button" class="close text-white" id="close-final-preview" style="opacity: 0.8;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-0 bg-dark position-relative overflow-hidden" style="height: calc(90vh - 110px);">
                    <iframe id="final-preview-iframe" src="" style="width:100%; height:100%; border:none;" title="Final Evaluation Document Preview"></iframe>
                </div>
                <div class="modal-footer py-2 px-4 d-flex justify-content-between" style="background: #0f172a; border-top: 1px solid #334155;">
                    <span class="small text-muted font-italic">Official Training &amp; Development Record View</span>
                    <button type="button" class="btn btn-secondary btn-sm px-4 font-weight-bold" id="btn-cancel-preview">
                        <i class="bi bi-x-lg mr-1"></i> Close Preview
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
window.inhousePlaceholderHtml = `
    <div class="card shadow-sm mx-auto my-5 p-5 text-center" style="max-width: 520px; background: #ffffff !important; border: 1px solid #cbd5e1 !important; border-radius: 4px;">
        <div class="mb-3">
            <span style="display: inline-flex; align-items: center; justify-content: center; width: 64px; height: 64px; border-radius: 50%; background: #f0fdfa; border: 2px solid #5eead4;">
                <i class="bi bi-building-check" style="font-size: 30px; color: #0d9488;"></i>
            </span>
        </div>
        <h5 class="font-weight-extrabold mb-2" style="font-size: 14px; letter-spacing: 0.3px; color: #000000 !important;">SELECT AN IN-HOUSE (EXT) RECORD TO VERIFY</h5>
        <p class="small mb-0" style="color: #475569; font-weight: 500; font-size: 11.5px; line-height: 1.5;">
            Click on an In-House External Trainer session from the left queue to load the participant list and execute TnD final verification.
        </p>
    </div>
`;

window.ojtPlaceholderHtml = `
    <div class="card shadow-sm mx-auto my-5 p-5 text-center" style="max-width: 520px; background: #ffffff !important; border: 1px solid #cbd5e1 !important; border-radius: 4px;">
        <div class="mb-3">
            <span style="display: inline-flex; align-items: center; justify-content: center; width: 64px; height: 64px; border-radius: 50%; background: #fffbeb; border: 2px solid #fcd34d;">
                <i class="bi bi-clipboard-check-fill" style="font-size: 30px; color: #d97706;"></i>
            </span>
        </div>
        <h5 class="font-weight-extrabold mb-2" style="font-size: 14px; letter-spacing: 0.3px; color: #000000 !important;">SELECT AN OJT SESSION TO VERIFY</h5>
        <p class="small mb-0" style="color: #475569; font-weight: 500; font-size: 11.5px; line-height: 1.5;">
            Click on an OJT Observation session from the left queue to load the participant list and execute TnD final verification.
        </p>
    </div>
`;

window.quizPlaceholderHtml = `
    <div class="card shadow-sm mx-auto my-5 p-5 text-center" style="max-width: 520px; background: #ffffff !important; border: 1px solid #cbd5e1 !important; border-radius: 4px;">
        <div class="mb-3">
            <span style="display: inline-flex; align-items: center; justify-content: center; width: 64px; height: 64px; border-radius: 50%; background: #eff6ff; border: 2px solid #93c5fd;">
                <i class="bi bi-journal-check" style="font-size: 30px; color: #0284c7;"></i>
            </span>
        </div>
        <h5 class="font-weight-extrabold mb-2" style="font-size: 14px; letter-spacing: 0.3px; color: #000000 !important;">SELECT A TRAINING SESSION TO VERIFY</h5>
        <p class="small mb-0" style="color: #475569; font-weight: 500; font-size: 11.5px; line-height: 1.5;">
            Click on a Training / Quiz session from the left queue to load the participant list and execute TnD final verification.
        </p>
    </div>
`;

window.teePlaceholderHtml = `
    <div class="card shadow-sm mx-auto my-5 p-5 text-center" style="max-width: 520px; background: #ffffff !important; border: 1px solid #cbd5e1 !important; border-radius: 4px;">
        <div class="mb-3">
            <span style="display: inline-flex; align-items: center; justify-content: center; width: 64px; height: 64px; border-radius: 50%; background: #eff6ff; border: 2px solid #93c5fd;">
                <i class="bi bi-chat-left-text-fill" style="font-size: 30px; color: #004085;"></i>
            </span>
        </div>
        <h5 class="font-weight-extrabold mb-2" style="font-size: 14px; letter-spacing: 0.3px; color: #000000 !important;">SELECT A TEE RECORD TO VERIFY</h5>
        <p class="small mb-0" style="color: #475569; font-weight: 500; font-size: 11.5px; line-height: 1.5;">
            Please select a TEE record from the left queue to load the completed training effectiveness evaluation form and execute TnD verification.
        </p>
    </div>
`;

window.switchVerificationTab = function(tabId) {
    $('.clickable-row').removeClass('selected-row');
    $('.btn-hg10-tab').removeClass('active');
    $('#' + tabId).addClass('active');

    var paneId = tabId.replace('-tab', '-pane');
    $('.tab-pane').removeClass('show active');
    $('#' + paneId).addClass('show active');

    // Terapkan penapis semasa ke atas tab yang baru diaktifkan
    var filterVal = ($('#filterSessionInput').val() || '').toLowerCase().trim();
    if (filterVal) {
        $('#' + paneId).find('tbody tr').each(function() {
            var text = $(this).text().toLowerCase();
            $(this).toggle(text.indexOf(filterVal) > -1);
        });
    } else {
        $('#' + paneId).find('tbody tr').show();
    }

    var placeholders = {
        'inhouse-tab': window.inhousePlaceholderHtml,
        'quiz-tab'   : window.quizPlaceholderHtml,
        'ojt-tab'    : window.ojtPlaceholderHtml,
        'tee-tab'    : window.teePlaceholderHtml,
    };
    var html = placeholders[tabId] || window.inhousePlaceholderHtml;
    var panel = document.getElementById('detail-panel');
    if (panel) {
        $(panel).css({'overflow': 'auto', 'display': 'block'});
        panel.innerHTML = html;
    }

    if (typeof window.updateQueueFooterCount === 'function') {
        window.updateQueueFooterCount();
    }
};

$(document).ready(function() {
    function getActivePlaceholderHtml(activeTabId) {
        var activeTab = activeTabId || $('.btn-hg10-tab.active').attr('id') || 'inhouse-tab';
        if (activeTab === 'inhouse-tab') return window.inhousePlaceholderHtml;
        if (activeTab === 'quiz-tab')    return window.quizPlaceholderHtml;
        if (activeTab === 'tee-tab')     return window.teePlaceholderHtml;
        return window.ojtPlaceholderHtml;
    }

    window.updateQueueFooterCount = function() {
        var activeTab = $('.btn-hg10-tab.active').attr('id') || 'inhouse-tab';
        var activePane = $('.tab-pane.active');
        var totalRows = activePane.find('tbody tr.clickable-row').length;
        var visibleRows = activePane.find('tbody tr.clickable-row:visible').length;
        var filterVal = ($('#filterSessionInput').val() || '').trim();
        var isFiltered = filterVal.length > 0;
        var unit = activeTab === 'tee-tab' ? 'EVALUATIONS' : 'SESSIONS';

        if (isFiltered) {
            $('#lblQueueTabCount').text(visibleRows + ' / ' + totalRows);
            $('#lblTabScrollHint').text('Filtered (' + visibleRows + ' of ' + totalRows + ')');
        } else {
            $('#lblQueueTabCount').text(totalRows);
            $('#lblTabScrollHint').text(activeTab === 'tee-tab' ? 'Free Scroll Evaluations' : 'Free Scroll Sessions');
        }
        $('#lblQueueTabUnit').text(unit);
    };

    updateQueueFooterCount();

    // Pastikan kotak carian penapis tidak diisi secara automatik oleh browser (cth: C2535)
    function clearFilterAutofill() {
        var $input = $('#filterSessionInput');
        if ($input.length) {
            var val = ($input.val() || '').trim();
            var authEmp = '{{ trim(auth()->user()->EmpNo ?? "") }}';
            if (val.toUpperCase() === 'C2535' || (authEmp && val.toUpperCase() === authEmp.toUpperCase())) {
                $input.val('');
                $input.trigger('keyup');
            }
        }
    }
    clearFilterAutofill();
    setTimeout(clearFilterAutofill, 50);
    setTimeout(clearFilterAutofill, 200);
    setTimeout(clearFilterAutofill, 600);

    $('#filterSessionInput').on('focus', function() {
        var val = ($(this).val() || '').trim();
        var authEmp = '{{ trim(auth()->user()->EmpNo ?? "") }}';
        if (val.toUpperCase() === 'C2535' || (authEmp && val.toUpperCase() === authEmp.toUpperCase())) {
            $(this).val('');
            $(this).trigger('keyup');
        }
    });

    // Penapis Pantas Baris Giliran (Quick Filter Queue)
    $('#filterSessionInput').on('keyup', function() {
        var val = $(this).val().toLowerCase().trim();
        var activePane = $('.tab-pane.active');
        activePane.find('tbody tr').each(function() {
            var text = $(this).text().toLowerCase();
            $(this).toggle(text.indexOf(val) > -1);
        });
        if (typeof window.updateQueueFooterCount === 'function') {
            window.updateQueueFooterCount();
        }
    });

    // Kendalikan Klik Baris Lajur Kiri
    $(document).on('click', '.clickable-row', function() {
        var row = $(this);
        var isSession = row.hasClass('session-row');  // Sesi OJT, Kuiz atau In-House Ext daripada HR_0026
        var isTee = row.hasClass('tee-row');           // TEE daripada te_0001
        var url = row.data('url');

        // Gunakan status baris aktif
        $('.clickable-row').removeClass('selected-row');
        row.addClass('selected-row');

        if (typeof window.startProcessing === 'function') {
            window.startProcessing('LOADING RECORD DETAILS...', 'Securing document data sheet...');
        }

        // Penunjuk pemuatan (spinner)
        $('#detail-panel').html(`
            <div class="text-center py-5 my-5">
                <div class="spinner-border text-warning" role="status" style="width: 3.5rem; height: 3.5rem; border-width: 4px;">
                    <span class="sr-only">Loading...</span>
                </div>
                <h6 class="mt-3 text-muted font-weight-bold">Retrieving Record Details...</h6>
                <p class="xx-small text-muted">Securing document data sheet</p>
            </div>
        `);

        if (isSession) {
            // Meja kerja sesi: AJAX GET mengembalikan HTML yang telah dirender
            $.get(url, function(html) {
                $('#detail-panel').css({'overflow': 'hidden', 'display': 'flex', 'flex-direction': 'column'}).html(html);
                if (window.stopProcessing) window.stopProcessing();
            }).fail(function() {
                if (window.stopProcessing) window.stopProcessing();
                appAlert('Could not retrieve session workbench. Please verify your connection.', 'danger');
                $('#detail-panel').css({'overflow': 'auto', 'display': 'block'}).html(getActivePlaceholderHtml());
            });
        } else {
            // Rekod TEE: AJAX GET mengembalikan HTML borang penilaian
            $.get(url, function(html) {
                $('#detail-panel').css({'overflow-y': 'auto', 'display': 'block'}).html(html);
                initializeRemarksField();
                if (window.stopProcessing) window.stopProcessing();
            }).fail(function() {
                if (window.stopProcessing) window.stopProcessing();
                appAlert('Could not retrieve evaluation sheet. Please verify your connection.', 'danger');
                $('#detail-panel').css({'overflow': 'auto', 'display': 'block'}).html(getActivePlaceholderHtml());
            });
        }
    });

    // Mulakan/Normalkan medan catatan T&D semasa muatan AJAX
    function initializeRemarksField() {
        const tndRemarksField = document.getElementById('tnd-remarks-field');
        if (tndRemarksField) {
            const defaultRemark = tndRemarksField.dataset.defaultRemark || 'Verified by Training & Development Department';
            const legacyDefaultRemark = tndRemarksField.dataset.legacyDefaultRemark || 'Review and close by Training & Development Department';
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
    }

    // Pintas Penghantaran AJAX
    $(document).on('submit', '#verify-form', function(e) {
        e.preventDefault();
        const form = $(this);
        const teid = form.data('teid');
        const btn = form.find('button[type="submit"]');

        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-2"></span> PROCESSING VERIFICATION...');

        $.ajax({
            url: form.attr('action'),
            method: 'POST',
            data: form.serialize(),
            success: function(resp) {
                // Tunjukkan modal penyiapan dengan jenis penilaian OJT / TEE yang jelas
                showSuccessModal(resp.teid, resp.refnum, resp.eval_type);

                // Buang baris disahkan secara dinamik daripada DataTable dan lukis semula
                const activeTab = $('.btn-hg10-tab.active').attr('id');
                const tableId = activeTab === 'ojt-tab' ? '#ojtVerificationTable' : '#teeVerificationTable';
                const rowToRemove = $(`${tableId} tr[data-teid="${resp.teid}"]`);

                if (rowToRemove.length) {
                    if ($.fn.DataTable && $.fn.DataTable.isDataTable(tableId)) {
                        $(tableId).DataTable().row(rowToRemove).remove().draw(false);
                    } else {
                        rowToRemove.remove();
                    }
                    if (typeof window.updateQueueFooterCount === 'function') {
                        window.updateQueueFooterCount();
                    }
                }

                // Tetapkan semula paparan butiran kepada pemegang tempat
                $('#detail-panel').css({'overflow': 'auto', 'display': 'block'}).html(getActivePlaceholderHtml());
            },
            error: function() {
                appAlert('An error occurred while verifing the record. Please try again.', 'danger');
                btn.prop('disabled', false).html('<i class="bi bi-check-circle-fill mr-2"></i> OFFICIALLY VERIFY & CLOSE RECORD');
            }
        });
    });

    // Modal kejayaan pengesahan dinamik
    function showSuccessModal(teid, refnum, evalType) {
        let typeText = evalType;
        if (!typeText) {
            const activeTab = $('.nav-tabs .active').attr('id');
            const isOjtTab = activeTab === 'ojt-tab';
            typeText = (isOjtTab || (refnum && refnum.startsWith('OJT'))) 
                ? 'On-The-Job (OJT) Observation Assessment' 
                : '6-Month TEE Evaluation';
        }
        $('#success-type-display').text(typeText);
        $('#success-refnum-display').text(refnum);
        $('#preview-refnum-display').text(refnum);
        
        const printUrl = '/evaluations/' + teid + '/print';
        $('#btn-print-pdf-link').attr('href', printUrl);
        $('#final-preview-iframe').attr('src', printUrl);

        // Tunjukkan modal selepas pemuktamadan
        $('#postFinalizeModal').modal('show');
    }

    // Sambungkan pengendali acara di dalam modal kejayaan
    $(document).on('click', '#btn-preview-final', function() {
        $('#postFinalizeModal').modal('hide');
        setTimeout(() => {
            $('#finalPreviewModal').modal('show');
        }, 400);
    });

    $(document).on('click', '#close-final-preview, #btn-cancel-preview', function() {
        $('#finalPreviewModal').modal('hide');
        setTimeout(() => {
            $('#postFinalizeModal').modal('show');
        }, 400);
    });

    // Mulakan jadual sesi dengan Free Scrolling (Tiada Pagination)
    $('#inhouseVerificationTable, #teeVerificationTable, #ojtVerificationTable, #quizVerificationTable').each(function() {
        if ($.fn.DataTable && $.fn.DataTable.isDataTable(this)) {
            $(this).DataTable().destroy();
        }
        if ($.fn.DataTable) {
            $(this).DataTable({
                "paging": false,
                "info": false,
                "searching": false,
                "lengthChange": false,
                "order": [],
                "dom": 'rt'
            });
        }
    });

    // Kira semula dimensi DataTable dan kemas kini pemegang tempat semasa menukar tab (diwakilkan pada dokumen)
    $(document).on('shown.bs.tab', 'a[data-toggle="tab"]', function (e) {
        $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
        
        // Kosongkan status aktif baris yang dipilih
        $('.clickable-row').removeClass('selected-row');

        // Tetapkan semula paparan butiran kepada pemegang tempat tab aktif yang betul
        const activeTabId = $(e.currentTarget).attr('id');
        $('#detail-panel').css({'overflow': 'auto', 'display': 'block'}).html(getActivePlaceholderHtml(activeTabId));
    });
    // Sync Attendance & Quiz Results from AINEdu (HG10 TND Task Panel)
    window.syncAinEduWorkbench = function(trs) {
        if (!trs) return;
        const btn = $('#btnSyncAinEduWorkbench');
        const originalHtml = btn.html();
        btn.prop('disabled', true).html('<i class="bi bi-arrow-repeat spin mr-1"></i> Syncing...');

        $.ajax({
            url: `{{ url('/api/training/session') }}/${encodeURIComponent(trs)}/sync-ainedu`,
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(res) {
                btn.prop('disabled', false).html(originalHtml);
                if (res.success) {
                    appAlert(res.message, 'success');
                    // Reload session workbench
                    const activeRow = $('.clickable-row.selected-row');
                    if (activeRow.length) {
                        activeRow.trigger('click');
                    } else {
                        $.get("{{ url('/training/verification/session') }}/" + encodeURIComponent(trs) + "/workbench", function(html) {
                            $('#detail-panel').html(html);
                        });
                    }
                } else {
                    appAlert(res.message || 'Sync failed.', 'danger');
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html(originalHtml);
                const msg = xhr.responseJSON ? xhr.responseJSON.message : 'Failed to communicate with AINEdu.';
                appAlert(msg, 'danger');
            }
        });
    };
});
</script>
@endsection
