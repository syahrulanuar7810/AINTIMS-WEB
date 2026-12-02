@extends('layouts.app')

@section('title', 'Training Management Workflow')

@section('styles')
<style>
    body { 
        background: url('{{ asset('AIN_BG_NEW.png') }}?v={{ time() }}') no-repeat center center fixed !important; 
        background-size: cover !important;
        color: #0f172a !important; 
        min-height: 100vh;
    }
    
    .wf-container {
        background: transparent !important;
        backdrop-filter: none !important;
        -webkit-backdrop-filter: none !important;
        border: none !important;
        padding: 10px 0 25px 0 !important;
        margin-top: 5px;
        margin-bottom: 25px;
        box-shadow: none !important;
    }
    
    /* Horizontal Panel matching VB6 header styles */
    .wf-info-bar {
        background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%) !important;
        border: 1px solid rgba(255, 255, 255, 0.2) !important;
        padding: 10px 18px;
        font-size: 11.5px;
        font-weight: 700;
        color: #f8fafc !important;
        border-radius: 10px !important;
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
        gap: 10px;
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.4), 0 5px 15px rgba(0, 0, 0, 0.25) !important;
    }
    
    .wf-info-group {
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
        align-items: center;
    }
    
    .wf-info-item {
        display: flex;
        align-items: center;
        gap: 6px;
    }
    
    .wf-info-item span.label {
        color: #94a3b8 !important;
        text-transform: uppercase;
        font-size: 10px;
        letter-spacing: 0.5px;
    }
    
    .wf-info-item span.value {
        color: #38bdf8 !important;
        background: rgba(15, 23, 42, 0.7) !important;
        border: 1px solid rgba(56, 189, 248, 0.3) !important;
        padding: 3px 10px;
        border-radius: 4px;
        font-family: monospace;
        font-weight: 700;
    }

    /* Responsive Workflow Columns */
    .wf-workflow-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 25px;
        position: relative;
        align-items: stretch;
    }

    @media (max-width: 992px) {
        .wf-workflow-grid {
            grid-template-columns: 1fr;
        }
    }
    
    .wf-column {
        flex: 1;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 18px;
        background: rgba(255, 255, 255, 0.68) !important;
        backdrop-filter: blur(6px) saturate(160%);
        -webkit-backdrop-filter: blur(6px) saturate(160%);
        border: 1.5px solid rgba(255, 255, 255, 0.65) !important;
        border-radius: 12px;
        padding: 20px;
        height: 100%;
        box-shadow: 0 20px 45px -10px rgba(0, 0, 0, 0.35), 0 8px 20px rgba(0, 0, 0, 0.2);
    }
    
    .wf-column-header {
        border-bottom: 2.5px solid #004085;
        padding-bottom: 8px;
        margin-bottom: 5px;
    }
    
    .wf-column-title {
        font-size: 12px;
        font-weight: 800;
        color: #0f172a;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin: 0;
    }

    /* Workflow Cards */
    .wf-card {
        background: linear-gradient(180deg, #f1f5f9 0%, #e2e8f0 100%);
        border: 1.5px solid #475569;
        border-radius: 8px;
        display: flex;
        align-items: stretch;
        min-height: 64px; /* Increased height by 15% */
        cursor: pointer;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        box-shadow: 0 6px 16px rgba(15, 23, 42, 0.12), 0 2px 6px rgba(0, 0, 0, 0.08);
        text-decoration: none !important;
        position: relative !important;
        overflow: visible !important;
    }
    
    .wf-card:hover {
        border-color: #ef4444 !important;
        box-shadow: 0 0 25px rgba(239, 68, 68, 0.65), 0 12px 25px rgba(0, 0, 0, 0.3) !important;
        transform: translateY(-3.5px);
    }
    
    .wf-card.disabled-node {
        opacity: 0.55;
        cursor: not-allowed;
        pointer-events: none;
        background: #f1f5f9 !important;
        border-color: #cbd5e1 !important;
    }

    /* ---------- Task Center Aero Glass Button ---------- */
    .wf-task-glass-btn {
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        position: relative !important;
        width: 100% !important;
        min-height: 68px !important;
        padding: 10px 16px !important;
        margin-bottom: 14px !important;
        border-radius: 6px !important;
        text-decoration: none !important;
        color: #ffffff !important;
        text-align: center !important;
        
        /* Blue glass gradient */
        background: 
            linear-gradient(180deg, 
                rgba(255, 255, 255, 0.38) 0%, 
                rgba(255, 255, 255, 0.12) 48%, 
                rgba(0, 64, 133, 0.65) 50%,
                rgba(8, 64, 120, 0.98) 100%
            ),
            radial-gradient(ellipse at 50% 0%, rgba(56, 189, 248, 0.25), transparent 75%),
            #0955a5 !important;
        
        /* Beveled Metallic Glass Edge */
        border: 2px solid rgba(255, 255, 255, 0.45);
        
        /* 3D Glass Light Reflection & Shadow */
        box-shadow: 
            inset 0 1px 1px rgba(255, 255, 255, 0.7),
            inset 0 -1px 2px rgba(0, 0, 0, 0.8),
            0 4px 14px rgba(0, 0, 0, 0.45);
        
        transition: transform 0.2s ease, border-color 0.2s ease;
        animation: pulse-glass-green 2s infinite ease-in-out !important;
    }

    /* Aero Glass Specular Top Highlight */
    .wf-task-glass-btn::before {
        content: '' !important;
        position: absolute !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        height: 48% !important;
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.32) 0%, rgba(255, 255, 255, 0.04) 100%) !important;
        border-radius: 4px 4px 0 0 !important;
        pointer-events: none !important;
    }

    .wf-task-glass-btn:hover {
        text-decoration: none !important;
        color: #ffffff !important;
        animation: none !important;
        border-color: #38bdf8 !important;
        box-shadow: 
            inset 0 1px 1px rgba(255, 255, 255, 0.9),
            inset 0 -1px 2px rgba(0, 0, 0, 0.9),
            0 0 25px rgba(56, 189, 248, 0.8),
            0 6px 20px rgba(0, 0, 0, 0.5) !important;
        transform: translateY(-2px) scale(1.01) !important;
    }

    @keyframes pulse-glass-green {
        0% {
            border-color: rgba(255, 255, 255, 0.5);
            box-shadow: 
                inset 0 1px 1px rgba(255, 255, 255, 0.7),
                inset 0 -1px 2px rgba(0, 0, 0, 0.8),
                0 4px 14px rgba(0, 0, 0, 0.45),
                0 0 2px rgba(34, 197, 94, 0);
        }
        50% {
            border-color: #22c55e;
            box-shadow: 
                inset 0 1px 1px rgba(255, 255, 255, 0.9),
                inset 0 -1px 2px rgba(0, 0, 0, 0.8),
                0 0 28px rgba(34, 197, 94, 0.95),
                0 0 14px rgba(34, 197, 94, 0.7);
        }
        100% {
            border-color: rgba(255, 255, 255, 0.5);
            box-shadow: 
                inset 0 1px 1px rgba(255, 255, 255, 0.7),
                inset 0 -1px 2px rgba(0, 0, 0, 0.8),
                0 4px 14px rgba(0, 0, 0, 0.45),
                0 0 2px rgba(34, 197, 94, 0);
        }
    }

    .wf-task-btn-body {
        position: relative !important;
        z-index: 2 !important;
        text-align: center !important;
        display: flex !important;
        flex-direction: column !important;
        align-items: center !important;
        justify-content: center !important;
        width: 100% !important;
    }

    .wf-task-btn-title {
        font-size: 13.5px !important;
        font-weight: 900 !important;
        letter-spacing: 0.8px !important;
        color: #ffffff !important;
        text-transform: uppercase !important;
        text-shadow: 0 1px 3px rgba(0, 0, 0, 0.9), 0 0 10px rgba(255, 255, 255, 0.5) !important;
        text-align: center !important;
    }

    .wf-task-btn-desc {
        font-size: 9.5px !important;
        font-weight: 600 !important;
        color: #cbd5e1 !important;
        line-height: 1.35 !important;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.9) !important;
        text-align: center !important;
        max-width: 95% !important;
        margin: 0 auto !important;
    }
    
    /* Code Badge: Office 2006 Aero Dark Navy Blue Marble / Glass Finish */
    .wf-badge-code {
        background: 
            linear-gradient(180deg, 
                rgba(255, 255, 255, 0.45) 0%, 
                rgba(255, 255, 255, 0.15) 48%, 
                rgba(3, 37, 76, 0.88) 50%, 
                rgba(6, 26, 48, 0.98) 100%
            ),
            radial-gradient(ellipse at 50% 0%, rgba(56, 189, 248, 0.4), transparent 75%),
            #061a30 !important;
        border-right: 4px solid #dc2626 !important; /* Thick Red Border after program code */
        color: #ffffff !important;
        font-weight: 900 !important;
        font-size: 11.5px !important;
        letter-spacing: 0.5px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        width: 55px !important;
        flex-shrink: 0 !important;
        position: relative !important;
        overflow: hidden !important;
        border-top-left-radius: 6px !important;
        border-bottom-left-radius: 6px !important;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.95), 0 0 6px rgba(255, 255, 255, 0.4) !important;
        box-shadow: inset 0 1px 1px rgba(255, 255, 255, 0.6), inset -1px 0 2px rgba(0, 0, 0, 0.6) !important;
        transition: all 0.25s ease !important;
    }

    .wf-badge-code::before {
        content: '' !important;
        position: absolute !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        height: 48% !important;
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.28) 0%, rgba(255, 255, 255, 0.02) 100%) !important;
        pointer-events: none !important;
    }
    
    .wf-card:hover .wf-badge-code {
        background: 
            linear-gradient(180deg, 
                rgba(255, 255, 255, 0.45) 0%, 
                rgba(255, 255, 255, 0.15) 48%, 
                rgba(185, 28, 28, 0.85) 50%, 
                rgba(220, 38, 38, 1) 100%
            ),
            #dc2626 !important;
        color: #ffffff !important;
        border-right: 4px solid #ef4444 !important;
        box-shadow: inset 0 1px 2px rgba(255, 255, 255, 0.8), 0 0 10px rgba(239, 68, 68, 0.6) !important;
    }
    
    .wf-card-body {
        padding: 13px 15px; /* Proportionally expanded for 15% card height */
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-grow: 1;
        gap: 10px;
    }
    
    .wf-card-text {
        display: flex;
        flex-direction: column;
    }
    
    .wf-card-title {
        font-size: 12px;
        font-weight: 800;
        color: #000000;
        text-transform: uppercase;
        margin: 0;
        line-height: 1.2;
    }
    
    .wf-card-subtext {
        font-size: 10px;
        color: #334155;
        font-weight: 600;
        margin-top: 2px;
    }
    
    /* Connectors text */
    .wf-connector-label {
        font-size: 10.5px;
        font-weight: 800;
        color: #004085;
        text-transform: uppercase;
        margin: -5px 0 -5px 12px;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    
    /* Live Stats Bubble */
    .wf-bubble {
        font-size: 10.5px;
        font-weight: 700;
        background-color: #e0f2fe;
        color: #004085;
        padding: 2px 8px;
        border-radius: 12px;
        white-space: nowrap;
    }
    .wf-bubble-warning {
        background-color: #fef3c7;
        color: #b45309;
    }
    .wf-bubble-success {
        background-color: #dcfce7;
        color: #15803d;
    }

    /* Floating App Notification Pill Badge (WhatsApp / Telegram Mobile Badge Standard) */
    .wf-notif-pill {
        position: absolute;
        top: -9px;
        right: -8px;
        z-index: 30;
        background: linear-gradient(135deg, #f87171 0%, #ef4444 100%);
        color: #ffffff !important;
        font-size: 11px;
        font-weight: 900;
        min-width: 24px;
        height: 22px;
        padding: 0 7px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 3px 8px rgba(239, 68, 68, 0.45), 0 2px 4px rgba(0, 0, 0, 0.25);
        border: 2px solid #ffffff;
        line-height: 1;
        letter-spacing: -0.2px;
        pointer-events: none;
        animation: notif-pill-pop 0.35s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }

    @keyframes notif-pill-pop {
        0% { transform: scale(0.3); opacity: 0; }
        100% { transform: scale(1); opacity: 1; }
    }

    /* Development Status Badges */
    .wf-dev-status {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 3px 8px;
        border-radius: 4px;
        font-size: 9px;
        font-weight: 800;
        letter-spacing: 0.4px;
        text-transform: uppercase;
        white-space: nowrap;
        line-height: 1.1;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
    }
    .wf-dev-status-trial {
        background: #dcfce7;
        color: #15803d;
        border: 1px solid #86efac;
    }
    .wf-dev-status-progress {
        background: #fef3c7;
        color: #b45309;
        border: 1px solid #fde68a;
    }

    /* KPI Summary Cards — Compact Square Tile Standard */
    .kpi-card {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        padding: 6px 10px;
        transition: all 0.25s ease-in-out;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.02);
        max-width: 170px;
        min-height: 60px;
        margin: 0 auto;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .kpi-card:hover {
        border-color: #004085;
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(0, 64, 133, 0.2);
    }

    .kpi-title {
        font-size: 10px !important;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        color: var(--text-muted, #64748b);
        font-weight: 700 !important;
        white-space: nowrap !important;
    }

    .kpi-value {
        font-size: 10px !important;
        font-weight: 700 !important;
        line-height: 1.2;
        margin-top: 1px;
    }

    /* Pulse Green Border Attention Grabber */
    .pulse-green-card:not(.disabled-node) {
        animation: pulse-green-border 2s infinite ease-in-out !important;
    }
    .pulse-green-card:not(.disabled-node):hover {
        animation: none !important;
    }
    .pulse-green-card:not(.disabled-node) .wf-badge-code {
        animation: pulse-green-badge-border 2s infinite ease-in-out !important;
    }
    .pulse-green-card:not(.disabled-node):hover .wf-badge-code {
        animation: none !important;
    }

    @keyframes pulse-green-border {
        0% {
            border-color: #dc2626;
            box-shadow: 0 0 0 rgba(34, 197, 94, 0);
        }
        50% {
            border-color: #22c55e;
            box-shadow: 0 0 18px rgba(34, 197, 94, 0.85), 0 0 6px rgba(34, 197, 94, 0.5);
        }
        100% {
            border-color: #dc2626;
            box-shadow: 0 0 0 rgba(34, 197, 94, 0);
        }
    }

    @keyframes pulse-green-badge-border {
        0% {
            border-right-color: #dc2626;
        }
        50% {
            border-right-color: #22c55e;
        }
        100% {
            border-right-color: #dc2626;
        }
    }

    /* ═══ HG10 Green Emerald Aero Glass Card (TND Task Center) ═══ */
    .wf-card-emerald:not(.disabled-node) {
        background: 
            linear-gradient(180deg, 
                rgba(255, 255, 255, 0.35) 0%, 
                rgba(255, 255, 255, 0.12) 48%, 
                rgba(4, 120, 87, 0.88) 50%, 
                rgba(6, 78, 59, 0.98) 100%
            ),
            radial-gradient(ellipse at 50% 0%, rgba(52, 211, 153, 0.45), transparent 75%),
            #047857 !important;
        border: 1.5px solid #10b981 !important;
        box-shadow: 
            inset 0 1px 1px rgba(255, 255, 255, 0.7),
            inset 0 -1px 2px rgba(0, 0, 0, 0.6),
            0 4px 14px rgba(6, 78, 59, 0.4) !important;
        position: relative !important;
        overflow: hidden !important;
        animation: pulse-emerald-card 2s infinite ease-in-out !important;
    }

    /* Aero Glass Specular Top Highlight */
    .wf-card-emerald:not(.disabled-node)::before {
        content: '' !important;
        position: absolute !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        height: 48% !important;
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.32) 0%, rgba(255, 255, 255, 0.04) 100%) !important;
        border-radius: 4px 4px 0 0 !important;
        pointer-events: none !important;
    }

    /* Hover Effect: Illuminating Emerald Glow */
    .wf-card-emerald:not(.disabled-node):hover {
        background: 
            linear-gradient(180deg, 
                rgba(255, 255, 255, 0.48) 0%, 
                rgba(255, 255, 255, 0.18) 48%, 
                rgba(5, 150, 105, 0.95) 50%, 
                rgba(4, 120, 87, 1) 100%
            ),
            radial-gradient(ellipse at 50% 0%, rgba(110, 231, 183, 0.6), transparent 75%),
            #059669 !important;
        border-color: #34d399 !important;
        box-shadow: 
            inset 0 1px 2px rgba(255, 255, 255, 0.9),
            inset 0 -1px 2px rgba(0, 0, 0, 0.7),
            0 0 28px rgba(16, 185, 129, 0.95),
            0 6px 20px rgba(6, 78, 59, 0.6) !important;
        transform: translateY(-2px) scale(1.01) !important;
        animation: none !important;
    }

    /* Luminous Gold-Yellow Title for High Readability on Emerald Green */
    .wf-card-emerald:not(.disabled-node) .wf-card-title {
        color: #fde047 !important; /* Vivid Gold-Yellow for optimal readability */
        font-weight: 900 !important;
        letter-spacing: 0.4px !important;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.95), 0 0 8px rgba(0, 0, 0, 0.7) !important;
    }

    .wf-card-emerald:not(.disabled-node) .wf-card-subtext {
        color: #ffffff !important;
        font-weight: 700 !important;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.85) !important;
    }

    /* Code Badge: Standard Thick Red Vertical Border (Matching All Other Menu Cards) */
    .wf-card-emerald:not(.disabled-node) .wf-badge-code {
        background: 
            linear-gradient(180deg, 
                rgba(255, 255, 255, 0.42) 0%, 
                rgba(255, 255, 255, 0.14) 48%, 
                rgba(2, 44, 34, 0.85) 50%, 
                rgba(6, 78, 59, 1) 100%
            ),
            #064e3b !important;
        border-right: 4px solid #dc2626 !important;
        color: #ffffff !important;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.95), 0 0 6px rgba(255, 255, 255, 0.5) !important;
        box-shadow: inset 0 1px 1px rgba(255, 255, 255, 0.7), inset -1px 0 2px rgba(0, 0, 0, 0.6) !important;
    }

    .wf-card-emerald:not(.disabled-node):hover .wf-badge-code {
        background: 
            linear-gradient(180deg, 
                rgba(255, 255, 255, 0.55) 0%, 
                rgba(255, 255, 255, 0.20) 48%, 
                rgba(4, 120, 87, 0.95) 50%, 
                rgba(5, 150, 105, 1) 100%
            ),
            #059669 !important;
        border-right: 4px solid #ef4444 !important;
        box-shadow: inset 0 1px 2px rgba(255, 255, 255, 0.9), 0 0 12px rgba(239, 68, 68, 0.8) !important;
    }

    @keyframes pulse-emerald-card {
        0% {
            border-color: #10b981;
            box-shadow: 
                inset 0 1px 1px rgba(255, 255, 255, 0.7),
                inset 0 -1px 2px rgba(0, 0, 0, 0.6),
                0 4px 14px rgba(6, 78, 59, 0.4),
                0 0 2px rgba(16, 185, 129, 0);
        }
        50% {
            border-color: #34d399;
            box-shadow: 
                inset 0 1px 1px rgba(255, 255, 255, 0.9),
                inset 0 -1px 2px rgba(0, 0, 0, 0.6),
                0 0 28px rgba(16, 185, 129, 0.95),
                0 0 14px rgba(52, 211, 153, 0.7);
        }
        100% {
            border-color: #10b981;
            box-shadow: 
                inset 0 1px 1px rgba(255, 255, 255, 0.7),
                inset 0 -1px 2px rgba(0, 0, 0, 0.6),
                0 4px 14px rgba(6, 78, 59, 0.4),
                0 0 2px rgba(16, 185, 129, 0);
        }
    }

    /* ═══ HG15 Blue Aero Glass Card (Supervisor Task Center) — same design as HG10, blue color ═══ */
    .wf-card-blue:not(.disabled-node) {
        background: 
            linear-gradient(180deg, 
                rgba(255, 255, 255, 0.35) 0%, 
                rgba(255, 255, 255, 0.12) 48%, 
                rgba(0, 64, 133, 0.88) 50%, 
                rgba(2, 37, 76, 0.98) 100%
            ),
            radial-gradient(ellipse at 50% 0%, rgba(56, 189, 248, 0.45), transparent 75%),
            #004085 !important;
        border: 1.5px solid #0ea5e9 !important;
        box-shadow: 
            inset 0 1px 1px rgba(255, 255, 255, 0.7),
            inset 0 -1px 2px rgba(0, 0, 0, 0.6),
            0 4px 14px rgba(2, 37, 76, 0.4) !important;
        position: relative !important;
        overflow: hidden !important;
        animation: pulse-blue-card 2s infinite ease-in-out !important;
    }

    /* Aero Glass Specular Top Highlight */
    .wf-card-blue:not(.disabled-node)::before {
        content: '' !important;
        position: absolute !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        height: 48% !important;
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.32) 0%, rgba(255, 255, 255, 0.04) 100%) !important;
        border-radius: 4px 4px 0 0 !important;
        pointer-events: none !important;
    }

    /* Hover Effect: Illuminating Blue Glow */
    .wf-card-blue:not(.disabled-node):hover {
        background: 
            linear-gradient(180deg, 
                rgba(255, 255, 255, 0.48) 0%, 
                rgba(255, 255, 255, 0.18) 48%, 
                rgba(3, 105, 161, 0.95) 50%, 
                rgba(0, 64, 133, 1) 100%
            ),
            radial-gradient(ellipse at 50% 0%, rgba(125, 211, 252, 0.6), transparent 75%),
            #0369a1 !important;
        border-color: #38bdf8 !important;
        box-shadow: 
            inset 0 1px 2px rgba(255, 255, 255, 0.9),
            inset 0 -1px 2px rgba(0, 0, 0, 0.7),
            0 0 28px rgba(14, 165, 233, 0.95),
            0 6px 20px rgba(2, 37, 76, 0.6) !important;
        transform: translateY(-2px) scale(1.01) !important;
        animation: none !important;
    }

    /* Luminous Gold-Yellow Title for High Readability on Blue */
    .wf-card-blue:not(.disabled-node) .wf-card-title {
        color: #fde047 !important; /* Vivid Gold-Yellow for optimal readability */
        font-weight: 900 !important;
        letter-spacing: 0.4px !important;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.95), 0 0 8px rgba(0, 0, 0, 0.7) !important;
    }

    .wf-card-blue:not(.disabled-node) .wf-card-subtext {
        color: #ffffff !important;
        font-weight: 700 !important;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.85) !important;
    }

    /* Code Badge: Standard Thick Red Vertical Border (Matching All Other Menu Cards) */
    .wf-card-blue:not(.disabled-node) .wf-badge-code {
        background: 
            linear-gradient(180deg, 
                rgba(255, 255, 255, 0.42) 0%, 
                rgba(255, 255, 255, 0.14) 48%, 
                rgba(2, 25, 48, 0.85) 50%, 
                rgba(2, 37, 76, 1) 100%
            ),
            #061a30 !important;
        border-right: 4px solid #dc2626 !important;
        color: #ffffff !important;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.95), 0 0 6px rgba(255, 255, 255, 0.5) !important;
        box-shadow: inset 0 1px 1px rgba(255, 255, 255, 0.7), inset -1px 0 2px rgba(0, 0, 0, 0.6) !important;
    }

    .wf-card-blue:not(.disabled-node):hover .wf-badge-code {
        background: 
            linear-gradient(180deg, 
                rgba(255, 255, 255, 0.55) 0%, 
                rgba(255, 255, 255, 0.20) 48%, 
                rgba(0, 64, 133, 0.95) 50%, 
                rgba(3, 105, 161, 1) 100%
            ),
            #0369a1 !important;
        border-right: 4px solid #ef4444 !important;
        box-shadow: inset 0 1px 2px rgba(255, 255, 255, 0.9), 0 0 12px rgba(239, 68, 68, 0.8) !important;
    }

    @keyframes pulse-blue-card {
        0% {
            border-color: #0ea5e9;
            box-shadow: 
                inset 0 1px 1px rgba(255, 255, 255, 0.7),
                inset 0 -1px 2px rgba(0, 0, 0, 0.6),
                0 4px 14px rgba(2, 37, 76, 0.4),
                0 0 2px rgba(14, 165, 233, 0);
        }
        50% {
            border-color: #38bdf8;
            box-shadow: 
                inset 0 1px 1px rgba(255, 255, 255, 0.9),
                inset 0 -1px 2px rgba(0, 0, 0, 0.6),
                0 0 28px rgba(14, 165, 233, 0.95),
                0 0 14px rgba(56, 189, 248, 0.7);
        }
        100% {
            border-color: #0ea5e9;
            box-shadow: 
                inset 0 1px 1px rgba(255, 255, 255, 0.7),
                inset 0 -1px 2px rgba(0, 0, 0, 0.6),
                0 4px 14px rgba(2, 37, 76, 0.4),
                0 0 2px rgba(14, 165, 233, 0);
        }
    }
