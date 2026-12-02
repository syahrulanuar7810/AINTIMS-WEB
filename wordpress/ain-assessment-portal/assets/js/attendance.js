(function () {
	'use strict';
	const script = document.currentScript;
	const trs = script.dataset.trs;
	const restUrl = script.dataset.restUrl;
	if (!trs) return;

	document.addEventListener('DOMContentLoaded', function () {
		const el = id => document.getElementById(id);
		const input = el('txtEmpNo');
		const verify = el('btnVerifyEmp');
		const identity = el('cardEmpVerify');
		const clockOut = el('cardClockOut');
		const cancelClock = el('btnCancelClock');
		const confirm = el('btnConfirmEmp');
		const cancel = el('btnCancelEmp');
		const error = el('scwpErrorBox');
		const key = 'scwp-clock-pending:' + trs;
		let employee = null;
		let pending = null;
		let storageAvailable = true;
		try {
			pending = JSON.parse(sessionStorage.getItem(key) || 'null');
		} catch (e) {
			storageAvailable = false;
		}

		function showError(message) {
			error.innerText = message;
			error.style.display = 'block';
		}
		function clearError() { error.style.display = 'none'; }
		function reset() {
			if (clockOut.open) clockOut.close();
			input.disabled = false;
			verify.style.display = 'block';
			identity.style.display = 'none';
			employee = null;
			input.value = '';
			input.focus();
			clearError();
		}
		function normalized(value) { return value.trim().toUpperCase().replace(/^0+/, ''); }
		function uuid() {
			const bytes = new Uint8Array(16);
			window.crypto.getRandomValues(bytes);
			bytes[6] = (bytes[6] & 15) | 64;
			bytes[8] = (bytes[8] & 63) | 128;
			const hex = Array.from(bytes, b => b.toString(16).padStart(2, '0')).join('');
			return hex.slice(0, 8) + '-' + hex.slice(8, 12) + '-' + hex.slice(12, 16) + '-' + hex.slice(16, 20) + '-' + hex.slice(20);
		}
		function post(path, body) {
			return fetch(restUrl + path, {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify(body)
			}).then(response => response.json().then(data => ({ status: response.status, data: data })));
		}

		fetch(restUrl + '/session?trs=' + encodeURIComponent(trs))
			.then(response => response.json())
			.then(data => {
				el('scwpPortalLoading').style.display = 'none';
				if (!data.success) return showError(data.error || 'Session unavailable.');
				el('lblTrsTitle').innerText = data.title;
				el('lblTrsCode').innerText = data.trs;
				el('lblTrsVenue').innerText = data.venue;
				el('lblTrsTrainer').innerText = data.trainer;
				el('scwpPortalContent').style.display = 'block';
			})
			.catch(() => {
				el('scwpPortalLoading').style.display = 'none';
				showError('Could not connect to online attendance server.');
			});

		verify.addEventListener('click', function () {
			const empNo = input.value.trim();
			if (!empNo) return showError('Please enter your employee number.');
			clearError();
			verify.disabled = true;
			verify.innerText = 'Verifying...';
			post('/verify', { emp_no: empNo, trs: trs }).then(result => {
				const data = result.data;
				if (!data.success) return showError(data.error || 'Employee not found.');
				if (pending && normalized(pending.emp_no) !== normalized(data.emp_no)) {
					return showError('A previous submission is unresolved. Verify the same employee and retry it first.');
				}
				employee = data;
				el('valEmpName').innerText = data.name;
				el('valEmpDept').innerText = data.department;
				el('valEmpSuper').innerText = data.supervisor;
				input.disabled = true;
				verify.style.display = 'none';
				if (pending) {
					identity.style.display = 'block';
					showError('Previous submission outcome unknown. Confirm identity to retry the same request.');
				} else if (data.direction === 'OUT') {
					el('clockInTime').innerText = data.clock_in_at;
					try {
						clockOut.showModal();
						cancelClock.focus();
					} catch (e) {
						reset();
						showError('Your browser cannot display the clock-out confirmation. Please use an updated browser.');
					}
				} else {
					identity.style.display = 'block';
				}
			}).catch(() => showError('Connection error verifying employee.'))
				.finally(() => { verify.disabled = false; verify.innerText = 'Verify Details'; });
		});
		input.addEventListener('keypress', e => { if (e.key === 'Enter') verify.click(); });
		cancelClock.addEventListener('click', reset);
		clockOut.addEventListener('keydown', function (event) {
			if (event.key === 'Escape') {
				event.preventDefault();
				reset();
			}
		});
		clockOut.addEventListener('cancel', function (event) {
			event.preventDefault();
			reset();
		});
		el('btnYesClock').addEventListener('click', function () {
			clockOut.close();
			identity.style.display = 'block';
			confirm.focus();
		});
		cancel.addEventListener('click', reset);
		confirm.addEventListener('click', function () {
			if (!employee) return;
			if (!pending) {
				try {
					if (!storageAvailable) throw new Error('storage unavailable');
					pending = { trs: trs, emp_no: employee.emp_no, state_token: employee.state_token, request_id: uuid() };
					sessionStorage.setItem(key, JSON.stringify(pending));
				} catch (e) {
					pending = null;
					return showError('Secure browser storage is required to record attendance safely.');
				}
			}
			confirm.disabled = true;
			cancel.disabled = true;
			confirm.innerText = 'Recording...';
			clearError();
			post('/checkin', pending).then(result => {
				const data = result.data;
				if (!data.success) {
					if (result.status === 409) {
						sessionStorage.removeItem(key);
						pending = null;
						reset();
					}
					return showError(data.error || 'Could not record attendance.');
				}
				sessionStorage.removeItem(key);
				pending = null;
				el('scwpPortalContent').style.display = 'none';
				el('lblSuccessTraining').innerText = el('lblTrsTitle').innerText;
				el('lblSuccessTrs').innerText = trs;
				el('lblSuccessName').innerText = employee.name;
				el('lblSuccessTime').innerText = data.direction + ' — ' + data.scanned_at;
				el('scwpSuccessScreen').style.display = 'block';
			}).catch(() => showError('Connection error. Confirm again to retry the same request.'))
				.finally(() => {
					confirm.disabled = false;
					cancel.disabled = false;
					confirm.innerText = 'Confirm & Record Attendance';
				});
		});
	});
}());
