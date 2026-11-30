@php
    $bcTier = strtolower((string) ($tier ?? ''));
    $bcMeta = app(\App\Services\Subscription\SubscriptionService::class)->getAuraMeta($bcTier);
    $bcIsGold = $bcTier === 'oro';
    $bcCardId = $cardId ?? 'sbblBladerCardExport';
    $bcSlug = preg_replace('/[^a-z0-9\-]/', '', strtolower(str_replace(' ', '-', $userName ?? 'blader')));
@endphp
<div class="modal fade" id="bladerCardModal" tabindex="-1" aria-hidden="true" style="z-index: 1060;">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-dark border border-2 {{ $bcIsGold ? 'border-warning' : 'border-info' }}">
            <div class="modal-header border-secondary">
                <h5 class="modal-title font-Oswald text-white">
                    <i class="fas fa-id-badge me-2 {{ $bcIsGold ? 'text-warning' : 'text-info' }}"></i>
                    PASAPORTE BLADER SBBL — {{ strtoupper($bcMeta['label']) }}
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body text-center p-4" style="background: #060913;">
                <div id="{{ $bcCardId }}" class="sbbl-export-card {{ $bcIsGold ? 'export-oro' : 'export-plata' }}">
                    <div class="export-header {{ $bcMeta['hero_class'] }}">
                        <div class="text-start">
                            <div class="font-Oswald fs-5" style="color: {{ $bcMeta['color'] }}; letter-spacing: 2px;">SBBL SEASON 3</div>
                            <div style="font-size: 0.65rem; letter-spacing: 2px; color: #cbd5e1; font-weight: 800;">OFFICIAL BLADER PASSPORT</div>
                        </div>
                        <span class="aura-pill aura-pill-{{ $bcTier }}">
                            <span>{!! $bcMeta['badge_svg'] !!} {{ $bcMeta['short_label'] }}</span>
                        </span>
                    </div>

                    <div class="p-4 text-center">
                        <div class="mx-auto mb-3 {{ $bcMeta['avatar_class'] }}" style="width: 112px; height: 112px; border-radius: 50%; display: inline-block;">
                            <img src="{{ $avatarUrl }}" alt="{{ $userName }}" crossorigin="anonymous"
                                 style="width: 112px; height: 112px; border-radius: 50%; object-fit: cover; border: 3px solid {{ $bcMeta['color'] }}; background: #000;">
                        </div>

                        <div class="font-Oswald text-uppercase mb-1" style="font-size: 2rem; line-height: 1.05; color: {{ $bcMeta['color'] }}; text-shadow: 2px 2px 0 #000;">
                            {{ $userName }}
                        </div>

                        @if(!empty($subtitulo))
                            <div class="d-inline-block px-3 py-1 mb-2 bg-black border border-secondary fw-bold" style="font-size: 0.78rem; color: #f8fafc;">
                                "{{ $subtitulo }}"
                            </div>
                        @endif

                        <div class="d-flex justify-content-center gap-2 flex-wrap mb-3 mt-1">
                            <span class="badge bg-black border border-secondary text-white">{{ $regionName ?? 'España' }}</span>
                            @if(!empty($teamName))
                                <span class="badge bg-black border border-warning text-warning">⚡ {{ $teamName }}</span>
                            @endif
                            @if(!empty($seasonRank))
                                <span class="badge bg-black border border-info text-info">RANK #{{ $seasonRank }}</span>
                            @endif
                        </div>

                        <div class="export-stat-grid mb-3">
                            <div class="export-stat-box">
                                <div class="font-Oswald fs-3" style="color: {{ $bcMeta['color'] }};">{{ $pointsS3 ?? 0 }}</div>
                                <div style="font-size: 0.62rem; color: #94a3b8; font-weight: 800;">PUNTOS S3</div>
                            </div>
                            <div class="export-stat-box">
                                <div class="font-Oswald fs-3 text-white">{{ $winrateS3 ?? '0' }}%</div>
                                <div style="font-size: 0.62rem; color: #94a3b8; font-weight: 800;">WINRATE ARENA</div>
                            </div>
                            <div class="export-stat-box">
                                <div class="font-Oswald fs-3 text-warning">{{ $podiumsS3 ?? 0 }}</div>
                                <div style="font-size: 0.62rem; color: #94a3b8; font-weight: 800;">PODIOS S3</div>
                            </div>
                        </div>

                        @if(!empty($topCombo))
                            <div class="p-2 bg-black border border-secondary mb-3">
                                <div style="font-size: 0.62rem; color: #94a3b8; font-weight: 800; letter-spacing: 1px;">COMBO ESTRELLA S3</div>
                                <div class="font-Oswald fs-5 text-white">{{ $topCombo }}</div>
                            </div>
                        @endif

                        <div class="d-flex justify-content-between align-items-center pt-2 border-top border-secondary" style="font-size: 0.7rem; color: #94a3b8;">
                            <span class="fw-bold">ID #{{ str_pad($userId ?? 0, 4, '0', STR_PAD_LEFT) }}</span>
                            <span class="fw-bold text-uppercase" style="color: {{ $bcMeta['color'] }};">sbbl.es</span>
                        </div>
                    </div>
                </div>

                <div class="mt-4 d-flex justify-content-center gap-2">
                    <button type="button"
                            class="btn {{ $bcIsGold ? 'btn-warning text-dark' : 'btn-info text-dark' }} fw-bold font-Oswald fs-5 px-4"
                            onclick="downloadSbblCardPng('{{ $bcCardId }}', 'SBBL-Card-{{ $bcSlug }}', this)">
                        <i class="fas fa-download me-2"></i> DESCARGAR PNG
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