</style>
@endsection

@section('content')
<div class="container-fluid px-4 pt-3">
    @php
        $actualLevelNum = (int)substr(auth()->user()->getALevel('TEVAL'), 0, 2);
        $isDevUser = (trim(auth()->user()->EmpNo) === 'C2535') || ($actualLevelNum >= 4);

        if (session()->has('test_level')) {
            $userLevelNum = (int)session('test_level');
        } elseif (request()->has('test_level')) {
            $userLevelNum = (int)request()->get('test_level');
        } else {
            $userLevelNum = $actualLevelNum;
        }
        $emp = Auth::user()->employee;
        $preferName = $emp && !empty(trim($emp->EmpName ?? $emp->empname ?? $emp->fullname ?? '')) ? trim($emp->EmpName ?? $emp->empname ?? $emp->fullname ?? '') : trim(Auth::user()->EmpName);
        
        $clientIp = request()->ip();
        $host = gethostbyaddr($clientIp);
        $workstation = ($host !== $clientIp) ? explode('.', $host)[0] : $clientIp;
        if (in_array(strtolower($workstation), ['localhost', '127', '::1', '127.0.0.1'])) {
            $workstation = gethostname();
        }
        $workstation = strtoupper($workstation);
    @endphp
    
    <!-- Outer Fiori-style Layout Container -->
    <div class="wf-container">
        
        
        <!-- Legacy Welcome to AINTRIMS User Profile Panel -->
        <div class="card shadow-sm" style="background: rgba(255, 255, 255, 0.68) !important; backdrop-filter: blur(6px) saturate(160%); -webkit-backdrop-filter: blur(6px) saturate(160%); border: 1.5px solid rgba(255, 255, 255, 0.65) !important; border-radius: 6px !important; margin-bottom: 10pt !important; box-shadow: 0 8px 24px rgba(0, 0, 0, 0.25) !important; overflow: hidden;">
            <div class="card-header py-1.5 px-3 d-flex justify-content-between align-items-center" style="background: linear-gradient(90deg, #0f172a 0%, #004085 50%, #0f172a 100%) !important; border-bottom: 2px solid #ea580c !important; backdrop-filter: blur(10px); box-shadow: 0 2px 4px rgba(0, 0, 0, 0.15) !important;">
                <span class="font-weight-bold text-uppercase text-white" style="color: #ffffff !important; font-size: 11.5px; letter-spacing: 0.5px; text-shadow: 0 1px 2px rgba(0,0,0,0.8); display: inline-flex; align-items: center;"><i class="bi bi-person-badge-fill text-info mr-1.5" style="color: #38bdf8 !important;"></i> Welcome to AINTRIMS</span>
                <div class="d-flex align-items-center" style="gap: 5px;">
                    <span class="btn-hg08-view" style="width: 110px;">ADMIN VIEW</span>
                    <a href="{{ route('dashboard.switch', 'user') }}" target="aintims_user_dashboard" class="btn-hg08-view" style="width: 110px;">PERSONAL VIEW</a>
                    <a href="{{ route('flow_menu') }}" target="aintims_flow" class="btn-hg08-view" style="width: 150px;"><i class="bi bi-diagram-3-fill mr-1"></i> FLOW PROCESS MENU</a>
                </div>
            </div>
            <div class="card-body p-3 d-flex align-items-center flex-wrap" style="background: transparent !important;">
                <!-- Profile Photo -->
                <div class="profile-pic-container mr-4 mb-2 mb-md-0" style="width: 75px; height: 95px; border: 2px solid rgba(203, 213, 225, 0.8); background: rgba(255, 255, 255, 0.4); display: flex; align-items: center; justify-content: center; overflow: hidden; border-radius: 4px; box-shadow: inset 0 0 10px rgba(0,0,0,0.05);">
                    @php
                        $empNo = trim(Auth::user()->EmpNo);
                        $photoNetworkPath = "\\\\194.100.1.249\\TIME3\\Ain\\IMAGE\\" . $empNo . ".jpg";
                        $hasPhoto = file_exists($photoNetworkPath);
                    @endphp
                    @if($hasPhoto)
                        <img src="{{ route('employee.photo', $empNo) }}" style="width: 100%; height: 100%; object-fit: cover;">
                    @else
                        <svg width="100%" height="100%" viewBox="0 0 100 100" style="background-color: #0d8abc;">
                            <text x="50%" y="55%" font-size="34" font-family="'Segoe UI', Roboto, sans-serif" font-weight="bold" fill="#ffffff" dominant-baseline="middle" text-anchor="middle">
                                @php
                                    $words = explode(' ', preg_replace('/[^A-Za-z0-9 ]/', '', $preferName));
                                    $initials = substr($words[0] ?? '', 0, 1);
                                    if (count($words) > 1) {
                                        $initials .= substr($words[1] ?? '', 0, 1);
                                    }
                                @endphp
                                {{ strtoupper($initials) }}
                            </text>
                        </svg>
                    @endif
                </div>
                
                <!-- Profile Information Table -->
                <div class="d-flex flex-wrap flex-grow-1" style="gap: 15px 35px; font-size: 10px; color: #0f172a;">
                    <div>
                        <table style="border-collapse: collapse;">
                            <tr>
                                <td style="font-weight: 800 !important; font-size: 10px !important; color: #0f172a !important; padding-right: 12px; padding-bottom: 5px; white-space: nowrap !important; text-transform: uppercase;">User ID - Name</td>
                                <td style="padding-bottom: 5px;">
                                    <span class="profile-val profile-val-mono" style="min-width: 60px; width: auto; padding: 2px 7px !important; white-space: nowrap !important; display: inline-flex; align-items: center; justify-content: center; height: 21px; font-size: 10px !important; background-color: #0f172a !important; color: #ffffff !important; font-weight: 800 !important;">{{ Auth::user()->EmpNo }}</span>
                                    <strong style="margin-left: 8px; color: #0f172a !important; font-size: 10px !important; font-weight: 800 !important;">{{ $preferName }}</strong>
                                </td>
                            </tr>
                            <tr>
                                <td style="font-weight: 800 !important; font-size: 10px !important; color: #0f172a !important; padding-right: 12px; padding-bottom: 5px; white-space: nowrap !important; text-transform: uppercase;">Grade - Position</td>
                                <td style="padding-bottom: 5px;">
                                    <span class="profile-val" style="min-width: 60px; width: auto; padding: 2px 7px !important; white-space: nowrap !important; display: inline-flex; align-items: center; justify-content: center; height: 21px; font-size: 10px !important; background-color: #f1f5f9 !important; border: 1px solid #cbd5e1 !important; color: #0f172a !important; font-weight: 800 !important;">{{ $emp ? trim($emp->Grade) : 'GRADE4' }}</span>
                                    <span class="profile-val" style="min-width: 75px; width: auto; margin-left: 4px; padding: 2px 7px !important; white-space: nowrap !important; display: inline-flex; align-items: center; justify-content: center; height: 21px; font-size: 10px !important; background-color: #f1f5f9 !important; border: 1px solid #cbd5e1 !important; color: #0f172a !important; font-weight: 800 !important;">{{ $emp ? trim($emp->postcode) : 'OFFICER' }}</span>
                                </td>
                            </tr>
                            <tr>
                                <td style="font-weight: 800 !important; font-size: 10px !important; color: #0f172a !important; padding-right: 12px; white-space: nowrap !important; text-transform: uppercase;">Div - Dept - Sec</td>
                                <td>
                                    <span class="profile-val profile-val-navy" style="min-width: 42px; width: auto; padding: 2px 7px !important; white-space: nowrap !important; display: inline-flex; align-items: center; justify-content: center; height: 21px; font-size: 10px !important; background-color: #004085 !important; color: #ffffff !important; font-weight: 800 !important;">{{ $emp ? trim($emp->DivCode) : 'IFT' }}</span>
                                    <span class="profile-val profile-val-navy" style="min-width: 42px; width: auto; margin-left: 4px; padding: 2px 7px !important; white-space: nowrap !important; display: inline-flex; align-items: center; justify-content: center; height: 21px; font-size: 10px !important; background-color: #004085 !important; color: #ffffff !important; font-weight: 800 !important;">{{ $emp ? (trim($emp->deptcode) === 'IFS' ? 'IFT' : trim($emp->deptcode)) : 'IFT' }}</span>
                                    <span class="profile-val profile-val-navy" style="min-width: 42px; width: auto; margin-left: 4px; padding: 2px 7px !important; white-space: nowrap !important; display: inline-flex; align-items: center; justify-content: center; height: 21px; font-size: 10px !important; background-color: #004085 !important; color: #ffffff !important; font-weight: 800 !important;">{{ $emp ? trim($emp->seccode) : 'SDM' }}</span>
                                </td>
                            </tr>
                        </table>
                    </div>
                    
                    <div class="border-left pl-md-4 d-none d-md-block" style="border-color: #cbd5e1 !important;">
                        <table style="border-collapse: collapse;">
                            <tr>
                                <td style="font-weight: 800 !important; font-size: 10px !important; color: #0f172a !important; padding-right: 12px; padding-bottom: 5px; white-space: nowrap !important; text-transform: uppercase;">Workstation</td>
                                <td style="padding-bottom: 5px;">
                                    <span class="profile-val" style="min-width: 75px; width: auto; padding: 2px 7px !important; white-space: nowrap !important; display: inline-flex; align-items: center; justify-content: center; height: 21px; font-size: 10px !important; background-color: #0f172a !important; color: #ffffff !important; font-weight: 800 !important;">{{ $workstation }}</span>
                                </td>
                            </tr>
                            <tr>
                                <td style="font-weight: 800 !important; font-size: 10px !important; color: #0f172a !important; padding-right: 12px; padding-bottom: 5px; white-space: nowrap !important; text-transform: uppercase;">Login Date/Time</td>
                                <td style="padding-bottom: 5px;">
                                    <span class="profile-val profile-val-mono" style="min-width: 90px; width: auto; padding: 2px 7px !important; white-space: nowrap !important; display: inline-flex; align-items: center; justify-content: center; height: 21px; font-size: 10px !important; background-color: #0f172a !important; color: #ffffff !important; font-weight: 800 !important;">{{ date('d/M/Y') }}</span>
                                    <span id="clock" style="font-family: monospace; font-weight: 800; color: #16a34a !important; font-size: 10px !important; margin-left: 8px;">00:00:00</span>
                                </td>
                            </tr>
                            <tr>
                                <td style="font-weight: 800 !important; font-size: 10px !important; color: #0f172a !important; padding-right: 12px; white-space: nowrap !important; text-transform: uppercase;">Access Details</td>
                                <td>
                                    <div class="d-flex align-items-center flex-nowrap" style="gap: 5px;">
                                        <span class="profile-val text-center" style="min-width: 46px; width: auto; padding: 2px 7px !important; background-color: #004085 !important; border-color: #004085 !important; color: #ffffff !important; font-weight: 800; height: 21px; font-size: 10px !important; display: inline-flex; align-items: center; justify-content: center; border-radius: 3px; text-transform: uppercase; white-space: nowrap !important;">HG10</span>
                                        <span class="profile-val text-center" style="min-width: 52px; width: auto; padding: 2px 7px !important; background-color: #800000 !important; border-color: #800000 !important; color: #ffffff !important; font-weight: 800; height: 21px; font-size: 10px !important; display: inline-flex; align-items: center; justify-content: center; border-radius: 3px; white-space: nowrap !important;">LV: {{ $userLevelNum }}</span>
                                    </div>
                                </td>
                            </tr>
                        </table>
                    </div>
                    
                    <div class="border-left pl-md-4 d-none d-md-block" style="border-color: #cbd5e1 !important;">
                        <table style="border-collapse: collapse;">
                            <tr>
                                <td style="font-weight: 800 !important; font-size: 10px !important; color: #0f172a !important; padding-right: 12px; padding-bottom: 5px; white-space: nowrap !important; text-transform: uppercase;">Work Schedule</td>
                                <td style="padding-bottom: 5px;">
                                    <span class="profile-val" style="min-width: 75px; width: auto; padding: 2px 7px !important; white-space: nowrap !important; display: inline-flex; align-items: center; justify-content: center; height: 21px; font-size: 10px !important; background-color: #f1f5f9 !important; border: 1px solid #cbd5e1 !important; color: #0f172a !important; font-weight: 800 !important;">C</span>
                                </td>
                            </tr>
                            <tr>
                                <td style="font-weight: 800 !important; font-size: 10px !important; color: #0f172a !important; padding-right: 12px; padding-bottom: 5px; white-space: nowrap !important; text-transform: uppercase;">Work In</td>
                                <td style="padding-bottom: 5px;">
                                    <span class="profile-val profile-val-mono" style="min-width: 80px; width: auto; padding: 2px 7px !important; white-space: nowrap !important; display: inline-flex; align-items: center; justify-content: center; height: 21px; font-size: 10px !important; background-color: #eff6ff !important; border: 1px solid #93c5fd !important; color: #004085 !important; font-weight: 800 !important;">8:12:18 AM</span>
                                </td>
                            </tr>
                            <tr>
                                <td style="font-weight: 800 !important; font-size: 10px !important; color: #0f172a !important; padding-right: 12px; white-space: nowrap !important; text-transform: uppercase;">M/Parade</td>
                                <td>
                                    <span class="profile-val profile-val-mono" style="min-width: 80px; width: auto; padding: 2px 7px !important; white-space: nowrap !important; display: inline-flex; align-items: center; justify-content: center; height: 21px; font-size: 10px !important; background-color: #f0fdf4 !important; border: 1px solid #86efac !important; color: #15803d !important; font-weight: 800 !important;">8:12:38 AM</span>
                                </td>
                            </tr>
                        </table>
                    </div>

                    <!-- Column 4: 4 Summary KPI Cards (Filling remaining space on right) -->
                    <div class="border-left pl-md-4 d-none d-md-flex align-items-stretch flex-grow-1" style="border-color: rgba(203, 213, 225, 0.8) !important; gap: 10px; margin-left: 5px;">
                        <div style="flex: 1 1 0; min-width: 0; background: rgba(255, 255, 255, 0.45) !important; backdrop-filter: blur(6px); border: 1px solid rgba(203, 213, 225, 0.8) !important; border-radius: 4px; padding: 6px 10px; display: flex; flex-direction: column; justify-content: space-between; height: 75px; box-shadow: 0 2px 4px rgba(0,0,0,0.03);">
                            <div class="d-flex justify-content-between align-items-center">
                                <span style="font-weight: 800 !important; font-size: 9.5px !important; color: #0f172a !important; text-transform: uppercase; white-space: nowrap !important;">TRAININGS ATTENDED</span>
                                <i class="bi bi-journal-check text-primary" style="font-size: 11px !important;"></i>
                            </div>
                            <div>
                                <span class="profile-val profile-val-mono" style="font-size: 10px !important; font-weight: 800 !important; color: #004085 !important; background-color: #eff6ff !important; border: 1px solid #93c5fd !important; padding: 2px 7px !important;">{{ $stats['trainings_done'] ?? 20 }}</span>
                            </div>
                            <div style="color: #475569 !important; font-size: 8.5px !important; font-weight: 700; white-space: nowrap !important;">Total completed</div>
                        </div>

                        <div style="flex: 1 1 0; min-width: 0; background: rgba(255, 255, 255, 0.45) !important; backdrop-filter: blur(6px); border: 1px solid rgba(203, 213, 225, 0.8) !important; border-radius: 4px; padding: 6px 10px; display: flex; flex-direction: column; justify-content: space-between; height: 75px; box-shadow: 0 2px 4px rgba(0,0,0,0.03);">
                            <div class="d-flex justify-content-between align-items-center">
                                <span style="font-weight: 800 !important; font-size: 9.5px !important; color: #0f172a !important; text-transform: uppercase; white-space: nowrap !important;">VERIFIED SESSIONS</span>
                                <i class="bi bi-patch-check-fill text-success" style="font-size: 11px !important;"></i>
                            </div>
                            <div>
                                <span class="profile-val profile-val-mono" style="font-size: 10px !important; font-weight: 800 !important; color: #15803d !important; background-color: #f0fdf4 !important; border: 1px solid #86efac !important; padding: 2px 7px !important;">{{ $stats['verified_count'] ?? 7 }}</span>
                            </div>
                            <div style="color: #475569 !important; font-size: 8.5px !important; font-weight: 700; white-space: nowrap !important;">Verified by TND</div>
                        </div>

                        <div style="flex: 1 1 0; min-width: 0; background: rgba(255, 255, 255, 0.45) !important; backdrop-filter: blur(6px); border: 1px solid rgba(203, 213, 225, 0.8) !important; border-radius: 4px; padding: 6px 10px; display: flex; flex-direction: column; justify-content: space-between; height: 75px; box-shadow: 0 2px 4px rgba(0,0,0,0.03);">
                            <div class="d-flex justify-content-between align-items-center">
                                <span style="font-weight: 800 !important; font-size: 9.5px !important; color: #0f172a !important; text-transform: uppercase; white-space: nowrap !important;">AVG QUIZ SCORE</span>
                                <i class="bi bi-trophy-fill text-warning" style="font-size: 11px !important;"></i>
                            </div>
                            <div>
                                <span class="profile-val profile-val-mono" style="font-size: 10px !important; font-weight: 800 !important; color: #b45309 !important; background-color: #fffbeb !important; border: 1px solid #fde68a !important; padding: 2px 7px !important;">90%</span>
                            </div>
                            <div style="color: #475569 !important; font-size: 8.5px !important; font-weight: 700; white-space: nowrap !important;">Assessment grade</div>
                        </div>

                        <div style="flex: 1 1 0; min-width: 0; background: rgba(255, 255, 255, 0.45) !important; backdrop-filter: blur(6px); border: 1px solid rgba(203, 213, 225, 0.8) !important; border-radius: 4px; padding: 6px 10px; display: flex; flex-direction: column; justify-content: space-between; height: 75px; box-shadow: 0 2px 4px rgba(0,0,0,0.03);">
                            <div class="d-flex justify-content-between align-items-center">
                                <span style="font-weight: 800 !important; font-size: 9.5px !important; color: #0f172a !important; text-transform: uppercase; white-space: nowrap !important;">EFFECTIVENESS RATING</span>
                                <i class="bi bi-star-fill" style="font-size: 11px !important; color: #7c3aed;"></i>
                            </div>
                            <div>
                                <span class="profile-val profile-val-mono" style="font-size: 10px !important; font-weight: 800 !important; color: #6d28d9 !important; background-color: #f5f3ff !important; border: 1px solid #ddd6fe !important; padding: 2px 7px !important;">{{ number_format($stats['avg_effectiveness'] ?? 8.1, 1) }}%</span>
                            </div>
                            <div style="color: #475569 !important; font-size: 8.5px !important; font-weight: 700; white-space: nowrap !important;">6-Month TEE Rating</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @php
            $canTM = auth()->user()->hasPermission('training_management');
            $canEntry = auth()->user()->hasPermission('attendance_entry');
            $canKIV = auth()->user()->hasPermission('kiv_dev_form');
            $canEvalList = auth()->user()->hasPermission('evaluation_list');
            $canFinalVer = auth()->user()->hasPermission('tnd_final_verification');
            
            $userLevel = $userLevelNum;
            $canAdvTM = ($userLevel >= 4 && $canTM);
            $canAD01 = auth()->user()->getNumericALevel('AD01') > 0 && auth()->user()->getNumericALevel('AD01') <= 5;
            $canSettings = auth()->user()->hasPermission('system_settings');
            $canAudit = auth()->user()->hasPermission('audit_trail');
            $hasHg01 = auth()->user()->getNumericALevel('HG01') > 0 && auth()->user()->getNumericALevel('HG01') <= 5;
            $hasHg02 = auth()->user()->getNumericALevel('HG02') > 0 && auth()->user()->getNumericALevel('HG02') <= 5;

            // Strict Access Level Checks for Dashboard Cards
            // For AL "03" (Supervisor), disable: HG07, HG08, HG10, SETT, AUDT.
            // For AL "02" (Dept. Clerk), disable: HG01, HG02, HG03, HG05, TASK, HG07, HG08, HG09, HG10, SETT, AUDT.
            $activeHg01 = $hasHg01 && ($userLevel !== 2);
            $activeHg02 = $hasHg02 && ($userLevel !== 2);
            $activeHg03 = $canTM && ($userLevel !== 2);
            $activeHg05 = $canEntry && ($userLevel !== 2);
            
            // TASK / MAIN Card logic:
            // For AL "02", TASK card is replaced by MAIN (active).
            // For AL "03" or higher, TASK is active.
            // For others (01, 05), TASK is disabled.
            $showMainCard = ($userLevel === 2);
            $activeTaskCard = ($userLevel >= 3);
            
            $activeHg07 = $canTM && ($userLevel !== 2 && $userLevel !== 3);
            $activeHg08 = $canKIV && ($userLevel !== 2 && $userLevel !== 3);
            $activeHg09 = ($userLevel >= 3) && ($userLevel !== 2);
            $activeHg10 = $canFinalVer && ($userLevel !== 2 && $userLevel !== 3 && $userLevel >= 4);
            $activeHg11 = $canAdvTM && ($userLevel !== 2);
            $activeHg12 = $canAdvTM && ($userLevel !== 2);
            $activeHg14 = ($userLevel >= 3) && ($userLevel !== 2);
            $activeSett = $canSettings && ($userLevel !== 2 && $userLevel !== 3 && $userLevel >= 4);
            $activeAudt = $canAudit && ($userLevel !== 2 && $userLevel !== 3 && $userLevel >= 4);
        @endphp

        <!-- 3-Column Interactive Flowchart -->
        <div class="wf-workflow-grid" style="margin-top: 10pt !important;">
            
            <!-- COLUMN 1: SETUP & REGISTRATION -->
            <div class="wf-column">
                <div class="wf-column-header">
                    <h6 class="wf-column-title"><i class="bi bi-gear-wide-connected text-primary"></i> 1. Setup & Registration</h6>
                </div>

                <!-- Card: TM01 TMS Module Catalogue (Disabled) -->
                <a href="javascript:void(0)" class="wf-card disabled-node disabled-menu-item" style="opacity: 0.5; cursor: not-allowed;">
                    <div class="wf-badge-code">TM01</div>
                    <div class="wf-card-body">
                        <div class="wf-card-text">
                            <span class="wf-card-title text-muted">TMS Module Catalogue</span>
                        </div>
                        <i class="bi bi-lock-fill text-danger"></i>
                    </div>
                </a>

                <div class="wf-connector-label"><i class="bi bi-arrow-down-short"></i> Records Entry</div>

                <!-- Card HG01: Employee Training Record - Department -->
                <a href="{{ $activeHg01 ? route('hr.hg01.index') : 'javascript:void(0)' }}" target="aintims_hg01" class="wf-card {{ !$activeHg01 ? 'disabled-node' : '' }}">
                    {{-- Notification badge kept for future activation per user request:
                    @if(($stats['attend_records_count'] ?? 0) > 0)
                        <div class="wf-notif-pill" title="{{ $stats['attend_records_count'] }} records with status ATTEND submitted by Department">
                            {{ $stats['attend_records_count'] > 999 ? '999+' : $stats['attend_records_count'] }}
                        </div>
                    @endif
                    --}}
                    <div class="wf-badge-code">HG01</div>
                    <div class="wf-card-body">
                        <div class="wf-card-text">
                            <span class="wf-card-title">Employee Training Record - Department</span>
                        </div>
                        <div class="d-flex align-items-center" style="gap: 6px; margin-left: auto; flex-shrink: 0;">
                            <span class="wf-dev-status wf-dev-status-trial">READY FOR TRIAL</span>
                            @if(!$activeHg01) <i class="bi bi-lock-fill text-danger"></i> @endif
                        </div>
                    </div>
                </a>

                <!-- Card HG02: Employee Training Record - Training Department -->
                <a href="{{ $activeHg02 ? route('hr.hg02.index') : 'javascript:void(0)' }}" target="aintims_hg02" class="wf-card {{ !$activeHg02 ? 'disabled-node' : '' }}">
                    {{-- Notification badge kept for future activation per user request:
                    @if(($stats['attend_records_count'] ?? 0) > 0)
                        <div class="wf-notif-pill" title="{{ $stats['attend_records_count'] }} records with status ATTEND requiring TND attention">
                            {{ $stats['attend_records_count'] > 999 ? '999+' : $stats['attend_records_count'] }}
                        </div>
                    @endif
                    --}}
                    <div class="wf-badge-code">HG02</div>
                    <div class="wf-card-body">
                        <div class="wf-card-text">
                            <span class="wf-card-title">Employee Training Record - Training Department</span>
                        </div>
                        <div class="d-flex align-items-center" style="gap: 6px; margin-left: auto; flex-shrink: 0;">
                            <span class="wf-dev-status wf-dev-status-trial">READY FOR TRIAL</span>
                            @if(!$activeHg02) <i class="bi bi-lock-fill text-danger"></i> @endif
                        </div>
                    </div>
                </a>

                <div class="wf-connector-label"><i class="bi bi-arrow-down-short"></i> Topic Master</div>
                
                <!-- Card 1: HG03 Training Topic Master -->
                <a href="{{ $activeHg03 ? route('training.topics.index') : 'javascript:void(0)' }}" target="aintims_hg03" class="wf-card {{ !$activeHg03 ? 'disabled-node' : '' }}">
                    <div class="wf-badge-code">HG03</div>
                    <div class="wf-card-body">
                        <div class="wf-card-text">
                            <span class="wf-card-title">Training Topic Master</span>
                        </div>
                        <div class="d-flex align-items-center" style="gap: 6px; margin-left: auto; flex-shrink: 0;">
                            <span class="wf-dev-status wf-dev-status-trial">READY FOR TRIAL</span>
                            @if(!$activeHg03) <i class="bi bi-lock-fill text-danger"></i> @endif
                        </div>
                    </div>
                </a>

                <div class="wf-connector-label"><i class="bi bi-arrow-down-short"></i> Create New Session</div>

                <!-- Card HG05: CREATE NEW TRAINING SESSION -->
                <a href="{{ $activeHg05 ? route('training.create') : 'javascript:void(0)' }}" target="aintims_hg05" class="wf-card {{ !$activeHg05 ? 'disabled-node' : '' }}">
                    <div class="wf-badge-code">HG05</div>
                    <div class="wf-card-body">
                        <div class="wf-card-text">
                            <span class="wf-card-title">Create New Training Session</span>
                        </div>
                        <div class="d-flex align-items-center" style="gap: 6px; margin-left: auto; flex-shrink: 0;">
                            <span class="wf-dev-status wf-dev-status-trial">READY FOR TRIAL</span>
                            @if($stats['trainings_upcoming'] > 0)
                                <span class="wf-bubble wf-bubble-warning">{{ $stats['trainings_upcoming'] }} Open</span>
                            @endif
                            @if(!$activeHg05) <i class="bi bi-lock-fill text-danger"></i> @endif
                        </div>
                    </div>
                </a>

                <div class="wf-connector-label"><i class="bi bi-arrow-down-short"></i> Register Participants</div>

                <!-- Card 3: HG06 Self Training Registration -->
                <a href="{{ route('training.self_register') }}" target="aintims_hg06" class="wf-card">
                    <div class="wf-badge-code">HG06</div>
                    <div class="wf-card-body">
                        <div class="wf-card-text">
                            <span class="wf-card-title">Self Registration</span>
                        </div>
                        <div class="d-flex align-items-center" style="gap: 6px; margin-left: auto; flex-shrink: 0;">
                            <span class="wf-dev-status wf-dev-status-trial">READY FOR TRIAL</span>
                        </div>
                    </div>
                </a>
            </div>


            <!-- COLUMN 2: EXECUTION & VERIFICATION -->
            <div class="wf-column">
                <div class="wf-column-header">
                    <h6 class="wf-column-title"><i class="bi bi-cpu text-primary"></i> 2. Operations &amp; Execution</h6>
                </div>
                
                <!-- HG15 Supervisor Task Center (Blue Aero Glass Card — same design as HG10) -->
                @php
                    $taskRoute = ($userLevelNum >= 3) ? route('supervisor.dashboard') : route('user.dashboard');
                    $taskTarget = ($userLevelNum >= 3) ? 'aintims_hg15' : 'aintims_user_dashboard';
                @endphp
                <a href="{{ $taskRoute }}" target="{{ $taskTarget }}" class="wf-card wf-card-blue">
                    <div class="wf-badge-code">HG15</div>
                    <div class="wf-card-body">
                        <div class="wf-card-text">
                            <span class="wf-card-title"><i class="bi bi-grid-1x2-fill mr-1" style="color: #fde047;"></i> SUPERVISOR TASK CENTER</span>
                        </div>
                        <div class="d-flex align-items-center" style="gap: 6px; margin-left: auto; flex-shrink: 0;">
                            <span class="wf-dev-status" style="background: rgba(255, 255, 255, 0.95); color: #004085; border: 1px solid #bae6fd; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">READY FOR TRIAL</span>
                        </div>
                    </div>
                </a>

                <div class="wf-connector-label"><i class="bi bi-arrow-down-short"></i> Verification Sign-Off</div>

                <!-- Card: HG10 TASK CENTER FOR TND (Green Emerald Body with HG15 Effects) -->
                <a href="{{ $activeHg10 ? route('training.verification.evaluations') : 'javascript:void(0)' }}" target="aintims_hg10" class="wf-card wf-card-emerald {{ !$activeHg10 ? 'disabled-node' : '' }}">
                    <div class="wf-badge-code">HG10</div>
                    <div class="wf-card-body">
                        <div class="wf-card-text">
                            <span class="wf-card-title"><i class="bi bi-shield-fill-check mr-1" style="color: #fde047;"></i> TRAINING AND DEVELOPMENT DEPARTMENT TASK CENTER - FINAL VERIFICATIONS</span>
                        </div>
                        <div class="d-flex align-items-center" style="gap: 6px; margin-left: auto; flex-shrink: 0;">
                            <span class="wf-dev-status" style="background: rgba(255, 255, 255, 0.95); color: #047857; border: 1px solid #a7f3d0; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">READY FOR TRIAL</span>
                            @if(!$activeHg10) <i class="bi bi-lock-fill text-danger"></i> @endif
                        </div>
                    </div>
                </a>

                <div class="wf-connector-label"><i class="bi bi-arrow-down-short"></i> Manage Sessions</div>

                <!-- Card 4: HG07 Training Management -->
                <a href="{{ $activeHg07 ? route('training.index') : 'javascript:void(0)' }}" target="aintims_hg07" class="wf-card {{ !$activeHg07 ? 'disabled-node' : '' }}">
                    <div class="wf-badge-code">HG07</div>
                    <div class="wf-card-body">
                        <div class="wf-card-text">
                            <span class="wf-card-title">Training Management</span>
                        </div>
                        <div class="d-flex align-items-center" style="gap: 6px; margin-left: auto; flex-shrink: 0;">
                            <span class="wf-dev-status wf-dev-status-trial">READY FOR TRIAL</span>
                            @if(!$activeHg07) <i class="bi bi-lock-fill text-danger"></i> @endif
                        </div>
                    </div>
                </a>

                <div class="wf-connector-label"><i class="bi bi-arrow-down-short"></i> Update Attendance Record</div>

                <!-- Card 5: HG08 Training Attendance & Verification -->
                <a href="{{ $activeHg08 ? route('training.attendance') : 'javascript:void(0)' }}" target="aintims_hg08" class="wf-card {{ !$activeHg08 ? 'disabled-node' : '' }}">
                    <div class="wf-badge-code">HG08</div>
                    <div class="wf-card-body">
                        <div class="wf-card-text">
                            <span class="wf-card-title">Training Attendance &amp; Verification</span>
                        </div>
                        <div class="d-flex align-items-center" style="gap: 6px; margin-left: auto; flex-shrink: 0;">
                            <span class="wf-dev-status wf-dev-status-trial">READY FOR TRIAL</span>
                            @if($stats['trainings_to_notify'] > 0)
                                <span class="wf-bubble wf-bubble-warning">{{ $stats['trainings_to_notify'] }} Pending</span>
                            @endif
                            @if(!$activeHg08) <i class="bi bi-lock-fill text-danger"></i> @endif
                        </div>
                    </div>
                </a>

                <div class="wf-connector-label"><i class="bi bi-arrow-down-short"></i> Verify Evaluation Criteria</div>

                <!-- Card 6: HG09 TEE & OJT Job Observation Evaluation by Supervisor -->
                <a href="{{ $activeHg09 ? route('supervisor.dashboard', ['test_level' => '03']) : 'javascript:void(0)' }}" target="aintims_hg15" class="wf-card {{ !$activeHg09 ? 'disabled-node' : '' }}">
                    <div class="wf-badge-code">HG09</div>
                    <div class="wf-card-body">
                        <div class="wf-card-text">
                            <span class="wf-card-title">TEE &amp; OJT Job Observation Evaluation</span>
                        </div>
                        <div class="d-flex align-items-center" style="gap: 6px; margin-left: auto; flex-shrink: 0;">
                            <span class="wf-dev-status wf-dev-status-trial">READY FOR TRIAL</span>
                            @if(!$activeHg09) <i class="bi bi-lock-fill text-danger"></i> @endif
                        </div>
                    </div>
                </a>

            </div>

            <!-- COLUMN 3: RECORDS & REPORTS -->
            <div class="wf-column">
                <div class="wf-column-header">
                    <h6 class="wf-column-title"><i class="bi bi-printer-fill text-primary"></i> 3. Records &amp; Output</h6>
                </div>
                
                <!-- Card 8: HG11 Training Records -->
                <a href="{{ $activeHg11 ? route('training.all_records') : 'javascript:void(0)' }}" target="aintims_hg11" class="wf-card {{ !$activeHg11 ? 'disabled-node' : '' }}">
                    <div class="wf-badge-code">HG11</div>
                    <div class="wf-card-body">
                        <div class="wf-card-text">
                            <span class="wf-card-title">Training Records</span>
                        </div>
                        <div class="d-flex align-items-center" style="gap: 6px; margin-left: auto; flex-shrink: 0;">
                            <span class="wf-dev-status wf-dev-status-progress">IN-PROGRESS</span>
                            @if(!$activeHg11) <i class="bi bi-lock-fill text-danger"></i> @endif
                        </div>
                    </div>
                </a>

                <div class="wf-connector-label"><i class="bi bi-arrow-down-short"></i> Print Reports &amp; Summaries</div>

                <!-- Card 9: HGR1 Training Reports -->
                <a href="{{ $activeHg12 ? route('training.print_on_demand') : 'javascript:void(0)' }}" target="aintims_hgr1" class="wf-card {{ !$activeHg12 ? 'disabled-node' : '' }}">
                    <div class="wf-badge-code">HGR1</div>
                    <div class="wf-card-body">
                        <div class="wf-card-text">
                            <span class="wf-card-title">Training Reports</span>
                        </div>
                        <div class="d-flex align-items-center" style="gap: 6px; margin-left: auto; flex-shrink: 0;">
                            <span class="wf-dev-status wf-dev-status-progress">IN-PROGRESS : 6/17</span>
                            @if(!$activeHg12) <i class="bi bi-lock-fill text-danger"></i> @endif
                        </div>
                    </div>
                </a>


                <div class="wf-connector-label"><i class="bi bi-arrow-down-short"></i> Material &amp; Criteria Setup</div>

                <!-- Card 11: HG13 Quiz-OJT Criteria & Material Setup -->
                <a href="{{ $activeHg14 ? route('training.setup.master') : 'javascript:void(0)' }}" target="aintims_hg13" class="wf-card {{ !$activeHg14 ? 'disabled-node' : '' }}">
                    <div class="wf-badge-code">HG13</div>
                    <div class="wf-card-body">
                        <div class="wf-card-text">
                            <span class="wf-card-title">Quiz, OJT Criteria &amp; Material Setup</span>
                        </div>
                        <div class="d-flex align-items-center" style="gap: 6px; margin-left: auto; flex-shrink: 0;">
                            <span class="wf-dev-status wf-dev-status-trial">READY FOR TRIAL</span>
                            @if(!$activeHg14) <i class="bi bi-lock-fill text-danger"></i> @endif
                        </div>
                    </div>
                </a>

                <div class="wf-connector-label"><i class="bi bi-arrow-down-short"></i> System Configuration</div>

                <!-- Card System Settings -->
                <a href="{{ $activeSett ? route('admin.settings') : 'javascript:void(0)' }}" target="aintims_settings" class="wf-card {{ !$activeSett ? 'disabled-node' : '' }}">
                    <div class="wf-badge-code">SETT</div>
                    <div class="wf-card-body">
                        <div class="wf-card-text">
                            <span class="wf-card-title">System Settings</span>
                        </div>
                        @if(!$activeSett) <i class="bi bi-lock-fill text-danger"></i> @endif
                    </div>
                </a>

                <div class="wf-connector-label"><i class="bi bi-arrow-down-short"></i> Security Audit</div>

                <!-- Card Audit Trail -->
                <a href="{{ $activeAudt ? route('admin.audit') : 'javascript:void(0)' }}" target="aintims_audit" class="wf-card {{ !$activeAudt ? 'disabled-node' : '' }}">
                    <div class="wf-badge-code">AUDT</div>
                    <div class="wf-card-body">
                        <div class="wf-card-text">
                            <span class="wf-card-title">Audit Trail Log</span>
                        </div>
                        @if(!$activeAudt) <i class="bi bi-lock-fill text-danger"></i> @endif
                    </div>
                </a>
            </div>

        </div>

    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Real-Time Clock
        function updateClock() {
            const now = new Date();
            const timeStr = now.toLocaleTimeString('en-GB', { hour12: false });
            const clockEl = document.getElementById('clock');
            if (clockEl) clockEl.innerText = timeStr;
        }
        setInterval(updateClock, 1000);
        updateClock();
    });
</script>
@endsection
