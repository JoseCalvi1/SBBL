@extends('layouts.game')

@section('title', 'Mercado')

@section('content')
<div class="container mx-auto px-4 py-8 relative">

    {{-- 1. BOTÓN VOLVER AL MAPA --}}
    <div class="absolute top-0 left-4">
        <a href="{{ route('conquest.map') }}" class="flex items-center gap-2 text-cyan-400 hover:text-white transition-colors uppercase tracking-widest text-xs font-bold border-b border-cyan-500/30 pb-1 hover:border-white">
            <span>⬅</span> VOLVER AL MAPA
        </a>
    </div>

    {{-- 2. ALERTAS DEL SISTEMA --}}
    @if(session('success'))
        <div class="bg-green-900/50 border-l-4 border-green-500 text-green-300 p-4 mb-6 mt-8 shadow-[0_0_15px_rgba(34,197,94,0.3)] animate-pulse">
            <p class="font-bold">✅ TRANSACCIÓN ACEPTADA</p>
            <p class="text-sm">{{ session('success') }}</p>
        </div>
    @endif

    @if(session('error'))
        <div class="bg-red-900/50 border-l-4 border-red-500 text-red-300 p-4 mb-6 mt-8 shadow-[0_0_15px_rgba(239,68,68,0.3)] animate-bounce">
            <p class="font-bold">⛔ ERROR DE TRANSACCIÓN</p>
            <p class="text-sm">{{ session('error') }}</p>
        </div>
    @endif

    {{-- CABECERA: DINERO Y RULETA --}}
    <div class="flex flex-col md:flex-row justify-between items-center mb-8 mt-12 bg-black/50 p-6 rounded border border-gray-800 backdrop-blur-sm">
        <div class="text-2xl text-yellow-500 font-bold mb-4 md:mb-0 neon-text-yellow">
            🦎 FONDOS: <span id="user-coins" class="text-white">{{ Auth::user()->coins }}</span> <span class="text-xs text-gray-400">LAGARTOS</span>
        </div>

        {{-- Botón para abrir Wordle / Gestión --}}
        @if($canManageWordle)
            {{-- Si es editor, el botón SIEMPRE abre el modal --}}
            <button onclick="openWordle()" class="bg-yellow-600 hover:bg-yellow-500 text-black font-bold py-3 px-8 rounded-full shadow-[0_0_20px_rgba(234,179,8,0.4)] border border-black/20 transition-all flex items-center gap-2">
                ⚙️ GESTIONAR CÓDIGOS
                @if($alreadyWon) <span class="text-[10px] bg-black/20 px-2 py-0.5 rounded text-black/70 uppercase">Completado</span> @endif
            </button>
        @else
            {{-- Lógica normal para usuarios que NO son editores --}}
            @if($alreadyWon)
                <button disabled class="bg-gray-800 text-green-500 font-bold py-3 px-8 rounded-full border border-green-500/30 opacity-70 cursor-not-allowed">
                    ✅ CÓDIGO DESCIFRADO (HOY)
                </button>
            @elseif(!$todayWord)
                <button onclick="openWordle()" class="bg-gray-900 text-yellow-700 font-bold py-3 px-8 rounded-full border border-yellow-900/50 animate-pulse">
                    📡 ESPERANDO TRANSMISIÓN...
                </button>
            @else
                <button onclick="openWordle()" class="bg-cyan-600 hover:bg-cyan-500 text-white font-bold py-3 px-8 rounded-full shadow-[0_0_20px_rgba(6,182,212,0.5)] border border-white/20 transition-all">
                    ⌨️ DESCIFRAR CÓDIGO
                </button>
            @endif
        @endif

        @if($canSpin)
            <button onclick="spinRoulette()" id="btn-spin" class="bg-gradient-to-r from-purple-700 to-pink-600 hover:from-purple-600 hover:to-pink-500 text-white font-bold py-3 px-8 rounded-full shadow-[0_0_20px_purple] animate-pulse border border-white/20 transition-all transform hover:scale-105">
                🎡 GIRAR RULETA DIARIA
            </button>
        @else
            <div class="text-gray-500 text-xs font-mono border border-gray-800 p-2 rounded bg-black/50">
                ⏳ SISTEMA DE RECOMPENSA ENFRIÁNDOSE...
            </div>
        @endif
    </div>

    <h2 class="text-4xl text-center md:text-left text-red-600 font-black uppercase mb-8 italic tracking-tighter" style="text-shadow: 0 0 10px rgba(220, 38, 38, 0.5);">
        MERCADO NEGRO
    </h2>

    {{-- SECCIÓN DEL INTENDENTE L.G.R.T. --}}
    <div class="max-w-4xl mx-auto mb-12 bg-gray-900/80 border-l-4 border-yellow-500 p-6 rounded-r shadow-[0_0_20px_rgba(234,179,8,0.1)] flex items-start gap-5 relative overflow-hidden">
        {{-- Fondo decorativo sutil --}}
        <div class="absolute right-0 top-0 opacity-10 text-9xl transform rotate-12 pointer-events-none grayscale">🦎</div>

        <div class="flex-shrink-0 z-10">
            <div class="w-16 h-16 bg-yellow-900/40 rounded-full border-2 border-yellow-500 flex items-center justify-center text-4xl shadow-[0_0_15px_rgba(234,179,8,0.5)]">
                🦎
            </div>
        </div>
        <div class="z-10">
            <div class="flex items-baseline gap-2 mb-1">
                <h3 class="text-yellow-500 font-black text-sm uppercase tracking-[0.2em]">INTENDENTE L.G.R.T.</h3>
                <span class="text-[10px] text-yellow-700 font-mono">Logistics & Global Resource Trader</span>
            </div>

            {{-- La frase se rellena con JS --}}
            <p id="lgrt-quote" class="text-gray-300 italic font-mono text-sm leading-relaxed border-l-2 border-gray-700 pl-3">
                "Cargando módulo de voz..."
            </p>
        </div>
    </div>

    {{-- BANNER MERCENARIO (SIN EQUIPO) --}}
    @if(!$team)
        <div class="max-w-4xl mx-auto mb-8 bg-yellow-900/20 border border-yellow-500/50 rounded p-4 text-left flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
            <div>
                <p class="text-yellow-400 font-bold text-xs uppercase tracking-widest">⚠️ MODO MERCENARIO (SIN EQUIPO)</p>
                <p class="text-gray-300 text-xs mt-1">
                    Puedes usar la <strong>Ruleta Diaria</strong> y el <strong>Wordle</strong> para acumular Lagartos, pero necesitas unirte a un equipo en SBBL para comprar suministros de guerra o activar buffs.
                </p>
            </div>
            <a href="{{ route('conquest.map') }}" class="shrink-0 px-4 py-2 text-xs font-bold uppercase tracking-widest bg-cyan-900/40 border border-cyan-500/50 text-cyan-300 hover:bg-cyan-500 hover:text-black transition-all">
                🗺️ Ir al Mapa
            </a>
        </div>
    @endif

    {{-- CLIMA DE GUERRA Y TESORERÍA --}}
    @if(!empty($turnModifier))
        <div class="max-w-4xl mx-auto mb-6 bg-cyan-950/60 border border-cyan-500/40 rounded p-3 text-xs font-mono text-cyan-200 flex items-center justify-between gap-3">
            <span>⚡ <strong>CLIMA DE GUERRA: {{ strtoupper($turnModifier['name']) }}</strong> — {{ $turnModifier['desc'] }}</span>
        </div>
    @endif

    @if($team)
        <div class="max-w-4xl mx-auto mb-8 bg-gray-900/80 border border-yellow-500/40 rounded p-4 flex flex-col md:flex-row items-start md:items-center justify-between gap-4 text-left">
            <div>
                <p class="text-[10px] font-mono text-yellow-400 uppercase tracking-widest">🏦 TESORERÍA DE {{ strtoupper($team->name) }}</p>
                <p class="text-2xl font-mono font-black text-white">{{ number_format($teamTreasury) }} <span class="text-xs text-yellow-400">LAGARTOS</span></p>
                <p class="text-[10px] text-gray-400 font-mono">Fondos compartidos que solo el Capitán puede gastar en suministros para el equipo.</p>
            </div>
            <form action="{{ route('market.treasury.donate') }}" method="POST" class="flex items-center gap-2 w-full md:w-auto">
                @csrf
                <input type="number" name="amount" min="10" max="5000" step="10" value="100" required
                       class="w-28 bg-black border border-yellow-600/60 text-white px-3 py-2 rounded text-xs font-mono">
                <button type="submit" class="px-4 py-2 bg-yellow-600 hover:bg-yellow-500 text-black font-bold text-xs uppercase rounded tracking-wider">
                    Donar al Equipo
                </button>
            </form>
        </div>
    @endif

    {{-- MISIONES TÁCTICAS DEL CICLO (RECLAMABLES) --}}
    @if(!empty($cycleMissions))
        <div class="max-w-4xl mx-auto mb-8 bg-black/60 border border-cyan-500/30 rounded p-4 text-left">
            <h4 class="text-cyan-400 font-bold text-xs uppercase tracking-widest mb-3 flex items-center gap-2">
                <span>🎯</span> MISIONES DEL CICLO ACTUAL
            </h4>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach($cycleMissions as $mission)
                    <div class="p-3 rounded border {{ $mission['completed'] ? 'bg-green-900/20 border-green-500/50' : 'bg-gray-900/60 border-gray-800' }} flex items-center justify-between gap-3">
                        <div class="flex items-start gap-2">
                            <span class="text-xl">{{ $mission['icon'] }}</span>
                            <div>
                                <p class="text-xs font-bold {{ $mission['completed'] ? 'text-green-400' : 'text-white' }}">{{ $mission['title'] }}</p>
                                <p class="text-[10px] text-gray-400 font-mono">{{ $mission['desc'] }}</p>
                            </div>
                        </div>
                        @if($mission['claimed'])
                            <span class="shrink-0 text-[10px] font-mono font-bold px-2.5 py-1 rounded bg-green-500/20 text-green-300 border border-green-500/40">
                                ✓ RECLAMADA
                            </span>
                        @elseif($mission['completed'])
                            <form action="{{ route('market.missions.claim') }}" method="POST" class="shrink-0">
                                @csrf
                                <input type="hidden" name="mission_code" value="{{ $mission['code'] }}">
                                <button type="submit" class="px-3 py-1.5 rounded bg-yellow-500 hover:bg-yellow-400 text-black font-bold text-[10px] uppercase tracking-wider shadow-[0_0_10px_rgba(234,179,8,0.4)]">
                                    Reclamar +{{ $mission['reward'] }} 🦎
                                </button>
                            </form>
                        @else
                            <span class="shrink-0 text-xs font-mono font-bold px-2 py-1 rounded bg-gray-800 text-cyan-400">
                                {{ $mission['current'] }}/{{ $mission['target'] }}
                            </span>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- BLOQUE DE SISTEMAS ACTIVOS (BUFFS) --}}
    @if($team && $activeBuffs->count() > 0)
        <div class="max-w-4xl mx-auto mb-8 animate-pulse">
            <h4 class="text-green-400 font-bold text-xs uppercase tracking-widest mb-2 flex items-center gap-2">
                <span>🟢</span> SISTEMAS DE COMBATE EN LÍNEA
            </h4>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($activeBuffs as $buff)
                    <div class="bg-green-900/20 border border-green-500/50 p-4 rounded flex justify-between items-center shadow-[0_0_10px_rgba(34,197,94,0.1)]">
                        <div>
                            <span class="text-white font-bold block text-sm">
                                @if(Str::contains($buff->item_code, 'attack')) ⚔️ POTENCIADOR DE DAÑO
                                @elseif(Str::contains($buff->item_code, 'defense')) 🛡️ ESCUDOS DE ZONA
                                @else ⚡ MEJORA TÁCTICA @endif
                            </span>
                            <span class="text-[10px] text-green-300 uppercase tracking-widest">
                                Caduca: DOMINGO 23:59
                            </span>
                        </div>
                        <div class="text-3xl font-mono font-bold text-green-400">
                            x{{ $buff->multiplier }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- LISTA DE ITEMS (CON PRECIOS DINÁMICOS) --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach($items as $item)
            <div class="bg-gray-900/80 border border-gray-700 p-5 rounded-lg relative overflow-hidden group hover:border-red-500 transition-colors shadow-lg flex flex-col">
                <div class="absolute inset-0 bg-red-500/5 opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none"></div>

                {{-- Cabecera Item --}}
                <div class="flex justify-between items-start mb-4">
                    <h3 class="text-xl font-bold text-white group-hover:text-red-400 transition-colors">{{ $item->name }}</h3>

                    {{-- ICONOS --}}
                    <div class="w-12 h-12 flex items-center justify-center bg-black/40 rounded-full border border-gray-600 shadow-inner text-2xl group-hover:scale-110 transition-transform">
                        @if(Str::contains($item->code, 'radar'))
                            📡
                        @elseif(Str::contains($item->code, 'attack'))
                            ⚔️
                        @elseif(Str::contains($item->code, 'defense'))
                            🛡️
                        @else
                            📦
                        @endif
                    </div>
                </div>

                <p class="text-gray-400 text-xs flex-grow leading-relaxed mb-4">{{ $item->description }}</p>

                {{-- SECCIÓN DE PRECIO Y COMPRA --}}
                <div class="flex flex-col justify-end mt-2 border-t border-gray-800 pt-4">

                    {{-- Precio e Información de Inflación --}}
                    <div class="flex justify-between items-end mb-3">
                        <div>
                            {{-- Precio Grande (Dinámico) --}}
                            <div class="text-yellow-400 font-mono text-xl font-bold leading-none">
                                {{ $item->current_cost }} <span class="text-[10px] text-gray-500">LAGARTOS</span>
                            </div>

                            {{-- Aviso de Inflación (Solo si es > 0) --}}
                            @if($item->inflation_percent > 0)
                                <div class="text-[9px] text-red-400 font-bold flex items-center gap-1 mt-1 animate-pulse">
                                    <span>📈</span> INFLACIÓN: +{{ $item->inflation_percent }}%
                                </div>
                            @else
                                <div class="text-[9px] text-green-500 font-bold mt-1">
                                    PRECIO ESTÁNDAR
                                </div>
                            @endif
                        </div>

                        {{-- Stock Actual (Pequeño badge) --}}
                        <div class="text-right">
                            <span class="text-[9px] text-gray-500 block">EN ALMACÉN</span>
                            <span class="text-white font-mono font-bold">{{ $item->stock_owned }}</span>
                        </div>
                    </div>

                    {{-- BOTÓN COMPRAR --}}
                    <form action="{{ route('market.buy') }}" method="POST" class="w-full space-y-2">
                        @csrf
                        <input type="hidden" name="item_id" value="{{ $item->id }}">

                        @if(Auth::user()->coins >= $item->current_cost)
                            <button type="submit" class="w-full bg-gray-800 hover:bg-white hover:text-black text-gray-300 font-bold py-2 px-4 rounded text-xs uppercase tracking-widest border border-gray-600 transition-all shadow-lg hover:border-white">
                                ADQUIRIR
                            </button>
                        @else
                            <button type="button" disabled class="w-full bg-red-900/20 text-red-500/50 font-bold py-2 px-4 rounded text-xs uppercase tracking-widest border border-red-900/30 cursor-not-allowed">
                                FONDOS INSUFICIENTES
                            </button>
                        @endif

                        @if($isCaptain && $teamTreasury >= $item->current_cost)
                            <button type="submit" name="use_treasury" value="1" class="w-full bg-yellow-900/30 hover:bg-yellow-500 hover:text-black text-yellow-300 font-bold py-1.5 px-3 rounded text-[10px] uppercase tracking-widest border border-yellow-500/50 transition-all">
                                🏦 COMPRAR CON TESORERÍA
                            </button>
                        @endif
                    </form>
                </div>
            </div>
        @endforeach
    </div>

    {{-- INVENTARIO DEL EQUIPO --}}
    <div class="mt-16 border-t border-gray-800 pt-8">
        <h3 class="text-xl text-gray-400 font-bold mb-4 uppercase tracking-widest">
            📦 ARSENAL DEL EQUIPO: {{ $team ? $team->name : 'SIN EQUIPO' }}
        </h3>
        <div class="bg-black/40 p-6 rounded border border-gray-800 min-h-[100px]">
            @if(!$team)
                <p class="text-gray-500 text-xs font-mono italic">Únete a un equipo para acceder al arsenal compartido.</p>
            @elseif($teamInventory->count() > 0)
                <ul class="flex gap-4 flex-wrap">
                    @foreach($teamInventory as $invItem)
                        @if($invItem->quantity > 0 && $invItem->item)
                            <li class="bg-gray-800 px-4 py-2 rounded text-sm text-gray-300 border border-gray-600 flex items-center gap-3 shadow-md group">
                                <span class="text-lg">
                                    @if(Str::contains($invItem->item->code, 'radar')) 📡
                                    @elseif(Str::contains($invItem->item->code, 'attack')) ⚔️
                                    @elseif(Str::contains($invItem->item->code, 'defense')) 🛡️
                                    @else 📦 @endif
                                </span>
                                <span class="text-white font-bold">{{ $invItem->item->name }}</span>
                                <span class="bg-cyan-900/50 text-cyan-200 px-2 py-0.5 rounded text-xs font-mono border border-cyan-700">x{{ $invItem->quantity }}</span>

                                @if($invItem->item->code == 'intel_radar_zone')
                                    @if($isCaptain)
                                        <button onclick="openRadarModal()" class="bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold py-2 px-4 rounded uppercase tracking-wider shadow-[0_0_10px_blue] flex items-center gap-2 ml-2">
                                            ESCANEAR
                                        </button>
                                    @endif
                                @elseif($invItem->item->code == 'fortify_zone')
                                    @if($isCaptain && $ownZones->count() > 0)
                                        <form action="{{ route('market.use_zone_effect') }}" method="POST" class="flex items-center gap-2 ml-2">
                                            @csrf
                                            <input type="hidden" name="effect_type" value="fortify">
                                            <select name="zone_slug" class="bg-black border border-cyan-600 text-white text-xs px-2 py-1.5 rounded">
                                                @foreach($ownZones as $oz)
                                                    <option value="{{ $oz->slug }}">{{ $oz->name }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="bg-cyan-600 hover:bg-cyan-500 text-black text-xs font-bold py-1.5 px-3 rounded uppercase">
                                                FORTIFICAR
                                            </button>
                                        </form>
                                    @endif
                                @elseif($invItem->item->code == 'jammer_zone')
                                    @if($isCaptain)
                                        <form action="{{ route('market.use_zone_effect') }}" method="POST" class="flex items-center gap-2 ml-2">
                                            @csrf
                                            <input type="hidden" name="effect_type" value="jammer">
                                            <select name="zone_slug" class="bg-black border border-purple-600 text-white text-xs px-2 py-1.5 rounded">
                                                @foreach($zones as $z)
                                                    <option value="{{ $z->slug }}">{{ $z->name }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="bg-purple-600 hover:bg-purple-500 text-white text-xs font-bold py-1.5 px-3 rounded uppercase">
                                                JAMMER
                                            </button>
                                        </form>
                                    @endif
                                @elseif($invItem->item->code == 'blitz_deploy')
                                    <form action="{{ route('market.use_blitz') }}" method="POST" class="flex items-center gap-2 ml-2">
                                        @csrf
                                        <select name="zone_slug" class="bg-black border border-yellow-600 text-white text-xs px-2 py-1.5 rounded">
                                            @foreach($enemyZones as $ez)
                                                <option value="{{ $ez->slug }}">{{ $ez->name }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="bg-yellow-500 hover:bg-yellow-400 text-black text-xs font-bold py-1.5 px-3 rounded uppercase">
                                            ⚡ ATACAR YA
                                        </button>
                                    </form>
                                @else
                                    @if($isCaptain)
                                        <form action="{{ route('market.activate') }}" method="POST" class="ml-2">
                                            @csrf
                                            <input type="hidden" name="inventory_id" value="{{ $invItem->id }}">
                                            <button type="submit" class="bg-green-600 hover:bg-green-500 text-white text-xs font-bold py-2 px-4 rounded uppercase tracking-wider shadow-[0_0_10px_green]">
                                                ACTIVAR
                                            </button>
                                        </form>
                                    @endif
                                @endif
                            </li>
                        @endif
                    @endforeach
                </ul>
            @else
                <p class="text-gray-600 italic text-sm text-center py-4">Inventario vacío. Compra suministros para obtener ventaja táctica.</p>
            @endif
        </div>
    </div>

    {{-- LOGROS PERMANENTES DE CONQUISTA --}}
    @if(!empty($achievements))
        <div class="mt-12 border-t border-gray-800 pt-8 text-left">
            <h3 class="text-xl text-gray-400 font-bold mb-4 uppercase tracking-widest">🏅 LOGROS DE CONQUISTA</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($achievements as $ach)
                    <div class="p-4 rounded border {{ $ach['unlocked'] ? 'bg-yellow-900/20 border-yellow-500/50' : 'bg-black/40 border-gray-800 opacity-60' }} flex items-start gap-3">
                        <span class="text-2xl {{ $ach['unlocked'] ? '' : 'grayscale' }}">{{ $ach['icon'] }}</span>
                        <div>
                            <p class="text-xs font-bold {{ $ach['unlocked'] ? 'text-yellow-300' : 'text-gray-400' }}">{{ $ach['title'] }}</p>
                            <p class="text-[10px] text-gray-400 font-mono mt-0.5">{{ $ach['desc'] }}</p>
                            @if($ach['unlocked'])
                                <span class="inline-block mt-1 text-[9px] font-mono text-green-400">✓ DESBLOQUEADO</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

</div>

{{-- MODAL DEL RADAR --}}
<div id="radar-modal" class="fixed inset-0 bg-black/95 z-50 hidden flex items-center justify-center backdrop-blur-sm p-4">
    <div class="bg-gray-900 border-2 border-blue-500 w-full max-w-md p-6 rounded-lg shadow-[0_0_50px_rgba(59,130,246,0.5)] relative">
        <h3 class="text-2xl text-blue-400 font-bold mb-4 uppercase flex items-center gap-2">
            <span class="animate-pulse">📡</span> Satélite Espía
        </h3>
        <p class="text-gray-400 text-sm mb-6">Selecciona una zona para interceptar las comunicaciones enemigas y revelar sus fuerzas.</p>
        <div class="mb-6">
            <label class="block text-blue-300 text-xs font-bold mb-2 uppercase">Zona Objetivo</label>
            <select id="radar-zone-select" class="w-full bg-black border border-blue-600 text-white p-3 rounded focus:outline-none focus:shadow-[0_0_15px_blue]">
                @foreach($zones as $zone)
                    <option value="{{ $zone->slug }}">{{ $zone->name }}</option>
                @endforeach
            </select>
        </div>
        <div id="radar-results" class="hidden mb-6 bg-black/50 p-4 border border-blue-500/30 rounded max-h-60 overflow-y-auto">
            <h4 class="text-xs text-gray-500 uppercase mb-2 border-b border-gray-700 pb-1">Informe de Inteligencia:</h4>
            <div id="radar-stats-list" class="space-y-2 text-sm"></div>
        </div>
        <div class="flex gap-4">
            <button onclick="scanZone()" id="btn-scan" class="flex-1 bg-blue-600 hover:bg-blue-500 text-white font-bold py-3 rounded uppercase tracking-widest shadow-lg transition-all">INICIAR ESCANEO</button>
            <button onclick="closeRadarModal()" id="btn-close-modal" class="px-4 py-3 text-gray-400 hover:text-white border border-gray-700 rounded uppercase text-xs font-bold transition-colors">CANCELAR</button>
        </div>
    </div>
</div>

{{-- MODAL WORDLE --}}
<div id="wordle-modal" class="fixed inset-0 bg-black/95 z-[60] hidden flex items-center justify-center backdrop-blur-md p-4">
    <div class="bg-gray-900 border-2 border-cyan-500 w-full max-w-lg p-6 rounded-lg shadow-[0_0_50px_rgba(6,182,212,0.3)] relative overflow-y-auto max-h-[90vh]">
        <button onclick="closeWordle()" class="absolute top-4 right-4 text-gray-500 hover:text-white z-10">✕</button>

        <h3 class="text-2xl text-cyan-400 font-bold mb-2 uppercase text-center">Protocolo de Desencriptación</h3>

        {{-- Contenedor dinámico para el juego o mensajes --}}
        <div id="wordle-game-container">
            <p id="wordle-status-msg" class="text-gray-500 text-xs text-center mb-6 uppercase tracking-widest">Adivina la palabra para obtener fondos extra</p>

            <div id="wordle-grid" class="grid gap-2 mb-6 justify-center"></div>

            {{-- Input invisible para disparar el teclado en móviles --}}
            <input type="text" id="wordle-mobile-input"
                style="opacity: 0; position: absolute; z-index: -1; left: -9999px;"
                autocapitalize="none" autocomplete="off" spellcheck="false">

            <div id="wordle-keyboard" class="flex flex-wrap gap-1 justify-center mt-4"></div>
        </div>

        {{-- PANEL DE EDITOR/ADMIN --}}
        @if($canManageWordle)
        <div class="mt-8 pt-6 border-t border-gray-800">
            <h4 class="text-yellow-500 text-xs font-bold mb-3 uppercase flex items-center gap-2">
                <span>⚙️</span> CONFIGURACIÓN DE FRECUENCIAS
            </h4>

            <form action="{{ route('market.wordle.store') }}" method="POST" class="flex flex-col gap-2 mb-6">
                @csrf
                <div class="flex gap-2">
                    <input type="text" name="word" placeholder="PALABRA" required class="bg-black border border-gray-700 text-white p-2 rounded text-xs flex-1 uppercase font-mono">
                    <input type="date" name="date" value="{{ date('Y-m-d') }}" required class="bg-black border border-gray-700 text-white p-2 rounded text-xs flex-1">
                </div>
                <button type="submit" class="bg-yellow-600 hover:bg-yellow-500 text-black font-bold py-2 rounded text-xs uppercase transition-colors">
                    PROGRAMAR TRANSMISIÓN
                </button>
            </form>

            {{-- Lista de próximas palabras con Desplegable --}}
            <div class="mt-4">
                <details class="group border border-gray-800 rounded bg-black/20 overflow-hidden">
                    <summary class="flex justify-between items-center p-3 cursor-pointer hover:bg-gray-800/50 transition-colors list-none">
                        <span class="text-[10px] text-gray-400 uppercase font-bold tracking-widest flex items-center gap-2">
                            <i class="fas fa-database text-yellow-600"></i> Ver Buffer de Frecuencias
                        </span>
                        {{-- Icono que rota al abrir --}}
                        <span class="text-gray-500 transition-transform group-open:rotate-180">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </span>
                    </summary>

                    <div class="p-3 pt-0 space-y-2 max-h-48 overflow-y-auto custom-scrollbar border-t border-gray-800">
                        @forelse($upcomingWords as $w)
                            <div class="flex justify-between items-center bg-black/40 p-2 rounded border border-gray-800 group/item hover:border-yellow-500/30 transition-colors">
                                <div class="flex flex-col">
                                    <span class="text-[9px] text-yellow-600 font-mono">{{ \Carbon\Carbon::parse($w->scheduled_for)->format('d/m/Y') }}</span>
                                    <span class="text-xs text-white font-bold tracking-widest uppercase">{{ $w->word }}</span>
                                </div>

                                <form action="{{ route('market.wordle.delete', $w->id) }}" method="POST" onsubmit="return confirm('¿Eliminar esta palabra?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-gray-600 hover:text-red-500 transition-colors">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </div>
                        @empty
                            <p class="text-[10px] text-gray-600 italic text-center py-4 uppercase tracking-tighter">
                                Sin transmisiones programadas
                            </p>
                        @endforelse
                    </div>
                </details>
            </div>
        </div>
        @endif
    </div>
</div>

{{-- SCRIPT: LÓGICA RADAR --}}
<script>
    let reloadOnClose = false;
    function openRadarModal() {
        reloadOnClose = false;
        document.getElementById('radar-modal').classList.remove('hidden');
        document.getElementById('radar-results').classList.add('hidden');
        const btn = document.getElementById('btn-scan');
        btn.disabled = false; btn.innerText = "INICIAR ESCANEO"; btn.className = "flex-1 bg-blue-600 hover:bg-blue-500 text-white font-bold py-3 rounded uppercase tracking-widest shadow-lg transition-all";
        const closeBtn = document.getElementById('btn-close-modal');
        closeBtn.innerText = "CANCELAR"; closeBtn.className = "px-4 py-3 text-gray-400 hover:text-white border border-gray-700 rounded uppercase text-xs font-bold transition-colors";
    }
    function closeRadarModal() {
        document.getElementById('radar-modal').classList.add('hidden');
        if (reloadOnClose) { window.location.reload(); }
    }
    function scanZone() {
        const zoneSlug = document.getElementById('radar-zone-select').value;
        const btn = document.getElementById('btn-scan');
        const list = document.getElementById('radar-stats-list');
        const results = document.getElementById('radar-results');
        const closeBtn = document.getElementById('btn-close-modal');
        btn.disabled = true; btn.innerText = "INTERCEPTANDO SEÑAL...";
        fetch("{{ route('market.use_radar') }}", {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: JSON.stringify({ zone_slug: zoneSlug })
        })
        .then(r => r.json())
        .then(data => {
            if(data.success) {
                reloadOnClose = true;
                results.classList.remove('hidden');
                list.innerHTML = '';
                if(data.data.length === 0) {
                    list.innerHTML = '<p class="text-gray-500 italic text-center">📡 No se detectan señales enemigas (0 votos).</p>';
                } else {
                    data.data.forEach(stat => {
                        list.innerHTML += `<div class="mb-2"><div class="flex justify-between items-center"><span class="font-bold" style="color:${stat.color}">${stat.name}</span><span class="text-white font-mono">${stat.total_votes} Votos</span></div><div class="w-full h-1 bg-gray-800 rounded mt-1 mb-2"><div class="h-full rounded" style="width: 100%; background-color: ${stat.color}; opacity: 0.5"></div></div></div>`;
                    });
                }
                btn.innerText = "ESCANEO COMPLETADO"; btn.className = "flex-1 bg-gray-700 text-gray-500 font-bold py-3 rounded uppercase tracking-widest cursor-not-allowed border border-gray-600";
                closeBtn.innerText = "CERRAR Y ACTUALIZAR"; closeBtn.className = "px-4 py-3 bg-green-700 hover:bg-green-600 text-white border border-green-500 rounded uppercase text-xs font-bold transition-colors shadow-lg";
            } else { alert(data.error); btn.disabled = false; btn.innerText = "REINTENTAR"; }
        })
        .catch(err => { console.error(err); btn.innerText = "ERROR DE CONEXIÓN"; btn.classList.add('bg-red-900'); });
    }
</script>

{{-- SCRIPT: LÓGICA DE LA RULETA --}}
<script>
    function spinRoulette() {
        const btn = document.getElementById('btn-spin');
        const originalText = btn.innerText;
        btn.disabled = true; btn.classList.remove('from-purple-700', 'to-pink-600', 'animate-pulse'); btn.classList.add('bg-gray-700', 'cursor-not-allowed'); btn.innerText = "HACKEANDO...";
        fetch("{{ route('market.spin') }}", {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Content-Type': 'application/json' }
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                btn.classList.replace('bg-gray-700', 'bg-green-600'); btn.innerText = "¡PREMIO!";
                alert("🎰 RESULTADO DEL GIRO:\n\n" + data.message + "\n\n💰 Nuevo Saldo: " + data.new_balance);
                document.getElementById('user-coins').innerText = data.new_balance;
                setTimeout(() => { btn.style.display = 'none'; }, 1000);
            } else {
                alert(data.error); btn.innerText = originalText; btn.disabled = false; btn.classList.remove('bg-gray-700', 'cursor-not-allowed'); btn.classList.add('bg-gradient-to-r', 'from-purple-700', 'to-pink-600', 'animate-pulse');
            }
        })
        .catch(error => { console.error('Error:', error); btn.innerText = "ERROR DE CONEXIÓN"; btn.classList.add('bg-red-600'); });
    }
</script>

{{-- SCRIPT: FRASES DEL INTENDENTE L.G.R.T. --}}
<script>
    document.addEventListener("DOMContentLoaded", function() {

        const quotes = [
            // --- GENÉRICAS ---
            "Nada es gratis en el Distrito, camarada. Vuelve con crédito.",
            "Tengo suministros frescos. No preguntes de qué camión 'cayeron'.",
            "La información es poder, pero el poder cuesta Lagartos.",
            "¿Ese equipo es reglamentario? No me importa, mientras pagues.",
            "He visto imperios caer por falta de munición. No seas el siguiente.",
            "Si vienes a regatear, te has equivocado de ventanilla.",
            "¿Kaw? No he oído ese nombre en varios siglos.",

            // --- MADRID ---
            "Dicen que en Madrid no hay playa, pero con este arsenal te monto una costa.",
            "Aquí el agua del grifo es la mejor, pero mi munición sabe a gloria.",
            "Tengo más tráfico en mis servidores que la M-30 en hora punta.",

            // --- CATALUÑA (Barcelona) ---
            "Si vienes de Barna, tranquilo: aquí la 'pela' es pela, pero se invierte bien.",
            "No acepto pagos a plazos ni 'seny'. Solo Lagartos al contado.",
            "Cobro por respirar, como en la zona turística, pero al menos te doy protección.",

            // --- ANDALUCÍA (Sevilla/Málaga) ---
            "Tengo explosivos con más peligro que un sevillano a 45 grados a la sombra.",
            "Ni una Cruzcampo helada entra tan bien como este escudo táctico.",
            "No me cuentes chistes, mi arma, que aquí venimos a la guerra.",
            "Illo pisha, si no compras na fuera de aquí.",

            // --- VALENCIA ---
            "Esto pega más fuerte que una mascletà final. Pólvora de la buena.",
            "Aquí no hay paella con cosas, solo destrucción pura y dura.",
            "¿La Ruta del Bakalao? Eso era un juego de niños comparado con este mercado.",

            // --- GALICIA ---
            "Material fresco de las Rías. No preguntes si vino en lancha o en camión.",
            "¿Va a subir o a bajar el precio? Depende... de si me caes bien.",
            "Tengo cosas que te harán ver meigas donde no las hay.",

            // --- PAÍS VASCO (Bilbao) ---
            "Para los de Bilbao no tengo armas normales, tengo artillería pesada. Lo otro se os rompe.",
            "Aquí se levantan piedras y se levantan imperios. Tú solo pagas.",
            "Esto corta mejor que el viento en la Concha un día de tormenta.",

            // --- MURCIA ---
            "¿Murcia? Creía que era una leyenda urbana... pero tu dinero parece real.",
            "Acho, pijo, cómprame algo o lárgate, que tengo prisa.",
            "Tengo limones y granadas de mano. Ambas cosas escuecen.",

            // --- OTRAS REGIONES ---
            "Tengo cuchillos más afilados que el cierzo de Zaragoza.",
            "Si eres de Canarias, lo siento: aquí no aplicamos el descuento de residente.",
            "Más duro que una cabeza de extremeño. Garantizado.",
            "Esta zona está desértica, aunque no tanto como Castilla La Mancha antes del colapso.",
            "Esto te dejará más doblado que la cuesta de enero."
        ];
        // Seleccionar frase aleatoria
        const randomQuote = quotes[Math.floor(Math.random() * quotes.length)];

        // Efecto simple de escritura o inserción directa
        document.getElementById('lgrt-quote').innerText = '"' + randomQuote + '"';
    });
</script>

{{-- SCRIPT: WORDLE (COMPLETO Y OPTIMIZADO PARA MÓVILES) --}}
<script>
    let targetWord = "{{ $todayWord->word ?? '' }}";
    let attemptsLimit = targetWord.length;
    let currentAttempt = 0;
    let currentGuess = "";
    let gameOver = false;
    let alreadyWon = {{ $alreadyWon ? 'true' : 'false' }};
    let isEditor = {{ $canManageWordle ? 'true' : 'false' }};

    // Referencia al input invisible para móviles
    const mobileInput = document.getElementById('wordle-mobile-input');

    function openWordle() {
        const grid = document.getElementById('wordle-grid');
        const statusMsg = document.getElementById('wordle-status-msg');
        const keyboard = document.getElementById('wordle-keyboard');

        document.getElementById('wordle-modal').classList.remove('hidden');

        // CASO 1: YA HA GANADO HOY
        if (alreadyWon) {
            gameOver = true;
            grid.innerHTML = `
                <div class="text-center p-8 border border-green-500/30 bg-green-900/10 rounded my-4">
                    <p class="text-green-400 font-bold uppercase tracking-widest">SISTEMA VULNERADO</p>
                    <p class="text-gray-500 text-xs mt-2 italic">La recompensa diaria ya ha sido transferida a tu cuenta.</p>
                    <span class="text-4xl mt-4 block">🔓</span>
                </div>`;
            statusMsg.innerText = "ACCESO COMPLETADO";
            keyboard.innerHTML = "";
            return;
        }

        // CASO 2: NO HAY PALABRA PARA HOY
        if (!targetWord) {
            grid.innerHTML = `
                <div class="text-center p-8 border border-yellow-500/30 bg-yellow-900/10 rounded my-4">
                    <p class="text-yellow-500 font-bold animate-pulse">📡 BUSCANDO TRANSMISIÓN...</p>
                    <p class="text-gray-500 text-[10px] mt-2 uppercase">Frecuencia diaria no actualizada en el satélite.</p>
                </div>`;
            statusMsg.innerText = "ERROR DE SEÑAL";
            keyboard.innerHTML = "";
            return;
        }

        // CASO 3: JUEGO NORMAL
        statusMsg.innerText = "Adivina la palabra para obtener fondos extra";
        initGrid();

        // Enfocar automáticamente el input para móviles (si el navegador lo permite)
        setTimeout(() => {
            if(!gameOver) mobileInput.focus();
        }, 500);
    }

    function closeWordle() {
        document.getElementById('wordle-modal').classList.add('hidden');
    }

    // --- LÓGICA DE INPUT (MÓVIL Y ESCRITORIO) ---

    // Al tocar el grid, forzar foco en el input invisible
    function focusMobileInput() {
        if (!gameOver) mobileInput.focus();
    }

    // Añadir listener al grid para que al hacer clic se abra el teclado
    document.addEventListener('DOMContentLoaded', () => {
        const gridElement = document.getElementById('wordle-grid');
        if(gridElement) {
            gridElement.addEventListener('click', focusMobileInput);
        }
    });

    // 1. Evento 'input' para móviles (más fiable que keydown)
    mobileInput.addEventListener('input', (e) => {
        if(gameOver) return;

        // Si hay datos (letra escrita)
        if (e.data) {
            handleInput(e.data);
            mobileInput.value = ""; // Limpiar input
        }
        // Si el evento input se dispara sin data pero el value cambió (a veces pasa en Android al borrar)
        else if (e.inputType === 'deleteContentBackward') {
             handleInput('Backspace');
        }
    });

    // 2. Evento 'keydown' para teclas especiales en móvil (Enter/Backspace) y escritorio
    // Nota: En móviles modernos, a veces Backspace no dispara keydown, por eso el 'input' handler arriba ayuda.
    mobileInput.addEventListener('keydown', (e) => {
        if (e.key === 'Backspace' || e.key === 'Enter') {
            handleInput(e.key);
        }
    });

    // 3. Evento 'keydown' global para escritorio
    document.addEventListener('keydown', (e) => {
        if (document.getElementById('wordle-modal').classList.contains('hidden') || gameOver) return;

        // Si el foco no está en el input invisible, enviarlo allí o procesar aquí
        // Para evitar duplicados, solo procesamos si NO viene del input invisible (que ya tiene su listener)
        if (e.target !== mobileInput) {
            handleInput(e.key);
            mobileInput.focus(); // Mantener foco
        }
    });

    // Lógica centralizada de entrada
    function handleInput(key) {
        if (gameOver) return;

        if (key === 'Enter') {
            submitGuess();
        } else if (key === 'Backspace') {
            currentGuess = currentGuess.slice(0, -1);
            updateView();
        } else if (key.length === 1 && /^[a-zñA-ZÑ]$/.test(key) && currentGuess.length < targetWord.length) {
            currentGuess += normalizeText(key);
            updateView();
        }
    }

    function normalizeText(text) {
        return text.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toUpperCase();
    }

    function initGrid() {
        const grid = document.getElementById('wordle-grid');
        grid.innerHTML = "";
        grid.style.gridTemplateColumns = `repeat(${targetWord.length}, minmax(0, 1fr))`;

        for (let i = 0; i < attemptsLimit * targetWord.length; i++) {
            const box = document.createElement('div');
            box.className = "w-10 h-10 md:w-12 md:h-12 border-2 border-gray-800 flex items-center justify-center text-xl font-bold text-white transition-all duration-500 uppercase font-mono select-none"; // select-none evita selección de texto al tocar
            box.id = "box-" + i;
            grid.appendChild(box);
        }
    }

    function updateView() {
        for (let i = 0; i < targetWord.length; i++) {
            const box = document.getElementById(`box-${(currentAttempt * targetWord.length) + i}`);
            box.innerText = currentGuess[i] || "";
            box.classList.toggle('border-cyan-500', !!currentGuess[i]);
        }
    }

    function submitGuess() {
        if (currentGuess.length !== targetWord.length) return;

        const rowStart = currentAttempt * targetWord.length;
        let tempTarget = targetWord.split('');
        let results = new Array(targetWord.length).fill('absent');

        // Primero: Verdes (Correctos)
        for (let i = 0; i < targetWord.length; i++) {
            if (currentGuess[i] === targetWord[i]) {
                results[i] = 'correct';
                tempTarget[i] = null;
                const box = document.getElementById(`box-${rowStart + i}`);
                box.classList.add('bg-green-600', 'border-green-600');
            }
        }

        // Segundo: Amarillos (Presentes)
        for (let i = 0; i < targetWord.length; i++) {
            if (results[i] !== 'correct' && tempTarget.includes(currentGuess[i])) {
                results[i] = 'present';
                tempTarget[tempTarget.indexOf(currentGuess[i])] = null;
                const box = document.getElementById(`box-${rowStart + i}`);
                box.classList.add('bg-yellow-600', 'border-yellow-600');
            } else if (results[i] === 'absent') {
                const box = document.getElementById(`box-${rowStart + i}`);
                box.classList.add('bg-gray-800', 'border-gray-800');
            }
        }

        if (currentGuess === targetWord) {
            gameOver = true;
            fetch("{{ route('market.wordle.win') }}", { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } })
            .then(r => r.json()).then(data => alert("¡SISTEMA HACKEADO! " + data.message));
        } else {
            currentAttempt++;
            currentGuess = "";
            if (currentAttempt >= attemptsLimit) {
                gameOver = true;
                alert("CONEXIÓN PERDIDA. La palabra era: " + targetWord);
            }
        }
    }
</script>
@endsection
