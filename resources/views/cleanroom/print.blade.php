<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cleanroom Qualification - {{ $qualification->emp_no }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            color: #000;
            line-height: 1.3;
            margin: 0;
            padding: 20px;
            background-color: #fff;
        }
        .container {
            width: 100%;
            max-width: 800px;
            margin: 0 auto;
        }
        .header {
            text-align: center;
            margin-bottom: 15px;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
        }
        .company-logo {
            font-size: 18px;
            font-weight: bold;
            letter-spacing: 1px;
            margin: 0;
        }
        .document-title {
            font-size: 14px;
            font-weight: bold;
            text-transform: uppercase;
            margin-top: 8px;
            margin-bottom: 2px;
        }
        .document-sub {
            font-size: 10px;
            font-style: italic;
            color: #555;
            margin: 0;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        .meta-table td {
            border: 1px solid #000;
            padding: 5px 8px;
            width: 25%;
        }
        .meta-label {
            font-weight: bold;
            background-color: #f2f2f2;
            text-transform: uppercase;
        }
        .meta-value {
            text-transform: uppercase;
        }
        .checklist-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        .checklist-table th, .checklist-table td {
            border: 1px solid #000;
            padding: 4px 6px;
            vertical-align: middle;
        }
        .checklist-table th {
            background-color: #f2f2f2;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 10px;
        }
        .checklist-table td {
            font-size: 10.5px;
        }
        .section-header {
            background-color: #e6e6e6;
            font-weight: bold;
        }
        .text-center {
            text-align: center;
        }
        .conclusion-box {
            border: 1px solid #000;
            padding: 10px;
            margin-bottom: 15px;
            background-color: #fafafa;
        }
        .conclusion-title {
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 5px;
            border-bottom: 1px dashed #000;
            padding-bottom: 3px;
        }
        .conclusion-options {
            display: flex;
            justify-content: space-around;
            margin-top: 8px;
            font-size: 12px;
            font-weight: bold;
        }
        .grade-checkbox {
            border: 2px solid #000;
            width: 20px;
            height: 20px;
            display: inline-block;
            vertical-align: middle;
            margin-right: 8px;
            text-align: center;
            line-height: 20px;
        }
        .signature-section {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-top: 15px;
        }
        .signature-box {
            border: 1px solid #000;
            padding: 8px;
            height: 120px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .signature-title {
            font-weight: bold;
            font-size: 9px;
            text-transform: uppercase;
            border-bottom: 1px solid #ccc;
            padding-bottom: 3px;
            margin-bottom: 5px;
            text-align: center;
        }
        .signature-space {
            flex-grow: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            font-style: italic;
            font-family: monospace;
            font-size: 12px;
            color: #444;
        }
        .signature-meta {
            font-size: 9px;
            border-top: 1px solid #eee;
            padding-top: 3px;
        }
        .footer-info {
            display: flex;
            justify-content: space-between;
            margin-top: 25px;
            font-size: 9px;
            color: #777;
            border-top: 1px dashed #000;
            padding-top: 5px;
        }
        /* Dynamic data cells formatting (Result, Date, Remarks) */
        .checklist-table td:nth-child(6),
        .checklist-table td:nth-child(7),
        .checklist-table td:nth-child(8) {
            font-size: 9px !important;
            text-transform: none !important;
            color: #222;
        }
        @media print {
            body {
                padding: 0;
            }
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Print Toolbar -->
        <div class="no-print" style="margin-bottom: 20px; padding: 10px; background-color: #f8f9fa; border: 1px solid #ccc; border-radius: 4px; display: flex; justify-content: space-between; align-items: center;">
            <strong>Print Preview Mode</strong>
            <button onclick="window.print()" style="padding: 6px 20px; font-weight: bold; background-color: #004085; color: #fff; border: none; border-radius: 4px; cursor: pointer;">PRINT DOCUMENT</button>
        </div>

        <div class="header" style="display: flex; align-items: center; justify-content: space-between; text-align: left;">
            <div style="display: flex; align-items: center; gap: 15px;">
                <img src="{{ asset('ain_logo.png') }}" alt="AIN Logo" style="height: 50px; width: auto; vertical-align: middle;">
                <div>
                    <h1 class="company-logo" style="margin: 0; font-size: 18px;">AIN MEDICARE<sup>®</sup></h1>
                    <div class="document-title" style="margin-top: 3px; margin-bottom: 1px; font-size: 13px;">Personnel Qualification to Work in Clean Room</div>
                    <p class="document-sub" style="margin: 0; font-size: 9.5px;">This document validates that the staff listed below is qualified to work in cleanroom zones.</p>
                </div>
            </div>
            <div style="text-align: right; font-size: 10px; line-height: 1.2;">
                <strong>GRADE: {{ $qualification->grade }}</strong><br>
                <span style="font-family: monospace; font-size: 9px; color: #555;">REF: AIN-CR-{{ str_pad($qualification->id, 5, '0', STR_PAD_LEFT) }}</span>
            </div>
        </div>

        <!-- Meta Table -->
        <table class="meta-table">
            <tr>
                <td class="meta-label">NAME</td>
                <td class="meta-value" colspan="3"><strong>{{ $legacyEmp ? trim($legacyEmp->empname) : trim($employee->name) }}</strong></td>
            </tr>
            <tr>
                <td class="meta-label">EMPLOYEE NO</td>
                <td class="meta-value"><strong>{{ $qualification->emp_no }}</strong></td>
                <td class="meta-label">SPECIFY INTENT</td>
                <td class="meta-value"><strong>{{ $qualification->qualify_type }}</strong></td>
            </tr>
            <tr>
                <td class="meta-label">DIVISION</td>
                <td class="meta-value">{{ $employee ? trim($employee->division_code) : 'IFT' }}</td>
                <td class="meta-label">SECTION</td>
                <td class="meta-value">{{ $legacyEmp ? trim($legacyEmp->seccode) : ($employee ? trim($employee->section_code) : '') }}</td>
            </tr>
            <tr>
                <td class="meta-label">DEPARTMENT</td>
                <td class="meta-value">{{ $legacyEmp ? trim($legacyEmp->deptcode) : ($employee ? trim($employee->department_code) : '') }}</td>
                <td class="meta-label">SUB-SECTION</td>
                <td class="meta-value">{{ $employee ? trim($employee->subsection_code) : '-' }}</td>
            </tr>
            <tr>
                <td class="meta-label">UNIT</td>
                <td class="meta-value">{{ $employee ? trim($employee->unit_code) : '-' }}</td>
                <td class="meta-label">VALIDITY</td>
                <td class="meta-value"><strong>6 MONTHS (EXPIRES {{ $qualification->expiry_date->format('d-M-Y') }})</strong></td>
            </tr>
        </table>

        <!-- Checklist Table -->
        @php
            $chk = $qualification->checklist_data;
        @endphp
        <table class="checklist-table">
            <thead>
                <tr>
                    <th style="width: 40px;" class="text-center">No.</th>
                    <th>Description of Particular</th>
                    <th style="width: 100px;">Doc. No / Reference</th>
                    <th style="width: 90px;" class="text-center">Grade A/B Req</th>
                    <th style="width: 90px;" class="text-center">Grade C/D Req</th>
                    <th style="width: 90px;" class="text-center">Result</th>
                    <th style="width: 90px;" class="text-center">Date</th>
                    <th style="width: 150px;">Remarks</th>
                </tr>
            </thead>
            <tbody>
                <tr class="section-header">
                    <td colspan="8">1.0 Hygiene and Cleanliness</td>
                </tr>
                <tr>
                    <td class="text-center">1.1</td>
                    <td>Prosedur Bekerja di Bilik Bersih</td>
                    <td>PO-CR-022</td>
                    <td class="text-center">Passed</td>
                    <td class="text-center">Passed</td>
                    <td class="text-center"><strong>{{ $chk['1.1']['result'] ?? '-' }}</strong></td>
                    <td class="text-center">{{ isset($chk['1.1']['date']) && !empty($chk['1.1']['date']) ? date('d-M-Y', strtotime($chk['1.1']['date'])) : '-' }}</td>
                    <td>{{ $chk['1.1']['remarks'] ?? '' }}</td>
                </tr>
                <tr>
                    <td class="text-center">1.2</td>
                    <td>Tatacara Memasuki Bilik Bersih 'Grade C'</td>
                    <td>PO-CR-010</td>
                    <td class="text-center">Passed</td>
                    <td class="text-center">Passed</td>
                    <td class="text-center"><strong>{{ $chk['1.2']['result'] ?? '-' }}</strong></td>
                    <td class="text-center">{{ isset($chk['1.2']['date']) && !empty($chk['1.2']['date']) ? date('d-M-Y', strtotime($chk['1.2']['date'])) : '-' }}</td>
                    <td>{{ $chk['1.2']['remarks'] ?? '' }}</td>
                </tr>
                <tr>
                    <td class="text-center">1.3</td>
                    <td>Tatacara Memasuki Bilik Bersih Aseptik Di SVP</td>
                    <td>mO-BBA-036</td>
                    <td class="text-center">Passed</td>
                    <td class="text-center">N/A</td>
                    <td class="text-center"><strong>{{ $chk['1.3']['result'] ?? '-' }}</strong></td>
                    <td class="text-center">{{ isset($chk['1.3']['date']) && !empty($chk['1.3']['date']) ? date('d-M-Y', strtotime($chk['1.3']['date'])) : '-' }}</td>
                    <td>{{ $chk['1.3']['remarks'] ?? '' }}</td>
                </tr>
                <tr>
                    <td class="text-center">1.4</td>
                    <td>Tugas Aseptik Di Bawah Laminar Flow (SVP3)</td>
                    <td>HO-LAF-065</td>
                    <td class="text-center">Passed</td>
                    <td class="text-center">N/A</td>
                    <td class="text-center"><strong>{{ $chk['1.4']['result'] ?? '-' }}</strong></td>
                    <td class="text-center">{{ isset($chk['1.4']['date']) && !empty($chk['1.4']['date']) ? date('d-M-Y', strtotime($chk['1.4']['date'])) : '-' }}</td>
                    <td>{{ $chk['1.4']['remarks'] ?? '' }}</td>
                </tr>
                <tr>
                    <td class="text-center">1.5</td>
                    <td>Tatacara Memasuki Bilik Pengisian (SVP3)</td>
                    <td>HO-BP-044</td>
                    <td class="text-center">Passed</td>
                    <td class="text-center">N/A</td>
                    <td class="text-center"><strong>{{ $chk['1.5']['result'] ?? '-' }}</strong></td>
                    <td class="text-center">{{ isset($chk['1.5']['date']) && !empty($chk['1.5']['date']) ? date('d-M-Y', strtotime($chk['1.5']['date'])) : '-' }}</td>
                    <td>{{ $chk['1.5']['remarks'] ?? '' }}</td>
                </tr>
                <tr>
                    <td class="text-center">1.6</td>
                    <td>Basic Microbiology & Contamination Control</td>
                    <td>AIN-TRN-018</td>
                    <td class="text-center">Passed</td>
                    <td class="text-center">Passed</td>
                    <td class="text-center"><strong>{{ $chk['1.6']['result'] ?? '-' }}</strong></td>
                    <td class="text-center">{{ isset($chk['1.6']['date']) && !empty($chk['1.6']['date']) ? date('d-M-Y', strtotime($chk['1.6']['date'])) : '-' }}</td>
                    <td>{{ $chk['1.6']['remarks'] ?? '' }}</td>
                </tr>
                <tr>
                    <td class="text-center">1.7</td>
                    <td>Aseptic Process Simulation (APS)</td>
                    <td>LATEST PROTOCOL</td>
                    <td class="text-center">Passed</td>
                    <td class="text-center">Passed</td>
                    <td class="text-center"><strong>{{ $chk['1.7']['result'] ?? '-' }}</strong></td>
                    <td class="text-center">{{ isset($chk['1.7']['date']) && !empty($chk['1.7']['date']) ? date('d-M-Y', strtotime($chk['1.7']['date'])) : '-' }}</td>
                    <td>{{ $chk['1.7']['remarks'] ?? '' }}</td>
                </tr>
                <tr>
                    <td class="text-center">1.8</td>
                    <td>Procedure for Environmental Monitoring</td>
                    <td>QO-ENV-006</td>
                    <td class="text-center">Passed</td>
                    <td class="text-center">Passed</td>
                    <td class="text-center"><strong>{{ $chk['1.8']['result'] ?? '-' }}</strong></td>
                    <td class="text-center">{{ isset($chk['1.8']['date']) && !empty($chk['1.8']['date']) ? date('d-M-Y', strtotime($chk['1.8']['date'])) : '-' }}</td>
                    <td>{{ $chk['1.8']['remarks'] ?? '' }}</td>
                </tr>
                <tr>
                    <td class="text-center">1.9</td>
                    <td>Personnel Gowning Qualification</td>
                    <td>QO-PGQ-083</td>
                    <td class="text-center">Complies</td>
                    <td class="text-center">Complies</td>
                    <td class="text-center"><strong>{{ $chk['1.9']['result'] ?? '-' }}</strong></td>
                    <td class="text-center">{{ isset($chk['1.9']['date']) && !empty($chk['1.9']['date']) ? date('d-M-Y', strtotime($chk['1.9']['date'])) : '-' }}</td>
                    <td>{{ $chk['1.9']['remarks'] ?? '' }}</td>
                </tr>
                <tr>
                    <td class="text-center">1.10</td>
                    <td>Medical Check Up</td>
                    <td>YO-RI-001</td>
                    <td class="text-center">Passed</td>
                    <td class="text-center">Passed</td>
                    <td class="text-center"><strong>{{ $chk['1.10']['result'] ?? '-' }}</strong></td>
                    <td class="text-center">{{ isset($chk['1.10']['date']) && !empty($chk['1.10']['date']) ? date('d-M-Y', strtotime($chk['1.10']['date'])) : '-' }}</td>
                    <td>{{ $chk['1.10']['remarks'] ?? '' }}</td>
                </tr>
                
                <tr class="section-header">
                    <td colspan="8">2.0 Job Qualification</td>
                </tr>
                <tr>
                    <td class="text-center">2.1</td>
                    <td>As per list of On The Job Training (OJT)</td>
                    <td>{{ $chk['2.1']['doc_no'] ?? 'OJT Code No.' }}</td>
                    <td class="text-center">Passed</td>
                    <td class="text-center">Passed</td>
                    <td class="text-center"><strong>{{ $chk['2.1']['result'] ?? '-' }}</strong></td>
                    <td class="text-center">{{ isset($chk['2.1']['date']) && !empty($chk['2.1']['date']) ? date('d-M-Y', strtotime($chk['2.1']['date'])) : '-' }}</td>
                    <td>{{ $chk['2.1']['remarks'] ?? '' }}</td>
                </tr>

                <tr class="section-header">
                    <td colspan="8">3.0 Policy and Guidelines</td>
                </tr>
                <tr>
                    <td class="text-center">3.1</td>
                    <td>Induction Training</td>
                    <td>AIN-TRN-018</td>
                    <td class="text-center">Passed</td>
                    <td class="text-center">Passed</td>
                    <td class="text-center"><strong>{{ $chk['3.1']['result'] ?? '-' }}</strong></td>
                    <td class="text-center">{{ isset($chk['3.1']['date']) && !empty($chk['3.1']['date']) ? date('d-M-Y', strtotime($chk['3.1']['date'])) : '-' }}</td>
                    <td>{{ $chk['3.1']['remarks'] ?? '' }}</td>
                </tr>
                <tr>
                    <td class="text-center">3.2</td>
                    <td>Good Manufacturing Practice & Quality Awareness</td>
                    <td>AIN-TRN-018</td>
                    <td class="text-center">Passed</td>
                    <td class="text-center">Passed</td>
                    <td class="text-center"><strong>{{ $chk['3.2']['result'] ?? '-' }}</strong></td>
                    <td class="text-center">{{ isset($chk['3.2']['date']) && !empty($chk['3.2']['date']) ? date('d-M-Y', strtotime($chk['3.2']['date'])) : '-' }}</td>
                    <td>{{ $chk['3.2']['remarks'] ?? '' }}</td>
                </tr>
                <tr>
                    <td class="text-center">3.3</td>
                    <td>QMS for Medical Device Awareness (ISO13485)</td>
                    <td>AIN-TRN-018</td>
                    <td class="text-center">Passed</td>
                    <td class="text-center">Passed</td>
                    <td class="text-center"><strong>{{ $chk['3.3']['result'] ?? '-' }}</strong></td>
                    <td class="text-center">{{ isset($chk['3.3']['date']) && !empty($chk['3.3']['date']) ? date('d-M-Y', strtotime($chk['3.3']['date'])) : '-' }}</td>
                    <td>{{ $chk['3.3']['remarks'] ?? '' }}</td>
                </tr>
            </tbody>
        </table>

        <!-- Conclusion -->
        <div class="conclusion-box">
            <div class="conclusion-title">Conclusion (To be completed by Plant Microbiologist)</div>
            <p style="margin: 0; font-size: 10.5px;">The person stated above is authorised to enter and work in cleanroom grade:</p>
            <div class="conclusion-options">
                <div>
                    <div class="grade-checkbox">{!! $qualification->grade === 'A/B' ? '✓' : '' !!}</div>
                    GRADE A / B
                </div>
                <div>
                    <div class="grade-checkbox">{!! $qualification->grade === 'C/D' ? '✓' : '' !!}</div>
                    GRADE C / D
                </div>
            </div>
        </div>

        <!-- Signatures -->
        <div class="signature-section">
            <div class="signature-box">
                <div class="signature-title">Prepared By (Superior)</div>
                <div class="signature-space">
                    DIGITALLY E-SIGNED
                </div>
                <div class="signature-meta">
                    Name: {{ $qualification->prepared_by }}<br>
                    Date: {{ $qualification->created_at->format('d-M-Y H:i:s') }}
                </div>
            </div>
            
            <div class="signature-box">
                <div class="signature-title">Verified by Plant Microbiologist</div>
                <div class="signature-space">
                    {!! !empty($qualification->verified_by_microbiologist) ? 'DIGITALLY E-SIGNED' : '<span style="color:#aaa;font-size:10px;">SIGNATURE REQUIRED</span>' !!}
                </div>
                <div class="signature-meta">
                    Name: {{ $qualification->verified_by_microbiologist ?: 'N/A' }}<br>
                    Date: {{ $qualification->created_at->format('d-M-Y') }}
                </div>
            </div>

            <div class="signature-box">
                <div class="signature-title">Acknowledged by Admin & HR</div>
                <div class="signature-space">
                    {!! !empty($qualification->acknowledged_by_hr) ? 'DIGITALLY E-SIGNED' : '<span style="color:#aaa;font-size:10px;">SIGNATURE REQUIRED</span>' !!}
                </div>
                <div class="signature-meta">
                    Name: {{ $qualification->acknowledged_by_hr ?: 'N/A' }}<br>
                    Date: {{ $qualification->created_at->format('d-M-Y') }}
                </div>
            </div>
        </div>

        <!-- Document Footer info -->
        <div class="footer-info">
            <span>Form No.: F-N-048-R4</span>
            <span>Effective Date: 16 Aug 2025</span>
            <span>System Generated (GAMP 5 CFR Part 11 Certified)</span>
        </div>
    </div>
</body>
</html>
