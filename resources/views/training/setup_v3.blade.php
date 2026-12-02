@extends('layouts.app')

@section('title', 'Quiz Builder (v3) — ' . $trs)

@section('styles')
<style>
    :root {
        --pb:        #004085;
        --pb-lite:   #004085;
        --pb-bg:     #f0f9ff;
        --pb-bdr:    #94a3b8;
        --pb-sha:    rgba(0,64,133,.18);
        --red:       #dc2626;
        --green:     #15803d;
        --green-bg:  #f0fdf4;
        --green-bdr: #15803d;
        --green-sha: rgba(21,128,61,.20);
        --amber:     #b45309;
        --teal:      #0f766e;
        --slate:     #0f172a;
        --surface:   #ffffff;
        --card-bdr:  #cbd5e1;
    }

    body {
        background: #f1f5f9 !important;
        color: #0f172a !important;
    }

    /* ── MASTER LAYOUT (Susun Atur Utama) ────────────────────────── */
    .v3-shell {
        display: grid;
        grid-template-columns: 560px 1fr;
        gap: 14px;
        height: calc(100vh - 105px);
        min-height: 660px;
    }

    /* ── SIDEBAR (Bar Sisi Kiri) ─────────────────────────────────── */
    .v3-sidebar {
        display: flex;
        flex-direction: column;
        gap: 10px;
        overflow-y: auto;
        padding-right: 2px;
    }

    .v3-card {
        background: #ffffff !important;
        border: 1.5px solid #cbd5e1 !important;
        border-radius: 8px !important;
        padding: 14px 16px !important;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.06) !important;
        transition: all .2s ease;
    }

    /* Warna aksen top-border untuk setiap card */
    .v3-card:nth-child(1) { border-top: 4px solid #004085 !important; }
    .v3-card:nth-child(2) { border-top: 4px solid #0d9488 !important; flex-grow: 1 !important; }
    .v3-card:nth-child(3) { border-top: 4px solid #004085 !important; }

    .v3-card-title {
        font-size: 11.5px !important;
        font-weight: 900 !important;
        color: #004085 !important;
        text-transform: uppercase !important;
        letter-spacing: .6px !important;
        margin-bottom: 8px !important;
        display: flex !important;
        align-items: center !important;
        gap: 6px !important;
        border-bottom: 1.5px solid #e2e8f0 !important;
        padding-bottom: 6px !important;
    }

    /* Card info untuk kod QR */
    .qr-info-row {
        display: flex;
        align-items: stretch;
        gap: 12px;
    }

    /* Kotak QR — ketinggian tetap sepadan 6 baris text di sebelahnya */
    .qr-box-wrap {
        flex-shrink: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: flex-start;
        gap: 4px;
    }

    .qr-img {
        display: block;
        width: 130px;
        height: 130px;
        border-radius: 8px;
        object-fit: contain;
    }

    .qr-label-txt {
        font-size: 9.5px;
        font-weight: 800;
        color: #004085;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .trs-badge {
        display: inline-block;
        background: #eff6ff; border: 1.5px solid #004085;
        color: #004085; font-weight: 900; font-size: 11px;
        padding: 2px 8px; border-radius: 4px; letter-spacing: .3px;
        margin-bottom: 3px;
    }

    .meta-grid {
        display: grid;
        grid-template-columns: auto 1fr;
        gap: 0 8px;
        font-size: 12px;
        line-height: 1.7;
    }

    .meta-grid .lbl { font-weight: 800; color: #000000; white-space: nowrap; }
    .meta-grid .val { font-weight: 700; color: #0f172a; word-break: break-word; }

    /* Efek hover untuk item dalam Live Topic Search */
    .topic-item-row:hover {
        background-color: #e0f2fe !important;
    }

    /* Bahagian Materials & Handout */
    .mat-tbl th { font-size: 9.5px; font-weight: 800; text-transform: uppercase; color: #000000; padding: 4px 6px; background: #f8fafc; border-bottom: 1.5px solid #cbd5e1; }
    .mat-tbl td { font-size: 11px; padding: 4px 6px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
    .dz {
        border: 2px dashed #94a3b8; border-radius: 7px; background: #ffffff;
        text-align: center; cursor: pointer; padding: 8px;
        font-size: 10.5px; font-weight: 800; color: #000000;
        transition: all .2s;
    }
    .dz:hover { border-color: #004085; background: #f0f9ff; color: #004085; }
    .dz i { font-size: 15px; display: block; color: #004085; margin-bottom: 1px; }

    /* Input konfigurasi untuk Quiz */
    .si {
        background: #ffffff !important;
        border: 1.5px solid #94a3b8 !important;
        color: #000000 !important;
        border-radius: 6px !important;
        font-weight: 800 !important;
        font-size: 12px !important;
        padding: 5px 9px !important;
        height: auto !important;
        width: 100%;
    }
    .si:focus {
        border-color: #004085 !important;
        box-shadow: 0 0 0 3px rgba(0, 64, 133, 0.20) !important;
        outline: none !important;
    }
    .si-label {
        font-size: 10px !important;
        font-weight: 800 !important;
        color: #000000 !important;
        display: block !important;
        margin-bottom: 3px !important;
        text-transform: uppercase !important;
        letter-spacing: 0.4px !important;
    }

    /* Button Simpan Quiz Setup: Solid Dark Navy Blue, jadi Hollow bila hover */
    .btn-save {
        width: 100%;
        background-color: #004085 !important;
        border: 1.5px solid #004085 !important;
        color: #ffffff !important;
        font-weight: 800 !important;
        font-size: 12px !important;
        border-radius: 6px !important;
        padding: 9px 0 !important;
        cursor: pointer !important;
        transition: all .2s ease-in-out !important;
        margin-top: 8px !important;
        text-transform: uppercase !important;
        letter-spacing: .5px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 6px !important;
    }
    .btn-save:hover {
        background-color: transparent !important;
        color: #004085 !important;
        border-color: #004085 !important;
        box-shadow: 0 0 10px rgba(0, 64, 133, 0.35) !important;
    }

    /* ── QUESTION PANEL (Panel Soalan Kanan) ──────────────────────── */
    .v3-qpanel {
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }

    .qpanel-header {
        background: transparent !important;
        border: none !important;
        padding: 0 0 10px 0 !important;
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 12px;
        box-shadow: none !important;
        flex-shrink: 0;
        border-bottom: 2px solid #cbd5e1 !important;
    }

    .qpanel-scroll {
        flex-grow: 1;
        overflow-y: auto;
        padding-right: 4px;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    /* ── QUESTION CARD (Kad Soalan Quiz) ─────────────────────────── */
    .qcard {
        background: #ffffff !important;
        border: 1.5px solid #94a3b8 !important;
        border-left: 6px solid #004085 !important;
        border-radius: 8px !important;
        padding: 14px 16px !important;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.08) !important;
        transition: all .2s ease;
    }
    .qcard:hover {
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.14) !important;
        border-color: #64748b !important;
        border-left-color: #004085 !important;
    }

    .qcard-hdr {
        display: flex !important;
        justify-content: space-between !important;
        align-items: center !important;
        margin-bottom: 12px !important;
        background: linear-gradient(90deg, #f1f5f9 0%, #e2e8f0 100%) !important;
        border: 1px solid #cbd5e1 !important;
        border-radius: 6px !important;
        padding: 6px 10px !important;
        margin-left: -6px !important;
        margin-right: -6px !important;
    }

    .qnum-badge {
        font-size: 11px !important;
        font-weight: 900 !important;
        background-color: #004085 !important;
        color: #ffffff !important;
        border: none !important;
        border-radius: 4px !important;
        padding: 4px 12px !important;
        letter-spacing: .5px !important;
        text-transform: uppercase !important;
    }

    /* Textarea untuk teks soalan */
    .q-textarea {
        width: 100% !important;
        resize: vertical !important;
        min-height: 58px !important;
        font-size: 13px !important;
        font-weight: 700 !important;
        line-height: 1.5 !important;
        padding: 8px 12px !important;
        border-radius: 6px !important;
        border: 1.5px solid #94a3b8 !important;
        background: #ffffff !important;
        color: #000000 !important;
        margin-bottom: 12px !important;
        transition: border-color .2s, box-shadow .2s;
    }
    .q-textarea::placeholder {
        color: #64748b !important;
        font-weight: 600 !important;
        opacity: 1 !important;
    }
    .q-textarea:focus {
        border-color: #004085 !important;
        background: #ffffff !important;
        box-shadow: 0 0 0 3px rgba(0, 64, 133, 0.20) !important;
        outline: none !important;
    }

    /* Header untuk bahagian pilihan jawapan (Answer Options) */
    .ans-section-title {
        font-size: 11px !important;
        font-weight: 900 !important;
        color: #000000 !important;
        text-transform: uppercase !important;
        letter-spacing: .5px !important;
        margin-bottom: 8px !important;
        display: flex !important;
        justify-content: space-between !important;
        align-items: center !important;
    }

    .ans-options-list {
        display: flex !important;
        flex-direction: column !important;
        gap: 6px !important;
    }

    .ans-option {
        display: flex !important;
        align-items: center !important;
        gap: 8px !important;
        background: #f8fafc !important;
        border: 1.5px solid #cbd5e1 !important;
        border-radius: 6px !important;
        padding: 6px 10px !important;
        transition: all .18s ease;
    }
    .ans-option:hover {
        border-color: #004085 !important;
        background: #f0f9ff !important;
    }
    .ans-option.is-correct {
        border: 2px solid #15803d !important;
        background: #f0fdf4 !important;
        box-shadow: 0 0 0 3px rgba(21, 128, 61, 0.20) !important;
    }

    /* Badge huruf kontras tinggi (A, B, C, D, E, F) */
    .ans-lbl {
        font-size: 11px !important;
        font-weight: 900 !important;
        min-width: 24px !important;
        height: 24px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        border-radius: 4px !important;
        flex-shrink: 0 !important;
        color: #ffffff !important;
    }
    .ans-lbl.lbl-a { background: #004085 !important; }
    .ans-lbl.lbl-b { background: #3730a3 !important; }
    .ans-lbl.lbl-c { background: #b45309 !important; }
    .ans-lbl.lbl-d { background: #065f46 !important; }
    .ans-lbl.lbl-e { background: #6b21a8 !important; }
    .ans-lbl.lbl-f { background: #991b1b !important; }

    .ans-chk {
        width: 17px !important;
        height: 17px !important;
        cursor: pointer !important;
        accent-color: #15803d !important;
        flex-shrink: 0 !important;
    }

    .ans-txt {
        flex-grow: 1 !important;
        resize: vertical !important;
        min-height: 32px !important;
        font-size: 12px !important;
        font-weight: 700 !important;
        line-height: 1.4 !important;
        padding: 5px 8px !important;
        border-radius: 4px !important;
        border: 1.5px solid #cbd5e1 !important;
        background: #ffffff !important;
        color: #000000 !important;
        transition: all .2s;
    }
    .ans-txt::placeholder {
        color: #64748b !important;
        font-weight: 600 !important;
        opacity: 1 !important;
    }
    .ans-txt:focus {
        border-color: #004085 !important;
        background: #ffffff !important;
        box-shadow: 0 0 0 3px rgba(0, 64, 133, 0.20) !important;
        outline: none !important;
    }

    .ans-rm {
        background: none !important;
        border: none !important;
        cursor: pointer !important;
        color: #94a3b8 !important;
        font-size: 20px !important;
        font-weight: 800 !important;
        line-height: 1 !important;
        padding: 0 4px !important;
        transition: color .15s;
        flex-shrink: 0 !important;
    }
    .ans-rm:hover {
        color: #dc2626 !important;
    }

    /* Gaya butang & kawalan interaktif */
    .btn-add-opt {
        background: #ffffff !important;
        border: 1.5px solid #004085 !important;
        color: #004085 !important;
        font-weight: 800 !important;
        font-size: 10.5px !important;
        border-radius: 4px !important;
        padding: 3px 12px !important;
        cursor: pointer !important;
        transition: all .2s ease;
        text-transform: uppercase !important;
    }
    .btn-add-opt:hover {
        background: #004085 !important;
        color: #ffffff !important;
        box-shadow: 0 0 8px rgba(0, 64, 133, 0.35) !important;
    }

    .btn-rm-q {
        background: #ffffff !important;
        border: 1.5px solid #dc2626 !important;
        color: #dc2626 !important;
        font-weight: 800 !important;
        font-size: 10.5px !important;
        border-radius: 4px !important;
        padding: 3px 10px !important;
        cursor: pointer !important;
        transition: all .2s ease;
        text-transform: uppercase !important;
    }
    .btn-rm-q:hover {
        background: #dc2626 !important;
        color: #ffffff !important;
        box-shadow: 0 0 8px rgba(220, 38, 38, 0.35) !important;
    }

    .btn-add-q {
        background-color: #004085 !important;
        border: 1.5px solid #004085 !important;
        color: #ffffff !important;
        font-weight: 800 !important;
        font-size: 11px !important;
        border-radius: 5px !important;
        padding: 5px 14px !important;
        cursor: pointer !important;
        transition: all .25s;
        box-shadow: 0 2px 8px rgba(0, 64, 133, 0.25);
        text-transform: uppercase !important;
    }
    .btn-add-q:hover {
        background-color: transparent !important;
        color: #004085 !important;
        border-color: #004085 !important;
        box-shadow: 0 0 10px rgba(0, 64, 133, 0.35) !important;
    }

    /* Bahagian footer card soalan (Markah / Points) */
    .qcard-ftr {
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        margin-top: 12px !important;
        padding-top: 10px !important;
        border-top: 1.5px solid #cbd5e1 !important;
    }
    .pts-wrap {
        display: flex !important;
        align-items: center !important;
        gap: 6px !important;
    }
    .pts-lbl {
        font-size: 11px !important;
        font-weight: 800 !important;
        color: #000000 !important;
        text-transform: uppercase !important;
    }
    .pts-inp {
        width: 60px !important;
        font-size: 12px !important;
        font-weight: 800 !important;
        padding: 4px 6px !important;
        border-radius: 4px !important;
        text-align: center !important;
        border: 1.5px solid #000000 !important;
        color: #000000 !important;
    }

    /* Toggle suis untuk pilihan Multi-Answer */
    .type-toggle-wrap {
        display: flex; align-items: center; gap: 5px;
    }
    .type-toggle-wrap label { font-size: 10px; font-weight: 800; color: #000000; cursor: pointer; margin: 0; }

    /* Hint untuk jawapan betul — dikemaskini untuk header panel yang cerah */
    .correct-hint {
        font-size: 10px; color: #004085; font-weight: 700;
        display: flex; align-items: center; gap: 4px;
        background: #eff6ff;
        border: 1.5px solid #bfdbfe;
        border-radius: 6px;
        padding: 3px 9px;
    }

    /* --- Tab Premium Universal (Diselaraskan dari Supervisor Dashboard) --- */
    .nav-tabs-master {
        display: flex !important;
        flex-wrap: wrap !important;
        gap: 6px !important;
        border-bottom: 2px solid #cbd5e1 !important;
        padding-bottom: 8px !important;
        width: auto !important;
        position: relative;
        z-index: 10;
    }
    .nav-tabs-master .nav-item {
        width: auto !important;
        margin-bottom: 0 !important;
    }
    .nav-tabs-master .nav-link {
        color: #334155 !important;
        font-weight: 800 !important;
        font-size: 11px !important;
        padding: 6px 14px !important;
        border: 1.5px solid #cbd5e1 !important;
        border-radius: 6px !important;
        background-color: #ffffff !important;
        transition: background-color 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
        cursor: pointer;
        display: inline-flex !important;
        align-items: center !important;
        gap: 8px !important;
        line-height: 1.2 !important;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
        position: relative;
        z-index: 10;
        user-select: none;
    }
    .nav-tabs-master .nav-link * {
        pointer-events: none !important;
    }
    .nav-tabs-master .nav-link:hover:not(.active):not(.disabled-tab) {
        background-color: #fff5f5 !important;
        border-color: #ef4444 !important;
        color: #dc2626 !important;
        box-shadow: 0 0 12px rgba(239, 68, 68, 0.35), 0 2px 6px rgba(239, 68, 68, 0.15) !important;
    }
    .nav-tabs-master .nav-link:hover:not(.active):not(.disabled-tab) i,
    .nav-tabs-master .nav-link:hover:not(.active):not(.disabled-tab) span,
    .nav-tabs-master .nav-link:hover:not(.active):not(.disabled-tab) .subtext-tab {
        color: #dc2626 !important;
    }
    .nav-tabs-master .nav-link.active,
    .nav-tabs-master .nav-link.active:hover,
    .nav-tabs-master .nav-link.active:focus {
        background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%) !important;
        color: #ffffff !important;
        border-color: #0f172a !important;
        box-shadow: 0 4px 10px rgba(15, 23, 42, 0.35) !important;
    }
    .nav-tabs-master .nav-link.active i,
    .nav-tabs-master .nav-link.active span,
    .nav-tabs-master .nav-link.active .subtext-tab {
        color: #ffffff !important;
    }
    .nav-tabs-master .nav-link .font-weight-extrabold {
        font-size: 11px !important;
        font-weight: 800 !important;
        letter-spacing: 0.2px !important;
        display: block !important;
        color: inherit !important;
    }
    .nav-tabs-master .nav-link .subtext-tab {
        font-size: 9px !important;
        font-weight: 800 !important;
        letter-spacing: 0.2px !important;
        display: block !important;
        color: inherit !important;
        opacity: 0.85 !important;
        margin-top: 1px !important;
    }

    /* Gaya custom untuk scrollbar */
    .qpanel-scroll::-webkit-scrollbar,
    .v3-sidebar::-webkit-scrollbar { width: 5px; }
    .qpanel-scroll::-webkit-scrollbar-track,
    .v3-sidebar::-webkit-scrollbar-track { background: transparent; }
    .qpanel-scroll::-webkit-scrollbar-thumb,
    .v3-sidebar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 3px; }
    .qpanel-scroll::-webkit-scrollbar-thumb:hover,
    .v3-sidebar::-webkit-scrollbar-thumb:hover { background: var(--pb-bdr); }

    /* Butang kembali (Back Button) hitam pekat & tebal */
    .btn-back-nav {
        background-color: transparent !important;
        border: 1.5px solid #000000 !important;
        color: #000000 !important;
        font-weight: 800 !important;
        font-size: 11.5px !important;
        border-radius: 4px !important;
        padding: 4px 12px !important;
        transition: all 0.2s ease-in-out !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
        text-transform: uppercase !important;
    }
    .btn-back-nav i {
        color: #000000 !important;
        transition: color 0.2s ease-in-out !important;
    }
    .btn-back-nav:hover {
        background-color: #000000 !important;
        color: #ffffff !important;
        border-color: #000000 !important;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.35) !important;
        text-decoration: none !important;
    }
    .btn-back-nav:hover i {
        color: #ffffff !important;
    }

    /* ── OJT OBSERVATION CHECKLIST: DOCUMENT VIEW (Paparan Dokumen HR TND) ── */
    .ojt-doc-viewport {
        background: #475569;
        padding: 24px 12px;
        border-radius: 8px;
        overflow-y: auto;
        max-height: calc(100vh - 200px);
        display: flex;
        justify-content: center;
        box-shadow: inset 0 2px 8px rgba(0,0,0,0.25);
    }
    .ojt-doc-wrapper {
        transform-origin: top center;
        transition: transform 0.15s ease-out;
        width: 100%;
        display: flex;
        flex-direction: column;
        align-items: center;
    }
    .ojt-doc-sheet {
        width: 210mm;
        max-width: 100%;
        min-height: 297mm;
        background: #ffffff !important;
        color: #000000 !important;
        padding: 12mm 15mm;
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.40);
        font-family: Arial, Helvetica, sans-serif;
        box-sizing: border-box;
        position: relative;
        border: 1px solid #cbd5e1;
        margin-bottom: 28px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .ojt-doc-sheet:last-child {
        margin-bottom: 12px;
    }
    .ojt-sheet-content {
        flex-grow: 1;
    }
    .ojt-sheet-footer {
        text-align: center;
        font-size: 9pt;
        font-weight: 700;
        color: #000000;
        padding-top: 6px;
        border-top: 1px solid #e2e8f0;
        margin-top: 8px;
    }
    .sheet-break {
        page-break-before: always !important;
        break-before: page !important;
    }
    .ojt-doc-sheet * {
        box-sizing: border-box;
    }
    .ojt-doc-table {
        width: 100%;
        border-collapse: collapse;
        border: 1px solid #000000;
        margin-bottom: 7px;
    }
    .ojt-doc-table td, .ojt-doc-table th {
        border: 1px solid #000000;
        padding: 3.5px 6px;
        font-size: 8.5pt;
        vertical-align: middle;
        color: #000000;
    }
    .ojt-doc-table th {
        background-color: #000000 !important;
        color: #ffffff !important;
        font-weight: 700;
        text-align: center;
    }
    .ojt-doc-input {
        width: 100%;
        border: 1px dashed transparent;
        background: transparent;
        color: #000000;
        font-size: 8.5pt;
        font-weight: 600;
        padding: 2px 4px;
        outline: none;
        transition: all 0.15s ease;
    }
    .ojt-doc-input:hover, .ojt-doc-input:focus {
        border: 1px dashed #004085;
        background-color: #f0f9ff;
    }
    .ojt-task-desc-input {
        width: 100%;
        border: 1px dashed transparent;
        background: transparent;
        color: #000000;
        font-size: 8.5pt;
        font-weight: 700;
        padding: 2px 4px;
        outline: none;
        resize: none;
        overflow: hidden;
        line-height: 1.35;
        min-height: 20px;
        transition: all 0.15s ease;
        display: block;
    }
    .ojt-task-desc-input:hover, .ojt-task-desc-input:focus {
        border: 1px dashed #004085;
        background-color: #f0f9ff;
    }
    .ojt-criteria-desc-input {
        width: 100%;
        border: 1px dashed transparent;
        background: transparent;
        color: #334155;
        font-size: 7.8pt;
        font-style: italic;
        padding: 2px 4px;
        outline: none;
        resize: none;
        overflow: hidden;
        line-height: 1.3;
        min-height: 18px;
        transition: all 0.15s ease;
        display: block;
    }
    .ojt-criteria-desc-input:hover, .ojt-criteria-desc-input:focus {
        border: 1px dashed #004085;
        background-color: #f0f9ff;
    }
    .ojt-score-box {
        text-align: center;
        width: 24px;
        padding: 2px !important;
    }
    .ojt-score-circle {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 21px;
        height: 21px;
        border-radius: 50%;
        font-size: 8.5pt;
        font-weight: 700;
        color: #000000;
        cursor: pointer;
        user-select: none;
        transition: all 0.12s ease;
        border: 1px solid transparent;
    }
    .ojt-score-circle:hover {
        background-color: #e2e8f0;
        border-color: #94a3b8;
    }
    .ojt-score-circle.selected {
        border: 2px solid #000000 !important;
        font-weight: 900 !important;
        background-color: transparent !important;
        color: #000000 !important;
    }
    .ojt-chk-square {
        width: 15px;
        height: 15px;
        border: 1.5px solid #000000;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        font-weight: 900;
        background: #ffffff;
        cursor: pointer;
        flex-shrink: 0;
    }
    .ojt-chk-square.checked::before {
        content: '✓';
        color: #000000;
        font-weight: 900;
    }
    @media print {
        body * {
            visibility: hidden !important;
        }
        #ojtPrintArea, #ojtPrintArea * {
            visibility: visible !important;
        }
        #ojtPrintArea {
            position: absolute !important;
            left: 0 !important;
            top: 0 !important;
            width: 100% !important;
            min-height: auto !important;
            margin: 0 !important;
            padding: 0 !important;
            box-shadow: none !important;
            border: none !important;
            background: #ffffff !important;
        }
        .ojt-doc-sheet {
            width: 100% !important;
            min-height: 277mm !important;
            margin: 0 !important;
            padding: 10mm 14mm !important;
            box-shadow: none !important;
            border: none !important;
            page-break-after: always !important;
            break-after: page !important;
        }
        .ojt-doc-sheet:last-child {
            page-break-after: auto !important;
            break-after: auto !important;
        }
        .sheet-break {
            page-break-before: always !important;
            break-before: page !important;
        }
        .no-print {
            display: none !important;
        }
    }

    @media (max-width: 1500px) { .v3-shell { grid-template-columns: 480px 1fr; } }
    @media (max-width: 1200px) { .v3-shell { grid-template-columns: 380px 1fr; } }
    @media (max-width: 900px)  { .v3-shell { grid-template-columns: 300px 1fr; } }
    @media (max-width: 768px)  { .v3-shell { grid-template-columns: 1fr; height: auto; } }
</style>
@endsection

@section('content')
<div class="container-fluid px-4">

    {{-- Top Navigation & Header Tindakan --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <a href="{{ $backUrl }}" class="btn btn-back-nav mr-2">
                <i class="bi bi-arrow-left"></i> {{ $backLabel }}
            </a>
            <span style="color: #000000 !important; font-weight: 800 !important; font-size: 13px !important; letter-spacing: 0.2px;">/ HG13: Quiz, Criteria & Material Setup</span>
        </div>
        <div class="d-flex align-items-center" style="gap: 8px;">
            <span class="text-muted font-weight-bold" style="font-size:10px;">Switch View:</span>
            <a href="{{ request()->fullUrlWithQuery(['layout' => 'v1']) }}" class="btn btn-sm" style="background:#fef9ee;border:1.5px solid #fbbf24;color:#b45309;font-weight:700;font-size:10.5px;border-radius:4px;padding:3px 10px;">v1 Classic</a>
            <a href="{{ request()->fullUrlWithQuery(['layout' => 'v2']) }}" class="btn btn-sm" style="background:#f0fdf4;border:1.5px solid #86efac;color:#16a34a;font-weight:700;font-size:10.5px;border-radius:4px;padding:3px 10px;">v2 Grid</a>
            <a href="{{ route('public.quiz') }}?trs={{ urlencode($trs) }}" target="_blank" class="btn btn-outline-primary btn-sm" style="font-size:10.5px;font-weight:700;border-radius:4px;padding:3px 10px;">
                <i class="bi bi-eye mr-1"></i> Preview Quiz
            </a>
        </div>
    </div>

    {{-- Layout Utama (Main Split Grid: Sidebar Kiri & Panel Kanan) --}}
    <div class="v3-shell">

        {{-- ── SIDEBAR KIRI (Ketinggian seimbang dengan Column 2) ────────────────── --}}
        <div class="v3-sidebar" style="height: 100%; display: flex; flex-direction: column; gap: 12px;">

            {{-- 1. Info Sesi & Topic (Card padat berakhir tepat di bawah Kaedah Penilaian) --}}
            <div class="v3-card d-flex flex-column" style="padding: 14px 16px; flex-grow: 0; flex-shrink: 0; border-top: 4px solid #004085; background: #ffffff;">
                <div class="d-flex justify-content-between align-items-center mb-2.5">
                    <div class="v3-card-title mb-0" style="font-size: 12px; font-weight: 800; color: #0f172a; border-bottom: none; padding-bottom: 0;">
                        <i class="bi bi-info-circle-fill" style="color: #004085;"></i> Session & Topic Info
                    </div>
                    <span class="badge" style="background: #004085; color: #ffffff; font-size: 10px; font-weight: 800; padding: 4px 10px; border-radius: 4px; letter-spacing: 0.4px;">CODE: HG13</span>
                </div>

                <div class="d-flex align-items-stretch mt-1" style="gap: 14px;">
                    <!-- Bahagian Kiri: Live Typeahead Search OJT & Topic + Details -->
                    <div class="flex-grow-1" style="min-width: 0;">
                        <!-- Interactive Live Search dengan dropdown results terapung -->
                        <div class="position-relative mb-2.5">
                            <label class="si-label mb-1" style="font-size: 9.5px; text-transform: uppercase; letter-spacing: 0.4px; color: #0f172a; font-weight: 800;">
                                <i class="bi bi-search mr-1 text-primary"></i> Search & Select OJT CODE NO. / Topic:
                            </label>
                            <div class="input-group input-group-sm">
                                <input type="text" id="topicSearchInput" class="form-control form-control-sm font-weight-bold" 
                                       placeholder="Type to filter Topic, OJT CODE NO., TRS..." 
                                       value="[{{ $trs }}] {{ $training->TName ?? '' }}" 
                                       autocomplete="off"
                                       onfocus="this.select(); openTopicDropdown();"
                                       oninput="filterTopics(this.value)"
                                       onkeydown="handleTopicKeydown(event)"
                                       style="height: 32px; font-size: 11px; border: 1.5px solid #004085; border-radius: 5px 0 0 5px; background-color: #f0f9ff; color: #0f172a;">
                                <div class="input-group-append">
                                    <button class="btn btn-sm px-3" type="button" onclick="toggleTopicDropdown()" style="height: 32px; border: 1.5px solid #004085; border-left: none; border-radius: 0 5px 5px 0; background: #e0f2fe; color: #004085;">
                                        <i class="bi bi-chevron-down" style="font-size: 11px;"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- Floating dropdown results container untuk live search -->
                            <div id="topicSearchResults" class="position-absolute shadow-lg rounded" 
                                 style="display: none; top: 100%; left: 0; right: 0; z-index: 1050; background: #ffffff; border: 2px solid #004085; max-height: 260px; overflow-y: auto; margin-top: 2px;">
                                <!-- Results di-render secara dinamik guna JavaScript -->
                            </div>
                        </div>

                        <!-- Ringkasan Topic Semasa (Paparan kontras tinggi & warna korporat) -->
                        <div class="p-3 rounded" style="background: #f8fafc; border: 1.5px solid #cbd5e1; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
                            <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                                <span class="badge" style="background: #eff6ff; color: #004085; border: 1.5px solid #004085; font-size: 12px; font-weight: 800; padding: 4px 10px; border-radius: 4px; font-family: monospace;">{{ $trs }}</span>
                                @if(!empty($training->OJTNo))
                                    <span class="badge" style="background: #fef2f2; color: #b91c1c; border: 1.5px solid #ef4444; font-size: 12px; font-weight: 800; padding: 4px 10px; border-radius: 4px; font-family: monospace;">{{ $training->OJTNo }}</span>
                                @endif
                            </div>
                            <div class="font-weight-extrabold mb-2" style="font-size: 13px; line-height: 1.4; color: #0f172a; word-break: break-word;" title="{{ $training->TName }}">
                                {{ $training->TName }}
                            </div>
                            <div class="meta-grid" style="font-size: 11.5px; line-height: 1.6;">
                                <span class="lbl" style="color: #1e293b; font-weight: 800;"><i class="bi bi-calendar-event text-primary mr-1"></i>Date:</span>    
                                <span class="val font-weight-bold" style="color: #0f172a;">{{ !empty($training->TSDate) ? \Carbon\Carbon::parse($training->TSDate)->format('d/m/Y') : 'N/A' }}</span>
                                
                                <span class="lbl" style="color: #1e293b; font-weight: 800;"><i class="bi bi-geo-alt text-danger mr-1"></i>Venue:</span>   
                                <span class="val font-weight-bold" style="color: #0f172a;">{{ $training->Venue ?? 'N/A' }}</span>
                                
                                <span class="lbl" style="color: #1e293b; font-weight: 800;"><i class="bi bi-person-badge text-success mr-1"></i>Trainer:</span> 
                                <span class="val font-weight-extrabold text-primary" style="color: #004085 !important; font-size: 12px;">{{ $training->trainer_name ?? $training->TrainerName ?? $training->Trainer ?? 'N/A' }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Bahagian Kanan: Kotak QR Code (140px x 140px) untuk imbasan pantas -->
                    <div class="d-flex flex-column align-items-center justify-content-center flex-shrink-0" style="width: 160px; background: #ffffff; border: 2px solid #004085; border-radius: 10px; padding: 12px; box-shadow: 0 4px 12px rgba(0,64,133,0.15);">
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=260x260&data={{ urlencode($quizUrl) }}" alt="QR" style="width: 140px; height: 140px; object-fit: contain; border-radius: 8px; border: 1.5px solid #cbd5e1; background: #fff; padding: 4px;">
                        <span class="badge text-white font-weight-extrabold px-2.5 py-1.5 mt-2 text-center shadow-sm" style="font-size: 10.5px; background: #004085; letter-spacing: 0.3px; width: 100%; border-radius: 5px;">
                            <i class="bi bi-qr-code-scan mr-1"></i> Scan Online Quiz
                        </span>
                    </div>
                </div>

                <!-- Row 3: Card Kaedah Penilaian (Assessment Methods dengan badge status) -->
                <div class="mt-3.5 p-3 rounded-lg border" style="background-color: #f8fafc; border: 1.5px solid #cbd5e1 !important; box-shadow: 0 1px 4px rgba(0,0,0,0.03);">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="font-weight-extrabold text-uppercase" style="font-size: 11px; letter-spacing: 0.5px; color: #0f172a;">
                            <i class="bi bi-journal-check text-primary mr-1"></i> Assessment Method
                        </span>
                        @php
                            $hasQuiz = true;
                            $hasOjt = $isOjtEnabled || !empty($training->OJTNo);
                            $hasTee = !empty($training->TEE_Status) && in_array(strtoupper((string)$training->TEE_Status), ['YES', '1', 'Y']);
                            $summaryText = ($hasQuiz && $hasOjt) ? 'QUIZ & ON-JOB EVAL' : ($hasOjt ? 'ON-JOB EVAL ONLY' : 'QUIZ ASSESSMENT');
                        @endphp
                        <span class="badge" style="font-size: 9.5px; font-weight: 800; background-color: #004085; color: #ffffff; padding: 4px 10px; border-radius: 4px;">{{ $summaryText }}</span>
                    </div>
                    <div class="d-flex align-items-center justify-content-around py-2.5 px-3 rounded-lg" style="background-color: #ffffff; border: 1.5px solid #cbd5e1; min-height: 52px;">
                        <label class="mb-0 d-inline-flex align-items-center" style="font-size: 12px; font-weight: 800; cursor: default; color: #16a34a;">
                            <input type="checkbox" checked onclick="return false;" class="mr-2" style="transform: scale(1.35); accent-color: #16a34a; cursor: default; opacity: 1 !important;">
                            <span class="text-success font-weight-extrabold">Quiz</span>
                        </label>
                        <label class="mb-0 d-inline-flex align-items-center" style="font-size: 12px; font-weight: 800; cursor: default; color: {{ $hasOjt ? '#16a34a' : '#64748b' }};">
                            <input type="checkbox" {{ $hasOjt ? 'checked' : '' }} onclick="return false;" class="mr-2" style="transform: scale(1.35); accent-color: #16a34a; cursor: default; opacity: 1 !important;">
                            <span class="{{ $hasOjt ? 'text-success font-weight-extrabold' : 'text-slate-600' }}">On-Job Eval</span>
                        </label>
                        <label class="mb-0 d-inline-flex align-items-center" style="font-size: 12px; font-weight: 800; cursor: default; color: {{ $hasTee ? '#004085' : '#64748b' }};">
                            <input type="checkbox" {{ $hasTee ? 'checked' : '' }} onclick="return false;" class="mr-2" style="transform: scale(1.35); accent-color: #004085; cursor: default; opacity: 1 !important;">
                            <span class="{{ $hasTee ? 'text-primary font-weight-extrabold' : 'text-slate-600' }}">TEE</span>
                        </label>
                    </div>
                </div>
            </div>

            {{-- 2. Training Materials & Handouts (Flex-grow dinamik untuk selaraskan Column 1 & 2) --}}
            <div class="v3-card d-flex flex-column" style="padding: 14px 16px; flex-grow: 1 !important; flex-shrink: 0; min-height: 160px; border-top: 4px solid #0d9488; background: #ffffff;">
                <div class="d-flex justify-content-between align-items-center mb-2.5">
                    <div class="v3-card-title mb-0" style="font-size: 12px; font-weight: 800; color: #0f766e; border-bottom: none; padding-bottom: 0;">
                        <i class="bi bi-folder-symlink" style="color: #0d9488;"></i> Materials ({{ $handouts->count() }})
                    </div>
                    <button type="button" class="btn btn-xs btn-outline-teal py-1 px-2.5" onclick="document.getElementById('handout_file').click()" style="font-size: 9.5px; font-weight: 800; border: 1.5px solid #0d9488; color: #0d9488; background: #f0fdfa;" title="Upload Material">
                        <i class="bi bi-cloud-arrow-up mr-1"></i> Upload Handout
                    </button>
                </div>
                <div style="flex-grow: 1; overflow-y: auto; max-height: none;">
                    <table class="mat-tbl w-100" style="font-size: 10.5px; margin-bottom: 0;">
                        <tbody id="handoutListBody">
                            @forelse($handouts as $h)
                                <tr id="handout_row_{{ $h->id }}" style="border-bottom: 1px solid #f1f5f9;">
                                    <td style="padding: 6px 6px; vertical-align: middle; color: #0f172a;">
                                        <i class="bi bi-file-earmark-text text-primary mr-1.5" style="font-size: 13px;"></i>
                                        <span class="font-weight-bold text-truncate d-inline-block" style="max-width: 280px; vertical-align: middle; color: #0f172a;" title="{{ $h->original_name }}">
                                             {{ $h->original_name }}
                                        </span>
                                    </td>
                                    <td style="text-align:right; white-space:nowrap; padding: 6px 6px; vertical-align: middle;">
                                        <a href="{{ route('training.handouts.download', $h->id) }}" class="btn btn-sm btn-outline-info py-0.5 px-2 mr-1" style="font-size:9px; font-weight:700;" title="Download"><i class="bi bi-download mr-1"></i>Download</a>
                                        <button class="btn btn-sm btn-outline-danger py-0.5 px-2" style="font-size:9px; font-weight:700;" onclick="deleteHandout({{ $h->id }})" title="Delete"><i class="bi bi-trash mr-1"></i>Delete</button>
                                    </td>
                                </tr>
                            @empty
                                <tr id="emptyHandoutsRow"><td colspan="2" style="text-align:center; color:#64748b; font-size:10.5px; font-weight: 700; padding:20px 0;">No handouts uploaded yet. Click 'Upload Handout' above.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <form id="uploadHandoutForm" enctype="multipart/form-data" class="d-none">
                    @csrf
                    <input type="file" id="handout_file" name="handout_file" class="d-none" onchange="uploadFileAjax(this)">
                </form>
            </div>

            {{-- 3. Quiz Settings & Passing Score (Card bahagian bawah sidebar) --}}
            <div class="v3-card" style="padding: 12px 14px; flex-shrink: 0; border-top: 4px solid #004085; background: #ffffff;">
                <div class="v3-card-title mb-2" style="font-size: 11.5px; font-weight: 900; color: #004085; border-bottom: none; padding-bottom: 0;">
                    <i class="bi bi-sliders" style="color: #004085;"></i> Quiz Settings
                </div>
                <div style="display:flex;flex-direction:column;gap:8px;">
                    <div>
                        <label class="si-label" style="font-size: 10px; font-weight: 800; color: #000000;">QUIZ TITLE</label>
                        <input type="text" id="quiz_title" class="si font-weight-bold" value="{{ $quiz ? $quiz->title : 'Post-Training Assessment Quiz' }}" required style="font-size: 11.5px; padding: 5px 8px; height: 32px; color: #000000; border: 1.5px solid #94a3b8;">
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                        <div>
                            <label class="si-label" style="font-size: 10px; font-weight: 800; color: #000000;">PASSING SCORE (%)</label>
                            <input type="number" id="quiz_passing_score" class="si font-weight-bold" value="{{ $quiz ? $quiz->passing_score : 70 }}" min="1" max="100" style="font-size: 11.5px; padding: 5px 8px; height: 32px; color: #000000; border: 1.5px solid #94a3b8;">
                        </div>
                        <div>
                            <label class="si-label" style="font-size: 10px; font-weight: 800; color: #000000;">TIME (MINS)</label>
                            <input type="number" id="quiz_time_limit" class="si font-weight-bold" value="{{ $quiz ? $quiz->time_limit_minutes : 0 }}" min="0" placeholder="0=∞" style="font-size: 11.5px; padding: 5px 8px; height: 32px; color: #000000; border: 1.5px solid #94a3b8;">
                        </div>
                    </div>
                    <div style="border-top:1.5px solid #cbd5e1;padding-top:8px;">
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                            <span style="font-size:11px;color:#000000;font-weight:900;">Questions: <strong id="qCountLbl" style="color:#004085;font-size:13px;">0</strong></span>
                            <button type="button" class="btn-add-q font-weight-bold" onclick="addQuestion()">
                                <i class="bi bi-plus-lg"></i> Add Question
                            </button>
                        </div>
                        <button type="button" class="btn-save font-weight-bold" onclick="saveQuizSetup()" style="height: 36px; font-size: 11.5px;">
                            <i class="bi bi-check-circle-fill me-1"></i> Save Quiz Setup
                        </button>
                    </div>
                </div>
            </div>

        </div>{{-- /sidebar --}}

        {{-- ── PANEL KANAN: Quiz Question Builder & OJT Checklist Tabs ───────────── --}}
        <div class="v3-qpanel">

            <div class="qpanel-header d-flex justify-content-between align-items-center">
                <ul class="nav nav-tabs nav-tabs-master" id="setupTabNav" role="tablist" style="border-bottom: none !important; padding-bottom: 0 !important; gap: 6px !important; width: auto !important; position: relative; z-index: 10;">
                    @php
                        $isChecklistActive = (request('tab') === 'checklist' || request('tab') === 'ojt');
                    @endphp
                    <li class="nav-item">
                        <a class="nav-link {{ $isChecklistActive ? '' : 'active' }} d-flex align-items-center" id="tab-quiz-link" data-toggle="pill" href="#paneQuiz" role="tab">
                            <i class="bi bi-patch-question-fill text-primary" style="font-size: 16px; line-height: 1;"></i>
                            <div class="tab-text-container" style="line-height: 1.25; flex-grow: 1;">
                                <span class="font-weight-extrabold d-block">QUIZ QUESTION</span>
                                <span class="subtext-tab">ASSESSMENT BUILDER</span>
                            </div>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ $isChecklistActive ? 'active' : '' }} d-flex align-items-center" id="tab-ojt-link" data-toggle="pill" href="#paneOjt" role="tab">
                            <i class="bi bi-journal-check text-success" style="font-size: 16px; line-height: 1;"></i>
                            <div class="tab-text-container" style="line-height: 1.25; flex-grow: 1;">
                                <span class="font-weight-extrabold d-block">OJT CHECKLIST</span>
                                <span class="subtext-tab">OBSERVATION BUILDER</span>
                            </div>
                        </a>
                    </li>
                </ul>
                <div class="correct-hint">
                    <i class="bi bi-check-circle-fill"></i>
                    Session Setup Dashboard
                </div>
            </div>

            <div class="tab-content h-100" id="setupTabContent" style="overflow-y: auto;">
                {{-- TAB 1: Quiz Question Builder (Bina & susun soalan kuiz) --}}
                <div class="tab-pane fade {{ $isChecklistActive ? '' : 'show active' }} h-100" id="paneQuiz" role="tabpanel">
                    <div class="qpanel-scroll" id="questionsContainer" style="padding: 12px;">
                        <div id="emptyQState" style="text-align:center;padding:60px 20px;color:#94a3b8;">
                            <i class="bi bi-patch-question" style="font-size:3rem;display:block;margin-bottom:12px;"></i>
                            <div style="font-size:14px;font-weight:700;">No questions yet</div>
                            <div style="font-size:12px;margin-top:4px;">Click <strong>Add Question</strong> in the sidebar to begin.</div>
                        </div>
                    </div>
                </div>

                {{-- TAB 2: OJT Observation Checklist (Paparan dokumen standard HR) --}}
                <div class="tab-pane fade {{ $isChecklistActive ? 'show active' : '' }} h-100 p-2" id="paneOjt" role="tabpanel">
                    
                    {{-- Executive Toolbar (Kawalan Zoom, Reset HR Criteria, Simpan & Print) --}}
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2.5 p-2 bg-white border rounded shadow-sm" style="gap: 12px;">
                        <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
                            <span class="badge" style="background: #004085; color: #ffffff; font-size: 11px; font-weight: 800; padding: 6px 12px; text-transform: uppercase; border-radius: 4px; letter-spacing: 0.3px;">
                                <i class="bi bi-file-earmark-text mr-1"></i> Document View
                            </span>
                            <span class="text-dark font-weight-bold" style="font-size: 13px; letter-spacing: 0.2px;">TND Job Observation &amp; Competency Assessment Form</span>
                            <span id="ojtCriteriaCountBadge" class="badge badge-success" style="font-size: 11px; font-weight: 800; padding: 5px 12px; border-radius: 4px; background-color: #15803d !important; letter-spacing: 0.3px;">10 Criteria</span>
                        </div>
                        <div class="d-flex flex-wrap align-items-center" style="gap: 10px;">
                            <div class="btn-group btn-group-sm" role="group" style="box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                                <button type="button" class="btn btn-outline-secondary font-weight-bold" onclick="zoomOjtDoc(-0.05)" title="Zoom Out" style="padding: 5px 10px;"><i class="bi bi-zoom-out"></i></button>
                                <button type="button" class="btn btn-outline-secondary font-weight-bold" id="ojtZoomLabel" onclick="zoomOjtDoc(0)" style="min-width: 52px; padding: 5px 10px;">100%</button>
                                <button type="button" class="btn btn-outline-secondary font-weight-bold" onclick="zoomOjtDoc(0.05)" title="Zoom In" style="padding: 5px 10px;"><i class="bi bi-zoom-in"></i></button>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-primary font-weight-bold" onclick="addChecklistItem()" style="border-radius: 4px; padding: 5px 12px; display: inline-flex; align-items: center; gap: 4px;">
                                <i class="bi bi-plus-circle mr-1"></i> Add Task Item
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary font-weight-bold" onclick="resetToStandardHrCriteria()" title="Reset to standard 10 criteria provided by HR" style="border-radius: 4px; padding: 5px 12px; display: inline-flex; align-items: center; gap: 4px;">
                                <i class="bi bi-arrow-counterclockwise mr-1"></i> Reset to 10 HR Criteria
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-dark font-weight-bold" onclick="printOjtDocument()" style="border-radius: 4px; padding: 5px 12px; display: inline-flex; align-items: center; gap: 4px;">
                                <i class="bi bi-printer mr-1"></i> Print / Preview
                            </button>
                            <button type="button" class="btn btn-sm btn-success font-weight-bold" onclick="saveOjtChecklist()" style="background-color: #15803d; border-color: #15803d; border-radius: 4px; padding: 5px 16px; display: inline-flex; align-items: center; gap: 4px;">
                                <i class="bi bi-save mr-1"></i> Save Checklist
                            </button>
                        </div>
                    </div>

                    {{-- Canvas / Viewport Dokumen A4 (Skala zoom boleh laras) --}}
                    <div class="ojt-doc-viewport">
                        <div class="ojt-doc-wrapper" id="ojtDocWrapper">
                            <div id="ojtPrintArea" style="display: flex; flex-direction: column; align-items: center; width: 100%;">
                                
                                @php
                                    $defaultHrCriteriaList = [
                                        ['task_description' => 'Understands the objective and purpose of the training', 'criteria' => 'Employee can explain the purpose, objective and expected outcome of the task/process'],
                                        ['task_description' => 'Understands the process flow and work procedure', 'criteria' => 'Employee can explain the sequence of activities and key steps required to perform the task'],
                                        ['task_description' => 'Performs the task according to the applicable SOP / Work Instruction', 'criteria' => 'Employee performs the task correctly and follows the current approved SOP/WI or established work process'],
                                        ['task_description' => 'Demonstrates correct use of system, tools or equipment', 'criteria' => 'Employee can correctly use the relevant system, equipment, tools or forms required to perform the task'],
                                        ['task_description' => 'Applies Good Documentation Practice (GDocP) and Data Integrity requirements', 'criteria' => 'Employee records information accurately, completely, legibly and contemporaneously, where applicable'],
                                        ['task_description' => 'Completes the task accurately and within the required timeframe', 'criteria' => 'Employee completes the assigned task correctly within the expected time without compromising quality or compliance'],
                                        ['task_description' => 'Demonstrates ability to identify and respond to errors/deviations', 'criteria' => 'Employee knows what to do when an error, discrepancy, abnormal condition or deviation is identified, including escalation where required'],
                                        ['task_description' => 'Performs the task with minimal supervision', 'criteria' => 'Employee is able to perform the task correctly with minimal guidance after training'],
                                        ['task_description' => 'Demonstrates understanding of safety and compliance requirements', 'criteria' => 'Employee follows applicable safety, GMP, regulatory and departmental requirements related to the task'],
                                        ['task_description' => 'Overall competency demonstrated', 'criteria' => 'Employee demonstrates sufficient knowledge, skill and understanding to perform the assigned task independently'],
                                    ];
                                    $criteriaItems = (!empty($checklistTemplates) && count($checklistTemplates) >= 10) ? $checklistTemplates : $defaultHrCriteriaList;
                                    $criteriaList = collect($criteriaItems)->values();
                                    $page1Criteria = $criteriaList->slice(0, 4)->values();
                                    $page2Criteria = $criteriaList->slice(4)->values();
                                @endphp

                                {{-- ═══════════════════════════════════════════════
                                     MUKA SURAT 1: HEADER, BAHAGIAN A, B, C (KRITERIA 1 - 4)
                                     ═══════════════════════════════════════════════ --}}
                                <div class="ojt-doc-sheet" id="ojtPage1">
                                    <div class="ojt-sheet-content">
                                        {{-- Header Dokumen: Logo Syarikat & Tajuk Form TND --}}
                                        <div class="text-center mb-2.5">
                                            <img src="{{ asset('Logo_Ain_Baru.png') }}" style="height: 44px; max-width: 220px; object-fit: contain; margin-bottom: 6px;" alt="AIN MEDICARE">
                                            <h2 style="font-size: 13pt; font-weight: 800; text-transform: uppercase; margin: 0; color: #000000; letter-spacing: 0.3px;">JOB OBSERVATION & COMPETENCY ASSESSMENT FORM</h2>
                                        </div>

                                        {{-- Bahagian Objektif Latihan --}}
                                        <div style="font-size: 9pt; font-weight: 800; text-transform: uppercase; margin: 6px 0 3px; color: #000000;">OBJECTIVES</div>
                                        <p style="font-size: 8pt; line-height: 1.4; text-align: justify; color: #000000; margin-bottom: 8px;">
                                            To assess the level of understanding, knowledge, and competency of personnel in performing their assigned tasks. The assessment includes the proper use of applicable computer systems, tools, and work processes in accordance with the relevant SOP, Work Instruction, or established work procedure. This record provides documented evidence of personnel competency and forms part of the personnel qualification requirements for the assigned Job Description.
                                        </p>

                                        {{-- Bahagian A: Maklumat Pekerja (Employee Information) --}}
                                        <div style="font-size: 9pt; font-weight: 800; margin: 8px 0 4px; text-decoration: underline; color: #000000;">Part A: Employee Information</div>
                                        <table class="ojt-doc-table">
                                            <tr>
                                                <td style="width: 26%; font-weight: 700;">Employee Name</td>
                                                <td><input type="text" class="ojt-doc-input" placeholder="[Employee Name (Auto-populated during observation)]" value=""></td>
                                            </tr>
                                            <tr>
                                                <td style="font-weight: 700;">Employee No.</td>
                                                <td><input type="text" class="ojt-doc-input" placeholder="[Employee No.]" value=""></td>
                                            </tr>
                                            <tr>
                                                <td style="font-weight: 700;">Department</td>
                                                <td><input type="text" class="ojt-doc-input" placeholder="[Department]" value=""></td>
                                            </tr>
                                            <tr>
                                                <td style="font-weight: 700;">Section</td>
                                                <td><input type="text" class="ojt-doc-input" placeholder="[Section]" value=""></td>
                                            </tr>
                                        </table>

                                        {{-- Bahagian B: Butiran Latihan (Training Details) --}}
                                        <div style="font-size: 9pt; font-weight: 800; margin: 8px 0 4px; text-decoration: underline; color: #000000;">Part B: Training Details</div>
                                        <table class="ojt-doc-table">
                                            <tr>
                                                <td colspan="2" style="padding: 4px 6px;">
                                                    <span style="font-weight: 700;">Training Title / Module: </span>
                                                    <span style="font-weight: 700; margin-left: 6px;">{{ $trs }} - {{ $training->title ?? $trs }}</span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="width: 50%;">
                                                    <span style="font-weight: 700;">Date Start Observation: </span>
                                                    <input type="text" class="ojt-doc-input d-inline-block" style="width: 140px;" value="{{ date('d/m/Y') }}">
                                                </td>
                                                <td style="width: 50%;">
                                                    <span style="font-weight: 700;">Time Start Observation: </span>
                                                    <input type="text" class="ojt-doc-input d-inline-block" style="width: 120px;" value="09:00 AM">
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>
                                                    <span style="font-weight: 700;">Date End Observation: </span>
                                                    <input type="text" class="ojt-doc-input d-inline-block" style="width: 140px;" value="{{ date('d/m/Y') }}">
                                                </td>
                                                <td>
                                                    <span style="font-weight: 700;">Time End Observation: </span>
                                                    <input type="text" class="ojt-doc-input d-inline-block" style="width: 120px;" value="05:00 PM">
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>
                                                    <span style="font-weight: 700;">Total Day Observation: </span>
                                                    <input type="text" class="ojt-doc-input d-inline-block" style="width: 120px;" value="1.0 Day">
                                                </td>
                                                <td>
                                                    <span style="font-weight: 700;">Total Time Observation: </span>
                                                    <input type="text" class="ojt-doc-input d-inline-block" style="width: 120px;" value="8.0 Hours">
                                                </td>
                                            </tr>
                                        </table>

                                        {{-- Bahagian C: Kriteria Penilaian (Assessment Criteria) --}}
                                        <div style="font-size: 9pt; font-weight: 800; margin: 8px 0 4px; text-decoration: underline; color: #000000;">Part C: Assessment Criteria</div>
                                        
                                        {{-- Jadual Rubrik Penilaian (Rubric Table Skor 1 - 4) --}}
                                        <table class="ojt-doc-table">
                                            <thead>
                                                <tr>
                                                    <th style="width: 8%;">Score</th>
                                                    <th style="width: 32%; text-align: left; padding-left: 8px;">Rating</th>
                                                    <th style="width: 60%; text-align: left; padding-left: 8px;">Definitions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                    <td style="text-align: center; font-weight: 700; font-size: 9pt;">4</td>
                                                    <td style="font-weight: 700;">Exceeds Expectations</td>
                                                    <td>Performs the task correctly and independently with excellent understanding and minimal/no supervision.</td>
                                                </tr>
                                                <tr>
                                                    <td style="text-align: center; font-weight: 700; font-size: 9pt;">3</td>
                                                    <td style="font-weight: 700;">Meets Expectations</td>
                                                    <td>Performs the task correctly according to SOP/WI or established procedure with minimal guidance.</td>
                                                </tr>
                                                <tr>
                                                    <td style="text-align: center; font-weight: 700; font-size: 9pt;">2</td>
                                                    <td style="font-weight: 700;">Partially Meets Expectations</td>
                                                    <td>Performs the task with some errors or requires additional guidance/supervision.</td>
                                                </tr>
                                                <tr>
                                                    <td style="text-align: center; font-weight: 700; font-size: 9pt;">1</td>
                                                    <td style="font-weight: 700;">Does Not Meet Expectations</td>
                                                    <td>Unable to perform the task correctly and requires re-training before qualification.</td>
                                                </tr>
                                            </tbody>
                                        </table>

                                        <div style="font-size: 8pt; font-style: italic; margin: 4px 0 4px; color: #000000;">Please circle the appropriate score.</div>

                                        {{-- Table Kriteria Boleh Edit: Muka Surat 1 (Item 1 hingga 4) --}}
                                        <table class="ojt-doc-table" id="ojtCriteriaDocTablePage1">
                                            <thead>
                                                <tr>
                                                    <th style="width: 5%;">No.</th>
                                                    <th style="width: 69%; text-align: left; padding-left: 8px;">
                                                        Assessment Criteria & Acceptance Description <span class="no-print" style="font-weight: normal; font-size: 7.5pt; opacity: 0.85;">(Click text to edit)</span>
                                                    </th>
                                                    <th colspan="4" style="width: 20%;">Score</th>
                                                    <th class="no-print" style="width: 6%;">Action</th>
                                                </tr>
                                            </thead>
                                            <tbody id="ojtCriteriaDocBodyPage1">
                                                @foreach($page1Criteria as $idx => $critItem)
                                                    @php
                                                        $rNum = $idx + 1;
                                                        $tTask = is_object($critItem) ? ($critItem->task_description ?? '') : ($critItem['task_description'] ?? '');
                                                        $tCrit = is_object($critItem) ? ($critItem->criteria ?? '') : ($critItem['criteria'] ?? '');
                                                        $tCritClean = trim($tCrit, "()");
                                                    @endphp
                                                    <tr class="ojt-criteria-row" id="ojt_row_{{ $rNum }}" data-idx="{{ $rNum }}">
                                                        <td class="ojt-row-num" style="text-align: center; font-weight: 700; font-size: 9pt;">{{ $rNum }}</td>
                                                        <td>
                                                            <textarea class="ojt-task-desc-input ojt-task-desc" rows="1" placeholder="Enter assessment criteria title / task...">{{ $tTask }}</textarea>
                                                            <textarea class="ojt-criteria-desc-input ojt-criteria-desc" rows="1" placeholder="(Enter acceptance criteria / what compliant looks like...)">@if($tCritClean)({{ $tCritClean }})@endif</textarea>
                                                        </td>
                                                        <td class="ojt-score-box">
                                                            <span class="ojt-score-circle" onclick="setRowScore({{ $rNum }}, 1)" data-score="1">1</span>
                                                        </td>
                                                        <td class="ojt-score-box">
                                                            <span class="ojt-score-circle" onclick="setRowScore({{ $rNum }}, 2)" data-score="2">2</span>
                                                        </td>
                                                        <td class="ojt-score-box">
                                                            <span class="ojt-score-circle" onclick="setRowScore({{ $rNum }}, 3)" data-score="3">3</span>
                                                        </td>
                                                        <td class="ojt-score-box">
                                                            <span class="ojt-score-circle selected" onclick="setRowScore({{ $rNum }}, 4)" data-score="4">4</span>
                                                        </td>
                                                        <td class="no-print" style="text-align: center;">
                                                            <button type="button" class="btn btn-sm btn-link text-danger p-0 font-weight-bold" onclick="removeChecklistItem({{ $rNum }})" title="Remove this criteria">
                                                                <i class="bi bi-trash"></i>
                                                            </button>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>

                                    {{-- Footer Muka Surat 1 --}}
                                    <div class="ojt-sheet-footer">1</div>
                                </div>{{-- /ojtPage1 --}}

                                {{-- ═══════════════════════════════════════════════
                                     MUKA SURAT 2: HEADER, KRITERIA 5 - 10, TOTAL SCORE & PART D
                                     ═══════════════════════════════════════════════ --}}
                                <div class="ojt-doc-sheet sheet-break" id="ojtPage2">
                                    <div class="ojt-sheet-content">
                                        {{-- Header & Logo untuk Muka Surat 2 --}}
                                        <div class="text-center" style="margin-bottom: 12px;">
                                            <img src="{{ asset('Logo_Ain_Baru.png') }}" style="height: 44px; max-width: 220px; object-fit: contain;" alt="AIN MEDICARE">
                                        </div>

                                        {{-- Table Kriteria Boleh Edit: Muka Surat 2 (Item 5 hingga 10 & Jumlah Markah) --}}
                                        <table class="ojt-doc-table" id="ojtCriteriaDocTablePage2">
                                            <thead>
                                                <tr>
                                                    <th style="width: 5%;">No.</th>
                                                    <th style="width: 69%; text-align: left; padding-left: 8px;">
                                                        Assessment Criteria & Acceptance Description <span class="no-print" style="font-weight: normal; font-size: 7.5pt; opacity: 0.85;">(Click text to edit)</span>
                                                    </th>
                                                    <th colspan="4" style="width: 20%;">Score</th>
                                                    <th class="no-print" style="width: 6%;">Action</th>
                                                </tr>
                                            </thead>
                                            <tbody id="ojtCriteriaDocBodyPage2">
                                                @foreach($page2Criteria as $idx => $critItem)
                                                    @php
                                                        $rNum = $idx + 5;
                                                        $tTask = is_object($critItem) ? ($critItem->task_description ?? '') : ($critItem['task_description'] ?? '');
                                                        $tCrit = is_object($critItem) ? ($critItem->criteria ?? '') : ($critItem['criteria'] ?? '');
                                                        $tCritClean = trim($tCrit, "()");
                                                    @endphp
                                                    <tr class="ojt-criteria-row" id="ojt_row_{{ $rNum }}" data-idx="{{ $rNum }}">
                                                        <td class="ojt-row-num" style="text-align: center; font-weight: 700; font-size: 9pt;">{{ $rNum }}</td>
                                                        <td>
                                                            <textarea class="ojt-task-desc-input ojt-task-desc" rows="1" placeholder="Enter assessment criteria title / task...">{{ $tTask }}</textarea>
                                                            <textarea class="ojt-criteria-desc-input ojt-criteria-desc" rows="1" placeholder="(Enter acceptance criteria / what compliant looks like...)">@if($tCritClean)({{ $tCritClean }})@endif</textarea>
                                                        </td>
                                                        <td class="ojt-score-box">
                                                            <span class="ojt-score-circle" onclick="setRowScore({{ $rNum }}, 1)" data-score="1">1</span>
                                                        </td>
                                                        <td class="ojt-score-box">
                                                            <span class="ojt-score-circle" onclick="setRowScore({{ $rNum }}, 2)" data-score="2">2</span>
                                                        </td>
                                                        <td class="ojt-score-box">
                                                            <span class="ojt-score-circle" onclick="setRowScore({{ $rNum }}, 3)" data-score="3">3</span>
                                                        </td>
                                                        <td class="ojt-score-box">
                                                            <span class="ojt-score-circle selected" onclick="setRowScore({{ $rNum }}, 4)" data-score="4">4</span>
                                                        </td>
                                                        <td class="no-print" style="text-align: center;">
                                                            <button type="button" class="btn btn-sm btn-link text-danger p-0 font-weight-bold" onclick="removeChecklistItem({{ $rNum }})" title="Remove this criteria">
                                                                <i class="bi bi-trash"></i>
                                                            </button>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                            <tfoot>
                                                <tr>
                                                    <td colspan="2" style="text-align: right; font-weight: 800; font-size: 9pt; padding-right: 12px;">Total Score</td>
                                                    <td colspan="4" style="text-align: center; font-weight: 800; font-size: 10pt;" id="ojtTotalScoreDisplay">
                                                        40
                                                    </td>
                                                    <td class="no-print" style="text-align: center; font-size: 8pt; font-weight: 700; color: #64748b;" id="ojtMaxScoreDisplay">
                                                        / 40
                                                    </td>
                                                </tr>
                                            </tfoot>
                                        </table>

                                        {{-- Penilaian Keseluruhan (Overall Assessment: Competent / Not Yet Competent) --}}
                                        <div style="margin: 8px 0;">
                                            <div style="font-size: 9pt; font-weight: 800; margin-bottom: 4px; color: #000000;">Overall Assessment:</div>
                                            <div class="d-flex align-items-center gap-2 mb-1" style="font-size: 8.5pt; color: #000000; cursor: pointer;" onclick="toggleOverallAssessment('competent')">
                                                <span class="ojt-chk-square checked" id="ojtChkCompetent"></span>
                                                <span class="font-weight-bold">Competent – Meets / Exceeds Expectations (Score 21 - 40)</span>
                                            </div>
                                            <div class="d-flex align-items-center gap-2" style="font-size: 8.5pt; color: #000000; cursor: pointer;" onclick="toggleOverallAssessment('not_yet')">
                                                <span class="ojt-chk-square" id="ojtChkNotYet"></span>
                                                <span class="font-weight-bold">Not Yet Competent – Re-training Required (Score 1 - 20)</span>
                                            </div>
                                        </div>

                                        {{-- Ruangan Komen Superior / Trainer --}}
                                        <table class="ojt-doc-table" style="margin-top: 8px;">
                                            <tr>
                                                <td style="width: 25%; font-weight: 700; font-size: 8.5pt; vertical-align: top;">Superior / Trainer comment:</td>
                                                <td style="padding: 2px;">
                                                    <textarea class="ojt-doc-input" rows="2" placeholder="Enter supervisor observation feedback or notes here..." style="resize: vertical;"></textarea>
                                                </td>
                                            </tr>
                                        </table>

                                        {{-- Bahagian D: Kelulusan & Pengesahan (Approval) --}}
                                        <div style="font-size: 9pt; font-weight: 800; margin: 10px 0 4px; text-decoration: underline; color: #000000;">Part D: Approval</div>
                                        <table class="ojt-doc-table">
                                            <tr>
                                                <td style="width: 50%; vertical-align: top; padding: 6px;">
                                                    <div style="font-weight: 700; margin-bottom: 24px;">Checked by:</div>
                                                    <div style="border-top: 1px solid #000000; padding-top: 4px;">
                                                        <div><span style="font-weight: 700;">Name: </span><input type="text" class="ojt-doc-input d-inline-block" style="width: 180px;" placeholder="Supervisor Name"></div>
                                                        <div style="margin-top: 2px;"><span style="font-weight: 700;">Date: </span><input type="text" class="ojt-doc-input d-inline-block" style="width: 140px;" value="{{ date('d/m/Y') }}"></div>
                                                    </div>
                                                </td>
                                                <td style="width: 50%; vertical-align: top; padding: 6px;">
                                                    <div style="font-weight: 700; margin-bottom: 24px;">Approved by:</div>
                                                    <div style="border-top: 1px solid #000000; padding-top: 4px;">
                                                        <div><span style="font-weight: 700;">Name: </span><input type="text" class="ojt-doc-input d-inline-block" style="width: 180px;" placeholder="HOD / Manager Name"></div>
                                                        <div style="margin-top: 2px;"><span style="font-weight: 700;">Date: </span><input type="text" class="ojt-doc-input d-inline-block" style="width: 140px;" value="{{ date('d/m/Y') }}"></div>
                                                    </div>
                                                </td>
                                            </tr>
                                        </table>

                                    </div>

                                    {{-- Footer Muka Surat 2 --}}
                                    <div class="ojt-sheet-footer">2</div>
                                </div>{{-- /ojtPage2 --}}

                            </div>{{-- /ojtPrintArea --}}
                        </div>{{-- /ojtDocWrapper --}}
                    </div>{{-- /ojt-doc-viewport --}}

                </div>
            </div>

        </div>{{-- /panel_soalan --}}

    </div>{{-- /kerangka --}}
</div>
@endsection

@section('scripts')
<script>
// Dataset master untuk Topics dan Sessions bagi filter carian live typeahead secara real-time
const allTopicsData = [
    @if(isset($sessions))
        @foreach($sessions as $s)
            { type: 'session', code: {!! json_encode($s->code) !!}, title: {!! json_encode($s->title) !!}, ojt: {!! json_encode($s->ojt_code ?? '') !!} },
        @endforeach
    @endif
    @if(isset($availableTopics))
        @foreach($availableTopics as $top)
            { type: 'topic', code: {!! json_encode($top->code) !!}, title: {!! json_encode($top->title) !!}, ojt: {!! json_encode($top->ojt_code ?? '') !!} },
        @endforeach
    @endif
];

let selectedDropdownIndex = -1;

// Helper untuk sanitize teks HTML bagi mengelakkan kerentanan XSS
function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
}

// Callback handler bila user pilih mana-mana topic daripada senarai dropdown
window.onTopicSelected = function(topicNo) {
    if (!topicNo) return;
    const url = new URL(window.location.href);
    const ref = url.searchParams.get('ref') || 'hg14';
    window.location.href = `{{ url('/training/setup') }}/${encodeURIComponent(topicNo)}?ref=${encodeURIComponent(ref)}`;
};

// Tapis senarai topic mengikut query carian user dan render keputusan ke floating dropdown
function filterTopics(query) {
    const q = (query || '').toLowerCase().trim();
    const resultsContainer = document.getElementById('topicSearchResults');
    if (!resultsContainer) return;

    selectedDropdownIndex = -1;

    let filtered = allTopicsData;
    if (q) {
        filtered = allTopicsData.filter(item => {
            return (item.code && item.code.toLowerCase().includes(q)) ||
                   (item.title && item.title.toLowerCase().includes(q)) ||
                   (item.ojt && item.ojt.toLowerCase().includes(q));
        });
    }

    if (filtered.length === 0) {
        resultsContainer.innerHTML = `
            <div class="p-3 text-center text-muted" style="font-size: 10.5px;">
                <i class="bi bi-search text-warning mr-1"></i> No matching topics found for "<strong>${escapeHtml(q)}</strong>"
            </div>
        `;
    } else {
        let html = '';
        let currentType = '';
        const currentTrs = {!! json_encode($trs) !!};

        filtered.slice(0, 50).forEach((item, idx) => {
            if (item.type !== currentType) {
                currentType = item.type;
                const headerLabel = currentType === 'session' ? '── Recent Training Sessions (TRS) ──' : '── Master OJT Topics (IN_0150A) ──';
                html += `<div class="px-2 py-1 bg-light text-muted font-weight-bold" style="font-size: 8.5px; text-transform: uppercase; border-bottom: 1px solid #e2e8f0; letter-spacing: 0.3px;">${headerLabel}</div>`;
            }
            const isCurrent = item.code === currentTrs;
            html += `
                <div class="topic-item-row px-2 py-1.5 d-flex align-items-center justify-content-between" 
                     data-code="${escapeHtml(item.code)}"
                     data-index="${idx}"
                     onclick="onTopicSelected('${escapeHtml(item.code)}')" 
                     style="cursor: pointer; border-bottom: 1px solid #f1f5f9; font-size: 10px; transition: background 0.15s ease; ${isCurrent ? 'background-color: #e0f2fe;' : ''}">
                    <div style="min-width: 0; flex-grow: 1;">
                        <div class="d-flex align-items-center mb-1 flex-wrap" style="gap: 6px;">
                            <span class="badge" style="background: ${item.type === 'session' ? '#eff6ff' : '#e2e8f0'}; color: ${item.type === 'session' ? '#004085' : '#0f172a'}; border: 1.5px solid ${item.type === 'session' ? '#004085' : '#64748b'}; font-size: 11px; font-weight: 800; font-family: monospace; padding: 3px 8px; border-radius: 4px;">${escapeHtml(item.code)}</span>
                            ${item.ojt ? `<span class="badge" style="background:#fee2e2; color:#991b1b; border: 1.5px solid #ef4444; font-size: 11px; font-weight:800; font-family: monospace; padding: 3px 8px; border-radius: 4px;">${escapeHtml(item.ojt)}</span>` : ''}
                        </div>
                        <div class="font-weight-extrabold text-slate-900" style="font-size: 12px; line-height: 1.35; color: #0f172a; max-width: 320px;" title="${escapeHtml(item.title)}">
                            ${escapeHtml(item.title)}
                        </div>
                    </div>
                    ${isCurrent ? '<i class="bi bi-check2-circle text-primary font-weight-bold ml-1" style="font-size: 13px;"></i>' : ''}
                </div>
            `;
        });
        resultsContainer.innerHTML = html;
    }
    resultsContainer.style.display = 'block';
}

// Buka floating dropdown carian topic
function openTopicDropdown() {
    const input = document.getElementById('topicSearchInput');
    filterTopics(input ? input.value : '');
}

// Toggle buka/tutup floating dropdown carian topic
function toggleTopicDropdown() {
    const resultsContainer = document.getElementById('topicSearchResults');
    if (resultsContainer && resultsContainer.style.display === 'block') {
        resultsContainer.style.display = 'none';
    } else {
        const input = document.getElementById('topicSearchInput');
        if (input) input.focus();
        openTopicDropdown();
    }
}

// Kawal navigasi keyboard (Arrow Down, Arrow Up, Enter, Escape) dalam menu dropdown topic
function handleTopicKeydown(e) {
    const resultsContainer = document.getElementById('topicSearchResults');
    if (!resultsContainer || resultsContainer.style.display !== 'block') return;

    const rows = resultsContainer.querySelectorAll('.topic-item-row');
    if (rows.length === 0) return;

    if (e.key === 'ArrowDown') {
        e.preventDefault();
        selectedDropdownIndex = Math.min(selectedDropdownIndex + 1, rows.length - 1);
        highlightDropdownRow(rows);
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        selectedDropdownIndex = Math.max(selectedDropdownIndex - 1, 0);
        highlightDropdownRow(rows);
    } else if (e.key === 'Enter') {
        e.preventDefault();
        if (selectedDropdownIndex >= 0 && rows[selectedDropdownIndex]) {
            const code = rows[selectedDropdownIndex].getAttribute('data-code');
            if (code) onTopicSelected(code);
        } else if (rows.length > 0) {
            const code = rows[0].getAttribute('data-code');
            if (code) onTopicSelected(code);
        }
    } else if (e.key === 'Escape') {
        resultsContainer.style.display = 'none';
    }
}

// Highlight baris dropdown yang dipilih dan auto-scroll ke item aktif
function highlightDropdownRow(rows) {
    rows.forEach((row, idx) => {
        if (idx === selectedDropdownIndex) {
            row.style.backgroundColor = '#bae6fd';
            row.scrollIntoView({ block: 'nearest' });
        } else {
            row.style.backgroundColor = '';
        }
    });
}

// Tutup dropdown secara automatik bila user klik di luar kawasan carian
document.addEventListener('click', function(e) {
    const searchWrap = document.getElementById('topicSearchInput')?.closest('.position-relative');
    const resultsContainer = document.getElementById('topicSearchResults');
    if (searchWrap && resultsContainer && !searchWrap.contains(e.target)) {
        resultsContainer.style.display = 'none';
    }
});

// 10 rubrik kriteria standard HR untuk templat OJT checklist
const DEFAULT_HR_CRITERIA = [
    {
        task_description: "Understands the objective and purpose of the training",
        criteria: "Employee can explain the purpose, objective and expected outcome of the task/process"
    },
    {
        task_description: "Understands the process flow and work procedure",
        criteria: "Employee can explain the sequence of activities and key steps required to perform the task"
    },
    {
        task_description: "Performs the task according to the applicable SOP / Work Instruction",
        criteria: "Employee performs the task correctly and follows the current approved SOP/WI or established work process"
    },
    {
        task_description: "Demonstrates correct use of system, tools or equipment",
        criteria: "Employee can correctly use the relevant system, equipment, tools or forms required to perform the task"
    },
    {
        task_description: "Applies Good Documentation Practice (GDocP) and Data Integrity requirements",
        criteria: "Employee records information accurately, completely, legibly and contemporaneously, where applicable"
    },
    {
        task_description: "Completes the task accurately and within the required timeframe",
        criteria: "Employee completes the assigned task correctly within the expected time without compromising quality or compliance"
    },
    {
        task_description: "Demonstrates ability to identify and respond to errors/deviations",
        criteria: "Employee knows what to do when an error, discrepancy, abnormal condition or deviation is identified, including escalation where required"
    },
    {
        task_description: "Performs the task with minimal supervision",
        criteria: "Employee is able to perform the task correctly with minimal guidance after training"
    },
    {
        task_description: "Demonstrates understanding of safety and compliance requirements",
        criteria: "Employee follows applicable safety, GMP, regulatory and departmental requirements related to the task"
    },
    {
        task_description: "Overall competency demonstrated",
        criteria: "Employee demonstrates sufficient knowledge, skill and understanding to perform the assigned task independently"
    }
];

const existingChecklist = {!! json_encode($checklistTemplates ?? []) !!};

let currentOjtZoom = 1.0;

// Laraskan saiz zoom (Zoom In, Zoom Out, Reset 100%) untuk paparan canvas dokumen OJT
function zoomOjtDoc(delta) {
    if (delta === 0) {
        currentOjtZoom = 1.0;
    } else {
        currentOjtZoom = Math.min(1.5, Math.max(0.6, currentOjtZoom + delta));
    }
    const wrapper = document.getElementById('ojtDocWrapper');
    if (wrapper) wrapper.style.transform = `scale(${currentOjtZoom})`;
    const lbl = document.getElementById('ojtZoomLabel');
    if (lbl) lbl.innerText = `${Math.round(currentOjtZoom * 100)}%`;
}

// Laraskan ketinggian textarea secara automatik mengikut kandungan teks input
function fitTextarea(ta) {
    if (!ta) return;
    ta.style.height = 'auto';
    ta.style.height = Math.max(20, ta.scrollHeight) + 'px';
}

let checklistCounter = 0;

// Tambah baris kriteria OJT baharu ke dalam dokumen (diagihkan antara Page 1 dan Page 2)
function addChecklistItem(taskDesc = '', criteriaDesc = '', defaultScore = 4) {
    checklistCounter++;
    const idx = checklistCounter;
    
    const p1Body = document.getElementById('ojtCriteriaDocBodyPage1');
    const p2Body = document.getElementById('ojtCriteriaDocBodyPage2');
    if (!p1Body && !p2Body) return;

    let targetBody = p2Body || p1Body;
    if (p1Body && p1Body.querySelectorAll('.ojt-criteria-row').length < 4) {
        targetBody = p1Body;
    }

    const tr = document.createElement('tr');
    tr.className = 'ojt-criteria-row';
    tr.id = `ojt_row_${idx}`;
    tr.dataset.idx = idx;

    tr.innerHTML = `
        <td class="ojt-row-num" style="text-align: center; font-weight: 700; font-size: 9pt;"></td>
        <td>
            <textarea class="ojt-task-desc-input ojt-task-desc" rows="1" placeholder="Enter assessment criteria title / task..."></textarea>
            <textarea class="ojt-criteria-desc-input ojt-criteria-desc" rows="1" placeholder="(Enter acceptance criteria / what compliant looks like...)"></textarea>
        </td>
        <td class="ojt-score-box">
            <span class="ojt-score-circle ${defaultScore === 1 ? 'selected' : ''}" onclick="setRowScore(${idx}, 1)" data-score="1">1</span>
        </td>
        <td class="ojt-score-box">
            <span class="ojt-score-circle ${defaultScore === 2 ? 'selected' : ''}" onclick="setRowScore(${idx}, 2)" data-score="2">2</span>
        </td>
        <td class="ojt-score-box">
            <span class="ojt-score-circle ${defaultScore === 3 ? 'selected' : ''}" onclick="setRowScore(${idx}, 3)" data-score="3">3</span>
        </td>
        <td class="ojt-score-box">
            <span class="ojt-score-circle ${defaultScore === 4 ? 'selected' : ''}" onclick="setRowScore(${idx}, 4)" data-score="4">4</span>
        </td>
        <td class="no-print" style="text-align: center;">
            <button type="button" class="btn btn-sm btn-link text-danger p-0 font-weight-bold" onclick="removeChecklistItem(${idx})" title="Remove this criteria">
                <i class="bi bi-trash"></i>
            </button>
        </td>
    `;

    targetBody.appendChild(tr);

    const taTask = tr.querySelector('.ojt-task-desc');
    const taCrit = tr.querySelector('.ojt-criteria-desc');

    taTask.value = taskDesc || '';
    if (criteriaDesc) {
        const cleanCrit = criteriaDesc.replace(/^\(|\)$/g, '').trim();
        taCrit.value = cleanCrit ? `(${cleanCrit})` : '';
    } else {
        taCrit.value = '';
    }

    setTimeout(() => {
        fitTextarea(taTask);
        fitTextarea(taCrit);
    }, 10);

    taTask.addEventListener('input', () => fitTextarea(taTask));
    taCrit.addEventListener('input', () => fitTextarea(taCrit));

    updateOjtRowNumbers();
    calculateOjtScores();
}

// Tetapkan pilihan skor (1 hingga 4) bagi baris kriteria tertentu
function setRowScore(idx, score) {
    const tr = document.getElementById(`ojt_row_${idx}`);
    if (!tr) return;
    tr.querySelectorAll('.ojt-score-circle').forEach(circle => {
        const cScore = parseInt(circle.dataset.score, 10);
        if (cScore === score) {
            circle.classList.add('selected');
        } else {
            circle.classList.remove('selected');
        }
    });
    calculateOjtScores();
}

// Kira jumlah markah OJT dan kemaskini paparan skor serta status penilaian
function calculateOjtScores() {
    let totalScore = 0;
    const rows = document.querySelectorAll('.ojt-criteria-row');
    const rowCount = rows.length;

    rows.forEach(tr => {
        const selectedCircle = tr.querySelector('.ojt-score-circle.selected');
        if (selectedCircle) {
            totalScore += parseInt(selectedCircle.dataset.score, 10) || 0;
        }
    });

    const maxScore = rowCount * 4;
    const totalDisplay = document.getElementById('ojtTotalScoreDisplay');
    const maxDisplay = document.getElementById('ojtMaxScoreDisplay');
    const badge = document.getElementById('ojtCriteriaCountBadge');

    if (totalDisplay) totalDisplay.innerText = totalScore;
    if (maxDisplay) maxDisplay.innerText = `/ ${maxScore}`;
    if (badge) badge.innerText = `${rowCount} Criteria`;

    // Auto-toggle status penilaian keseluruhan berdasarkan jumlah markah (>= 21 Competent)
    const chkCompetent = document.getElementById('ojtChkCompetent');
    const chkNotYet = document.getElementById('ojtChkNotYet');

    if (chkCompetent && chkNotYet) {
        if (totalScore >= 21) {
            chkCompetent.classList.add('checked');
            chkNotYet.classList.remove('checked');
        } else if (totalScore > 0 && totalScore <= 20) {
            chkNotYet.classList.add('checked');
            chkCompetent.classList.remove('checked');
        } else {
            chkCompetent.classList.remove('checked');
            chkNotYet.classList.remove('checked');
        }
    }
}

// Toggle manual untuk checkbox penilaian keseluruhan (Competent / Not Yet Competent)
function toggleOverallAssessment(type) {
    const chkCompetent = document.getElementById('ojtChkCompetent');
    const chkNotYet = document.getElementById('ojtChkNotYet');
    if (!chkCompetent || !chkNotYet) return;

    if (type === 'competent') {
        chkCompetent.classList.toggle('checked');
        chkNotYet.classList.remove('checked');
    } else {
        chkNotYet.classList.toggle('checked');
        chkCompetent.classList.remove('checked');
    }
}

// Susun semula nombor turutan bagi setiap baris kriteria OJT
function updateOjtRowNumbers() {
    const rows = document.querySelectorAll('.ojt-criteria-row');
    rows.forEach((tr, index) => {
        const numCell = tr.querySelector('.ojt-row-num');
        if (numCell) numCell.innerText = index + 1;
    });
}

// Buang baris kriteria tertentu daripada senarai checklist
function removeChecklistItem(idx) {
    const tr = document.getElementById(`ojt_row_${idx}`);
    if (tr) tr.remove();
    updateOjtRowNumbers();
    calculateOjtScores();
}

// Reset semula dokumen kepada 10 kriteria rubrik standard HR
function resetToStandardHrCriteria() {
    if (confirm('Reset observation checklist to the standard 10 criteria provided by HR? Any custom criteria edits will be replaced.')) {
        const p1Body = document.getElementById('ojtCriteriaDocBodyPage1');
        const p2Body = document.getElementById('ojtCriteriaDocBodyPage2');
        if (p1Body) p1Body.innerHTML = '';
        if (p2Body) p2Body.innerHTML = '';
        checklistCounter = 0;
        DEFAULT_HR_CRITERIA.forEach(item => {
            addChecklistItem(item.task_description, item.criteria, 4);
        });
    }
}

// Cetak dokumen OJT checklist menggunakan fungsi print browser
function printOjtDocument() {
    window.print();
}

// Simpan templat OJT checklist ke database melalui AJAX POST request
async function saveOjtChecklist() {
    const items = [];
    let hasError = false;

    document.querySelectorAll('.ojt-criteria-row').forEach(tr => {
        const taskDesc = tr.querySelector('.ojt-task-desc').value.trim();
        let criteriaDesc = tr.querySelector('.ojt-criteria-desc').value.trim();
        criteriaDesc = criteriaDesc.replace(/^\(|\)$/g, '').trim();

        if (!taskDesc) {
            hasError = true;
            return;
        }

        items.push({
            task_description: taskDesc,
            criteria: criteriaDesc
        });
    });

    if (hasError) {
        showAlert('warning', 'Validation Error', 'Please enter an Assessment Criteria title for all rows.');
        return;
    }

    if (items.length === 0) {
        showAlert('warning', 'Empty Checklist', 'Please add at least one criteria item before saving.');
        return;
    }

    startProcessing('SAVING OJT CHECKLIST...', 'Please wait while the OJT observation checklist template is saved...');

    try {
        const r = await fetch('/training/setup/{{ $trs }}/checklist', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
            body: JSON.stringify({ checklist: items })
        });
        stopProcessing();
        const d = await r.json();
        if (d.success) {
            showSuccessCard('OJT Checklist Saved', `OJT Observation Checklist for <strong>{{ $trs }}</strong> has been saved successfully with <strong>${items.length}</strong> rubric criteria.`);
        } else {
            showAlert('danger', 'Save Failed', d.message || 'The checklist could not be saved. Please try again.');
        }
    } catch(e) {
        stopProcessing();
        showAlert('danger', 'Connection Error', 'Failed to save the OJT checklist. Please check your network connection.');
    }
}

// Inisialisasi awal bila DOM selesai dimuatkan (load existing quiz questions, listeners & kiraan skor)
document.addEventListener('DOMContentLoaded', function () {
    const existing = {!! json_encode($quiz ? $quiz->questions : []) !!};
    if (existing && existing.length > 0) {
        existing.forEach(q => addQuestion(q));
    }
    updateCount();

    checklistCounter = document.querySelectorAll('.ojt-criteria-row').length;

    // Pasang dynamic auto-fitting pada semua textarea kriteria sedia ada
    document.querySelectorAll('.ojt-task-desc, .ojt-criteria-desc').forEach(ta => {
        fitTextarea(ta);
        ta.addEventListener('input', () => fitTextarea(ta));
    });

    calculateOjtScores();

    // Aktifkan tab OJT checklist atau Quiz soalan secara dinamik berdasarkan parameter tab
    const urlParams = new URLSearchParams(window.location.search);
    const tab = urlParams.get('tab');
    if (tab === 'checklist' || tab === 'ojt') {
        const link = document.getElementById('tab-ojt-link');
        if (link) {
            $(link).tab('show');
        }
    } else if (tab === 'quiz') {
        const link = document.getElementById('tab-quiz-link');
        if (link) {
            $(link).tab('show');
        }
    }
});

let qCounter = 0;

// Tambah kad soalan baharu ke dalam Quiz Question Builder
function addQuestion(qData = null) {
    const emptyState = document.getElementById('emptyQState');
    if (emptyState) emptyState.remove();

    qCounter++;
    const qId   = qCounter;
    const qText = qData ? qData.question_text : '';
    const qPts  = qData ? qData.points : 10;
    const isMul = qData ? (qData.is_multiple === true || qData.is_multiple === 1) : false;

    let corrArr = [];
    if (qData) {
        if (Array.isArray(qData.correct_answer)) corrArr = qData.correct_answer.map(Number);
        else if (qData.correct_answer !== null && qData.correct_answer !== undefined) corrArr = [Number(qData.correct_answer)];
    } else { corrArr = [0]; }

    const opts = (qData && qData.options && qData.options.length)
        ? qData.options
        : ['', '', '', ''];

    const card = document.createElement('div');
    card.className = 'qcard';
    card.id = `qc_${qId}`;

    card.innerHTML = `
        <div class="qcard-hdr">
            <span class="qnum-badge">Question ${qId}</span>
            <div style="display:flex;align-items:center;gap:10px;">
                <div class="type-toggle-wrap">
                    <div class="form-check form-switch mb-0" style="padding-left:2.2rem;">
                        <input class="form-check-input q-mt" type="checkbox" id="qmt_${qId}" ${isMul?'checked':''} onchange="toggleType(this,${qId})" style="cursor:pointer;">
                        <label class="q-tl" for="qmt_${qId}" style="font-size:10.5px;font-weight:800;color:#000000;cursor:pointer;margin:0;">${isMul?'Multiple Answer':'Single Answer'}</label>
                    </div>
                </div>
                <button type="button" class="btn-rm-q" onclick="removeQuestion(${qId})">× Remove</button>
            </div>
        </div>

        <textarea class="q-textarea q-text" placeholder="Type question ${qId} here… (resize by dragging the bottom-right corner)" rows="2">${escH(qText)}</textarea>

        <div class="ans-section-title">
            <span>Answer Options <span style="font-size:10px;font-weight:800;color:#15803d;">(✓ = mark correct)</span></span>
            <button type="button" class="btn-add-opt" onclick="addOption(${qId})">+ Add Option</button>
        </div>

        <div class="ans-options-list" id="opts_${qId}">
            ${buildOptionRows(opts, corrArr, qId, isMul)}
        </div>

        <div class="qcard-ftr">
            <div class="left">
                <div class="pts-wrap">
                    <span class="pts-lbl">Points:</span>
                    <input type="number" class="form-control si pts-inp q-pts" value="${qPts}" min="1">
                </div>
            </div>
        </div>
    `;

    document.getElementById('questionsContainer').appendChild(card);
    // Scroll kad soalan baharu ke dalam paparan skrin
    card.scrollIntoView({ behavior: 'smooth', block: 'end' });
    updateCount();
}

// Bina senarai baris pilihan jawapan (Answer Options A, B, C...) bagi kad soalan
function buildOptionRows(opts, corrArr, qId, isMul) {
    const lblClasses = ['lbl-a','lbl-b','lbl-c','lbl-d','lbl-e','lbl-f'];
    return opts.map((o, i) => {
        const L      = String.fromCharCode(65 + i);
        const chk    = corrArr.includes(i) ? 'checked' : '';
        const typ    = isMul ? 'checkbox' : 'radio';
        const nm     = isMul ? `qm_${qId}[]` : `qr_${qId}`;
        const isCor  = corrArr.includes(i);
        const lblCls = lblClasses[i % lblClasses.length];
        return `<div class="ans-option ${isCor ? 'is-correct' : ''} q-opt-row" data-i="${i}">
            <span class="ans-lbl ${lblCls}">${L}</span>
            <input type="${typ}" name="${nm}" value="${i}" class="ans-chk q-chk" ${chk} onchange="markCorrect(this, ${qId})" title="Mark as correct answer">
            <textarea class="ans-txt q-opt-txt" rows="1" placeholder="Type option ${L} here…" oninput="autoResize(this)">${escH(o)}</textarea>
            <button type="button" class="ans-rm" onclick="removeOption(this,${qId})" title="Remove option">×</button>
        </div>`;
    }).join('');
}

// Highlight baris jawapan betul (warna hijau) bila radio atau checkbox ditanda
function markCorrect(chkEl, qId) {
    const con = document.getElementById(`opts_${qId}`);
    con.querySelectorAll('.q-opt-row').forEach(row => row.classList.remove('is-correct'));
    if (chkEl.type === 'radio') {
        if (chkEl.checked) chkEl.closest('.q-opt-row').classList.add('is-correct');
    } else {
        con.querySelectorAll('.q-chk:checked').forEach(c => c.closest('.q-opt-row').classList.add('is-correct'));
    }
}

// Tukar jenis soalan antara Single Answer (Radio) dan Multiple Answer (Checkbox)
function toggleType(tog, qId) {
    const isMul = tog.checked;
    tog.closest('.qcard').querySelector('.q-tl').textContent = isMul ? 'Multiple Answer' : 'Single Answer';
    const con = document.getElementById(`opts_${qId}`);
    con.querySelectorAll('.q-chk').forEach((inp, i) => {
        inp.type = isMul ? 'checkbox' : 'radio';
        inp.name = isMul ? `qm_${qId}[]` : `qr_${qId}`;
        if (!isMul) inp.checked = false;
    });
    if (!isMul) {
        const first = con.querySelector('.q-chk');
        if (first) { first.checked = true; first.closest('.q-opt-row').classList.add('is-correct'); }
    }
    // Kemaskini semula status highlight jawapan betul bagi soalan ini
    markCorrectAll(qId);
}

// Kemaskini tanda jawapan betul untuk semua option dalam soalan
function markCorrectAll(qId) {
    const con = document.getElementById(`opts_${qId}`);
    con.querySelectorAll('.q-opt-row').forEach(row => row.classList.remove('is-correct'));
    con.querySelectorAll('.q-chk:checked').forEach(c => c.closest('.q-opt-row').classList.add('is-correct'));
}

// Tambah pilihan jawapan (option) baharu ke dalam soalan kuiz (maksimum 8)
function addOption(qId) {
    const con    = document.getElementById(`opts_${qId}`);
    const card   = document.getElementById(`qc_${qId}`);
    const isMul  = card.querySelector('.q-mt').checked;
    const count  = con.querySelectorAll('.q-opt-row').length;
    if (count >= 8) { alert('Maximum 8 options allowed.'); return; }
    const L      = String.fromCharCode(65 + count);
    const typ    = isMul ? 'checkbox' : 'radio';
    const nm     = isMul ? `qm_${qId}[]` : `qr_${qId}`;
    const lblClasses = ['lbl-a','lbl-b','lbl-c','lbl-d','lbl-e','lbl-f'];
    const lblCls = lblClasses[count % lblClasses.length];
    const row    = document.createElement('div');
    row.className  = 'ans-option q-opt-row';
    row.dataset.i  = count;
    row.innerHTML  = `
        <span class="ans-lbl ${lblCls}">${L}</span>
        <input type="${typ}" name="${nm}" value="${count}" class="ans-chk q-chk" onchange="markCorrect(this,${qId})" title="Mark as correct">
        <textarea class="ans-txt q-opt-txt" rows="1" placeholder="Type option ${L} here…" oninput="autoResize(this)"></textarea>
        <button type="button" class="ans-rm" onclick="removeOption(this,${qId})" title="Remove">×</button>`;
    con.appendChild(row);
}

// Buang pilihan jawapan (option) daripada soalan (minimum 2 diperlukan)
function removeOption(btn, qId) {
    const con = document.getElementById(`opts_${qId}`);
    if (con.querySelectorAll('.q-opt-row').length <= 2) { alert('Minimum 2 options required.'); return; }
    btn.closest('.q-opt-row').remove();
    reIndexOptions(con, qId);
}

// Susun semula indeks huruf pilihan jawapan (A, B, C...) selepas option dibuang
function reIndexOptions(con, qId) {
    const isMul = con.closest('.qcard').querySelector('.q-mt').checked;
    con.querySelectorAll('.q-opt-row').forEach((row, i) => {
        const L = String.fromCharCode(65 + i);
        row.dataset.i = i;
        row.querySelector('.ans-lbl').textContent = L + '.';
        const chk = row.querySelector('.q-chk');
        chk.value = i;
        chk.type  = isMul ? 'checkbox' : 'radio';
        chk.name  = isMul ? `qm_${qId}[]` : `qr_${qId}`;
        row.querySelector('.q-opt-txt').placeholder = `Type option ${L} here…`;
    });
}

// Padam kad soalan daripada kuiz selepas pengesahan user
function removeQuestion(qId) {
    if (!confirm(`Remove Question ${qId}?`)) return;
    document.getElementById(`qc_${qId}`).remove();
    updateCount();
    if (document.querySelectorAll('.qcard').length === 0) {
        const container = document.getElementById('questionsContainer');
        const empty = document.createElement('div');
        empty.id = 'emptyQState';
        empty.style.cssText = 'text-align:center;padding:60px 20px;color:#94a3b8;';
        empty.innerHTML = `<i class="bi bi-patch-question" style="font-size:3rem;display:block;margin-bottom:12px;"></i><div style="font-size:14px;font-weight:700;">No questions yet</div><div style="font-size:12px;margin-top:4px;">Click <strong>Add Question</strong> to begin.</div>`;
        container.appendChild(empty);
    }
}

// Kemaskini badge jumlah soalan yang terpapar di header panel
function updateCount() {
    document.getElementById('qCountLbl').textContent = document.querySelectorAll('.qcard').length;
}

// Laraskan ketinggian textarea secara automatik mengikut kepanjangan teks
function autoResize(el) {
    el.style.height = 'auto';
    el.style.height = el.scrollHeight + 'px';
}

// Helper untuk escape aksara HTML bagi mengelakkan XSS
function escH(s) {
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

/* ── File Upload (Muat Naik Bahan Latihan & Handouts ke Server) ── */
// Muat naik fail handout sesi latihan ke server melalui AJAX FormData
async function uploadFileAjax(input) {
    if (!input.files || !input.files[0]) return;
    const fd = new FormData();
    fd.append('handout_file', input.files[0]);
    startProcessing('UPLOADING FILE...', 'Please wait while the handout is being uploaded...');
    try {
        const r = await fetch('{{ route("training.handouts.upload", $trs) }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
            body: fd
        });
        stopProcessing();
        const d = await r.json();
        if (d.success) {
            showSuccessCard('File Uploaded', 'Handout has been uploaded successfully.');
            setTimeout(() => location.reload(), 1500);
        } else {
            showAlert('danger', 'Upload Failed', d.message || 'The file could not be uploaded. Please try again.');
        }
    } catch(e) {
        stopProcessing();
        showAlert('danger', 'Upload Error', 'An unexpected error occurred while uploading the file. Please check your connection and try again.');
    }
}

// Padam fail handout daripada sistem melalui AJAX DELETE request selepas pengesahan
async function deleteHandout(id) {
    showConfirm('Delete Handout', 'Are you sure you want to delete this handout? This action cannot be undone.', async function() {
        startProcessing('DELETING...', 'Removing handout from the system...');
        try {
            const r = await fetch(`/training/handouts/${id}`, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
            });
            stopProcessing();
            const d = await r.json();
            if (d.success) {
                document.getElementById(`handout_row_${id}`).remove();
                showSuccessCard('Handout Deleted', 'The handout has been removed successfully.');
            } else {
                showAlert('danger', 'Delete Failed', d.message || 'Could not delete the handout.');
            }
        } catch(e) {
            stopProcessing();
            showAlert('danger', 'Delete Error', 'An unexpected error occurred while deleting. Please try again.');
        }
    });
}

/* ── Save Quiz (Simpan Konfigurasi & Soalan Kuiz ke Database) ── */
// Validasi input dan simpan konfigurasi kuiz serta senarai soalan ke database via API POST
async function saveQuizSetup() {
    const title = document.getElementById('quiz_title').value.trim();
    const ps    = document.getElementById('quiz_passing_score').value;
    const tl    = document.getElementById('quiz_time_limit').value;

    if (!title) { showAlert('warning', 'Validation Error', 'Please enter a quiz title before saving.'); return; }

    const questions = [];
    let hasError = false;

    document.querySelectorAll('.qcard').forEach((card, idx) => {
        const qText = card.querySelector('.q-text').value.trim();
        if (!qText) { hasError = true; return; }

        const pts   = card.querySelector('.q-pts').value;
        const isMul = card.querySelector('.q-mt').checked;
        const qId   = parseInt(card.id.replace('qc_', ''));

        const opts  = Array.from(card.querySelectorAll('.q-opt-txt')).map(e => e.value.trim()).filter(v => v !== '');
        const corr  = Array.from(card.querySelectorAll('.q-chk:checked')).map(e => parseInt(e.value));
        const ca    = isMul ? corr : (corr.length ? String(corr[0]) : '0');

        if (opts.length < 2) { hasError = true; return; }

        questions.push({
            question_text:  qText,
            options:        opts,
            correct_answer: ca,
            is_multiple:    isMul,
            points:         parseInt(pts)
        });
    });

    if (hasError) { showAlert('warning', 'Incomplete Questions', 'Please complete all questions — each must have question text and at least 2 answer options.'); return; }
    if (!questions.length) { showAlert('warning', 'No Questions', 'Please add at least one question before saving the quiz.'); return; }

    startProcessing('SAVING QUIZ...', 'Please wait while the quiz setup is being saved...');

    try {
        const r = await fetch('/api/quiz/{{ $trs }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
            body: JSON.stringify({ title, passing_score: ps, time_limit_minutes: tl, questions })
        });
        stopProcessing();
        const d = await r.json();
        if (d.success) {
            showSuccessCard('Quiz Saved', `Quiz setup for <strong>{{ $trs }}</strong> has been saved successfully with <strong>${questions.length}</strong> question(s).`);
        } else {
            showAlert('danger', 'Save Failed', d.message || 'The quiz could not be saved. Please review your inputs and try again.');
        }
    } catch(e) {
        stopProcessing();
        showAlert('danger', 'Connection Error', 'Failed to save the quiz. Please check your network connection and try again.');
    }
}
</script>
@endsection
