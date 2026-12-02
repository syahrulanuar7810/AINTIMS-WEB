<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Evaluation Form - {{ $evaluation->refnum }}</title>
    <style>
        @page { size: A4; margin: 15mm; }
        body { 
            font-family: 'Arial', sans-serif; 
            font-size: 11pt; 
            line-height: 1.4; 
            color: #000; 
            margin: 0; 
            background: #f0f2f5;
            overflow-x: hidden;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        #zoom-container {
            width: 100%;
            display: flex;
            justify-content: center;
            padding: 40px 0;
            transform-origin: top center;
            transition: transform 0.15s ease-out;
            min-height: 100vh;
        }

        .document-wrapper { 
            width: 800px; 
            padding: 20mm; 
            background: #fff; 
            box-shadow: 0 0 20px rgba(0,0,0,0.2);
            margin: 0 auto;
        }
        
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #000; padding-bottom: 15px; margin-bottom: 20px; }
        .logo { height: 60px; }
        .header-text { flex-grow: 1; margin-left: 20px; }
        .company-name { font-size: 16pt; font-weight: bold; margin: 0; text-transform: uppercase; }
        .dept-name { font-size: 10pt; font-weight: bold; color: #333; margin-top: 2px; text-transform: uppercase; }
        .title-block { text-align: right; }
        .title { font-size: 11pt; font-weight: bold; margin: 0; text-transform: uppercase; letter-spacing: 0.5px; }
        .ref-num { font-size: 9pt; font-weight: bold; color: #000; margin-top: 4px; }
        
        .section { margin-bottom: 20px; }
        .section-title { background: #fff; padding: 5px 0; font-weight: bold; border-bottom: 1px solid #000; margin-bottom: 10px; text-transform: uppercase; font-size: 9pt; }
        
        .row { display: flex; flex-wrap: wrap; margin-right: -10px; margin-left: -10px; margin-bottom: 15px; }
        .col-4 { flex: 0 0 33.33%; max-width: 33.33%; padding-right: 10px; padding-left: 10px; box-sizing: border-box; }
        .col-8 { flex: 0 0 66.66%; max-width: 66.66%; padding-right: 10px; padding-left: 10px; box-sizing: border-box; }
        .col-6 { flex: 0 0 50%; max-width: 50%; padding-right: 10px; padding-left: 10px; box-sizing: border-box; }
        .col-3 { flex: 0 0 25%; max-width: 25%; padding-right: 10px; padding-left: 10px; box-sizing: border-box; }
        .col-9 { flex: 0 0 75%; max-width: 75%; padding-right: 10px; padding-left: 10px; box-sizing: border-box; }
        .col-2 { flex: 0 0 16.66%; max-width: 16.66%; padding-right: 10px; padding-left: 10px; box-sizing: border-box; }
        .col-12 { flex: 0 0 100%; max-width: 100%; padding-right: 10px; padding-left: 10px; box-sizing: border-box; }

        .doc-label {
            color: #555;
            font-weight: 700;
            font-size: 8pt;
            text-transform: uppercase;
            margin-bottom: 2px;
        }
        .doc-value {
            font-weight: bold;
            font-size: 10pt;
            color: #000;
            border-bottom: 1px dotted #ccc;
            min-height: 18px;
            margin-bottom: 10px;
            padding-bottom: 2px;
        }
        
        .rating-print-row { margin-bottom: 16px; }
        .rating-print-label { font-size: 9pt; font-weight: bold; margin-bottom: 8px; }
        .rating-print-scale {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 4px 8px;
            position: relative;
        }
        .rating-print-line {
            position: absolute;
            top: 50%;
            left: 20px;
            right: 20px;
            height: 1px;
            background: #000;
            z-index: 1;
        }
        .rating-print-number {
            position: relative;
            z-index: 2;
            width: 22px;
            height: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 9pt;
            font-weight: bold;
            color: #555;
            background: #fff;
        }
        .rating-print-number.active {
            width: 30px;
            height: 30px;
            border: 2px solid #000;
            border-radius: 50%;
            color: #000;
            box-shadow: 0 0 0 2px #fff;
        }
        
        .summary-box { border: 2px solid #000; margin-top: 10px; display: flex; }
        .summary-item { flex: 1; padding: 15px; text-align: center; border-right: 2px solid #000; }
        .summary-item:last-child { border-right: none; }
        .summary-label { display: block; font-size: 8pt; text-transform: uppercase; font-weight: bold; margin-bottom: 5px; }
        .summary-value { font-size: 14pt; font-weight: bold; }
        .status-badge { display: inline-block; padding: 5px 15px; border: 1px solid #000; font-weight: bold; text-transform: uppercase; }
        
        .remarks-container { border: 1px solid #000; padding: 15px; min-height: 60px; font-size: 10pt; }
        .remarks-label { font-size: 8pt; font-weight: bold; text-transform: uppercase; border-bottom: 1px solid #000; margin-bottom: 8px; padding-bottom: 3px; display: inline-block; }
        
        .tnd-verification { border: 2px solid #000; padding: 15px; margin-top: 20px; background: #fff; }
        .tnd-title { font-size: 9pt; font-weight: bold; text-transform: uppercase; border-bottom: 1px solid #000; margin-bottom: 10px; padding-bottom: 5px; }
        .tnd-content { font-size: 11pt; font-weight: bold; line-height: 1.5; }
        
        .footer-sigs { display: flex; justify-content: space-between; margin-top: 40px; }
        .sig-column { width: 45%; }
        .sig-line { border-top: 1px solid #000; margin-top: 40px; padding-top: 5px; font-weight: bold; text-transform: uppercase; font-size: 9pt; }
        .sig-meta { font-size: 8pt; margin-top: 2px; }

        @media print {
            .no-print { display: none !important; }
            body { margin: 0; padding: 0; background: #fff; display: block; }
            #zoom-container { padding: 0; transform: none !important; }
            .document-wrapper { 
                max-width: 100%; 
                padding: 0; 
                margin: 0; 
                box-shadow: none; 
            }
        }
        
        /* Zoom Toolbar */
        .zoom-toolbar {
            position: fixed;
            top: 10px;
            right: 10px;
            display: flex;
            gap: 5px;
            z-index: 1000;
            background: rgba(0,0,0,0.85);
            padding: 8px;
            border-radius: 6px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.4);
        }

        .btn-tool {
            background: #333;
            color: #fff;
            border: 1px solid #555;
            padding: 5px 12px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 800;
            font-size: 14px;
            transition: all 0.1s;
        }

        .btn-tool:hover { background: #555; }
        .btn-tool:active { transform: translateY(1px); }

        .btn-print-main {
            background: #28a745 !important;
            border-color: #1e7e34 !important;
            font-size: 11px !important;
            padding: 5px 15px !important;
        }

        .zoom-level {
            color: #fff;
            font-size: 11px;
            font-weight: 900;
            display: flex;
            align-items: center;
            padding: 0 8px;
            min-width: 50px;
            justify-content: center;
            font-family: monospace;
        }
    </style>
</head>
<body>

    <div class="zoom-toolbar no-print">
        <button class="btn-tool" onclick="changeZoom(-0.1)" title="Zoom Out">&minus;</button>
        <div class="zoom-level" id="zoom-text">100%</div>
        <button class="btn-tool" onclick="changeZoom(0.1)" title="Zoom In">&plus;</button>
        <button class="btn-tool" onclick="resetZoom()" title="Reset">RESET</button>
        <div style="width: 1px; background: #666; margin: 0 5px;"></div>
        <button class="btn-tool btn-print-main" onclick="window.print()">
            PRINT
        </button>
        @if($isOjt)
            <div style="width: 1px; background: #666; margin: 0 5px;"></div>
            <a href="{{ route('observation.form', ['trs' => $evaluation->refnum, 'emp_no' => $evaluation->empno]) }}" class="btn-tool" style="text-decoration: none; display: flex; align-items: center; gap: 4px; font-size: 11px; background: #004085; border-color: #0056b3;" title="View Official 2-Page TND Assessment Template">
                OFFICIAL TND FORM
            </a>
        @endif
    </div>

    <div id="zoom-container">
        <div class="document-wrapper" id="printable-doc">
        <div class="header">
            <div style="display: flex; align-items: center; gap: 12px;">
                <img src="{{ asset('Logo_Ain_Baru.png') }}" class="logo" alt="AIN Logo" style="height: 42px; width: auto; object-fit: contain;">
                <img src="{{ asset('TND_logo.jpg') }}" alt="TND Logo" style="width: 42px; height: 42px; border-radius: 50%; object-fit: cover; box-shadow: 0 2px 6px rgba(0,40,133,0.18); border: 2px solid #ffffff;">
            </div>
            <div class="header-text">
                <h1 class="company-name">AIN MEDICARE SDN. BHD.</h1>
                <div class="dept-name">Training and Development Department</div>
            </div>
            <div class="title-block">
                <h2 class="title">{{ $isOjt ? 'Job Observation Evaluation' : 'Training Effectiveness Evaluation' }}</h2>
                <div class="ref-num">REF NO: {{ $evaluation->refnum }}</div>
            </div>
        </div>

        <div class="section">
            <div class="section-title">1. Personnel Information</div>
            <div class="row">
                <div class="col-4">
                    <div class="doc-label">Employee Number</div>
                    <div class="doc-value">{{ $evaluation->empno }}</div>
                </div>
                <div class="col-8">
                    <div class="doc-label">Full Name</div>
                    <div class="doc-value" style="font-size: 11pt;">{{ ucwords(strtolower($evaluation->fullname)) }}</div>
                </div>
            </div>
            <div class="row">
                <div class="col-4">
                    <div class="doc-label">Division</div>
                    <div class="doc-value">{{ ucwords(strtolower($evaluation->div)) }}</div>
                </div>
                <div class="col-4">
                    <div class="doc-label">Department</div>
                    <div class="doc-value">{{ ucwords(strtolower($evaluation->dept)) }}</div>
                </div>
                <div class="col-4">
                    <div class="doc-label">Record Status</div>
                    <div class="doc-value">{{ strtoupper($evaluation->status) }}</div>
                </div>
            </div>
        </div>

        <div class="section">
            <div class="section-title">2. Training Information</div>
            <div class="row">
                <div class="col-9">
                    <div class="doc-label">Training Topic</div>
                    <div class="doc-value">{{ ucwords(strtolower($evaluation->topic)) }}</div>
                </div>
                <div class="col-3">
                    <div class="doc-label">Category</div>
                    <div class="doc-value">{{ ucwords(strtolower($evaluation->tcategory)) }}</div>
                </div>
            </div>
            <div class="row">
                <div class="col-6">
                    <div class="doc-label">Trainer</div>
                    <div class="doc-value">{{ ucwords(strtolower($trainerName)) }} {{ $evaluation->trainer_id ? '('.$evaluation->trainer_id.')' : '' }}</div>
                </div>
                <div class="col-2">
                    <div class="doc-label">Start Date</div>
                    <div class="doc-value">{{ $evaluation->entryin ? \Carbon\Carbon::parse($evaluation->entryin)->format(config('app.display_date_format')) : '-' }}</div>
                </div>
                <div class="col-2">
                    <div class="doc-label">End Date</div>
                    <div class="doc-value">{{ $evaluation->entryout ? \Carbon\Carbon::parse($evaluation->entryout)->format(config('app.display_date_format')) : '-' }}</div>
                </div>
                <div class="col-2">
                    <div class="doc-label">Duration</div>
                    <div class="doc-value">{{ $evaluation->tduration }} Day(s)</div>
                </div>
            </div>
        </div>

        @if(!$isOjt)
            <div class="section">
                <div class="section-title">3. Effectiveness Ratings</div>
                @php
                    $ratings = [
                        ['value' => (int) $evaluation->range, 'label' => 'A. Improvement in Knowledge After the Training'],
                        ['value' => (int) $evaluation->range2, 'label' => 'B. Improvement in Skill After the Training'],
                        ['value' => (int) $evaluation->range3, 'label' => 'C. Improvement in Delivery & Speed'],
                        ['value' => (int) $evaluation->range4, 'label' => 'D. Improvement in Initiative and Cooperation'],
                        ['value' => (int) $evaluation->range5, 'label' => 'E. Improvement in Reduction Error & Rework'],
                        ['value' => (int) $evaluation->range6, 'label' => 'F. Improvement to Work Quality Output'],
                    ];
                @endphp

                @foreach($ratings as $rating)
                    <div class="rating-print-row">
                        <div class="rating-print-label">{{ $rating['label'] }}</div>
                        <div class="rating-print-scale">
                            <div class="rating-print-line"></div>
                            @for($i = 1; $i <= 10; $i++)
                                <div class="rating-print-number {{ ((int)$rating['value'] > 0 && (int)$rating['value'] === $i) ? 'active' : '' }}">
                                    {{ $i }}
                                </div>
                            @endfor
                        </div>
                    </div>
                @endforeach

                <div class="remarks-container">
                    <span class="remarks-label">Supervisor Remarks / Comments:</span>
                    <div style="font-style: italic;">"{{ $evaluation->evaluator ?: 'No conclusion provided.' }}"</div>
                </div>

                <div class="summary-box">
                    <div class="summary-item">
                        <span class="summary-label">Average Score</span>
                        <div class="summary-value">{{ number_format($evaluation->totaleffective, 2) }} / 10.0</div>
                    </div>
                    <div class="summary-item" style="flex: 2;">
                        <span class="summary-label">Final Evaluation Status</span>
                        <div class="status-badge" style="border-width: 2px;">
                            {{ $evaluation->totaleffective >= 5 ? 'HIGHLY EFFECTIVE — NO RE-TRAINING REQUIRED' : 'NOT EFFECTIVE — RE-TRAINING REQUIRED' }}
                        </div>
                    </div>
                </div>
            </div>
        @else
            <div class="section">
                <div class="section-title">3. Job Observation Checklist Results</div>
                
                <table class="table table-bordered table-sm" style="width: 100%; border: 2px solid #000; font-size: 8.5pt; border-collapse: collapse; margin-bottom: 15px; background-color: #fff;">
                    <thead>
                        <tr style="background-color: #f2f2f2; border-bottom: 2px solid #000;">
                            <th style="border: 1px solid #000; padding: 5px; text-align: center; width: 40px; font-weight: bold;">NO</th>
                            <th style="border: 1px solid #000; padding: 5px; font-weight: bold;">OBSERVATION CRITERIA / TASK DESCRIPTION</th>
                            <th style="border: 1px solid #000; padding: 5px; width: 220px; font-weight: bold;">STANDARD / CRITERIA</th>
                            <th style="border: 1px solid #000; padding: 5px; text-align: center; width: 120px; font-weight: bold;">COMPLIANCE</th>
                            <th style="border: 1px solid #000; padding: 5px; width: 180px; font-weight: bold;">REMARKS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($checklistItems as $idx => $item)
                            <tr style="border-bottom: 1px solid #000;">
                                <td style="border: 1px solid #000; padding: 5px; text-align: center; font-weight: bold;">{{ $idx + 1 }}</td>
                                <td style="border: 1px solid #000; padding: 5px; font-weight: bold;">{{ $item->task_description }}</td>
                                <td style="border: 1px solid #000; padding: 5px; color: #555;">{{ $item->criteria ?: '-' }}</td>
                                <td style="border: 1px solid #000; padding: 5px; text-align: center; font-weight: bold;">
                                    {{ strtoupper($item->result) === 'COMPLIANT' ? 'COMPLIANT' : (strtoupper($item->result) === 'NON_COMPLIANT' ? 'NON-COMPLIANT' : 'NOT OBSERVED') }}
                                </td>
                                <td style="border: 1px solid #000; padding: 5px; font-style: italic;">{{ $item->remarks ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="border: 1px solid #000; padding: 5px; text-align: center;">No observation checklist responses found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="remarks-container" style="margin-bottom: 15px;">
                    <span class="remarks-label">Supervisor Observation Comments:</span>
                    <div style="font-style: italic;">"{{ ($observation ? $observation->supervisor_notes : null) ?: ($evaluation->evaluator ?: 'No comment provided by supervisor.') }}"</div>
                </div>

                <div class="summary-box">
                    <div class="summary-item">
                        <span class="summary-label">OJT Practical Score</span>
                        <div class="summary-value">{{ number_format($evaluation->totaleffective * 10, 1) }}%</div>
                    </div>
                    <div class="summary-item" style="flex: 2;">
                        <span class="summary-label">Final Evaluation Status</span>
                        @php
                            $isCompetent = ($evaluation->totaleffective * 10) >= 60;
                        @endphp
                        <div class="status-badge" style="border-width: 2px;">
                            {{ $isCompetent ? 'COMPETENT — WORKPLACE OBSERVATION PASSED' : 'NOT YET COMPETENT — RETAKE REQUIRED' }}
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <div class="section">
            <div class="section-title">4. Final Audit Verification</div>
            <div class="tnd-verification">
                <div class="tnd-title">Training & Development Department Final Findings:</div>
                <div class="tnd-content">
                    {{ $evaluation->remarkhr ?: 'Digital record pending final audit.' }}
                </div>
            </div>
        </div>

        <div class="footer-sigs">
            <div class="sig-column">
                <div class="sig-line">Evaluator: {{ $evaluation->ename }}</div>
                <div class="sig-meta">ID: {{ $evaluation->eemp }}</div>
                <div class="sig-meta">Date: {{ $evaluation->dtevaluate ? \Carbon\Carbon::parse($evaluation->dtevaluate)->format(config('app.display_date_format')) : '-' }}</div>
            </div>
            <div class="sig-column text-right">
                <div class="sig-line">T&D ADMINISTRATOR</div>
                <div class="sig-meta">Ain Medicare Sdn. Bhd.</div>
                <div class="sig-meta">Certified Official Document</div>
            </div>
        </div>
    </div>

    <script>
        let currentZoom = 1.0;
        const doc = document.getElementById('printable-doc');
        const zoomText = document.getElementById('zoom-text');
        const zoomContainer = document.getElementById('zoom-container');

        function changeZoom(delta) {
            currentZoom = Math.min(Math.max(currentZoom + parseFloat(delta), 0.4), 2.0);
            applyZoom();
        }

        function resetZoom() {
            currentZoom = 1.0;
            applyZoom();
        }

        function applyZoom() {
            currentZoom = Math.round(currentZoom * 10) / 10;

            // Use one zoom strategy everywhere so zoom out/in behave consistently in iframe previews.
            doc.style.zoom = '';
            doc.style.transform = `scale(${currentZoom})`;
            doc.style.transformOrigin = 'top center';

            // Keep the scaled document centered and preserve usable space below it.
            const scaledHeight = doc.offsetHeight * currentZoom;
            zoomContainer.style.minHeight = `${scaledHeight + 80}px`;

            zoomText.innerText = Math.round(currentZoom * 100) + '%';
        }

        applyZoom();
    </script>
</body>
</html>
