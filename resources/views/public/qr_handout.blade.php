<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Training & Development — Handout & Material Hub</title>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=JetBrains+Mono:wght@700&display=swap" rel="stylesheet">

    <!-- Bootstrap 4.5.2 & Bootstrap Icons -->
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <style>
        * {
            box-sizing: border-box;
            -webkit-tap-highlight-color: transparent;
        }

        body {
            background-color: #0a0c12; /* Deep Midnight Obsidian */
            color: #f8fafc;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 14px;
            margin: 0;
        }

        /* Mobile Card Container */
        .portal-card {
            background: linear-gradient(145deg, #131722 0%, #0a0c12 100%);
            border: 1.5px solid #ff9f43;
            box-shadow: 0 10px 30px rgba(255, 159, 67, 0.25), 0 0 15px rgba(0,0,0,0.5);
            border-radius: 16px;
            width: 100%;
            max-width: 480px;
            overflow: hidden;
            margin: 0 auto;
        }

        .portal-header {
            background: linear-gradient(135deg, #1e2433 0%, #0f131d 100%);
            border-bottom: 2px solid #ff9f43;
            color: #ffffff;
            padding: 22px 18px 18px 18px;
            text-align: center;
        }

        .company-logo-text {
            font-size: 14px;
            font-weight: 900;
            color: #ffffff;
            letter-spacing: 1px;
            margin-bottom: 4px;
            text-transform: uppercase;
        }

        .portal-dept-title {
            font-size: 11px;
            font-weight: 700;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin: 0 0 6px 0;
        }

        .portal-main-title {
            font-size: 16px;
            font-weight: 800;
            color: #ffffff;
            line-height: 1.3;
            margin: 0 0 12px 0;
        }

        .portal-badge-subtitle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #ff9f43 0%, #ea580c 100%);
            color: #ffffff;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            padding: 5px 16px;
            border-radius: 20px;
            box-shadow: 0 3px 10px rgba(255, 159, 67, 0.35);
        }

        .portal-body {
            padding: 20px 18px;
        }

        .info-box {
            background: #1a1e2b;
            border: 1px solid #2d3548;
            border-radius: 12px;
            padding: 14px 16px;
            margin-bottom: 18px;
        }

        .info-label {
            font-size: 10px;
            font-weight: 800;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin-bottom: 4px;
        }

        .info-val-trs {
            font-family: 'JetBrains Mono', monospace;
            font-size: 14px;
            font-weight: 800;
            color: #ff9f43;
        }

        .info-val-title {
            font-size: 13.5px;
            font-weight: 700;
            color: #f1f5f9;
            line-height: 1.4;
        }

        .handout-item-card {
            background: #141824;
            border: 1px solid #283044;
            border-radius: 12px;
            padding: 14px 16px;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: all 0.2s ease-in-out;
        }

        .handout-item-card:hover {
            border-color: #ff9f43;
            box-shadow: 0 4px 12px rgba(255, 159, 67, 0.15);
        }

        .handout-icon {
            font-size: 26px;
            color: #ff9f43;
            margin-right: 14px;
            flex-shrink: 0;
        }

        .handout-meta {
            flex-grow: 1;
            min-width: 0;
            padding-right: 10px;
        }

        .handout-title {
            font-size: 13px;
            font-weight: 700;
            color: #ffffff;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-bottom: 3px;
        }

        .handout-sub {
            font-size: 10.5px;
            color: #94a3b8;
            font-weight: 600;
        }

        .btn-download {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: transparent;
            border: 1.5px solid #ff9f43;
            color: #ff9f43;
            font-size: 12px;
            font-weight: 700;
            padding: 7px 14px;
            border-radius: 8px;
            text-decoration: none !important;
            transition: all 0.2s ease;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .btn-download:hover, .btn-download:focus {
            background: #ff9f43;
            color: #ffffff !important;
            box-shadow: 0 0 12px rgba(255, 159, 67, 0.4);
        }

        .alert-custom-error {
            background: rgba(220, 53, 69, 0.15);
            border: 1px solid #dc3545;
            color: #f8d7da;
            border-radius: 12px;
            padding: 16px;
            font-size: 13px;
            line-height: 1.5;
            text-align: center;
        }

        .footer-note {
            text-align: center;
            font-size: 10px;
            font-weight: 700;
            color: #64748b;
            margin-top: 20px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
    </style>
</head>
<body>

<div class="portal-card">
    <div class="portal-header">
        <div class="company-logo-text">AIN MEDICARE SDN BHD</div>
        <div class="portal-dept-title">Training & Development Department</div>
        <div class="portal-main-title">Handout & Training Material Portal</div>
        <div class="portal-badge-subtitle">
            <i class="bi bi-file-earmark-arrow-down-fill mr-1"></i> Public QR Material Hub
        </div>
    </div>

    <div class="portal-body">
        @if(!empty($errorMessage))
            <div class="alert-custom-error">
                <i class="bi bi-exclamation-triangle-fill style="font-size: 24px; color: #ff4d4d; display: block; margin-bottom: 8px;"></i>
                <strong>Access Error</strong>
                <p class="mb-0 mt-1">{{ $errorMessage }}</p>
            </div>
        @else
            <!-- Training Info Card -->
            <div class="info-box">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="info-label">Session Ref (TRS)</span>
                    <span class="info-val-trs">{{ $trs }}</span>
                </div>
                <div class="info-label mt-2">Training Topic</div>
                <div class="info-val-title">{{ $training->TName ?? 'General Training Material' }}</div>
            </div>

            <div class="d-flex align-items-center justify-content-between mb-3 px-1">
                <span class="info-label mb-0" style="color: #cbd5e1; font-size: 11px;">Available Handouts ({{ $handouts->count() }})</span>
                <span class="badge badge-warning" style="background: rgba(255, 159, 67, 0.2); color: #ff9f43; border: 1px solid #ff9f43; font-size: 10px; font-weight: 700;">
                    <i class="bi bi-shield-check mr-1"></i> Verified Material
                </span>
            </div>

            @if($handouts->isEmpty())
                <div class="text-center py-4" style="background: #141824; border: 1px dashed #283044; border-radius: 12px;">
                    <i class="bi bi-folder-x style="font-size: 36px; color: #64748b; display: block; margin-bottom: 8px;"></i>
                    <div style="font-size: 13px; font-weight: 700; color: #94a3b8;">No Handout Documents Attached</div>
                    <div style="font-size: 11px; color: #64748b; margin-top: 4px;">No slide decks or PDF files have been uploaded for this session yet.</div>
                </div>
            @else
                @foreach($handouts as $item)
                    @php
                        $mime = strtolower($item->mime_type ?? '');
                        $ext = strtolower(pathinfo($item->original_name ?? $item->file_name, PATHINFO_EXTENSION));
                        $icon = 'bi-file-earmark-text-fill';
                        if ($ext === 'pdf' || str_contains($mime, 'pdf')) {
                            $icon = 'bi-file-earmark-pdf-fill';
                        } elseif (in_array($ext, ['ppt', 'pptx']) || str_contains($mime, 'presentation')) {
                            $icon = 'bi-file-earmark-ppt-fill';
                        } elseif (in_array($ext, ['doc', 'docx']) || str_contains($mime, 'word')) {
                            $icon = 'bi-file-earmark-word-fill';
                        } elseif (in_array($ext, ['png', 'jpg', 'jpeg']) || str_contains($mime, 'image')) {
                            $icon = 'bi-file-earmark-image-fill';
                        }
                    @endphp
                    <div class="handout-item-card">
                        <i class="bi {{ $icon }} handout-icon"></i>
                        <div class="handout-meta">
                            <div class="handout-title" title="{{ $item->original_name ?? $item->file_name }}">
                                {{ $item->original_name ?? $item->file_name }}
                            </div>
                            <div class="handout-sub">
                                <span class="mr-2"><i class="bi bi-hdd mr-1"></i>{{ $item->formatted_size }}</span>
                                <span><i class="bi bi-clock-history mr-1"></i>{{ $item->created_at ? $item->created_at->format('d M Y') : 'Active' }}</span>
                            </div>
                        </div>
                        <a href="{{ route('public.handout.download', ['id' => $item->id]) }}" class="btn-download">
                            <i class="bi bi-download mr-1"></i> Download
                        </a>
                    </div>
                @endforeach
            @endif
        @endif

        <div class="footer-note">
            Ain Medicare AINTIMSystem • Secure GAMP 5 Handout Service
        </div>
    </div>
</div>

</body>
</html>
