<div class="modal fade" id="tournamentStoryModal" tabindex="-1" aria-hidden="true" style="z-index: 1060;">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-dark border border-2 border-warning">
            <div class="modal-header border-secondary">
                <h5 class="modal-title font-Oswald text-warning">
                    <i class="fas fa-camera-retro me-2"></i> TARJETA POST-TORNEO (STORY PNG)
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body text-center p-4" style="background: #060913;">
                <div id="storyCardLoading" class="py-5 text-info font-Oswald fs-4">
                    <i class="fas fa-spinner fa-spin me-2"></i> CARGANDO TELEMETRÍA DEL TORNEO...
                </div>

                <div id="storyCardRenderWrap" class="d-none">
                    <div id="sbblTournamentStoryCard" class="sbbl-story-card text-center">
                        <div class="d-flex justify-content-between align-items-center border-bottom border-secondary pb-2 mb-3">
                            <span class="font-Oswald text-warning fs-5" style="letter-spacing:2px;">SBBL · RESUMEN</span>
                            <span id="storyEventDate" class="small text-info fw-bold"></span>
                        </div>

                        <div id="storyEventName" class="font-Oswald text-white fs-4 text-uppercase mb-1"></div>
                        <div id="storyEventCity" class="small text-white-50 fw-bold text-uppercase mb-3"></div>

                        <div class="d-inline-block mb-2" style="width: 82px; height: 82px; border-radius: 50%; border: 3px solid #ffd700; overflow: hidden;">
                            <img id="storyAvatar" src="" alt="" crossorigin="anonymous" style="width:100%; height:100%; object-fit:cover; background:#000;">
                        </div>
                        <div id="storyUserName" class="font-Oswald text-warning fs-3 mb-2"></div>

                        <div class="d-flex justify-content-center gap-2 mb-3">
                            <span id="storyPuesto" class="badge bg-warning text-dark font-Oswald fs-6 px-3 py-1"></span>
                            <span id="storyRecord" class="badge bg-black border border-info text-info font-Oswald fs-6 px-3 py-1"></span>
                            <span id="storyPoints" class="badge bg-black border border-success text-success font-Oswald fs-6 px-3 py-1"></span>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-3"><div class="p-2 bg-black border border-warning"><div id="storyXtreme" class="font-Oswald fs-4 text-warning">0</div><div style="font-size:0.6rem;" class="fw-bold text-white-50">XTREME</div></div></div>
                            <div class="col-3"><div class="p-2 bg-black border border-danger"><div id="storyBurst" class="font-Oswald fs-4 text-danger">0</div><div style="font-size:0.6rem;" class="fw-bold text-white-50">BURST</div></div></div>
                            <div class="col-3"><div class="p-2 bg-black border border-info"><div id="storyOver" class="font-Oswald fs-4 text-info">0</div><div style="font-size:0.6rem;" class="fw-bold text-white-50">OVER</div></div></div>
                            <div class="col-3"><div class="p-2 bg-black border border-success"><div id="storySpin" class="font-Oswald fs-4 text-success">0</div><div style="font-size:0.6rem;" class="fw-bold text-white-50">SPIN</div></div></div>
                        </div>

                        <div id="storyDeckBox" class="p-2 bg-black border border-secondary text-start mb-3 d-none">
                            <div class="text-center small text-info fw-bold mb-1">DECK UTILIZADO</div>
                            <div id="storyDeckList" class="font-Oswald text-white text-center" style="font-size: 0.95rem;"></div>
                        </div>

                        <div class="pt-2 border-top border-secondary small text-white-50 fw-bold">
                            SPANISH BEYBATTLE LEAGUE · SBBL.ES
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="button" id="btnDownloadStoryPng" class="btn btn-warning text-dark fw-bold font-Oswald fs-5 px-4">
                            <i class="fas fa-download me-2"></i> DESCARGAR STORY PNG
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
window.openTournamentStoryModal = function (url) {
    const modalEl = document.getElementById('tournamentStoryModal');
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    const loading = document.getElementById('storyCardLoading');
    const wrap = document.getElementById('storyCardRenderWrap');

    loading.classList.remove('d-none');
    loading.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> CARGANDO TELEMETRÍA DEL TORNEO...';
    wrap.classList.add('d-none');
    modal.show();

    fetch(url, { headers: { 'Accept': 'application/json' } })
        .then(async r => {
            const data = await r.json();
            if (!r.ok || !data.success) throw new Error(data.message || 'No disponible');
            const s = data.summary;
            document.getElementById('storyEventDate').textContent = s.event_date;
            document.getElementById('storyEventName').textContent = s.event_name;
            document.getElementById('storyEventCity').textContent = s.event_city;
            document.getElementById('storyAvatar').src = s.avatar_url;
            document.getElementById('storyUserName').textContent = s.user_name;
            document.getElementById('storyPuesto').textContent = 'PUESTO: ' + s.puesto;
            document.getElementById('storyRecord').textContent = s.match_wins + 'W - ' + s.match_losses + 'L';
            document.getElementById('storyPoints').textContent = '+' + s.points_gained + ' PTS';
            document.getElementById('storyXtreme').textContent = s.finishes.xtreme;
            document.getElementById('storyBurst').textContent = s.finishes.burst;
            document.getElementById('storyOver').textContent = s.finishes.over;
            document.getElementById('storySpin').textContent = s.finishes.spin;

            const deckBox = document.getElementById('storyDeckBox');
            const deckList = document.getElementById('storyDeckList');
            if (s.deck && s.deck.length > 0) {
                deckList.innerHTML = s.deck.map(c => '<div>⚡ ' + c + '</div>').join('');
                deckBox.classList.remove('d-none');
            } else {
                deckBox.classList.add('d-none');
            }

            const btn = document.getElementById('btnDownloadStoryPng');
            const safeEvent = (s.event_name || 'torneo').toLowerCase().replace(/[^a-z0-9]+/g, '-');
            btn.onclick = function () {
                downloadSbblCardPng('sbblTournamentStoryCard', 'SBBL-Torneo-' + safeEvent, btn);
            };

            loading.classList.add('d-none');
            wrap.classList.remove('d-none');
        })
        .catch(err => {
            loading.innerHTML = '<span class="text-danger"><i class="fas fa-exclamation-triangle me-2"></i> ' + err.message + '</span>';
        });
};
</script>
