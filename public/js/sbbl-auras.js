/**
 * SBBL Aura Engine JS — Efectos Holográficos 3D, helper de renderizado JS y exportador PNG
 */
(function () {
    'use strict';

    // 1. Efecto Holográfico interactivo 3D para tarjetas Oro (.aura-card-oro / .js-holo-card)
    function initHoloCards() {
        document.querySelectorAll('.aura-card-oro, .js-holo-card').forEach(function (card) {
            if (card.dataset.holoBound === '1') return;
            card.dataset.holoBound = '1';

            card.addEventListener('mousemove', function (e) {
                var rect = card.getBoundingClientRect();
                var x = e.clientX - rect.left;
                var y = e.clientY - rect.top;
                var px = (x / rect.width) * 100;
                var py = (y / rect.height) * 100;
                var rx = ((y / rect.height) - 0.5) * -8;
                var ry = ((x / rect.width) - 0.5) * 8;

                card.style.setProperty('--mx', px.toFixed(1) + '%');
                card.style.setProperty('--my', py.toFixed(1) + '%');
                card.style.transform = 'perspective(700px) rotateX(' + rx.toFixed(2) + 'deg) rotateY(' + ry.toFixed(2) + 'deg) translateY(-3px)';
            });

            card.addEventListener('mouseleave', function () {
                card.style.setProperty('--mx', '50%');
                card.style.setProperty('--my', '50%');
                card.style.transform = '';
            });
        });
    }

    // 2. Helper reutilizable en vistas JS (Hub, Stadium TV, Fantasy, Conquista)
    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    window.sbblAuraBadgeSvg = function (tier) {
        var t = (tier || '').toLowerCase();
        if (t === 'oro') {
            return '<svg class="aura-badge-svg aura-badge-oro" viewBox="0 0 24 24" width="15" height="15" style="display:inline-block;vertical-align:-2px;"><path fill="#ffd700" stroke="#000" stroke-width="1.4" d="M3 18h18l-1.5-10-4.5 4-3-6-3 6-4.5-4L3 18zm1 2h16v2H4v-2z"/></svg>';
        }
        if (t === 'plata') {
            return '<svg class="aura-badge-svg aura-badge-plata" viewBox="0 0 24 24" width="14" height="14" style="display:inline-block;vertical-align:-2px;"><polygon fill="#c0e5fb" stroke="#000" stroke-width="1.5" points="12,2 20,7 20,17 12,22 4,17 4,7"/><polygon fill="#38bdf8" points="12,6 16,12 12,18 8,12"/></svg>';
        }
        if (t === 'bronce') {
            return '<svg class="aura-badge-svg aura-badge-bronce" viewBox="0 0 24 24" width="14" height="14" style="display:inline-block;vertical-align:-2px;"><polygon fill="#cd7f32" stroke="#000" stroke-width="1.5" points="12,2 21,12 12,22 3,12"/><circle cx="12" cy="12" r="3" fill="#ffcf99"/></svg>';
        }
        return '';
    };

    window.sbblAuraNameHtml = function (name, tier, extraClass) {
        var safe = escapeHtml(name);
        var t = (tier || '').toLowerCase();
        var cls = extraClass || '';
        if (t === 'oro' || t === 'plata' || t === 'bronce') {
            return '<span class="aura-name-wrap">' +
                '<span class="aura-name-' + t + ' ' + cls + '">' + safe + '</span>' +
                window.sbblAuraBadgeSvg(t) +
                '</span>';
        }
        return '<span class="' + cls + '">' + safe + '</span>';
    };

    // 3. Descarga de Blader Card / Wrapped en PNG vía html2canvas
    window.downloadSbblCardPng = function (elementId, filename, btnEl) {
        var target = document.getElementById(elementId);
        if (!target) return;

        var origHtml = btnEl ? btnEl.innerHTML : null;
        if (btnEl) {
            btnEl.disabled = true;
            btnEl.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> GENERANDO PNG...';
        }

        function runCapture() {
            window.html2canvas(target, {
                backgroundColor: '#0b1120',
                scale: 2,
                useCORS: true,
                allowTaint: false,
                logging: false
            }).then(function (canvas) {
                var link = document.createElement('a');
                link.download = (filename || 'SBBL-Blader-Card') + '.png';
                link.href = canvas.toDataURL('image/png');
                link.click();
            }).catch(function () {
                alert('No se pudo generar la imagen automáticamente. Prueba desde un navegador actualizado.');
            }).finally(function () {
                if (btnEl) {
                    btnEl.disabled = false;
                    btnEl.innerHTML = origHtml;
                }
            });
        }

        if (typeof window.html2canvas === 'function') {
            runCapture();
        } else {
            var s = document.createElement('script');
            s.src = 'https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js';
            s.onload = runCapture;
            s.onerror = function () {
                if (btnEl) {
                    btnEl.disabled = false;
                    btnEl.innerHTML = origHtml;
                }
            };
            document.head.appendChild(s);
        }
    };

    window.sbblInitHoloCards = initHoloCards;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initHoloCards);
    } else {
        initHoloCards();
    }
})();
