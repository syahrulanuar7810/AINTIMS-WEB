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
        .status-badge { display: inline-block; padding: 4px 12px; background-color: #ff9f43; color: #000000; border-radius: 20px; font-size: 12px; font-weight: 800; text-transform: uppercase; margin-bottom: 25px; }
        .info-box { background-color: #0a0c12; border: 1px solid #374151; border-radius: 8px; padding: 20px; margin: 25px 0; }
        .info-container { margin-bottom: 15px; }
        .info-label { color: #cbd5e1; font-size: 12px; text-transform: uppercase; font-weight: 800; letter-spacing: 0.5px; }
        .info-value { color: #ffffff; font-weight: 700; font-size: 12px; }
        .btn-container { text-align: center; margin-top: 35px; }
        .btn { display: inline-block; padding: 14px 35px; background-color: #ff9f43; color: #000000 !important; text-decoration: none; border-radius: 8px; font-weight: 800; font-size: 14px; box-shadow: 0 4px 15px rgba(255,159,67,0.4); }
        .footer { background-color: #0a0c12; padding: 20px; text-align: center; font-size: 12px; color: #cbd5e1; border-top: 1px solid #1f2937; }
        .accent { color: #ff9f43; font-weight: 700; }
        .urgent { color: #ff4d4d; font-weight: 800; }
    </style>
</head>
<body>1
    <div class="wrapper">
        <div class="container">
            <div class="header">
                <div style="color: #ff9f43; font-weight: 800; letter-spacing: 2px; font-size: 12px;">TRAINING EVALUATION</div>
            </div>
            <div class="content">
                @php
                    $isOjt = str_starts_with($evaluation->refnum ?? '', 'OJT') 
                        || stripos($evaluation->radiocom ?? '', 'job') !== false 
                        || stripos($evaluation->radiocom ?? '', 'ojt') !== false;
                    $startDate = \Carbon\Carbon::parse($evaluation->entryout ?? $evaluation->entryin ?? now());
                    $dueDate = \Carbon\Carbon::parse($evaluation->duedate ?? ($isOjt ? now()->addWeekdays(7) : now()->addMonths(6)));
                    $obsMonths = max(1, round($startDate->diffInMonths($dueDate)));
                    $formUrl = $isOjt 
                        ? url('/observation/form?trs=' . urlencode($evaluation->refnum ?? '') . '&emp_no=' . urlencode($evaluation->empno))
                        : url('/evaluations/' . $evaluation->teid . '/evaluate');
                @endphp

                <div class="status-badge">{{ $isOjt ? 'OJT Observation (7 Working Days)' : 'Observation Period Started' }}</div>
                <div class="h1">{{ $isOjt ? 'Request for On-Job Observation (Within 7 Working Days)' : 'Request for Training Observation' }}</div>
                <p>Dear <span class="accent">{{ $evaluation->ename }}</span>,</p>
                <p>This is to inform you that your subordinate has successfully attended the training session listed below and has been recorded by TND.</p>
                
                @if($isOjt)
                    <p>As part of our <span class="accent">On-Job Training (OJT) Observation</span> process, we kindly request you to observe their on-job performance and complete the evaluation within <span class="accent">7 working days</span> (Due by <strong class="urgent">{{ $dueDate->format('d M Y') }}</strong>).</p>
                @else
                    <p>As part of our <span class="accent">Training Effectiveness Evaluation (TEE)</span> process, we kindly request you to observe their performance and application of the training for the next <span class="accent">{{ $obsMonths }} month(s)</span>.</p>
                @endif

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
                        <div class="info-label">{{ $isOjt ? 'Observation Deadline (7 Working Days)' : 'Observation Period Ends' }}</div>
                        <div class="info-value accent">{{ $dueDate->format('d M Y') }}</div>
                    </div>
                </div>

                @if($isOjt)
                    <p>Please conduct the floor/practical observation and submit the formal 2-page evaluation criteria within <span class="urgent">7 working days</span> by <span class="urgent">{{ $dueDate->format('d M Y') }}</span>.</p>
                @else
                    <p>Once the observation period concludes on <span class="urgent">{{ $dueDate->format('d M Y') }}</span>, you will be required to submit a formal evaluation of the training effectiveness within 7 working days.</p>
                @endif

                <div class="btn-container">
                    <a href="{{ $formUrl }}" class="btn">{{ $isOjt ? 'OPEN JOB OBSERVATION CRITERIA &rarr;' : 'VIEW EVALUATION FORM &rarr;' }}</a>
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
