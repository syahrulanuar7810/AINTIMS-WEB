<?php

if ( ! defined( 'ABSPATH' ) ) {
	 exit;
}

class AIN_Assessment_Quiz_View {
	private function render_portal_tnd_logo() {
		$path = AIN_ASSESSMENT_PATH . 'assets/images/tnd_logo.jpg';
		if ( file_exists( $path ) ) {
			 echo '<span role="img" aria-label="Training and Development Department" style="display:inline-block;width:52px;height:52px;border-radius:50%;background:center / cover no-repeat url(' . esc_url( AIN_ASSESSMENT_URL . 'assets/images/tnd_logo.jpg' ) . ');"></span>';
		}
	}

	public function render_quiz_shortcode() {
		$trs = isset( $_GET['trs'] ) ? sanitize_text_field( $_GET['trs'] ) : '';

		ob_start();
		?>
		<div class="scwp-quiz-portal-container" style="max-width: 540px; margin: 0 auto !important; padding: 4px 12px 25px 12px !important; font-family: 'Outfit', 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
			<style>
				/* Portal Isolation: Suppress all AINEDU theme navigation, headers, footers and sidebars */
				header, #masthead, .site-header, .site-navigation, .navbar, .tutor-header, .tutor-dashboard-header,
				.entry-header, .page-header, h1.entry-title, .site-footer, footer, #colophon, .gtranslate_wrapper,
				.tutor-wrap > .tutor-container > .tutor-row > .tutor-col-12 > h1 {
					display: none !important;
				}
				html, body {
					background-color: #f1f5f9 !important;
					background-image: none !important;
					color: #0f172a !important;
					margin: 0 !important;
					padding: 0 !important;
				}
				/* Zero-out all theme wrapper margins and paddings to pull header directly to top */
				body,
				#page,
				#content,
				.site-content,
				.container,
				.row,
				#primary,
				.content-area,
				#main,
				.site-main,
				article.page,
				.entry-content,
				.tutor-wrap,
				.tutor-container {
					margin-top: 0 !important;
					padding-top: 0 !important;
					margin-bottom: 0 !important;
				}
				body {
					padding-top: 0 !important;
					padding-bottom: 25px !important;
				}
				.scwp-quiz-portal-container {
					max-width: 540px;
					margin: 0 auto !important;
					padding: 4px 12px 25px 12px !important;
				}
				.scwp-top-corporate-header {
					text-align: center;
					margin-top: 0 !important;
					margin-bottom: 10px !important;
					padding: 0 !important;
				}
				.scwp-top-corporate-header img {
					max-height: 44px;
					width: auto;
					display: inline-block;
					margin-bottom: 3px;
				}
				.scwp-quiz-card {
					background-color: #ffffff;
					border: 1.5px solid #cbd5e1;
					border-radius: 12px;
					box-shadow: 0 10px 25px rgba(15,23,42,0.06);
					color: #0f172a;
					overflow: hidden;
					padding: 20px 18px;
					position: relative;
				}
				.scwp-info-grid {
					background-color: #f8fafc;
					border-radius: 8px;
					border: 1px solid #cbd5e1;
					margin-bottom: 18px;
					padding: 12px 14px;
				}
				.scwp-info-row {
					display: flex;
					margin-bottom: 6px;
					font-size: 9pt;
				}
				.scwp-info-row:last-child {
					margin-bottom: 0;
				}
				.scwp-info-label {
					color: #475569;
					font-weight: 700;
					text-transform: uppercase;
					width: 115px;
					flex-shrink: 0;
					font-size: 8.5pt;
				}
				.scwp-info-val {
					color: #0f172a;
					font-weight: 800;
					text-transform: uppercase;
				}
				.scwp-input-group {
					margin-bottom: 18px;
					text-align: center;
				}
				.scwp-input-label {
					color: #0f172a;
					display: block;
					font-size: 8.5pt;
					font-weight: 800;
					margin-bottom: 8px;
					text-transform: uppercase;
					letter-spacing: 0.5px;
					text-align: center;
				}
				.scwp-text-input {
					background-color: #ffffff;
					border: 1.5px solid #94a3b8;
					border-radius: 6px;
					color: #0f172a;
					display: block;
					font-size: 13pt;
					font-weight: 800;
					height: 44px;
					padding: 0 14px;
					text-align: center;
					text-transform: uppercase;
					width: 100%;
					box-sizing: border-box;
					transition: all 0.2s ease;
					letter-spacing: 1px;
				}
				.scwp-text-input:focus {
					border-color: #004085;
					box-shadow: 0 0 10px rgba(0,64,133,0.2);
					outline: none;
				}
				.scwp-action-btn {
					background-color: #004085;
					border: 1.5px solid #004085;
					border-radius: 6px;
					color: #ffffff;
					cursor: pointer;
					display: block;
					font-size: 9.5pt;
					font-weight: 800;
					height: 42px;
					line-height: 40px;
					text-align: center;
					text-transform: uppercase;
					width: 100%;
					transition: all 0.2s ease;
					box-sizing: border-box;
				}
				.scwp-action-btn:hover:not(:disabled) {
					background-color: transparent;
					color: #004085;
					box-shadow: 0 0 12px rgba(0,64,133,0.25);
				}
				.scwp-action-btn:disabled {
					background-color: #cbd5e1;
					border-color: #cbd5e1;
					color: #64748b;
					cursor: not-allowed;
				}
				.scwp-btn-orange {
					background-color: #004085;
					border-color: #004085;
				}
				.scwp-btn-orange:hover:not(:disabled) {
					background-color: transparent;
					color: #004085;
					box-shadow: 0 0 12px rgba(0,64,133,0.25);
				}
				.scwp-verify-card {
					background-color: #f0f9ff;
					border: 1.5px solid #004085;
					border-radius: 8px;
					margin-bottom: 18px;
					padding: 16px;
				}
				.scwp-verify-title {
					color: #004085;
					font-size: 9pt;
					font-weight: 900;
					margin: 0 0 10px 0;
					text-transform: uppercase;
					letter-spacing: 0.5px;
					text-align: center;
				}
				.scwp-btn-row {
					display: flex;
					gap: 10px;
				}
				.scwp-btn-row .scwp-action-btn {
					flex: 1;
				}
				.scwp-btn-cancel {
					background-color: transparent;
					border: 1.5px solid #dc2626;
					color: #dc2626;
				}
				.scwp-btn-cancel:hover {
					background-color: #dc2626;
					color: #ffffff;
				}
				.scwp-error-box {
					background-color: #fef2f2;
					border-left: 4px solid #dc2626;
					color: #991b1b;
					font-size: 9pt;
					font-weight: 700;
					margin-bottom: 15px;
					padding: 10px 14px;
					border-radius: 0 6px 6px 0;
					display: none;
				}
				/* Question & Choice styles */
				.scwp-q-card {
					background: #ffffff;
					border: 1.5px solid #e2e8f0;
					border-radius: 8px;
					padding: 16px;
					margin-bottom: 18px;
					box-shadow: 0 2px 6px rgba(15,23,42,0.03);
				}
				.scwp-q-header {
					display: flex;
					justify-content: space-between;
					align-items: center;
					margin-bottom: 10px;
				}
				.scwp-q-badge {
					background: #e0f2fe;
					color: #0369a1;
					font-weight: 800;
					font-size: 8pt;
					padding: 3px 8px;
					border-radius: 4px;
					text-transform: uppercase;
					letter-spacing: 0.5px;
				}
				.scwp-q-pts {
					color: #64748b;
					font-size: 8.5pt;
					font-weight: 700;
				}
				.scwp-q-text {
					font-size: 10pt;
					font-weight: 700;
					color: #0f172a;
					margin-bottom: 14px;
					line-height: 1.45;
				}
				.scwp-choices-list {
					display: flex;
					flex-direction: column;
					gap: 8px;
				}
				.scwp-choice-item {
					display: flex;
					align-items: center;
					background: #f8fafc;
					border: 1.5px solid #cbd5e1;
					border-radius: 6px;
					padding: 10px 14px;
					cursor: pointer;
					transition: all 0.2s ease;
					user-select: none;
					font-size: 9pt;
					font-weight: 600;
					color: #334155;
				}
				.scwp-choice-item:hover {
					background: #f1f5f9;
					border-color: #94a3b8;
				}
				.scwp-choice-item.selected {
					background: #e0f2fe !important;
					border-color: #004085 !important;
					color: #004085 !important;
					font-weight: 700;
					box-shadow: inset 4px 0 0 #004085;
				}
				.scwp-choice-radio {
					margin-right: 12px;
					accent-color: #004085;
					transform: scale(1.15);
					cursor: pointer;
				}
				/* Result Card */
				.scwp-result-box {
					text-align: center;
					padding: 24px 12px;
				}
				.scwp-result-icon {
					font-size: 42pt;
					margin-bottom: 12px;
				}
				.scwp-badge-pass {
					background: #dcfce7;
					color: #15803d;
					border: 1px solid #86efac;
					padding: 5px 14px;
					border-radius: 999px;
					font-weight: 800;
					font-size: 9pt;
					display: inline-block;
					margin-bottom: 12px;
					text-transform: uppercase;
				}
				.scwp-badge-fail {
					background: #fee2e2;
					color: #dc2626;
					border: 1px solid #fca5a5;
					padding: 5px 14px;
					border-radius: 999px;
					font-weight: 800;
					font-size: 9pt;
					display: inline-block;
					margin-bottom: 12px;
					text-transform: uppercase;
				}
				.scwp-score-num {
					font-size: 34pt;
					font-weight: 900;
					line-height: 1;
					margin-bottom: 6px;
				}
				.scwp-score-label {
					font-size: 9pt;
					color: #64748b;
					text-transform: uppercase;
					letter-spacing: 1px;
					font-weight: 700;
					margin-bottom: 16px;
				}
				.scwp-review-card {
					background: #f8fafc;
					border: 1px solid #e2e8f0;
					border-radius: 8px;
					padding: 12px;
					margin-bottom: 10px;
					text-align: left;
					font-size: 9pt;
				}
				.scwp-review-correct {
					border-left: 4px solid #16a34a;
				}
				.scwp-review-wrong {
					border-left: 4px solid #dc2626;
				}
			</style>

			<!-- 1. Top Corporate Portal Header (AIN MEDICARE SDN. BHD.) -->
			<div class="scwp-top-corporate-header" style="text-align: center; margin-top: 0 !important; margin-bottom: 8px !important; padding: 0;">
				<div style="margin-bottom: 3px;">
					<?php
					$ain_logo = file_exists( AIN_ASSESSMENT_PATH . 'assets/images/Logo_Ain_Baru.png' ) ? AIN_ASSESSMENT_URL . 'assets/images/Logo_Ain_Baru.png' : ( file_exists( AIN_ASSESSMENT_PATH . 'assets/images/ain_logo.png' ) ? AIN_ASSESSMENT_URL . 'assets/images/ain_logo.png' : '' );
					if ( $ain_logo ) :
					?>
						<img src="<?php echo esc_url( $ain_logo ); ?>" alt="AIN MEDICARE SDN. BHD." style="max-height: 42px; width: auto; display: inline-block;">
					<?php endif; ?>
				</div>
				<div style="font-size: 13pt; font-weight: 900; color: #004085; text-transform: uppercase; letter-spacing: 0.5px; line-height: 1.2;">
					AIN MEDICARE SDN. BHD.
				</div>
				<div style="font-size: 8.5pt; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.5px; margin-top: 2px;">
					Administration &amp; Human Resource Division
				</div>
			</div>

			<!-- 2. Compact Title Bar ("Training Quiz Assessment") -->
			<div class="scwp-compact-title-pill" style="background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 5px 12px; margin-bottom: 10px; display: flex; align-items: center; justify-content: center; gap: 8px; box-shadow: 0 2px 4px rgba(15,23,42,0.04);">
				<svg style="width: 17px; height: 17px; color: #004085; flex-shrink: 0;" viewBox="0 0 16 16" fill="currentColor">
					<path d="M14 1a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H2a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1h12zM2 0a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V2a2 2 0 0 0-2-2H2z"/>
					<path d="M10.854 6.146a.5.5 0 0 1 0 .708l-3 3a.5.5 0 0 1-.708 0l-1.5-1.5a.5.5 0 1 1 .708-.708L7.5 8.793l2.646-2.647a.5.5 0 0 1 .708 0z"/>
				</svg>
				<span style="font-size: 10pt; font-weight: 800; color: #004085; text-transform: uppercase; letter-spacing: 0.5px;">Training Quiz Assessment</span>
			</div>

			<!-- 3. Quiz Card -->
			<div class="scwp-quiz-card" id="scwpQuizCard">
				<?php if ( empty( $trs ) ) : ?>
					<div class="text-center py-4" style="text-align: center;">
						<div style="font-size: 36pt; color: #ea580c; margin-bottom: 15px;"><i class="dashicons dashicons-qr"></i></div>
						<h5 class="font-weight-bold" style="color: #ea580c; font-weight: 800; font-size: 13pt;">SCAN QR CODE REQUIRED</h5>
						<p class="text-muted small" style="margin: 0 auto; max-width: 320px; color: #64748b; font-size: 9pt;">Please scan the official training quiz QR code with your smartphone to start your assessment.</p>
					</div>
				<?php else : ?>
					<!-- Quiz Card Header with TND Logo -->
					<div class="scwp-quiz-card-head" style="text-align: center; border-bottom: 1px dashed #cbd5e1; padding-bottom: 14px; margin-bottom: 16px;">
						<div style="margin-bottom: 8px;">
							<?php $this->render_portal_tnd_logo(); ?>
						</div>
						<div style="font-size: 8.5pt; font-weight: 800; color: #004085; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">
							Training And Development Department
						</div>
						<div class="scwp-quiz-title" id="quizHeaderTitle" style="font-size: 11.5pt; font-weight: 900; color: #004085; text-transform: uppercase; line-height: 1.35; margin-bottom: 8px;">
							<?php echo esc_html( $trs ); ?>
						</div>
						<div>
							<span style="display: inline-block; background: #e0f2fe; color: #004085; border: 1px solid #bae6fd; font-size: 7.5pt; font-weight: 800; padding: 2px 10px; border-radius: 999px; text-transform: uppercase; letter-spacing: 0.5px;">
								ONLINE MOBILE EVALUATION PORTAL
							</span>
						</div>
					</div>

					<!-- Error Notification -->
					<div class="scwp-error-box" id="scwpQuizErrorBox"></div>

					<!-- Unregistered Error Alert Box (Mandatory Check Prompt) -->
					<div id="boxUnregisteredAlert" style="display: none; background-color: #fef2f2; border: 1.5px solid #dc2626; border-radius: 8px; padding: 14px 16px; text-align: center; margin-bottom: 16px;">
						<div style="font-size: 20pt; line-height: 1; margin-bottom: 6px;">âš ï¸</div>
						<div style="color: #991b1b; font-size: 11pt; font-weight: 900; text-transform: uppercase; line-height: 1.35; margin-bottom: 4px;">
							You Are Not Registered For This Training
						</div>
						<div style="color: #475569; font-size: 9pt; font-weight: 700;">
							Please Contact Training &amp; Development Department
						</div>
					</div>

					<!-- Loading Indicator -->
					<div id="scwpQuizLoading" style="text-align: center; padding: 30px 10px;">
						<div class="spinner-border text-primary" role="status" style="width: 2.2rem; height: 2.2rem; border: .25em solid currentColor; border-right-color: transparent; border-radius: 50%; display: inline-block; animation: spinner-border .75s linear infinite; color: #004085 !important;"></div>
						<p class="text-muted small mt-2" style="color: #64748b; font-size: 9pt;">Loading quiz assessment...</p>
					</div>

					<!-- Step 1: Input EmpNo & Session Details -->
					<div id="scwpQuizStepEmp" style="display: none;">
						<div class="scwp-info-grid">
							<div class="scwp-info-row">
								<div class="scwp-info-label">Topic / Title</div>
								<div class="scwp-info-val" id="lblQuizTitle">-</div>
							</div>
							<div class="scwp-info-row">
								<div class="scwp-info-label">TRS Code</div>
								<div class="scwp-info-val" id="lblQuizTrs" style="color: #004085;">-</div>
							</div>
							<div class="scwp-info-row">
								<div class="scwp-info-label">Questions</div>
								<div class="scwp-info-val" id="lblQuizCount">-</div>
							</div>
							<div class="scwp-info-row">
								<div class="scwp-info-label">Passing Score</div>
								<div class="scwp-info-val" id="lblQuizPassing" style="color: #15803d;">-</div>
							</div>
						</div>

						<div class="scwp-input-group" id="groupQuizEmpInput">
							<label class="scwp-input-label">Enter Employee Number</label>
							<div style="max-width: 280px; margin: 0 auto;">
								<input type="text" id="txtQuizEmpNo" class="scwp-text-input" placeholder="e.g. C2535" maxlength="20" autocomplete="off">
								<button type="button" class="scwp-action-btn scwp-btn-orange mt-3" style="margin-top: 10px; width: 100%;" id="btnVerifyQuizEmp">Verify &amp; Start Quiz</button>
							</div>
						</div>

						<!-- Verification Card -->
						<div class="scwp-verify-card" id="cardQuizEmpVerify" style="display: none;">
							<h5 class="scwp-verify-title">Confirm Participant Identity</h5>
							<div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 6px; padding: 12px; margin-bottom: 14px; font-size: 9.5pt; line-height: 1.5;">
								<div style="margin-bottom: 6px;"><strong style="color: #475569;">Name:</strong> <span id="valQuizEmpName" style="color: #004085; font-weight: 900;">-</span></div>
								<div><strong style="color: #475569;">Department:</strong> <span id="valQuizEmpDept" style="font-weight: 900; color: #0f172a;">-</span></div>
								<div id="valQuizPriorAttempt" style="display: none; margin-top: 8px; padding: 6px 10px; background: #fffbeb; border-radius: 4px; border: 1px solid #fde68a; font-size: 8.5pt; color: #92400e;">
									<strong>Previous Attempt:</strong> <span id="valQuizPriorScore">-</span>
								</div>
							</div>
							<div class="scwp-btn-row">
								<button type="button" class="scwp-action-btn scwp-btn-cancel" id="btnCancelQuizEmp">Retype</button>
								<button type="button" class="scwp-action-btn" id="btnStartQuestions">Proceed to Quiz</button>
							</div>
						</div>
					</div>

					<!-- Step 2: Answering Questions -->
					<div id="scwpQuizStepQuestions" style="display: none;">
						<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; padding-bottom: 8px; border-bottom: 1px solid #e2e8f0;">
							<div>
								<span style="font-size: 8.5pt; color: #64748b; font-weight: 700; text-transform: uppercase;">Participant</span>
								<div id="lblActiveParticipant" style="font-size: 10pt; font-weight: 800; color: #004085;">-</div>
							</div>
							<div style="text-align: right;">
								<span style="font-size: 8.5pt; color: #64748b; font-weight: 700; text-transform: uppercase;">Progress</span>
								<div id="lblProgressCount" style="font-size: 10pt; font-weight: 800; color: #ea580c;">0 / 0</div>
							</div>
						</div>

						<!-- Question Cards Container -->
						<div id="quizQuestionsContainer"></div>

						<!-- Submit Button -->
						<button type="button" class="scwp-action-btn scwp-btn-orange" id="btnSubmitQuiz" style="margin-top: 15px;">Submit Quiz Assessment</button>
					</div>

					<!-- Step 3: Result Screen -->
					<div id="scwpQuizStepResult" style="display: none;">
						<div class="scwp-result-box">
							<div id="resIcon" class="scwp-result-icon"></div>
							<div id="resBadge"></div>
							<div class="scwp-score-num" id="resScoreNum">0%</div>
							<div class="scwp-score-label" id="resScoreLabel">FINAL ASSESSMENT SCORE</div>
							
							<div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; padding: 12px; margin-bottom: 20px; font-size: 9pt; text-align: left;">
								<div><strong>Trainee:</strong> <span id="resTraineeName">-</span></div>
								<div><strong>TRS Code:</strong> <span id="resTrsCode">-</span></div>
								<div><strong>Total Score:</strong> <span id="resPointsDetail">-</span></div>
								<div><strong>Assessment Status:</strong> <span id="resStatusDetail">-</span></div>
							</div>

							<!-- Review section toggle -->
							<div id="quizReviewContainer" style="margin-top: 15px;"></div>

							<div class="mt-4" style="margin-top: 20px;">
								<button type="button" class="scwp-action-btn" id="btnRetakeQuiz" style="display: none; margin-bottom: 10px;">Retake Quiz Assessment</button>
								<p style="font-size: 8.5pt; color: #64748b; margin-top: 10px;">Your score is recorded in the Ain Medicare Training Ledger.</p>
							</div>
						</div>
					</div>
				<?php endif; ?>
			</div>
		</div>

		<!-- Custom Submit Confirmation Dialog (replaces native window.confirm) -->
		<div id="scwpSubmitOverlay" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.55); z-index:99999; align-items:center; justify-content:center; padding:16px;">
			<div id="scwpSubmitDialog" style="background:#ffffff; border:1.5px solid #cbd5e1; border-radius:12px; box-shadow:0 20px 40px rgba(15,23,42,0.25); max-width:380px; width:100%; padding:22px 20px; text-align:center; font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif; transform:translateY(8px); opacity:0; transition:all .22s ease;">
				<div id="scwpSubmitIcon" style="width:52px; height:52px; border-radius:50%; background:#f0f9ff; border:1.5px solid #004085; display:flex; align-items:center; justify-content:center; margin:0 auto 14px;">
					<span id="scwpSubmitIconGlyph" style="font-size:24px; line-height:1; display:inline-flex;">
					<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"></path><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>
				</span>
				</div>
				<div id="scwpSubmitTitle" style="color:#0f172a; font-size:11pt; font-weight:900; text-transform:uppercase; letter-spacing:.5px; margin-bottom:8px;">Ready To Submit?</div>
				<div id="scwpSubmitMessage" style="color:#475569; font-size:9.5pt; font-weight:600; line-height:1.5; margin-bottom:20px;">Are you ready to submit your quiz assessment for scoring?</div>
				<div style="display:flex; gap:10px;">
					<button type="button" id="scwpSubmitCancel" class="scwp-action-btn scwp-btn-cancel" style="flex:1; margin:0;">Review Answers</button>
					<button type="button" id="scwpSubmitConfirm" class="scwp-action-btn scwp-btn-orange" style="flex:1; margin:0;">Yes, Submit</button>
				</div>
			</div>
		</div>

