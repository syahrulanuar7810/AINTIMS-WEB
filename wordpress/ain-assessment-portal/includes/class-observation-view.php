<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
class AIN_Assessment_Observation_View {
	private function render_portal_tnd_logo() {
		if ( file_exists( AIN_ASSESSMENT_PATH . 'assets/images/tnd_logo.jpg' ) ) {
			echo '<span role="img" aria-label="Training and Development Department" style="display:inline-block;width:52px;height:52px;border-radius:50%;background:center / cover no-repeat url(' . esc_url( AIN_ASSESSMENT_URL . 'assets/images/tnd_logo.jpg' ) . ');"></span>';
		}
	}
	public function render_ojt_observation_shortcode() {
		$trs        = isset( $_GET['trs'] ) && is_string( $_GET['trs'] ) ? sanitize_text_field( wp_unslash( $_GET['trs'] ) ) : '';
		$supervisor = isset( $_GET['supervisor'] ) && is_string( $_GET['supervisor'] ) ? sanitize_text_field( wp_unslash( $_GET['supervisor'] ) ) : '';
		$trainee    = isset( $_GET['trainee'] ) && is_string( $_GET['trainee'] ) ? sanitize_text_field( wp_unslash( $_GET['trainee'] ) ) : '';

		ob_start();
		?>
		<div class="scwp-obs-portal-container" style="max-width: 640px; margin: 0 auto !important; padding: 8px 12px 30px 12px !important; font-family: 'Outfit', 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
			<style>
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
				body, #page, #content, .site-content, .container, .row, #primary, .content-area, #main, .site-main, article.page, .entry-content {
					margin-top: 0 !important;
					padding-top: 0 !important;
				}
				.scwp-obs-header { text-align: center; padding: 10px 0 12px; }
				.scwp-obs-logo { margin-bottom: 4px; }
				.scwp-obs-badge { display: inline-block; background: #004085; color: #fff; font-size: 10px; font-weight: 800; padding: 3px 10px; border-radius: 4px; letter-spacing: 0.6px; text-transform: uppercase; }
				.scwp-obs-card { background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 12px; box-shadow: 0 8px 20px rgba(15,23,42,0.06); padding: 18px 16px; color: #0f172a; }
				.scwp-obs-grid { background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; padding: 12px 14px; margin-bottom: 14px; }
				.scwp-obs-row { display: flex; gap: 8px; margin-bottom: 6px; font-size: 12.5px; }
				.scwp-obs-row:last-child { margin-bottom: 0; }
				.scwp-obs-lbl { width: 105px; flex-shrink: 0; font-weight: 800; color: #475569; text-transform: uppercase; font-size: 11px; }
				.scwp-obs-val { font-weight: 800; color: #0f172a; text-transform: uppercase; }
				.scwp-obs-inputs { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 14px; }
				@media (max-width: 480px) { .scwp-obs-inputs { grid-template-columns: 1fr; } }
				.scwp-obs-field label { display: block; font-size: 11px; font-weight: 800; color: #0f172a; text-transform: uppercase; margin-bottom: 4px; }
				.scwp-obs-field input, .scwp-obs-textarea { width: 100%; box-sizing: border-box; background: #ffffff; border: 1.5px solid #94a3b8; border-radius: 6px; padding: 8px 10px; font-size: 13px; font-weight: 700; color: #0f172a; }
				.scwp-obs-field input:focus, .scwp-obs-textarea:focus { border-color: #004085; outline: none; box-shadow: 0 0 0 2px rgba(0,64,133,0.15); }
				.scwp-crit-item { background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 12px; margin-bottom: 10px; }
				.scwp-crit-title { font-size: 13px; font-weight: 800; color: #0f172a; margin-bottom: 3px; }
				.scwp-crit-desc { font-size: 11.5px; color: #475569; margin-bottom: 10px; line-height: 1.35; }
				.scwp-score-pills { display: grid; grid-template-columns: repeat(4, 1fr); gap: 6px; }
				.scwp-score-pill { border: 1.5px solid #94a3b8; background: #f8fafc; color: #0f172a; border-radius: 6px; padding: 7px 4px; text-align: center; cursor: pointer; font-weight: 800; font-size: 12px; transition: all 0.15s ease; }
				.scwp-score-pill span { display: block; font-size: 9px; font-weight: 700; opacity: 0.8; margin-top: 1px; }
				.scwp-score-pill.active { background: #004085; border-color: #004085; color: #ffffff; box-shadow: 0 2px 6px rgba(0,64,133,0.25); }
				.scwp-summary-bar { display: flex; justify-content: space-between; align-items: center; background: #f0f9ff; border: 1.5px solid #004085; border-radius: 8px; padding: 10px 14px; margin: 14px 0; }
				.scwp-submit-btn { width: 100%; background: #004085; border: 1.5px solid #004085; color: #ffffff; border-radius: 8px; padding: 12px; font-size: 13.5px; font-weight: 800; text-transform: uppercase; cursor: pointer; transition: all 0.2s ease; }
				.scwp-submit-btn:hover:not(:disabled) { background: transparent; color: #004085; box-shadow: 0 0 12px rgba(0,64,133,0.25); }
				.scwp-submit-btn:disabled { background: #94a3b8; border-color: #94a3b8; cursor: not-allowed; }
				.scwp-alert { padding: 10px 12px; border-radius: 6px; font-size: 12.5px; font-weight: 700; margin-bottom: 12px; }
				.scwp-alert-warn { background: #fef3c7; border: 1px solid #f59e0b; color: #92400e; }
				.scwp-alert-err { background: #fee2e2; border: 1px solid #ef4444; color: #991b1b; }
				.scwp-result-box { text-align: center; padding: 18px 12px; }
				.scwp-result-score { font-size: 34px; font-weight: 900; color: #15803d; margin: 6px 0; }
			</style>

			<div class="scwp-obs-header">
				<div class="scwp-obs-logo"><?php $this->render_portal_tnd_logo(); ?></div>
				<span class="scwp-obs-badge">OJT Job Observation &amp; Competency Assessment</span>
			</div>

			<div class="scwp-obs-card" id="scwpObsCard">
				<div id="scwpObsLoading" style="text-align:center; padding: 30px 10px; font-weight:700; color:#475569;">
					Loading assessment criteria...
				</div>

				<div id="scwpObsError" class="scwp-alert scwp-alert-err" style="display:none;"></div>
				<div id="scwpObsExistingWarn" class="scwp-alert scwp-alert-warn" style="display:none;"></div>

				<div id="scwpObsFormWrap" style="display:none;">
					<div class="scwp-obs-grid">
						<div class="scwp-obs-row"><span class="scwp-obs-lbl">Session TRS:</span><span class="scwp-obs-val" id="obsTrs">-</span></div>
						<div class="scwp-obs-row"><span class="scwp-obs-lbl">Training Topic:</span><span class="scwp-obs-val" id="obsTopic">-</span></div>
						<div class="scwp-obs-row"><span class="scwp-obs-lbl">Session Date:</span><span class="scwp-obs-val" id="obsDate">-</span></div>
					</div>

					<div class="scwp-obs-inputs">
						<div class="scwp-obs-field">
							<label>Evaluator / Supervisor Emp No</label>
							<input type="text" id="obsSupervisorNo" value="<?php echo esc_attr( $supervisor ); ?>" placeholder="e.g. C2535">
							<div id="obsSupervisorName" style="font-size:11px; font-weight:800; color:#004085; margin-top:3px;"></div>
						</div>
						<div class="scwp-obs-field">
							<label>Trainee Emp No</label>
							<input type="text" id="obsTraineeNo" value="<?php echo esc_attr( $trainee ); ?>" placeholder="e.g. 26077">
							<div id="obsTraineeName" style="font-size:11px; font-weight:800; color:#15803d; margin-top:3px;"></div>
						</div>
					</div>

					<div style="font-size:11.5px; font-weight:800; text-transform:uppercase; color:#0f172a; margin-bottom:8px;">
						Assessment Criteria (Scale 1 – 4)
					</div>
					<div id="obsCriteriaList"></div>

					<div class="scwp-obs-field" style="margin-top: 12px;">
						<label>Supervisor Comments / Recommendations</label>
						<textarea id="obsComments" class="scwp-obs-textarea" rows="2" placeholder="Enter observations or feedback (optional)..."></textarea>
					</div>

					<div class="scwp-summary-bar">
						<div>
							<div style="font-size:10.5px; font-weight:800; color:#475569; text-transform:uppercase;">Live Score</div>
							<div style="font-size:16px; font-weight:900; color:#004085;"><span id="obsTotalPts">0</span> / <span id="obsMaxPts">40</span> (<span id="obsPct">0</span>%)</div>
						</div>
						<div>
							<span id="obsStatusBadge" style="display:inline-block; padding:5px 10px; border-radius:5px; font-size:11px; font-weight:900; background:#15803d; color:#fff;">COMPETENT</span>
						</div>
					</div>

					<button type="button" class="scwp-submit-btn" id="obsSubmitBtn">Submit OJT Assessment</button>
				</div>

				<div id="scwpObsSuccessWrap" class="scwp-result-box" style="display:none;">
					<div style="font-size:13px; font-weight:800; color:#15803d; text-transform:uppercase;">✓ Assessment Recorded (Pending Sync)</div>
					<div class="scwp-result-score" id="obsResultPct">100%</div>
					<div id="obsResultStatus" style="display:inline-block; padding:5px 14px; border-radius:6px; font-size:12px; font-weight:900; background:#dcfce7; color:#15803d; border:1px solid #86efac; margin-bottom:12px;">COMPETENT</div>
					<div style="font-size:12.5px; color:#334155; font-weight:700;" id="obsResultMeta"></div>
				</div>
			</div>
		</div>

		<script>
		document.addEventListener('DOMContentLoaded', function() {
			const restBase = <?php echo wp_json_encode( rest_url( 'ain-assessment/v1/observation' ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
			const urlParams = new URLSearchParams(window.location.search);
			const trs = (urlParams.get('trs') || <?php echo wp_json_encode( $trs, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>).trim();
			const supervisor = (urlParams.get('supervisor') || <?php echo wp_json_encode( $supervisor, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>).trim();
			const trainee = (urlParams.get('trainee') || <?php echo wp_json_encode( $trainee, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>).trim();

			const loadingEl = document.getElementById('scwpObsLoading');
			const errEl = document.getElementById('scwpObsError');
			const warnEl = document.getElementById('scwpObsExistingWarn');
			const formWrap = document.getElementById('scwpObsFormWrap');
			const successWrap = document.getElementById('scwpObsSuccessWrap');
			const listEl = document.getElementById('obsCriteriaList');
			const submitBtn = document.getElementById('obsSubmitBtn');

			let criteriaItems = [];
			let selectedScores = [];

			if (!trs) {
				loadingEl.style.display = 'none';
				errEl.style.display = 'block';
				errEl.textContent = 'Missing Training Session TRS code in QR URL.';
				return;
			}

			fetch(restBase + '/details?trs=' + encodeURIComponent(trs) + '&supervisor=' + encodeURIComponent(supervisor) + '&trainee=' + encodeURIComponent(trainee))
				.then(r => r.json())
				.then(data => {
					loadingEl.style.display = 'none';
					if (!data.success) {
						errEl.style.display = 'block';
						errEl.textContent = data.error || 'Unable to load observation details.';
						return;
					}

					document.getElementById('obsTrs').textContent = data.trs;
					document.getElementById('obsTopic').textContent = data.title;
					document.getElementById('obsDate').textContent = data.date_from || 'N/A';

					if (data.supervisor_name) {
						document.getElementById('obsSupervisorName').textContent = data.supervisor_name;
					}
					if (data.trainee_name) {
						document.getElementById('obsTraineeName').textContent = data.trainee_name;
					}
					if (data.existing) {
						warnEl.style.display = 'block';
						warnEl.textContent = 'Note: Previous assessment exists (' + data.existing.compliance_rate + '% - ' + data.existing.overall_result + ' on ' + data.existing.evaluated_at + '). Submitting will record a new evaluation.';
					}

					criteriaItems = data.criteria || [];
					selectedScores = criteriaItems.map(() => 4);
					renderCriteria();
					updateSummary();
					formWrap.style.display = 'block';
				})
				.catch(err => {
					loadingEl.style.display = 'none';
					errEl.style.display = 'block';
					errEl.textContent = 'Connection error: ' + err.message;
				});

			function renderCriteria() {
				listEl.innerHTML = '';
				const labels = ['Needs Imp.', 'Developing', 'Competent', 'Exemplary'];
				criteriaItems.forEach((item, idx) => {
					const div = document.createElement('div');
					div.className = 'scwp-crit-item';
					let pillsHtml = '';
					for (let s = 1; s <= 4; s++) {
						const active = selectedScores[idx] === s ? 'active' : '';
						pillsHtml += `<div class="scwp-score-pill ${active}" data-idx="${idx}" data-score="${s}">${s}<span>${labels[s-1]}</span></div>`;
					}
					div.innerHTML = `
						<div class="scwp-crit-title">${idx + 1}. ${escapeHtml(item.task_description)}</div>
						${item.criteria ? `<div class="scwp-crit-desc">${escapeHtml(item.criteria)}</div>` : ''}
						<div class="scwp-score-pills">${pillsHtml}</div>
					`;
					listEl.appendChild(div);
				});

				listEl.querySelectorAll('.scwp-score-pill').forEach(pill => {
					pill.addEventListener('click', function() {
						const idx = parseInt(this.dataset.idx, 10);
						const score = parseInt(this.dataset.score, 10);
						selectedScores[idx] = score;
						const siblings = this.parentElement.querySelectorAll('.scwp-score-pill');
						siblings.forEach(s => s.classList.remove('active'));
						this.classList.add('active');
						updateSummary();
					});
				});
			}

			function updateSummary() {
				const max = criteriaItems.length * 4;
				const total = selectedScores.reduce((a, b) => a + b, 0);
				const pct = max > 0 ? Math.round((total / max) * 10000) / 100 : 0;
				document.getElementById('obsTotalPts').textContent = total;
				document.getElementById('obsMaxPts').textContent = max;
				document.getElementById('obsPct').textContent = pct;

				const badge = document.getElementById('obsStatusBadge');
				if (pct >= 75) {
					badge.textContent = 'COMPETENT';
					badge.style.background = '#15803d';
				} else {
					badge.textContent = 'NOT YET COMPETENT';
					badge.style.background = '#dc2626';
				}
			}

			function escapeHtml(str) {
				const d = document.createElement('div');
				d.textContent = str || '';
				return d.innerHTML;
			}

			submitBtn.addEventListener('click', function() {
				const supVal = document.getElementById('obsSupervisorNo').value.trim();
				const trnVal = document.getElementById('obsTraineeNo').value.trim();
				const commentsVal = document.getElementById('obsComments').value.trim();

				if (!supVal || !trnVal) {
					alert('Please enter both Supervisor and Trainee Employee Numbers.');
					return;
				}

				submitBtn.disabled = true;
				submitBtn.textContent = 'Submitting...';

				const payload = {
					trs: trs,
					supervisor_emp_no: supVal,
					trainee_emp_no: trnVal,
					supervisor_comments: commentsVal,
					scores: criteriaItems.map((item, idx) => ({
						task_description: item.task_description,
						criteria: item.criteria || '',
						score: selectedScores[idx]
					}))
				};

				fetch(restBase + '/submit', {
					method: 'POST',
					headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify(payload)
				})
				.then(r => r.json())
				.then(res => {
					if (!res.success) {
						submitBtn.disabled = false;
						submitBtn.textContent = 'Submit OJT Assessment';
						alert(res.error || 'Submission failed.');
						return;
					}

					formWrap.style.display = 'none';
					warnEl.style.display = 'none';
					successWrap.style.display = 'block';
					document.getElementById('obsResultPct').textContent = res.compliance_rate + '%';
					const rStatus = document.getElementById('obsResultStatus');
					rStatus.textContent = res.overall_result;
					if (res.overall_result !== 'COMPETENT') {
						rStatus.style.background = '#fee2e2';
						rStatus.style.color = '#991b1b';
						rStatus.style.borderColor = '#fca5a5';
						document.getElementById('obsResultPct').style.color = '#dc2626';
					}
					document.getElementById('obsResultMeta').textContent =
						res.trainee_name + ' (' + res.trainee_emp_no + ') • Evaluated by ' + res.supervisor_name + ' • ' + res.total_score + '/' + res.max_score + ' pts';
				})
				.catch(err => {
					submitBtn.disabled = false;
					submitBtn.textContent = 'Submit OJT Assessment';
					alert('Network error: ' + err.message);
				});
			});
		});
		</script>
		<?php
		return ob_get_clean();
	}
}
