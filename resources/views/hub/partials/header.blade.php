<header class="bg-gray-900 border-b border-gray-800 p-4 flex justify-between items-center z-10 shadow-md">
    <div class="font-bold text-xl neon-text tracking-widest font-mono">SBBL HUB</div>
    @auth
        <div class="flex items-center gap-2">
            <button id="btnPushToggle" type="button" onclick="togglePushNotifications()" title="Activar o desactivar avisos de torneos" class="text-xs text-gray-400 font-bold border border-gray-700 px-2.5 py-1 rounded-full bg-gray-800 shadow-inner hover:text-cyan-400 hover:border-cyan-500 transition-colors focus:outline-none active:scale-95 flex items-center gap-1.5">
                <i id="pushToggleIcon" class="fas fa-bell-slash text-gray-500"></i>
                <span id="pushToggleLabel" class="hidden sm:inline">AVISOS OFF</span>
            </button>
            <button onclick="abrirPerfil('{{ Auth::user()->id }}')" class="text-xs text-gray-400 font-bold border border-gray-700 px-3 py-1 rounded-full bg-gray-800 shadow-inner hover:text-cyan-400 hover:border-cyan-500 transition-colors focus:outline-none active:scale-95">
                <i class="fas fa-user text-cyan-400 mr-1"></i> {{ strtoupper(Auth::user()->name) }}
            </button>
        </div>
    @endauth
</header>