		<script>
			document.addEventListener('DOMContentLoaded', function() {
				const trs = '<?php echo esc_js( $trs ); ?>';
				if (!trs) return;

				const restBase = '<?php echo esc_url_raw( rest_url( 'ain-assessment/v1/quiz' ) ); ?>';

				const loadingEl = document.getElementById('scwpQuizLoading');
				const stepEmpEl = document.getElementById('scwpQuizStepEmp');
				const stepQuestEl = document.getElementById('scwpQuizStepQuestions');
				const stepResultEl = document.getElementById('scwpQuizStepResult');
				const errorBox = document.getElementById('scwpQuizErrorBox');
				const unregBox = document.getElementById('boxUnregisteredAlert');

				const txtEmpNo = document.getElementById('txtQuizEmpNo');
				const btnVerifyEmp = document.getElementById('btnVerifyQuizEmp');
				const cardVerify = document.getElementById('cardQuizEmpVerify');
				const btnCancelEmp = document.getElementById('btnCancelQuizEmp');
				const btnStart = document.getElementById('btnStartQuestions');
				const btnSubmit = document.getElementById('btnSubmitQuiz');
				const btnRetake = document.getElementById('btnRetakeQuiz');

				let quizData = null;
				let verifiedUser = null;
				let userAnswers = {};

				function showError(msg) {
					errorBox.innerText = msg;
					errorBox.style.display = 'block';
				}

				function clearError() {
					errorBox.style.display = 'none';
					if (unregBox) unregBox.style.display = 'none';
				}

				// 1. Fetch Quiz Details
				fetch(restBase + '/details?trs=' + encodeURIComponent(trs))
					.then(res => res.json())
					.then(data => {
						loadingEl.style.display = 'none';
						if (!data.success || data.error) {
							showError(data.error || 'Quiz assessment not found.');
							return;
						}

						quizData = data;
						document.getElementById('quizHeaderTitle').innerText = data.title;
						document.getElementById('lblQuizTitle').innerText = data.title;
						document.getElementById('lblQuizTrs').innerText = data.trs;
						document.getElementById('lblQuizCount').innerText = (data.total_questions || data.questions.length) + ' Questions';
						document.getElementById('lblQuizPassing').innerText = data.passing_score + '% Passing Baseline';

						stepEmpEl.style.display = 'block';
					})
					.catch(err => {
						loadingEl.style.display = 'none';
						showError('Could not connect to online quiz server.');
					});

				// 2. Verify Employee
				btnVerifyEmp.addEventListener('click', function() {
					const empNo = txtEmpNo.value.trim();
					if (!empNo) {
						showError('Please enter your employee number.');
						return;
					}

					clearError();
					btnVerifyEmp.disabled = true;
					btnVerifyEmp.innerText = 'Verifying...';

					fetch(restBase + '/verify', {
						method: 'POST',
						headers: { 'Content-Type': 'application/json' },
						body: JSON.stringify({ emp_no: empNo, trs: trs })
					})
					.then(res => res.json())
					.then(data => {
						btnVerifyEmp.disabled = false;
						btnVerifyEmp.innerText = 'Verify & Start Quiz';

						// Mandatory check: if not registered in this training session
						if (data.unregistered || (!data.success && data.error && (data.error.indexOf('Not Registered') !== -1 || data.error.indexOf('not registered') !== -1))) {
							if (unregBox) unregBox.style.display = 'block';
							txtEmpNo.select();
							return;
						}

						if (!data.success) {
							showError(data.error || 'Employee verification failed.');
							return;
						}

						verifiedUser = data;
						document.getElementById('valQuizEmpName').innerText = data.name;
						document.getElementById('valQuizEmpDept').innerText = data.department || 'SDM';

						if (data.has_attempted && data.previous_attempt) {
							const prev = data.previous_attempt;
							const statusText = prev.passed ? 'PASSED (' + prev.percentage + '%)' : 'NOT PASSED (' + prev.percentage + '%)';
							document.getElementById('valQuizPriorScore').innerText = statusText + ' on ' + prev.completed_at;
							document.getElementById('valQuizPriorAttempt').style.display = 'block';
						} else {
							document.getElementById('valQuizPriorAttempt').style.display = 'none';
						}

						txtEmpNo.disabled = true;
						document.getElementById('groupQuizEmpInput').style.display = 'none';
						cardVerify.style.display = 'block';
					})
					.catch(err => {
						btnVerifyEmp.disabled = false;
						btnVerifyEmp.innerText = 'Verify & Start Quiz';
						showError('Connection error verifying employee.');
					});
				});

				txtEmpNo.addEventListener('keypress', function(e) {
					if (e.key === 'Enter') {
						btnVerifyEmp.click();
					}
				});

				btnCancelEmp.addEventListener('click', function() {
					txtEmpNo.disabled = false;
					document.getElementById('groupQuizEmpInput').style.display = 'block';
					cardVerify.style.display = 'none';
					verifiedUser = null;
					txtEmpNo.value = '';
					txtEmpNo.focus();
					clearError();
				});

				// 3. Start Quiz Questions & Smooth Scroll Directly to Questions
				btnStart.addEventListener('click', function() {
					if (!quizData || !verifiedUser) return;

					stepEmpEl.style.display = 'none';
					document.getElementById('lblActiveParticipant').innerText = verifiedUser.name;
					
					renderQuestions();
					stepQuestEl.style.display = 'block';

					// Smoothly scroll directly into the quiz questions view
					const targetCard = document.getElementById('scwpQuizCard') || document.getElementById('quizQuestionsContainer');
					if (targetCard) {
						targetCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
					}
				});

				function renderQuestions() {
					const container = document.getElementById('quizQuestionsContainer');
					container.innerHTML = '';
					userAnswers = {};

					quizData.questions.forEach((q, idx) => {
						const qNum = idx + 1;
						const qDiv = document.createElement('div');
						qDiv.className = 'scwp-q-card';
						qDiv.id = 'q_card_' + q.id;

						let choicesHtml = '';
						const options = Array.isArray(q.options) ? q.options : [];
						options.forEach((opt, optIdx) => {
							const letter = String.fromCharCode(65 + optIdx); // A, B, C, D
							choicesHtml += `
								<label class="scwp-choice-item" data-qid="${q.id}" data-optidx="${optIdx}" id="choice_${q.id}_${optIdx}">
									<input type="radio" name="question_${q.id}" value="${optIdx}" class="scwp-choice-radio">
									<span><strong>${letter}.</strong> ${escapeHtml(opt)}</span>
								</label>
							`;
						});

						qDiv.innerHTML = `
							<div class="scwp-q-header">
								<span class="scwp-q-badge">Question ${qNum} of ${quizData.questions.length}</span>
								<span class="scwp-q-pts">${q.points || 1} Pts</span>
							</div>
							<div class="scwp-q-text">${escapeHtml(q.question_text)}</div>
							<div class="scwp-choices-list">
								${choicesHtml}
							</div>
						`;

						container.appendChild(qDiv);
					});

					// Bind choice clicks
					document.querySelectorAll('.scwp-choice-item').forEach(item => {
						item.addEventListener('click', function(e) {
							const qid = this.getAttribute('data-qid');
							const optidx = parseInt(this.getAttribute('data-optidx'));

							// Unselect other choices for this question
							document.querySelectorAll(`.scwp-choice-item[data-qid="${qid}"]`).forEach(c => {
								c.classList.remove('selected');
								const radio = c.querySelector('input[type="radio"]');
								if (radio) radio.checked = false;
							});

							// Select current
							this.classList.add('selected');
							const curRadio = this.querySelector('input[type="radio"]');
							if (curRadio) curRadio.checked = true;

							userAnswers[qid] = optidx;
							updateProgress();
						});
					});

					updateProgress();
				}

				function updateProgress() {
					const answeredCount = Object.keys(userAnswers).length;
					const total = quizData.questions.length;
					document.getElementById('lblProgressCount').innerText = `${answeredCount} / ${total}`;
				}

				function escapeHtml(text) {
					const div = document.createElement('div');
					div.innerText = text || '';
					return div.innerHTML;
				}

				// Custom branded confirmation dialog (replaces native window.confirm)
				function showSubmitConfirm(opts) {
					return new Promise(function(resolve) {
						const overlay = document.getElementById('scwpSubmitOverlay');
						const dialog  = document.getElementById('scwpSubmitDialog');
						const btnYes  = document.getElementById('scwpSubmitConfirm');
						const btnNo   = document.getElementById('scwpSubmitCancel');
						if (!overlay || !dialog) { resolve(window.confirm(opts.message || 'Submit?')); return; }

						const svgCheck = '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"></path><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>';
						const svgWarn  = '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>';

						const glyphEl = document.getElementById('scwpSubmitIconGlyph');
						const isWarn  = opts.type === 'warning';
						if (glyphEl) { glyphEl.innerHTML = isWarn ? svgWarn : svgCheck; }
						const iconBox = document.getElementById('scwpSubmitIcon');
						if (iconBox) {
							iconBox.style.background  = isWarn ? '#fef3c7' : '#f0f9ff';
							iconBox.style.borderColor = isWarn ? '#d97706' : '#004085';
							iconBox.style.color       = isWarn ? '#b45309' : '#004085';
						}

						document.getElementById('scwpSubmitTitle').innerText   = opts.title   || 'Ready To Submit?';
						document.getElementById('scwpSubmitMessage').innerText = opts.message || '';
						btnYes.innerText = opts.confirmText || 'Yes, Submit';
						btnNo.innerText  = opts.cancelText  || 'Review Answers';

						function close(result) {
							dialog.style.opacity = '0';
							dialog.style.transform = 'translateY(8px)';
							setTimeout(function(){ overlay.style.display = 'none'; }, 180);
							btnYes.onclick = null;
							btnNo.onclick = null;
							overlay.onclick = null;
							resolve(result);
						}

						btnYes.onclick = function(){ close(true); };
						btnNo.onclick  = function(){ close(false); };
						overlay.onclick = function(e){ if (e.target === overlay) close(false); };

						overlay.style.display = 'flex';
						requestAnimationFrame(function(){
							dialog.style.opacity = '1';
							dialog.style.transform = 'translateY(0)';
						});
					});
				}

				// 4. Submit Quiz
				btnSubmit.addEventListener('click', async function() {
					const total = quizData.questions.length;
					const answeredCount = Object.keys(userAnswers).length;

					let confirmed;
					if (answeredCount < total) {
						confirmed = await showSubmitConfirm({
							title: 'Incomplete Assessment',
							type: 'warning',
							message: `You have answered ${answeredCount} of ${total} questions. Are you sure you want to submit?`,
							confirmText: 'Yes, Submit',
							cancelText: 'Keep Answering'
						});
					} else {
						confirmed = await showSubmitConfirm({
							title: 'Ready To Submit?',
							type: 'success',
							message: 'Are you ready to submit your quiz assessment for scoring?',
							confirmText: 'Yes, Submit',
							cancelText: 'Review Answers'
						});
					}
					if (!confirmed) {
						return;
					}

					btnSubmit.disabled = true;
					btnSubmit.innerText = 'Scoring Quiz...';
					clearError();

					fetch(restBase + '/submit', {
						method: 'POST',
						headers: { 'Content-Type': 'application/json' },
						body: JSON.stringify({
							trs: trs,
							emp_no: verifiedUser.emp_no,
							emp_name: verifiedUser.name,
							answers: userAnswers
						})
					})
					.then(res => res.json())
					.then(data => {
						btnSubmit.disabled = false;
						btnSubmit.innerText = 'Submit Quiz Assessment';

						if (!data.success) {
							showError(data.error || 'Failed to submit quiz.');
							return;
						}

						// Display Results
						stepQuestEl.style.display = 'none';
						displayResult(data);
						stepResultEl.style.display = 'block';

						const targetCard = document.getElementById('scwpQuizCard');
						if (targetCard) {
							targetCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
						}
					})
					.catch(err => {
						btnSubmit.disabled = false;
						btnSubmit.innerText = 'Submit Quiz Assessment';
						showError('Connection error submitting quiz.');
					});
				});

				function displayResult(res) {
					const isPassed = res.passed;
					const iconEl = document.getElementById('resIcon');
					const badgeEl = document.getElementById('resBadge');
					const scoreNum = document.getElementById('resScoreNum');

					if (isPassed) {
						iconEl.innerHTML = '<span style="color: #16a34a;"><svg style="width: 48px; height: 48px; display: inline-block;" viewBox="0 0 16 16" fill="currentColor"><path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zm-3.97-3.03a.75.75 0 0 0-1.08.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-.01-1.05z"/></svg></span>';
						badgeEl.innerHTML = '<span class="scwp-badge-pass">PASSED EVALUATION</span>';
						scoreNum.style.color = '#16a34a';
						btnRetake.style.display = 'none';
					} else {
						iconEl.innerHTML = '<span style="color: #dc2626;"><svg style="width: 48px; height: 48px; display: inline-block;" viewBox="0 0 16 16" fill="currentColor"><path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767L8.982 1.566zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5zm.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/></svg></span>';
						badgeEl.innerHTML = '<span class="scwp-badge-fail">NOT PASSED</span>';
						scoreNum.style.color = '#dc2626';
						btnRetake.style.display = 'block';
					}

					scoreNum.innerText = res.percentage + '%';
					document.getElementById('resTraineeName').innerText = verifiedUser.name + ' (' + verifiedUser.emp_no + ')';
					document.getElementById('resTrsCode').innerText = res.trs;
					document.getElementById('resPointsDetail').innerText = `${res.earned_points} / ${res.total_points} Points (${res.percentage}%)`;
					document.getElementById('resStatusDetail').innerText = isPassed ? `Passed (Requirement: ${res.passing_score}%)` : `Below Passing Baseline (${res.passing_score}%)`;

					// Render review
					const reviewCont = document.getElementById('quizReviewContainer');
					reviewCont.innerHTML = '<h5 style="font-size: 10pt; font-weight: 800; color: #004085; text-transform: uppercase; margin-bottom: 10px;">Question Breakdown</h5>';
					
					if (Array.isArray(res.review)) {
						res.review.forEach((r, idx) => {
							const qNum = idx + 1;
							const isCorrect = r.is_correct;
							const rDiv = document.createElement('div');
							rDiv.className = 'scwp-review-card ' + (isCorrect ? 'scwp-review-correct' : 'scwp-review-wrong');
							rDiv.innerHTML = `
								<div style="font-weight: 700; color: #0f172a; margin-bottom: 4px;">#${qNum}. ${escapeHtml(r.question_text)}</div>
								<div style="font-size: 8.5pt; color: ${isCorrect ? '#16a34a' : '#dc2626'}; font-weight: 700;">
									${isCorrect ? 'âœ“ Correct (' + r.points + ' Pts)' : 'âœ— Incorrect (0 Pts)'}
								</div>
							`;
							reviewCont.appendChild(rDiv);
						});
					}
				}

				if (btnRetake) {
					btnRetake.addEventListener('click', function() {
						stepResultEl.style.display = 'none';
						userAnswers = {};
						renderQuestions();
						stepQuestEl.style.display = 'block';

						const targetCard = document.getElementById('scwpQuizCard');
						if (targetCard) {
							targetCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
						}
					});
				}
			});
		</script>
		<?php
		return ob_get_clean();
	}

}
