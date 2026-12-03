@extends('layouts.game')

@section('title', 'Estadísticas de Eras')

@section('content')
    <div class="w-full max-w-4xl mx-auto">
        <div class="flex flex-col md:flex-row justify-between items-end mb-8 border-b border-cyan-500/40 pb-4">
            <div class="text-left">
                <h2 class="text-3xl md:text-4xl font-black italic tracking-tight text-white neon-text">
                    GUERRA DE <span class="text-yellow-400">ERAS</span>
                </h2>
                <p class="text-cyan-400 text-xs font-mono tracking-[0.25em] uppercase mt-1">
                    Distribución de agentes y bonificaciones tácticas
                </p>
            </div>
            <div class="flex gap-2 mt-4 md:mt-0">
                <a href="{{ route('conquest.map') }}" class="px-4 py-2 text-xs font-bold uppercase tracking-widest bg-cyan-900/30 border border-cyan-500/50 text-cyan-300 hover:bg-cyan-500 hover:text-black transition-all">
                    🗺️ Volver al Mapa
                </a>
            </div>
        </div>

        @php
            $factionConfig = [
                'bakuten' => ['name' => 'BAKUTEN SHOOT', 'icon' => '🐉', 'color' => 'bg-blue-500', 'text' => 'text-blue-400', 'border' => 'border-blue-500/40', 'bonus' => '+2 ATK Fijo en cada turno'],
                'metal'   => ['name' => 'METAL FIGHT',   'icon' => '⚙️', 'color' => 'bg-red-500',  'text' => 'text-red-400',  'border' => 'border-red-500/40',  'bonus' => '33% probabilidad de DEF x1.1'],
                'burst'   => ['name' => 'BEYBLADE BURST','icon' => '💥', 'color' => 'bg-yellow-500','text' => 'text-yellow-400','border' => 'border-yellow-500/40','bonus' => '20% probabilidad de ATK x1.2'],
                'x'       => ['name' => 'BEYBLADE X',    'icon' => '❌', 'color' => 'bg-green-500', 'text' => 'text-green-400', 'border' => 'border-green-500/40', 'bonus' => 'Tabla VIP en la Ruleta Diaria'],
            ];
        @endphp

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-left">
            @foreach($factionConfig as $key => $cfg)
                @php
                    $row = $stats->firstWhere('faction', $key);
                    $count = $row ? (int) $row->total : 0;
                    $percent = $totalFactions > 0 ? round(($count / $totalFactions) * 100, 1) : 0;
                @endphp
                <div class="bg-gray-900/80 border {{ $cfg['border'] }} rounded p-5 shadow-lg">
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-3">
                            <span class="text-3xl">{{ $cfg['icon'] }}</span>
                            <div>
                                <h3 class="font-black text-base {{ $cfg['text'] }}">{{ $cfg['name'] }}</h3>
                                <p class="text-[10px] font-mono text-gray-400 uppercase">{{ $cfg['bonus'] }}</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="text-2xl font-mono font-black text-white">{{ $percent }}%</span>
                            <span class="block text-[10px] font-mono text-gray-500">{{ $count }} agentes</span>
                        </div>
                    </div>
                    <div class="w-full h-2 bg-black rounded-full overflow-hidden border border-white/10">
                        <div class="h-full {{ $cfg['color'] }} transition-all duration-700" style="width: {{ $percent }}%"></div>
                    </div>
                </div>
            @endforeach
        </div>

        <p class="mt-6 text-xs font-mono text-gray-500">
            Total de agentes alineados: <span class="text-white font-bold">{{ $stats->sum('total') }}</span>
        </p>
    </div>
@endsection
