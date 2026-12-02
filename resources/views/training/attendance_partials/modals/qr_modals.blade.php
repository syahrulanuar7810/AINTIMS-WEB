<!-- Attendance QR Code Modal -->
<div class="modal fade" id="qrCodeModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 420px;">
        <div class="modal-content" style="background-color: #ffffff; border: 2px solid #0f172a; color: #0f172a; border-radius: 8px; box-shadow: 0 12px 36px rgba(0,0,0,0.25); overflow: hidden;">
            <div class="modal-header p-3" style="background: #0f172a; color: #ffffff; border-bottom: 2px solid #1e293b;">
                <h5 class="modal-title font-weight-bold text-white d-flex align-items-center" style="font-size: 14px; letter-spacing: 0.4px;">
                    <i class="bi bi-qr-code text-warning mr-2" style="font-size: 1.2rem;"></i> ATTENDANCE SELF-REGISTRATION QR CODE
                </h5>
                <button type="button" class="close text-white opacity-90" data-dismiss="modal" aria-label="Close" style="outline: none;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4 text-center" id="printableQrArea" style="background-color: #ffffff;">
                <div class="qr-print-header d-none">
                    <h2 style="font-size: 20pt; font-weight: 800; color: #0f172a; margin-bottom: 5pt; text-align: center; text-transform: uppercase;">AIN MEDICARE TRAINING PORTAL</h2>
                    <h3 style="font-size: 16pt; font-weight: 700; color: #004085; margin-bottom: 15pt; text-align: center; text-transform: uppercase;">ATTENDANCE SELF-REGISTRATION</h3>
                </div>
                
                <h4 id="qrModalTitle" class="font-weight-extrabold mb-1" style="font-size: 15px; color: #0f172a !important;">Training Title</h4>
                <p id="qrModalTrs" class="xx-small font-weight-bold font-monospace mb-3" style="color: #475569; font-size: 11px;">TRS: -</p>
                
                <div id="qrModalImageFrame" class="d-none p-3 rounded bg-white mb-3" style="border: 2.5px solid #0f172a !important; box-shadow: 0 4px 16px rgba(15, 23, 42, 0.12);">
                    <img id="qrModalImage" alt="Attendance registration QR code" style="width: 200px; height: 200px; display: block; margin: 0 auto; image-rendering: pixelated;">
                </div>
                <p id="qrModalError" class="text-danger font-weight-bold d-none" role="status">The QR code could not be generated.</p>
                
                <p class="font-weight-bold mt-2 mb-1" style="font-size: 11.5px; color: #1e293b;"><i class="bi bi-phone-vibrate text-dark mr-1" style="font-size: 13px;"></i> Scan with your smartphone</p>
                <p class="text-muted" style="font-size: 11px; max-width: 320px; margin: 0 auto; color: #64748b;">Scan the QR code to open the self-attendance registration portal on your mobile device.</p>
                <a id="qrAttendancePortalLink" class="small font-weight-bold d-none" target="_blank" rel="noopener">Open Attendance Portal</a>
                
                <div class="qr-print-footer d-none mt-4 text-center" style="border-top: 1px dashed #cbd5e1; padding-top: 15pt;">
                    <p style="font-size: 10pt; font-style: italic; color: #475569;">This QR code is dynamically generated for the active session. If you encounter any issue, contact Training & Development.</p>
                </div>
            </div>
            <div class="modal-footer p-2.5 justify-content-between" style="background-color: #f8fafc; border-top: 1px solid #e2e8f0;">
                <button type="button" class="btn btn-sm font-weight-bold btn-maroon-fill px-4" data-dismiss="modal">
                    <i class="bi bi-x-circle mr-1"></i> CLOSE WINDOW
                </button>
                <button type="button" id="btnPrintAttendanceQr" class="btn btn-primary btn-sm font-weight-bold" onclick="printQrCard()" disabled style="background-color: #004085; border-color: #004085; color: #ffffff; font-weight: 800; font-size: 11px; border-radius: 4px; padding: 6px 16px;"><i class="bi bi-printer mr-1"></i> Print QR Card</button>
            </div>
        </div>
    </div>
</div>

