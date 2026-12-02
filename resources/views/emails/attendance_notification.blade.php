<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { margin: 0; padding: 0; background-color: #0a0c12; font-family: 'Inter', -apple-system, sans-serif; }
        .wrapper { background-color: #0a0c12; padding: 40px 20px; }
        .container { max-width: 600px; margin: 0 auto; background-color: #111827; border: 1px solid #1f2937; border-radius: 12px; overflow: hidden; box-shadow: 0 20px 50px rgba(0,0,0,0.5); }
        .header { background: linear-gradient(135deg, #111827 0%, #1f2937 100%); padding: 30px; text-align: center; border-bottom: 2px solid #ff9f43; }
        .content { padding: 40px; color: #e2e8f0; line-height: 1.6; }
        .h1 { color: #ffffff; font-size: 18px; font-weight: 800; margin-bottom: 10px; }
        .status-badge { display: inline-block; padding: 4px 12px; background-color: #004085; color: #ffffff; border-radius: 20px; font-size: 12px; font-weight: 800; text-transform: uppercase; margin-bottom: 25px; }
        .info-box { background-color: #0a0c12; border: 1px solid #374151; border-radius: 8px; padding: 20px; margin: 25px 0; }
        .info-container { margin-bottom: 15px; }
        .info-label { color: #cbd5e1; font-size: 12px; text-transform: uppercase; font-weight: 800; letter-spacing: 0.5px; }
        .info-value { color: #ffffff; font-weight: 700; font-size: 12px; }
        .btn-container { text-align: center; margin-top: 35px; }
        .btn { display: inline-block; padding: 14px 35px; background-color: #ff9f43; color: #000000 !important; text-decoration: none; border-radius: 8px; font-weight: 800; font-size: 14px; box-shadow: 0 4px 15px rgba(255,159,67,0.4); }
        .footer { background-color: #0a0c12; padding: 20px; text-align: center; font-size: 12px; color: #cbd5e1; border-top: 1px solid #1f2937; }
        .accent { color: #ff9f43; font-weight: 700; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="container">
            <div class="header">
                <div style="color: #ff9f43; font-weight: 800; letter-spacing: 2px; font-size: 12px;">TRAINING ATTENDANCE</div>
            </div>
            <div class="content">
                <div class="status-badge">Information Only</div>
                <div class="h1">Subordinate Training Attended</div>
                <p>Dear <span class="accent">{{ $evaluation->ename }}</span>,</p>
                <p>This is to inform you that your subordinate has successfully attended the training session listed below.</p>
                
                <div class="info-box">
                    <div class="info-container">
                        <div class="info-label">Participant</div>
                        <div class="info-value">{{ $evaluation->fullname }} ({{ $evaluation->empno }})</div>
                    </div>
                    <div class="info-container">
                        <div class="info-label">Training Topic</div>
                        <div class="info-value">{{ $evaluation->topic }}</div>
                    </div>
                    <div class="info-container">
                        <div class="info-label">Ref No / Details</div>
                        <div class="info-value">{{ $evaluation->refnum }} | {{ $evaluation->remarkhr }}</div>
                    </div>
                </div>

                @php
                    $obsMonths = (int) (\App\Models\SystemSetting::where('key', 'observation_period_months')->value('value') ?: 6);
                @endphp
                <p style="background: rgba(255,159,67,0.1); padding: 15px; border-radius: 8px; border-left: 4px solid #ff9f43;">
                    <i style="color: #ff9f43;">&#9432;</i> 
                    Please be informed that an auto-email will be sent to you in the next <strong>{{ $obsMonths }} months</strong> to request your evaluation of this training effectiveness.
                </p>

                <div class="btn-container">
                    <a href="{{ url('/evaluations/' . $evaluation->teid . '/evaluate') }}" class="btn">VIEW RECORD DETAILS</a>
                </div>

                <p style="margin-top: 40px; font-size: 12px; color: #cbd5e1;">
                    Best regards,<br>
                    <strong style="color: #ffffff;">Human Resources Department</strong><br>
                    Ain Medicare Sdn. Bhd.
                </p>
            </div>
            <div class="footer">
                This is an automated notification. Please do not reply.
            </div>
        </div>
    </div>
</body>
</html>
