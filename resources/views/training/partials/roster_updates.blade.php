<script>
    window.trainingRosterUpdates = (() => {
        const channelName = 'aintims_training_roster_updates';
        const events = new EventTarget();
        const detailsUrl = @js(url('/training/details'));
        const normalize = value => String(value ?? '').trim().toUpperCase();
        let channel;

        function notify(trs) {
            if (typeof trs === 'string' && trs) {
                events.dispatchEvent(new CustomEvent('change', { detail: trs }));
            }
        }

        try {
            channel = new BroadcastChannel(channelName);
            channel.addEventListener('message', event => notify(event.data));
        } catch {
            window.addEventListener('storage', event => {
                if (event.key !== channelName || !event.newValue) return;
                const separator = event.newValue.indexOf(':');
                if (separator !== -1) notify(event.newValue.slice(separator + 1));
            });
        }

        function publish(trs) {
            trs = normalize(trs);
            if (!trs) return;
            try {
                if (channel) channel.postMessage(trs);
                else localStorage.setItem(channelName, `${Date.now()}-${Math.random()}:${trs}`);
            } catch {
                // Tab focus will still refresh the selected roster.
            }
        }

        function watch(getSession, apply) {
            let inFlight;
            let queuedSession;
            let resumeTimer;

            async function refresh(expectedSession) {
                const selected = String(getSession() ?? '').trim();
                const session = normalize(selected);
                if (!session || session === 'NEW' || document.hidden || (expectedSession && normalize(expectedSession) !== session)) return;

                if (inFlight) {
                    if (inFlight !== session || expectedSession) queuedSession = session;
                    return;
                }

                inFlight = session;
                try {
                    const response = await fetch(`${detailsUrl}/${encodeURIComponent(selected)}`, {
                        cache: 'no-store',
                        headers: { Accept: 'application/json' },
                        signal: AbortSignal.timeout?.(15000),
                    });
                    if (!response.ok) throw new Error(`HTTP ${response.status}`);
                    const data = await response.json();
                    if (!data.error && Array.isArray(data.participants) && normalize(getSession()) === session && !document.hidden) {
                        apply(data);
                    }
                } catch (error) {
                    console.warn('Could not refresh the training roster:', error);
                } finally {
                    inFlight = null;
                    const next = queuedSession;
                    queuedSession = null;
                    if (next) void refresh(next);
                }
            }

            function onResume() {
                if (document.hidden) return;
                clearTimeout(resumeTimer);
                resumeTimer = setTimeout(refresh, 80);
            }

            events.addEventListener('change', event => void refresh(event.detail));
            window.addEventListener('focus', onResume);
            document.addEventListener('visibilitychange', onResume);
            return refresh;
        }

        return { publish, watch };
    })();
</script>
