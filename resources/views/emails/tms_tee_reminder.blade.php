<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { margin: 0; padding: 0; background-color: #0a0c12; font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; }
        .wrapper { background-color: #0a0c12; padding: 40px 20px; }
        .container { max-width: 600px; margin: 0 auto; background-color: #111827; border: 1px solid #1f2937; border-radius: 14px; overflow: hidden; box-shadow: 0 20px 50px rgba(0,0,0,0.5); }

        /* Header */
        .header { background: linear-gradient(135deg, #111827 0%, #1a2234 100%); padding: 32px 36px; text-align: center; border-bottom: 2px solid {{ $isUrgent ? '#ef4444' : '#ff9f43' }}; }
        .header-label { color: {{ $isUrgent ? '#ef4444' : '#ff9f43' }}; font-weight: 800; letter-spacing: 2px; font-size: 11px; text-transform: uppercase; margin-bottom: 6px; }
        .header-icon { font-size: 32px; margin-bottom: 4px; }

        /* Body */
        .content { padding: 36px; color: #e2e8f0; line-height: 1.7; font-size: 14px; }

        /* Status badge */
        .status-badge {
            display: inline-block; padding: 5px 14px;
            background-color: {{ $isUrgent ? '#ef4444' : '#d97706' }};
            color: #ffffff; border-radius: 20px; font-size: 11px;
            font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px;
            margin-bottom: 20px;
        }

        .greeting { font-size: 18px; font-weight: 700; color: #ffffff; margin-bottom: 14px; }
        p { margin: 0 0 14px; color: #cbd5e1; }

        /* Info Box */
        .info-box { background-color: #0d1117; border: 1px solid #374151; border-radius: 10px; padding: 22px 24px; margin: 24px 0; }
        .info-row { display: flex; justify-content: space-between; align-items: flex-start; padding: 8px 0; border-bottom: 1px solid #1f2937; }
        .info-row:last-child { border-bottom: none; padding-bottom: 0; }
        .info-label { color: #6b7280; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
        .info-value { color: #f1f5f9; font-size: 13px; font-weight: 600; text-align: right; max-width: 60%; }

        /* Due date emphasis */
        .due-highlight {
            background: {{ $isUrgent ? 'rgba(239,68,68,0.12)' : 'rgba(217,119,6,0.12)' }};
            border: 1px solid {{ $isUrgent ? '#ef4444' : '#d97706' }};
            border-radius: 8px; padding: 14px 18px;
            margin: 20px 0; text-align: center;
        }
        .due-label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #6b7280; margin-bottom: 4px; }
        .due-date-str { font-size: 22px; font-weight: 800; color: {{ $isUrgent ? '#ef4444' : '#f59e0b' }}; }
        .due-sub { font-size: 12px; color: #9ca3af; margin-top: 4px; }

        /* Ratings Guide */
        .ratings-guide { background: #161d2c; border-radius: 8px; padding: 16px 18px; margin: 20px 0; }
        .ratings-title { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #6b7280; margin-bottom: 10px; }
        .rating-row { display: flex; align-items: center; gap: 10px; margin-bottom: 6px; font-size: 12px; color: #cbd5e1; }
        .rating-num { min-width: 22px; height: 22px; background: #1f2937; border-radius: 5px; display: flex; align-items: center; justify-content: center; font-weight: 800; color: #f59e0b; font-size: 11px; }

        /* CTA Button */
        .btn-container { text-align: center; margin-top: 28px; }
        .btn {
            display: inline-block; padding: 14px 36px;
            background: linear-gradient(135deg, {{ $isUrgent ? '#dc2626, #ef4444' : '#d97706, #f59e0b' }});
            color: #000000 !important; text-decoration: none;
            border-radius: 8px; font-weight: 800; font-size: 14px;
            letter-spacing: -0.01em;
            box-shadow: 0 4px 15px {{ $isUrgent ? 'rgba(239,68,68,0.4)' : 'rgba(245,158,11,0.4)' }};
        }

        /* Footer */
        .footer { background-color: #0a0c12; padding: 22px; text-align: center; font-size: 11px; color: #4b5563; border-top: 1px solid #1f2937; line-height: 1.6; }
        .accent { color: {{ $isUrgent ? '#ef4444' : '#ff9f43' }}; font-weight: 700; }
        .divider { border: none; border-top: 1px solid #1f2937; margin: 18px 0; }
    </style>
</head>
<body>
<div class="wrapper">
<div class="container">

    <!-- Header -->
    <div class="header">
        <div class="header-label">TMS — Training Effectiveness Evaluation</div>
        <div class="header-icon">{{ $isUrgent ? '🚨' : '📋' }}</div>
    </div>

    <!-- Content -->
    <div class="content">

        <div class="status-badge">{{ $reminderLabel }}</div>

        <div class="greeting">
            Dear {{ $tee->supervisor_name ?? $tee->supervisor_emp_no }},
        </div>

        <p>
            @if($daysUntilDue === 0)
                The Training Effectiveness Evaluation below is <span class="accent">due <strong>today</strong></span>.
                Please complete it immediately to avoid it being marked <strong>OVERDUE</strong>.
            @elseif($isUrgent)
                The Training Effectiveness Evaluation below is due in <span class="accent"><strong>{{ $daysUntilDue }} day(s)</strong></span>.
                Your prompt action is required.
            @else
                This is a scheduled reminder that the Training Effectiveness Evaluation below is
                due in <span class="accent"><strong>{{ $daysUntilDue }} day(s)</strong></span>.
            @endif
        </p>

        <!-- Info Box -->
        <div class="info-box">
            <div class="info-row">
                <span class="info-label">Employee</span>
                <span class="info-value">{{ $tee->userTraining?->emp_no ?? '—' }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Training Module</span>
                <span class="info-value">{{ $tee->userTraining?->session?->module?->title ?? '—' }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Training Session</span>
                <span class="info-value">{{ $tee->userTraining?->legacy_trs ?? '—' }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Completion Date</span>
                <span class="info-value">{{ $tee->userTraining?->completion_date?->format('d M Y') ?? '—' }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Your Reference</span>
                <span class="info-value">TEE #{{ $tee->id }}</span>
            </div>
        </div>

        <!-- Due Date Highlight -->
        <div class="due-highlight">
            <div class="due-label">Evaluation Due Date</div>
            <div class="due-date-str">{{ $tee->due_date->format('d M Y') }}</div>
            <div class="due-sub">
                @if($daysUntilDue === 0)
                    Due <strong>today</strong> — complete immediately
                @else
                    {{ $daysUntilDue }} day(s) remaining
                @endif
            </div>
        </div>

        <!-- Ratings Guide -->
        <div class="ratings-guide">
            <div class="ratings-title">📊 Rating Scale (1–5) for Your Reference</div>
            <div class="rating-row"><div class="rating-num">5</div> Excellent — Exceptional improvement observed</div>
            <div class="rating-row"><div class="rating-num">4</div> Good — Clear positive improvement</div>
            <div class="rating-row"><div class="rating-num">3</div> Satisfactory — Moderate improvement</div>
            <div class="rating-row"><div class="rating-num">2</div> Needs Improvement — Minimal change noticed</div>
            <div class="rating-row"><div class="rating-num">1</div> Poor — No observable improvement</div>
        </div>

        <p style="font-size:13px;">
            You will be asked to rate the employee across 5 dimensions:
            <strong>KPI Impact, Skill Application, Knowledge Retention, Attitude, and Overall Effectiveness.</strong>
        </p>

        <!-- CTA -->
        <div class="btn-container">
            <a href="{{ url('/api/v1/tee/' . $tee->id) }}" class="btn">
                {{ $isUrgent ? '🚨 COMPLETE EVALUATION NOW →' : '✅ Complete TEE Evaluation →' }}
            </a>
        </div>

        <hr class="divider">

        <p style="font-size: 12px; color: #6b7280; margin-top: 24px;">
            Best regards,<br>
            <strong style="color: #ffffff;">Training &amp; Development Department</strong><br>
            <span style="color: #4b5563;">Ain Medicare Sdn. Bhd.</span>
        </p>

        @if($tee->reminders_sent > 0)
        <p style="font-size: 11px; color: #4b5563; margin-top: 8px;">
            Reminder {{ $tee->reminders_sent }} of 4 — First sent on {{ $tee->created_at?->format('d M Y') }}.
        </p>
        @endif
    </div>

    <!-- Footer -->
    <div class="footer">
        This is an automated reminder from the AIN Training Management System.<br>
        Please do not reply to this email. Contact T&amp;D at
        <a href="mailto:training@ainmedicare.com.my" style="color: #6b7280;">training@ainmedicare.com.my</a>
        for assistance.
    </div>

</div>
</div>
</body>
</html>
