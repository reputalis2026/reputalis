@php
    $previewClient = \App\Support\ClientPanel::canPreviewPulse()
        ? \App\Support\ClientPanel::previewClient()
        : null;
@endphp
@if ($previewClient)
    <div class="pwa-preview-overlay" id="pwa-preview-overlay" hidden>
        <div class="pwa-preview-stage">
            <button type="button" class="pwa-preview-close" id="pwa-preview-close">
                {{ __('client.preview.close_app') }}
            </button>
            <div class="pwa-preview-phone">
                <iframe id="pwa-preview-frame" title="{{ __('client.preview.view_app') }}" data-src="{{ route('pulse.preview.home', $previewClient->code) }}"></iframe>
            </div>
        </div>
    </div>
    <style>
        .pwa-preview-overlay {
            position: fixed;
            inset: 0;
            z-index: 120;
            display: none;
            align-items: center;
            justify-content: center;
            background: rgba(15, 23, 42, 0.55);
            padding: 1.25rem;
        }
        .pwa-preview-overlay.is-open {
            display: flex;
        }
        .pwa-preview-stage {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.75rem;
        }
        .pwa-preview-close {
            border: 0;
            background: #fff;
            color: #111827;
            border-radius: 999px;
            padding: 0.4rem 0.9rem;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
        }
        .pwa-preview-phone {
            width: min(390px, calc(100vw - 2.5rem));
            height: min(780px, calc(100vh - 6.5rem));
            border-radius: 36px;
            background: #111827;
            padding: 12px;
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.35);
        }
        .pwa-preview-phone iframe {
            width: 100%;
            height: 100%;
            border: 0;
            border-radius: 26px;
            background: #e7f3ef;
        }
    </style>
    <script>
        (function () {
            if (window.__reputalisPwaPreviewBound) return;
            window.__reputalisPwaPreviewBound = true;

            function overlay() {
                return document.getElementById('pwa-preview-overlay');
            }

            function openPreview() {
                var panel = overlay();
                var frame = document.getElementById('pwa-preview-frame');
                if (!panel || !frame) return;
                if (!frame.getAttribute('src')) {
                    frame.setAttribute('src', frame.dataset.src);
                }
                panel.hidden = false;
                panel.classList.add('is-open');
            }

            function hidePreview() {
                var panel = overlay();
                if (!panel) return;
                panel.classList.remove('is-open');
                panel.hidden = true;
            }

            document.addEventListener('click', function (event) {
                var link = event.target.closest('a[href="#ver-aplicacion"], a[href$="#ver-aplicacion"]');
                if (link) {
                    event.preventDefault();
                    event.stopPropagation();
                    openPreview();
                    return;
                }
                var panel = overlay();
                if (!panel || !panel.classList.contains('is-open')) return;
                if (event.target === panel || event.target.closest('#pwa-preview-close')) {
                    hidePreview();
                }
            }, true);
        })();
    </script>
@endif
