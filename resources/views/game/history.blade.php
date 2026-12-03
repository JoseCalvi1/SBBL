@extends('layouts.game')

@section('title', 'Historial de Guerra')

@section('content')
    <div class="w-full max-w-6xl mx-auto">
        <div class="flex flex-col md:flex-row justify-between items-end mb-8 border-b-2 border-cyan-500/40 pb-4">
            <div class="text-left">
                <h2 class="text-3xl md:text-5xl font-black italic tracking-tighter text-white neon-text">
                    ARCHIVO <span class="text-cyan-400">HISTÓRICO</span>
                </h2>
                <p class="text-cyan-400 text-xs font-mono tracking-[0.25em] uppercase mt-1">
                    Time-Lapse de conquistas y registro oficial de guerra
                </p>
            </div>
            <div class="flex gap-2 mt-4 md:mt-0">
                <a href="{{ route('conquest.news') }}" class="px-4 py-2 text-xs font-bold uppercase tracking-widest bg-red-900/30 border border-red-500/40 text-red-300 hover:bg-red-800/60 transition-all">
                    📰 WarFeed
                </a>
                <a href="{{ route('conquest.map') }}" class="px-4 py-2 text-xs font-bold uppercase tracking-widest bg-cyan-900/30 border border-cyan-500/50 text-cyan-300 hover:bg-cyan-500 hover:text-black transition-all">
                    🗺️ Volver al Mapa
                </a>
            </div>
        </div>

        {{-- TIME-LAPSE DEL MAPA POR TURNO --}}
        @if($history->isNotEmpty())
            <div class="bg-black/80 border border-cyan-500/30 rounded p-5 mb-8 text-left">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-4 border-b border-gray-800 pb-3">
                    <div>
                        <h3 class="text-xs font-mono uppercase tracking-widest text-cyan-400">🎬 TIME-LAPSE DE CONQUISTAS</h3>
                        <p id="replay-label" class="text-xs font-mono text-gray-400 mt-1">Estado actual del mapa</p>
                    </div>
                    <div class="flex items-center gap-3 w-full sm:w-auto">
                        <input id="replay-slider" type="range" min="0" max="1" value="1" class="w-full sm:w-56 accent-cyan-400">
                        <button type="button" onclick="playReplay()" class="px-3 py-1.5 bg-cyan-600 hover:bg-cyan-500 text-black font-bold text-xs rounded uppercase shrink-0">
                            ▶ Replay
                        </button>
                    </div>
                </div>
                <div class="max-w-2xl mx-auto">
                    <svg viewBox="0 0 569 392" xmlns="http://www.w3.org/2000/svg" class="w-full h-auto select-none" id="replay-map">
                        {!! file_get_contents(resource_path('views/game/partials/map-svg.blade.php')) !!}
                    </svg>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 text-left">
            {{-- TOP CONQUISTADORES HISTÓRICOS --}}
            <div class="bg-black/80 border border-yellow-500/30 rounded p-5">
                <h3 class="text-xs font-mono uppercase tracking-widest text-yellow-400 mb-4 border-b border-gray-800 pb-2">
                    👑 Top Conquistadores Históricos
                </h3>
                @forelse($topConquerors as $index => $team)
                    <div class="flex items-center justify-between py-2 border-b border-gray-800/70 last:border-0">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-mono text-gray-500 w-5">#{{ $index + 1 }}</span>
                            <span class="w-2.5 h-2.5 rounded-full" style="background-color: {{ $team->color ?? '#fff' }}"></span>
                            <span class="text-xs font-bold text-white truncate max-w-[130px]">{{ $team->name }}</span>
                        </div>
                        <div class="text-right">
                            <span class="text-sm font-mono font-bold text-yellow-400">{{ $team->total_conquests }}</span>
                            <span class="text-[9px] text-gray-500 block font-mono">{{ number_format($team->total_power) }} pts</span>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-gray-500 italic py-4 text-center">
                        Aún no hay conquistas archivadas en el historial.
                    </p>
                @endforelse
            </div>

            {{-- CRONOLOGÍA DE CONQUISTAS --}}
            <div class="lg:col-span-2 bg-black/80 border border-cyan-500/30 rounded p-5">
                <h3 class="text-xs font-mono uppercase tracking-widest text-cyan-400 mb-4 border-b border-gray-800 pb-2">
                    🚩 Últimas Conquistas Registradas
                </h3>
                @if($history->isEmpty())
                    <div class="text-center py-12 text-gray-500 font-mono text-xs">
                        <p class="text-2xl mb-2 opacity-40">📜</p>
                        <p>El historial comenzará a registrarse automáticamente en la próxima resolución de turno.</p>
                    </div>
                @else
                    <div class="space-y-2 max-h-[60vh] overflow-y-auto pr-1">
                        @foreach($history as $entry)
                            <div class="flex items-center justify-between bg-gray-900/70 border-l-4 px-4 py-3 rounded" style="border-left-color: {{ $entry->team_color ?? '#22d3ee' }}">
                                <div>
                                    <span class="text-sm font-black uppercase text-white">
                                        {{ $entry->zone_name }}
                                        @if($entry->turn_number)
                                            <span class="text-[10px] font-mono text-cyan-400 ml-1">R{{ $entry->turn_number }}</span>
                                        @endif
                                    </span>
                                    <span class="block text-[11px] font-mono" style="color: {{ $entry->team_color ?? '#22d3ee' }}">
                                        🚩 Conquistada por {{ $entry->team_name }}
                                    </span>
                                </div>
                                <div class="text-right font-mono">
                                    <span class="text-xs font-bold text-cyan-300">{{ number_format($entry->points_spent) }} PTS</span>
                                    <span class="block text-[10px] text-gray-500">{{ \Carbon\Carbon::parse($entry->date_won)->format('d/m/Y') }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@section('scripts')
@if($history->isNotEmpty())
<script>
    const replayZones = @json($zones);
    const replayHistory = @json($history->reverse()->values());
    const slider = document.getElementById('replay-slider');
    const label = document.getElementById('replay-label');

    const turnSteps = Array.from(new Set(replayHistory.map(h => h.turn_number || h.date_won)));
    if (slider) {
        slider.min = 0;
        slider.max = turnSteps.length;
        slider.value = turnSteps.length;
    }

    function renderReplayAt(stepIndex) {
        const ownership = {};
        replayZones.forEach(z => ownership[z.slug] = '#2d3748');

        if (stepIndex > 0) {
            const limitSteps = new Set(turnSteps.slice(0, stepIndex));
            replayHistory.forEach(h => {
                const key = h.turn_number || h.date_won;
                if (limitSteps.has(key)) {
                    ownership[h.zone_slug] = h.team_color || '#22d3ee';
                }
            });
            const lastStep = turnSteps[stepIndex - 1];
            if (label) label.innerText = typeof lastStep === 'number' ? `Turno R${lastStep}` : `Fecha ${lastStep}`;
        } else {
            if (label) label.innerText = 'Inicio de archivo (Mapa Neutral)';
        }

        Object.entries(ownership).forEach(([slug, color]) => {
            const el = document.querySelector(`#replay-map #${slug}`);
            if (!el) return;
            el.style.setProperty('fill', color, 'important');
            el.style.setProperty('stroke', '#1f2937', 'important');
            el.querySelectorAll('path, polygon, rect').forEach(c => {
                c.style.setProperty('fill', color, 'important');
                c.style.setProperty('stroke', '#1f2937', 'important');
            });
        });
    }

    if (slider) {
        slider.addEventListener('input', (e) => renderReplayAt(parseInt(e.target.value, 10)));
        renderReplayAt(turnSteps.length);
    }

    let replayTimer = null;
    function playReplay() {
        if (!slider) return;
        if (replayTimer) clearInterval(replayTimer);
        let idx = 0;
        slider.value = 0;
        renderReplayAt(0);
        replayTimer = setInterval(() => {
            idx++;
            if (idx > turnSteps.length) {
                clearInterval(replayTimer);
                return;
            }
            slider.value = idx;
            renderReplayAt(idx);
        }, 700);
    }
</script>
@endif
@endsection
