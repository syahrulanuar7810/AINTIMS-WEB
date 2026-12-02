<?php

namespace Tests\Feature;

use DOMDocument;
use DOMXPath;
use Tests\TestCase;

class Hg08AttendanceViewTest extends TestCase
{
    public function test_clock_and_session_activity_content_are_in_separate_panels(): void
    {
        $html = view('training.attendance_partials.column_roster')->render();
        $document = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML($html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new DOMXPath($document);

        $this->assertSame(1, $xpath->query('//*[@id="attendanceAssessmentView"]//*[@id="filterTabAll"]')->length);
        $this->assertSame(1, $xpath->query('//*[@id="attendanceAssessmentView"]//*[@id="attendance_table"]')->length);
        $this->assertSame(1, $xpath->query('//*[@id="attendanceAssessmentView"]//*[@id="lblRosterCountInfo"]')->length);
        $this->assertSame(1, $xpath->query('//*[@id="attendanceClockView"]//*[@id="clockInEvents"]')->length);
        $this->assertSame(1, $xpath->query('//*[@id="attendanceClockView"]//*[@id="clockOutEvents"]')->length);
        $this->assertSame(0, $xpath->query('//*[@id="attendanceClockView"]//*[@id="attendance_table"]')->length);
        $this->assertSame(1, $xpath->query('//*[@role="tablist"]/../*[@id="clockViewNotes"]//*[@id="clockEventsMessage"]')->length);
        $this->assertSame(0, $xpath->query('//*[@id="attendanceClockView"]//*[@id="clockEventsMessage"]')->length);
        $this->assertSame(
            $xpath->query('//*[@id="attendanceClockView"]')->item(0)->parentNode,
            $xpath->query('//*[@id="attendanceAssessmentView"]')->item(0)->parentNode
        );
        $this->assertSame('Session Activities', trim($xpath->query('//*[@id="assessmentViewTab"]')->item(0)->textContent));
    }
}
