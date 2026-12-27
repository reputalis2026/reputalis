@extends('pulse.layout')

@section('content')
    <main class="screen stack support">
        <section class="card support-hero">
            <span class="support-icon" aria-hidden="true">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#0e7f88" stroke-width="1.6"><circle cx="12" cy="8" r="3"/><path d="M5 19c1.5-3 4-4.5 7-4.5S17.5 16 19 19"/></svg>
            </span>
            <div>
                <h2>Estamos a tu disposición</h2>
                <p class="muted">Atención de persona a persona<br>cuando lo necesitas.</p>
            </div>
        </section>
        <section class="support-help">
            <h2 class="block-title">Podemos ayudarte con</h2>
            <div class="card">
                <ul class="support-list">
                    <li>Altas y bajas del personal</li>
                    <li>Consultas sobre REPUTALIS</li>
                    <li>Análisis de resultado</li>
                </ul>
            </div>
        </section>
        <section class="support-contact">
            <h2 class="block-title">{{ $contactName ? 'Contacto: '.$contactName : 'Contacto' }}</h2>
            <div class="stack">
                @if($phone)
                    <div class="card contact">
                        <span class="support-icon" aria-hidden="true">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#0e7f88" stroke-width="1.7"><path d="M6 4h3l2 5-2 1a12 12 0 0 0 5 5l1-2 5 2v3a2 2 0 0 1-2 2A16 16 0 0 1 4 6a2 2 0 0 1 2-2z"/></svg>
                        </span>
                        <div class="grow">
                            <span class="muted">Teléfono</span>
                            <strong>{{ $phone }}</strong>
                        </div>
                        <a class="btn" href="tel:{{ preg_replace('/\s+/', '', $phone) }}">Llamar</a>
                    </div>
                @endif
                @if($email)
                    <div class="card contact">
                        <span class="support-icon" aria-hidden="true">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#0e7f88" stroke-width="1.7"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 7 9-7"/></svg>
                        </span>
                        <div class="grow">
                            <span class="muted">Correo electrónico</span>
                            <strong>{{ $email }}</strong>
                        </div>
                        <a class="btn btn-ghost" href="mailto:{{ $email }}">Enviar correo</a>
                    </div>
                @endif
                @if($whatsapp)
                    <div class="card contact">
                        <span class="support-icon" aria-hidden="true">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#0e7f88" stroke-width="1.7"><path d="M5 19l1.5-3.5A8 8 0 1 1 12 20a8 8 0 0 1-3.5-.8L5 19z"/><path d="M9 10c.2 1.2 1.2 2.4 2.4 3l.6-.6 1.5.4c.2 0 .6.4.4.8-.3.6-1.2 1-2 .6-1.6-.8-2.8-2.6-3.2-4.2-.2-.8.2-1.4.8-1.6l.8-.2.6 1.4-.5.6c.2.2.3.4.6.8z"/></svg>
                        </span>
                        <div class="grow">
                            <span class="muted">WhatsApp</span>
                            <strong>{{ $whatsapp }}</strong>
                        </div>
                        <a class="btn" href="https://wa.me/{{ preg_replace('/\D+/', '', $whatsapp) }}" target="_blank" rel="noopener">Escribir</a>
                    </div>
                @endif
            </div>
        </section>
        <section class="support-push" id="pulse-push-card" hidden>
            <h2 class="block-title">Avisos en este móvil</h2>
            <div class="card support-push-card">
                <p id="pulse-push-text">Las alertas y las notificaciones pueden llegar a este móvil.</p>
                <button type="button" class="btn" id="pulse-push-toggle">Activar</button>
            </div>
        </section>
        @if(empty($pulsePreview))
        <form class="logout" id="pulse-logout" method="POST" action="{{ url('/logout') }}" onsubmit="try{localStorage.removeItem('pulse_auth')}catch(e){}">
            @csrf
            <button type="button" class="btn btn-ghost" id="pulse-logout-open">Cerrar sesión</button>
        </form>
        <dialog class="confirm" id="pulse-logout-dialog">
            <p>Si cierras sesión tendrás que volver a entrar con tu usuario y contraseña.</p>
            <div class="confirm-actions">
                <button type="button" class="btn btn-ghost" id="pulse-logout-cancel">Cancelar</button>
                <button type="submit" class="btn" form="pulse-logout">Cerrar sesión</button>
            </div>
        </dialog>
        @endif
    </main>
@endsection

@push('scripts')
<script>
(function () {
    var open = document.getElementById('pulse-logout-open');
    var dialog = document.getElementById('pulse-logout-dialog');
    var cancel = document.getElementById('pulse-logout-cancel');
    if (!open || !dialog || !cancel) return;
    open.addEventListener('click', function () {
        if (typeof dialog.showModal === 'function') {
            dialog.showModal();
            cancel.focus();
            return;
        }
        if (window.confirm('Si cierras sesión tendrás que volver a entrar con tu usuario y contraseña.')) {
            document.getElementById('pulse-logout').requestSubmit();
        }
    });
    cancel.addEventListener('click', function () { dialog.close(); });
    var form = document.getElementById('pulse-logout');
    if (!form) return;
    form.addEventListener('submit', function (event) {
        if (form.dataset.pushDone === '1' || typeof window.pulseReleasePush !== 'function') return;
        event.preventDefault();
        var release = Promise.resolve(window.pulseReleasePush()).catch(function () {});
        var wait = new Promise(function (resolve) { setTimeout(resolve, 2500); });
        Promise.race([release, wait]).finally(function () {
            form.dataset.pushDone = '1';
            try { localStorage.removeItem('pulse_auth'); } catch (e) {}
            form.submit();
        });
    });
})();
</script>
@endpush
