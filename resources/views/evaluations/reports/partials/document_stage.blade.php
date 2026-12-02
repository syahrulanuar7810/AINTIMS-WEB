<!-- Document Viewer Toolbar (Exact TEE Zoom Features & Layout Controls) -->
<div class="doc-viewer-toolbar no-print">
    <div class="d-flex align-items-center" style="gap: 8px;">
        <span class="badge badge-dark px-2 py-1 font-weight-bold" style="background: #0f172a; border: 1px solid #475569; font-size: 10px;">
            <i class="bi bi-file-earmark-text text-info mr-1"></i> A4 DOCUMENT PREVIEW
        </span>
        <span id="paper-size-badge" class="badge px-2 py-1 font-monospace" style="background: rgba(255,255,255,0.15); border: 1px solid rgba(255,255,255,0.3); color: #f8fafc; font-size: 9.5px;">
            <i class="bi bi-aspect-ratio mr-1"></i> A4 (210 × 297 mm)
        </span>
        <span id="doc-pages-indicator" class="text-light small font-weight-bold" style="letter-spacing: 0.3px; font-size: 10px;">
            READY
        </span>
    </div>

    <div class="d-flex flex-wrap align-items-center justify-content-end ml-auto" style="gap: 5px;">
        <!-- Orientation Toggle (Landscape / Portrait) -->
        <button type="button" id="btn-orient-toggle" class="sap-btn sap-btn-primary btn-tool" onclick="togglePrintOrientation()" title="Switch page orientation">
            <i class="bi bi-file-earmark-text" aria-hidden="true"></i> PORTRAIT
        </button>
        <div style="width: 1px; height: 16px; background: #475569; margin: 0 2px;"></div>
        <button type="button" class="sap-btn btn-tool" onclick="fitToWidth()" title="Fit Document Sheet to Window Width">FIT</button>
        <button type="button" class="sap-btn btn-tool" onclick="changeZoom(-0.1)" title="Zoom Out (Ctrl + Scroll Down)">&minus;</button>
        <div class="zoom-level" id="zoom-text">100%</div>
        <button type="button" class="sap-btn btn-tool" onclick="changeZoom(0.1)" title="Zoom In (Ctrl + Scroll Up)">&plus;</button>
        <button type="button" class="sap-btn btn-tool" onclick="resetZoom()" title="Reset Zoom to 100%">100%</button>
        <div style="width: 1px; height: 16px; background: #475569; margin: 0 2px;"></div>
        <button type="button" class="sap-btn sap-btn-success btn-tool" data-hgr1-pdf="print" title="Open the A4 PDF for printing">
            <i class="bi bi-printer-fill" aria-hidden="true"></i> PRINT
        </button>
        <button type="button" class="sap-btn sap-btn-primary btn-tool" data-hgr1-pdf="save" title="Download the A4 report as a PDF">
            <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> SAVE PDF
        </button>
    </div>
</div>

<div id="hgr1-pdf-progress" class="no-print flex-shrink-0 px-3 py-2 border-bottom bg-light" hidden>
    <div class="small font-weight-bold mb-1" role="status"></div>
    <progress class="d-block w-100" style="width: 100%; height: 1rem;" aria-label="A4 PDF export progress"></progress>
</div>

<!-- Scrollable Document Stage (Document Workspace Desk Backdrop) -->
<div class="hgr1-scroll-body document-desk" id="zoom-outer-wrapper">
    <div id="zoom-container">
        <!-- Initial Placeholder State -->
        <div id="initial-placeholder" class="a4-document-page">
            <i class="bi bi-file-earmark-bar-graph text-primary mb-3" style="font-size: 3.5rem; opacity: 0.75;"></i>
            <h5 class="font-weight-extrabold text-dark mb-1">A4 Report Document Ready</h5>
            <p class="text-muted small mb-3" style="max-width: 460px;">Select parameters above and click <strong>"Generate Report"</strong> to preview real paginated A4 document sheets with live zoom and multi-page layout.</p>
            <span class="badge badge-light border text-muted px-2.5 py-1" style="font-size: 10px;">FORM: HGR1 &bull; GAMP 5 VALIDATED SYSTEM</span>
        </div>

        <!-- Loading Spinner -->
        <div id="report-loading" class="a4-document-page d-none" style="display: none !important;">
            <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
                <span class="sr-only">Loading...</span>
            </div>
            <p class="mt-3 text-dark font-weight-bold small">Generating paginated A4 document sheets from database mirror...</p>
        </div>

        <!-- Dynamic Multi-Page A4 Container -->
        <div id="report-pages-container" class="w-100" style="display: flex; flex-direction: column; align-items: center;"></div>
    </div>
</div>
