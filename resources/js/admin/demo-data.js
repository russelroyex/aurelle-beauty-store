// Settings → Demo data: start a removal or an import, then ask the server for one step at a time
// until it is finished, showing how far it has got. Each step is a short request, so this works
// on any host, with no queue worker. Reloading the page carries on a run that was still going.
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
const pause = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

export default function demoData() {
    return {
        status: {},
        busy: false,
        error: '',
        stepUrl: '',
        redirected: '',

        init() {
            this.status = JSON.parse(this.$el.dataset.status || '{}');
            this.stepUrl = this.$el.dataset.stepUrl;
            this.redirected = this.$el.dataset.redirected || 'Redirected';
            // A run left going (the page was closed) carries on by itself.
            if (this.status.running) {
                this.loop();
            }
        },

        get running() {
            return this.busy || this.status.running;
        },

        async start(event) {
            const form = event.target;
            this.error = '';
            this.busy = true;
            try {
                this.status = await this.post(form.action, new FormData(form));
                form.reset?.();
                await this.loop();
            } catch (e) {
                this.error = e.message;
            } finally {
                this.busy = false;
            }
        },

        async loop() {
            this.busy = true;
            this.error = '';
            let retries = 0;
            try {
                while (!this.status.finished) {
                    try {
                        this.status = await this.post(this.stepUrl, new FormData());
                        retries = 0;
                        // Another request is still on a long step (sample orders): ask again shortly.
                        if (this.status.working) {
                            await pause(3000);
                        }
                    } catch (e) {
                        // The web server gave up on a long step (502/504), the connection dropped, or
                        // something in front of the app redirected the request: the step carries on
                        // by itself on the server (or never started), so wait and ask again.
                        if (!e.retry || ++retries > (e.redirected ? 5 : 60)) {
                            throw e;
                        }
                        await pause(5000);
                    }
                }
            } catch (e) {
                this.error = e.message;
            } finally {
                this.busy = false;
            }
        },

        async post(url, body) {
            let response;
            try {
                response = await fetch(url, {
                    method: 'POST',
                    body,
                    // Never follow a redirect: it would come back as a GET, which these routes refuse.
                    redirect: 'manual',
                    headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
            } catch (e) {
                throw Object.assign(new Error(e.message), { retry: true });
            }
            if (response.type === 'opaqueredirect') {
                throw Object.assign(new Error(this.redirected), { retry: true, redirected: true });
            }
            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                const first = data.errors ? Object.values(data.errors)[0] : null;
                const error = new Error((Array.isArray(first) ? first[0] : first) || data.message || `HTTP ${response.status}`);
                error.retry = response.status >= 500 || response.status === 429;
                throw error;
            }
            return data;
        },
    };
}