<!-- Online Quiz Assessment QR Code Modal -->
<div class="modal fade" id="quizQrCodeModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 420px;">
        <div class="modal-content" style="background-color: #ffffff; border: 2px solid #0f172a; color: #0f172a; border-radius: 8px; box-shadow: 0 12px 36px rgba(0,0,0,0.25); overflow: hidden;">
            <div class="modal-header p-3" style="background: #0f172a; color: #ffffff; border-bottom: 2px solid #1e293b;">
                <h5 class="modal-title font-weight-bold text-white d-flex align-items-center" style="font-size: 14px; letter-spacing: 0.4px;">
                    <i class="bi bi-patch-question-fill text-warning mr-2" style="font-size: 1.2rem;"></i> ONLINE QUIZ ASSESSMENT QR CODE
                </h5>
                <button type="button" class="close text-white opacity-90" data-dismiss="modal" aria-label="Close" style="outline: none;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4 text-center" id="printableQuizQrArea" style="background-color: #ffffff;">
                <div class="qr-print-header d-none">
                    <h2 style="font-size: 20pt; font-weight: 800; color: #0f172a; margin-bottom: 5pt; text-align: center; text-transform: uppercase;">AIN MEDICARE TRAINING PORTAL</h2>
                    <h3 style="font-size: 16pt; font-weight: 700; color: #c2410c; margin-bottom: 15pt; text-align: center; text-transform: uppercase;">ONLINE QUIZ ASSESSMENT</h3>
                </div>
                
                <h4 id="quizModalTitle" class="font-weight-extrabold mb-1" style="font-size: 15px; color: #0f172a !important;">Training Title</h4>
                <p id="quizModalTrs" class="xx-small font-weight-bold font-monospace mb-2" style="color: #475569; font-size: 11px;">TRS: -</p>
                <div id="quizStatusBadge" class="mb-3">
                    <span class="badge badge-warning text-dark font-weight-bold p-2"><i class="bi bi-gear-fill me-1"></i> Loading Quiz...</span>
                </div>
                
                <div class="d-inline-block p-3 rounded bg-white mb-3" style="border: 2.5px solid #0f172a !important; box-shadow: 0 4px 16px rgba(15, 23, 42, 0.12);">
                    <img id="quizModalImage" src="" alt="Quiz QR Code" style="width: 200px; height: 200px; display: block; margin: 0 auto;">
                </div>
                
                <p class="font-weight-bold mt-2 mb-1" style="font-size: 11.5px; color: #1e293b;"><i class="bi bi-phone-vibrate text-dark mr-1" style="font-size: 13px;"></i> Scan with smartphone to take Quiz</p>
                <p class="text-muted" style="font-size: 11px; max-width: 320px; margin: 0 auto; color: #64748b;">Participants scan this QR code after attendance to complete the online evaluation quiz.</p>
                
                <div class="qr-print-footer d-none mt-4 text-center" style="border-top: 1px dashed #cbd5e1; padding-top: 15pt;">
                    <p style="font-size: 10pt; font-style: italic; color: #475569;">This Quiz QR code is dynamically generated for the active session. If you encounter any issue, contact Training & Development.</p>
                </div>
            </div>
            <div class="modal-footer p-2.5 justify-content-between" style="background-color: #f8fafc; border-top: 1px solid #e2e8f0;">
                <div class="d-flex align-items-center" style="gap: 6px;">
                    <button type="button" class="btn btn-outline-danger btn-sm font-weight-bold" onclick="openQuizBuilder()" style="font-size: 10.5px; border-radius: 4px; padding: 5px 10px;"><i class="bi bi-pencil-square mr-1"></i> Edit Quiz</button>
                    <a id="btnDirectQuizLink" href="#" target="_blank" class="btn btn-outline-primary btn-sm font-weight-bold" style="font-size: 10.5px; border-radius: 4px; padding: 5px 10px;"><i class="bi bi-box-arrow-up-right mr-1"></i> Open Quiz</a>
                </div>
                <div class="d-flex align-items-center" style="gap: 6px;">
                    <button type="button" class="btn btn-sm font-weight-bold btn-maroon-fill" data-dismiss="modal">
                        <i class="bi bi-x-circle mr-1"></i> CLOSE WINDOW
                    </button>
                    <button type="button" class="btn btn-warning btn-sm font-weight-bold text-dark" onclick="printQuizQrCard()" style="font-size: 11px; border-radius: 4px; padding: 6px 12px;"><i class="bi bi-printer mr-1"></i> Print</button>
                </div>
            </div>
        </div>
    </div>
</div>
