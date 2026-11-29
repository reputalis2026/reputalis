<dialog class="confirm" id="pulse-push-dialog">
    <p>¿Quieres recibir las alertas y las notificaciones en este móvil?</p>
    <div class="confirm-actions">
        <button type="button" class="btn btn-ghost" id="pulse-push-later">Ahora no</button>
        <button type="button" class="btn" id="pulse-push-yes">Activar</button>
    </div>
</dialog>
<script>
(function () {
    var vapid = @json((string) config('elpulso.vapid.public_key'));
    var avisosUrl = '/pulse/avisos';
    if (!vapid || !('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) return;
    try { if (localStorage.getItem('pulse_auth') !== '1') return; } catch (e) { return; }

    function token() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.content : '';
    }

    function keyBytes(value) {
        var padding = '='.repeat((4 - value.length % 4) % 4);
        var base64 = (value + padding).replace(/-/g, '+').replace(/_/g, '/');
        var raw = atob(base64);
        var out = new Uint8Array(raw.length);
        for (var i = 0; i < raw.length; i++) out[i] = raw.charCodeAt(i);
        return out;
    }

    function post(method, body) {
        return fetch(avisosUrl, {
            method: method,
            headers: {
                'X-CSRF-TOKEN': token(),
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(body)
        });
    }

    function subscribe() {
        return navigator.serviceWorker.ready.then(function (reg) {
            return reg.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: keyBytes(vapid)
            });
        }).then(function (sub) {
            try { localStorage.setItem('pulse_push_off', '0'); } catch (e) {}
            return post('POST', sub.toJSON());
        });
    }

    function unsubscribe(keepOff) {
        if (keepOff) {
            try { localStorage.setItem('pulse_push_off', '1'); } catch (e) {}
        }
        return navigator.serviceWorker.ready.then(function (reg) {
            return reg.pushManager.getSubscription();
        }).then(function (sub) {
            if (!sub) return;
            var endpoint = sub.endpoint;
            return sub.unsubscribe().then(function () {
                return post('DELETE', { endpoint: endpoint });
            });
        });
    }

    window.pulseEnablePush = function () {
        if (Notification.permission === 'granted') return subscribe();
        return Notification.requestPermission().then(function (permission) {
            if (permission !== 'granted') return;
            return subscribe();
        });
    };
    window.pulseDisablePush = function () { return unsubscribe(true); };
    window.pulseReleasePush = function () { return unsubscribe(false); };

    function paintCard() {
        var card = document.getElementById('pulse-push-card');
        var text = document.getElementById('pulse-push-text');
        var button = document.getElementById('pulse-push-toggle');
        if (!card || !text || !button) return;
        card.hidden = false;
        if (Notification.permission === 'denied') {
            text.textContent = 'Los avisos están bloqueados en los ajustes del móvil.';
            button.hidden = true;
            return;
        }
        navigator.serviceWorker.ready.then(function (reg) {
            return reg.pushManager.getSubscription();
        }).then(function (sub) {
            var on = Notification.permission === 'granted' && sub && localStorage.getItem('pulse_push_off') !== '1';
            text.textContent = on
                ? 'Los avisos están activados en este móvil.'
                : 'Las alertas y las notificaciones pueden llegar a este móvil.';
            button.hidden = false;
            button.textContent = on ? 'Desactivar' : 'Activar';
            button.onclick = function () {
                var action = on ? window.pulseDisablePush() : window.pulseEnablePush();
                Promise.resolve(action).then(function () { paintCard(); }).catch(function () { paintCard(); });
            };
        }).catch(function () {});
    }

    function whenShown(done) {
        var tries = 0;
        function tick() {
            var root = document.documentElement;
            if (root.classList.contains('pulse-ready') && !root.classList.contains('pulse-launching')) {
                done();
                return;
            }
            if (++tries > 40) return;
            setTimeout(tick, 250);
        }
        tick();
    }

    whenShown(function () {
        paintCard();
        if (Notification.permission === 'granted' && localStorage.getItem('pulse_push_off') !== '1') {
            subscribe().catch(function () {});
            return;
        }
        var dialog = document.getElementById('pulse-push-dialog');
        var later = document.getElementById('pulse-push-later');
        var yes = document.getElementById('pulse-push-yes');
        if (!dialog || !later || !yes || Notification.permission !== 'default') return;
        try {
            if (localStorage.getItem('pulse_push_later') === '1') return;
            if (sessionStorage.getItem('pulse_push_prompted') === '1') return;
            sessionStorage.setItem('pulse_push_prompted', '1');
        } catch (e) { return; }
        if (typeof dialog.showModal !== 'function') return;
        dialog.showModal();
        later.addEventListener('click', function () {
            try { localStorage.setItem('pulse_push_later', '1'); } catch (e) {}
            dialog.close();
        });
        yes.addEventListener('click', function () {
            window.pulseEnablePush().then(function () {
                dialog.close();
                paintCard();
            }).catch(function () { dialog.close(); });
        });
    });
})();
</script>
