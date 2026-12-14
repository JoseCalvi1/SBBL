<template>
    <div class="fantasy-app-container" :class="'theme-' + (cosmetics.theme || 'default')">

        <transition name="slide-down">
            <div v-if="toast.show" class="cyber-toast" :class="toast.type">
                <span class="toast-icon" v-if="toast.type === 'success'">✅</span>
                <span class="toast-icon" v-if="toast.type === 'error'">❌</span>
                <span class="toast-icon" v-if="toast.type === 'info'">ℹ️</span>
                {{ toast.message }}
            </div>
        </transition>

        <div v-if="confirmDialog.show" class="cyber-modal-overlay" style="z-index: 4000;">
            <div class="cyber-modal-content" style="border-top-color: #f2a900; text-align: center;">
                <h3 style="color: #f2a900; margin-bottom: 15px; font-family: 'Share Tech Mono';">// CONFIRMAR ACCIÓN</h3>
                <p style="color: #fff; margin-bottom: 25px;">{{ confirmDialog.message }}</p>
                <div style="display: flex; gap: 10px; justify-content: center;">
                    <button @click="closeConfirm" class="modal-action-btn" style="background: transparent; border: 1px solid #c5c6c7; color: #c5c6c7; flex: 1;">CANCELAR</button>
                    <button @click="executeConfirm" class="modal-action-btn" style="background: #f2a900; color: #000; flex: 1;">PROCEDER</button>
                </div>
            </div>
        </div>

        <header class="cyber-header">
            <div class="header-top">
                <h2 class="cyber-title">FANTASY // <span class="neon-text">SBBL</span></h2>
                <div class="status-bar">
                    <span v-if="cosmetics.sponsor_badge" style="color: #f2a900; margin-right: 8px; font-weight: bold;">{{ cosmetics.sponsor_badge }}</span>
                    <span class="status-dot"></span> CONECTADO
                </div>
            </div>

            <div class="hud-stats">
                <div class="stat-box coins">
                    <span class="stat-label">CRÉDITOS</span>
                    <div class="stat-value">
                        <span class="coin-icon" style="margin-right: 2px;">⟠</span>
                        {{ (wallet.coins || 0).toLocaleString() }}
                    </div>
                </div>
                <div class="stat-box gems">
                    <span class="stat-label">GEMAS</span>
                    <div class="stat-value"><span class="icon">💎</span> {{ (wallet.gems || 0).toLocaleString() }}</div>
                </div>
                <div class="stat-box points">
                    <span class="stat-label">PUNTOS</span>
                    <div class="stat-value"><span class="icon">🏆</span> {{ (totalPoints || 0).toLocaleString() }}</div>
                </div>
            </div>
        </header>

        <div v-if="currentView === 'home'" class="home-view">
            <div class="cyber-zone" style="text-align: center; border-top: 3px solid #f2a900;">
                <h2 class="neon-text" style="font-size: 1.8rem; margin-bottom: 5px;">CENTRO DE MANDO</h2>
                <p style="color: #c5c6c7; font-size: 0.9rem;">Bienvenido al terminal de Sponsor.</p>
            </div>

            <div v-if="lastRoundSummary" class="cyber-zone" style="margin-top: 12px; padding: 14px; border-left: 4px solid #00ffcc;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                    <span style="font-family: 'Share Tech Mono'; font-size: 0.72rem; color: #00ffcc;">⚡ ÚLTIMA JORNADA PUNTUADA</span>
                    <span style="font-family: 'Share Tech Mono'; font-size: 0.72rem; color: #c5c6c7;">{{ lastRoundSummary.date }}</span>
                </div>
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <div style="color: #fff; font-weight: bold; font-size: 1rem;">{{ lastRoundSummary.event_name }}</div>
                        <div v-if="lastRoundSummary.mvp_name" style="color: #f2a900; font-size: 0.78rem; font-family: 'Share Tech Mono';">
                            🏆 MVP Torneo: {{ lastRoundSummary.mvp_name }} ({{ lastRoundSummary.mvp_points }} pts)
                        </div>
                        <div v-if="lastRoundSummary.my_best_starter" style="color: #66fcf1; font-size: 0.75rem; font-family: 'Share Tech Mono';">
                            ⭐ Tu mejor titular: {{ lastRoundSummary.my_best_starter }} <span v-if="lastRoundSummary.my_best_starter_captain">👑</span>
                        </div>
                    </div>
                    <div style="font-size: 1.4rem; font-weight: bold; color: #00ffcc; font-family: 'Share Tech Mono';">+{{ lastRoundSummary.total_points }} PTS</div>
                </div>
            </div>

            <div v-if="weeklyDuel" class="cyber-zone" style="margin-top: 12px; padding: 14px; border-left: 4px solid #e0129a;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                    <span style="font-family: 'Share Tech Mono'; font-size: 0.75rem; color: #e0129a;">⚔️ DUELO 1v1 SEMANAL ({{ weeklyDuel.week_key }})</span>
                    <span style="font-family: 'Share Tech Mono'; font-size: 0.72rem; color: #f2a900;">🔥 Racha: {{ weeklyDuel.my_streak }} · V: {{ weeklyDuel.my_wins }}</span>
                </div>
                <div style="display: flex; justify-content: space-between; align-items: center; background: rgba(0,0,0,0.45); padding: 10px 12px; border-radius: 6px;">
                    <div style="text-align: center; flex: 1;">
                        <div style="font-size: 0.75rem; color: #66fcf1; font-family: 'Share Tech Mono';">TÚ</div>
                        <div style="font-size: 1.6rem; font-weight: bold; color: #fff;">{{ weeklyDuel.my_points }}</div>
                    </div>
                    <div style="font-weight: bold; color: #e0129a; padding: 0 10px; font-family: 'Share Tech Mono';">VS</div>
                    <div style="text-align: center; flex: 1;">
                        <div style="font-size: 0.75rem; color: #f2a900; font-family: 'Share Tech Mono'; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ weeklyDuel.opponent_name }}</div>
                        <div style="font-size: 1.6rem; font-weight: bold; color: #fff;">{{ weeklyDuel.opponent_points }}</div>
                    </div>
                </div>
                <div style="text-align: center; margin-top: 6px; font-size: 0.72rem; color: #c5c6c7; font-family: 'Share Tech Mono';">
                    Premio victoria: +{{ weeklyDuel.reward_coins }} ⟠ y +20 💎 (se resuelve el lunes)
                </div>
            </div>

            <div class="quick-actions" style="display: flex; gap: 10px; flex-wrap: wrap; margin-top: 12px;">
                <button @click="changeView('roster')" class="cyber-btn-save" style="flex: 1; min-width: 45%; padding: 12px; font-size: 0.9rem; clip-path: none; border-radius: 4px;">IR AL EQUIPO</button>
                <button @click="changeView('gacha')" class="cyber-btn-save" style="flex: 1; min-width: 45%; padding: 12px; font-size: 0.9rem; background: #e0129a; color: white; clip-path: none; border-radius: 4px;">ABRIR SOBRES</button>
                <button @click="changeView('achievements')" class="cyber-btn-save" style="flex: 1; min-width: 45%; padding: 12px; font-size: 0.9rem; background: #1f2833; border: 1px solid #f2a900; color: #f2a900; clip-path: none; border-radius: 4px;">🎯 MISIONES / LOGROS</button>
                <button @click="changeView('paypal_shop')" class="cyber-btn-save" style="flex: 1; min-width: 45%; padding: 12px; font-size: 0.9rem; background: #1f2833; border: 1px solid #00ffcc; color: #00ffcc; clip-path: none; border-radius: 4px;">✨ COSMÉTICOS / BOTE</button>
                <button @click="changeView('history')" class="cyber-btn-save" style="flex: 100%; padding: 12px; font-size: 0.9rem; background: transparent; border: 1px solid #45a29e; color: #45a29e; clip-path: none; border-radius: 4px;">◷ VER MI HISTORIAL</button>
            </div>
        </div>

        <div v-if="currentView === 'achievements'" class="home-view">
            <h2 class="cyber-title" style="text-align: center; margin-bottom: 10px; color: #00ffcc;">// MISIONES SEMANALES ({{ weeklyMissionsWeek }})</h2>
            <p style="text-align: center; color: #c5c6c7; font-size: 0.78rem; margin-bottom: 14px;">Se reinician automáticamente cada lunes.</p>
            <div style="display: flex; flex-direction: column; gap: 10px; margin-bottom: 24px;">
                <div v-for="m in weeklyMissions" :key="m.key" class="cyber-zone" style="padding: 12px; border-left: 4px solid;" :style="{ borderLeftColor: m.claimed ? '#45a29e' : (m.can_claim ? '#00ffcc' : '#e0129a') }">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px;">
                        <div>
                            <div style="color: #fff; font-weight: bold; font-size: 0.95rem;">🎯 {{ m.title }}</div>
                            <div style="color: #c5c6c7; font-size: 0.78rem;">{{ m.description }}</div>
                            <div style="color: #00ffcc; font-family: 'Share Tech Mono'; font-size: 0.75rem; margin-top: 4px;">
                                Premio: +{{ m.coins }} ⟠ · +{{ m.gems }} 💎 ({{ m.progress }}/{{ m.target }})
                            </div>
                        </div>
                        <button v-if="m.can_claim" @click="claimWeeklyMission(m.key)" class="modal-action-btn buy" style="white-space: nowrap;">RECLAMAR</button>
                        <span v-else-if="m.claimed" style="color: #45a29e; font-family: 'Share Tech Mono'; font-size: 0.75rem;">✔ COBRADA</span>
                        <span v-else style="color: #888; font-family: 'Share Tech Mono'; font-size: 0.75rem;">EN CURSO</span>
                    </div>
                </div>
            </div>

            <h2 class="cyber-title" style="text-align: center; margin-bottom: 15px; color: #f2a900;">// LOGROS PERMANENTES</h2>
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <div v-for="ach in achievements" :key="ach.key" class="cyber-zone" style="padding: 14px; border-left: 4px solid;" :style="{ borderLeftColor: ach.claimed ? '#45a29e' : (ach.can_claim ? '#00ffcc' : '#333') }">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px;">
                        <div>
                            <div style="color: #fff; font-weight: bold; font-size: 1rem;">{{ ach.title }}</div>
                            <div style="color: #c5c6c7; font-size: 0.8rem;">{{ ach.description }}</div>
                            <div style="color: #f2a900; font-family: 'Share Tech Mono'; font-size: 0.75rem; margin-top: 4px;">
                                Premio: +{{ ach.coins }} ⟠ · +{{ ach.gems }} 💎 ({{ ach.progress }}/{{ ach.target }})
                            </div>
                        </div>
                        <button v-if="ach.can_claim" @click="claimAchievement(ach.key)" class="modal-action-btn buy" style="white-space: nowrap;">RECLAMAR</button>
                        <span v-else-if="ach.claimed" style="color: #45a29e; font-family: 'Share Tech Mono'; font-size: 0.75rem;">✔ COBRADO</span>
                        <span v-else style="color: #666; font-family: 'Share Tech Mono'; font-size: 0.75rem;">EN CURSO</span>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="currentView === 'paypal_shop'" class="home-view">
            <h2 class="cyber-title" style="text-align: center; margin-bottom: 8px; color: #00ffcc;">// TIENDA COSMÉTICA Y BOTE</h2>
            <p style="text-align: center; color: #c5c6c7; font-size: 0.8rem; margin-bottom: 15px;">100% No Pay-to-Win: solo cosméticos, comodidad y apoyo directo a premios de la SBBL.</p>

            <div v-if="shopCatalog" class="cyber-zone" style="border-top: 3px solid #f2a900; margin-bottom: 15px;">
                <div style="display: flex; justify-content: space-between; font-family: 'Share Tech Mono'; font-size: 0.85rem; margin-bottom: 6px;">
                    <span style="color: #f2a900;">🏆 BOTE COMUNITARIO DE PREMIOS</span>
                    <span style="color: #fff; font-weight: bold;">{{ shopCatalog.community_pot.amount.toFixed(2) }} €</span>
                </div>
                <div style="height: 10px; background: #0b0c10; border-radius: 5px; overflow: hidden; border: 1px solid #333;">
                    <div :style="{ width: Math.min(100, (shopCatalog.community_pot.amount / shopCatalog.community_pot.goal) * 100) + '%', height: '100%', background: 'linear-gradient(90deg, #f2a900, #00ffcc)' }"></div>
                </div>
            </div>

            <div v-if="shopCatalog" class="cyber-zone" style="margin-bottom: 15px;">
                <h3 style="margin-top: 0; color: #66fcf1; font-size: 0.95rem;">🎨 PERSONALIZAR TERMINAL Y CARTAS</h3>
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <div>
                        <label style="font-size: 0.75rem; color: #c5c6c7;">TEMA DEL TERMINAL:</label>
                        <select class="cyber-select" style="width: 100%; margin-top: 4px;" :value="cosmetics.theme" @change="equipCosmetic('theme', $event.target.value)">
                            <option v-for="tKey in shopCatalog.owned_cosmetics.theme" :key="tKey" :value="tKey">{{ shopCatalog.cosmetic_labels.theme[tKey] || tKey }}</option>
                        </select>
                    </div>
                    <div>
                        <label style="font-size: 0.75rem; color: #c5c6c7;">MARCO DE CARTAS TITULARES:</label>
                        <select class="cyber-select" style="width: 100%; margin-top: 4px;" :value="cosmetics.card_frame" @change="equipCosmetic('card_frame', $event.target.value)">
                            <option v-for="fKey in shopCatalog.owned_cosmetics.card_frame" :key="fKey" :value="fKey">{{ shopCatalog.cosmetic_labels.card_frame[fKey] || fKey }}</option>
                        </select>
                    </div>
                    <div v-if="shopCatalog.owned_cosmetics.badge.length > 0">
                        <label style="font-size: 0.75rem; color: #c5c6c7;">EMBLEMA EN RANKING:</label>
                        <select class="cyber-select" style="width: 100%; margin-top: 4px;" @change="equipCosmetic('badge', $event.target.value)">
                            <option value="">Sin emblema</option>
                            <option v-for="bKey in shopCatalog.owned_cosmetics.badge" :key="bKey" :value="bKey" :selected="cosmetics.sponsor_badge === (shopCatalog.cosmetic_labels.badge[bKey] || bKey)">{{ shopCatalog.cosmetic_labels.badge[bKey] || bKey }}</option>
                        </select>
                    </div>
                </div>
            </div>

            <div v-if="shopCatalog" class="cyber-zone" style="margin-bottom: 15px; border-left: 3px solid #e0129a;">
                <h3 style="margin-top: 0; color: #e0129a; font-size: 0.95rem;">⚡ PASE DE TEMPORADA COSMÉTICO ({{ shopCatalog.season_pass.active ? 'ACTIVO' : 'BLOQUEADO' }})</h3>
                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <div v-for="tier in shopCatalog.season_pass.tiers" :key="tier.level" style="display: flex; justify-content: space-between; font-size: 0.8rem; padding: 6px 8px; background: rgba(0,0,0,0.35); border-radius: 4px;">
                        <span :style="{ color: tier.unlocked ? '#00ffcc' : '#c5c6c7' }">Nv.{{ tier.level }} ({{ tier.points_required }} pts) — {{ tier.label }}</span>
                        <span>{{ tier.unlocked ? '✅' : '🔒' }}</span>
                    </div>
                </div>
            </div>

            <div v-if="shopCatalog" style="display: flex; flex-direction: column; gap: 12px;">
                <div v-for="prod in shopCatalog.products" :key="prod.key" class="cyber-zone" style="padding: 14px;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 10px;">
                        <div>
                            <div style="color: #fff; font-weight: bold; font-size: 1rem;">{{ prod.title }}</div>
                            <div style="color: #c5c6c7; font-size: 0.8rem; margin: 4px 0;">{{ prod.description }}</div>
                        </div>
                        <div style="text-align: right; min-width: 90px;">
                            <div style="color: #f2a900; font-weight: bold; font-size: 1.1rem; margin-bottom: 6px;">{{ prod.price.toFixed(2) }} €</div>
                            <span v-if="prod.owned" style="color: #45a29e; font-family: 'Share Tech Mono'; font-size: 0.75rem;">✔ ADQUIRIDO</span>
                            <button v-else @click="openPayPalCheckout(prod)" class="modal-action-btn buy" style="width: 100%; font-size: 0.75rem;">APOYAR</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="selectedPayPalProduct" class="cyber-modal-overlay" @click.self="closePayPalCheckout" style="z-index: 3500;">
            <div class="cyber-modal-content" style="border-top-color: #00ffcc;">
                <button class="close-modal-btn" @click="closePayPalCheckout">X</button>
                <h3 style="color: #00ffcc; margin-top: 0;">{{ selectedPayPalProduct.title }}</h3>
                <p style="color: #c5c6c7; font-size: 0.85rem;">{{ selectedPayPalProduct.description }}</p>
                <p style="color: #f2a900; font-weight: bold; font-size: 1.2rem; text-align: center;">Total: {{ selectedPayPalProduct.price.toFixed(2) }} €</p>
                <div id="fantasy-paypal-buttons" style="margin-top: 15px; min-height: 50px;"></div>
                <p v-if="!shopCatalog?.paypal?.configured" style="color: #ff0055; font-size: 0.8rem; text-align: center;">PayPal no está configurado en este entorno.</p>
            </div>
        </div>

        <div v-if="currentView === 'history'" class="home-view">
            <h2 class="cyber-title" style="text-align: center; margin-bottom: 20px; color: #45a29e;">// REGISTRO DEL VAR</h2>

            <div v-if="cosmetics.has_qol_pro && proAnalytics" class="cyber-zone" style="margin-bottom: 18px; border-top: 3px solid #00ffcc;">
                <h3 style="margin-top: 0; color: #00ffcc; font-size: 0.95rem;">📊 ANALÍTICA PRO (ROI)</h3>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; font-family: 'Share Tech Mono'; font-size: 0.8rem; margin-bottom: 10px;">
                    <div style="background: rgba(0,0,0,0.4); padding: 8px; border-radius: 4px;">Valor Cartera: <strong style="color:#f2a900;">{{ proAnalytics.total_current_value }} ⟠</strong></div>
                    <div style="background: rgba(0,0,0,0.4); padding: 8px; border-radius: 4px;">ROI Total: <strong :style="{ color: proAnalytics.portfolio_roi_pct >= 0 ? '#00ffcc' : '#ff0055' }">{{ proAnalytics.portfolio_roi_pct }}%</strong></div>
                    <div style="background: rgba(0,0,0,0.4); padding: 8px; border-radius: 4px;">Media/Torneo: <strong style="color:#fff;">{{ proAnalytics.avg_points_event }} pts</strong></div>
                    <div style="background: rgba(0,0,0,0.4); padding: 8px; border-radius: 4px;">Media Top 10: <strong style="color:#66fcf1;">{{ proAnalytics.top10_avg_points }} pts</strong></div>
                </div>
            </div>
            <div v-else class="cyber-zone" style="margin-bottom: 18px; text-align: center; padding: 12px;">
                <span style="font-size: 0.8rem; color: #c5c6c7;">¿Quieres ver el ROI de tus fichajes y comparativa vs Top 10? </span>
                <button @click="changeView('paypal_shop')" style="background: none; border: none; color: #00ffcc; text-decoration: underline; cursor: pointer; font-weight: bold;">Ver Terminal QoL Pro</button>
            </div>
            <div v-if="historyData.length === 0" style="text-align: center; color: #c5c6c7; margin-top: 40px;"><p>Aún no has puntuado en ningún torneo.</p></div>
            <div v-else class="history-list">
                <div v-for="(record, index) in historyData" :key="index" class="cyber-zone history-card">
                    <div class="history-header">
                        <span class="history-date">📅 {{ record.date }}</span>
                        <span class="history-points">🏆 +{{ record.total_points }} PTS</span>
                    </div>
                    <div class="history-lineup">
                        <p style="font-size: 0.75rem; color: #45a29e; margin-bottom: 5px; font-family: 'Share Tech Mono';">FOTO FINISH DEL TORNEO:</p>
                        <ul>
                            <li v-for="(player, pIndex) in record.lineup" :key="pIndex" class="history-player-row">
                                <span class="history-player-name">{{ player.player_name }}</span>
                                <div class="history-badges">
                                    <span v-if="player.is_captain" class="h-badge cap">👑 x2</span>
                                    <span v-if="player.level_multiplier > 1.0" class="h-badge prem">⚡ x{{ player.level_multiplier }}</span>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="currentView === 'roster'">

            <div class="cyber-zone" style="margin-bottom: 15px; padding: 12px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                    <span style="font-family: 'Share Tech Mono'; font-size: 0.8rem; color: #66fcf1;">💾 PRESETS ({{ presets.length }}/{{ maxPresetSlots }})</span>
                    <div style="display: flex; gap: 6px;">
                        <input v-model="newPresetName" placeholder="Nombre preset..." class="cyber-input" style="padding: 4px 8px; font-size: 0.75rem; width: 130px;">
                        <button @click="savePreset" class="modal-action-btn buy" style="padding: 4px 10px; font-size: 0.75rem;">GUARDAR</button>
                    </div>
                </div>
                <div v-if="presets.length > 0" style="display: flex; gap: 6px; flex-wrap: wrap;">
                    <div v-for="pr in presets" :key="pr.id" style="display: flex; align-items: center; gap: 4px; background: #0b0c10; border: 1px solid #45a29e; border-radius: 4px; padding: 4px 8px; font-size: 0.75rem;">
                        <button @click="applyPreset(pr.id)" style="background: none; border: none; color: #fff; cursor: pointer; font-weight: bold;">▶ {{ pr.name }}</button>
                        <button @click="deletePreset(pr.id)" style="background: none; border: none; color: #ff0055; cursor: pointer;">✖</button>
                    </div>
                </div>
            </div>

            <div class="cyber-zone zone-starters">
                <div class="zone-header">
                    <h3>[ TITULARES ]</h3>
                    <span class="counter" :class="{'limit-reached': titulares.length === 3}">{{ titulares.length }} / 3</span>
                </div>
                <p class="cyber-subtitle" style="font-size: 0.8rem; margin-bottom:10px;">ELIGE A TU CAPITÁN (PUNTÚA X2)</p>
                <draggable v-model="titulares" group="jugadores" class="drag-grid" @change="checkLimit" :disabled="isBulkMode" :fallbackTolerance="5">
                    <div v-for="element in titulares" :key="element.id"
                         class="cyber-card starter-card"
                         :class="['frame-' + (cosmetics.card_frame || 'default'), {'is-cap-card': element.id === captainId, 'disabled-card': isBulkMode}]"
                         :style="{ borderBottom: '4px solid ' + (element.player?.detailed_stats?.rarity_color || '#c5c6c7') }"
                         @click="!isBulkMode && openPlayerModal(element, 'roster')">

                        <div v-if="getTotalMultiplier(element) > 1.0" class="premium-badge"
                             :style="{ backgroundColor: getTotalMultiplier(element) >= 1.5 ? '#00ffcc' : '#f2a900', color: '#000' }">
                            <span>⚡ x{{ getTotalMultiplier(element) }}</span>
                        </div>

                        <button class="captain-btn" :class="{'active': element.id === captainId}" @click.stop="!isBulkMode && setCaptain(element.id)">
                            <span v-if="element.id === captainId">👑 CAPITÁN</span><span v-else>BRAZALETE</span>
                        </button>
                        <img v-if="element.player?.detailed_stats?.avatar_url" :src="element.player.detailed_stats.avatar_url" class="cromo-avatar" alt="">
                        <span class="player-name" v-if="element.player && element.player.user">{{ element.player.user.name }}</span>
                        <span v-if="element.player?.detailed_stats?.region_name" class="cromo-region">{{ element.player.detailed_stats.region_name }}</span>
                        <div class="player-price-badge"><span class="coin-icon">⟠</span> {{ element.player?.detailed_stats?.dynamic_price || element.buy_price }}</div>
                    </div>
                </draggable>
            </div>

            <div class="cyber-zone zone-bench" :class="{'bulk-mode-active': isBulkMode}">
                <div class="zone-header">
                    <h3>[ BANQUILLO ]</h3>
                    <button @click="toggleBulkMode" class="bulk-toggle-btn" :class="{'active': isBulkMode}">
                        <span v-if="!isBulkMode">☑ VENTA MÚLTIPLE</span>
                        <span v-else>✖ CANCELAR</span>
                    </button>
                </div>

                <div class="market-filters" style="padding: 10px; margin-bottom: 12px;">
                    <input type="text" v-model="benchSearch" placeholder="BUSCAR EN BANQUILLO..." class="cyber-input" style="font-size: 0.8rem; padding: 6px 8px;">
                    <div class="filter-row">
                        <select v-model="benchFilter" class="cyber-select">
                            <option value="ALL">TODOS</option>
                            <option value="UPCOMING">JUEGA PRONTO 📅</option>
                            <option value="FUSION">LISTOS FUSIÓN 🧬</option>
                        </select>
                        <select v-model="benchRegion" class="cyber-select">
                            <option value="ALL">TODAS LAS REGIONES</option>
                            <option v-for="reg in availableRegions" :key="'b-'+reg" :value="reg">{{ reg }}</option>
                        </select>
                    </div>
                    <div class="filter-row">
                        <select v-model="benchSort" @change="sortBench" class="cyber-select">
                            <option value="price_desc">ORDEN: PRECIO MAYOR</option>
                            <option value="price_asc">ORDEN: PRECIO MENOR</option>
                            <option value="mult_desc">ORDEN: MULTIPLICADOR ⚡</option>
                            <option value="name_asc">ORDEN: NOMBRE A-Z</option>
                        </select>
                    </div>
                </div>

                <draggable v-model="banquillo" group="jugadores" class="drag-grid" :disabled="isBulkMode" :fallbackTolerance="5">
                    <div v-for="element in banquillo" :key="element.id"
                         v-show="matchesBenchFilter(element)"
                         class="cyber-card bench-card"
                         :class="{'selected-for-sell': isBulkMode && selectedBulk.includes(element.id)}"
                         :style="{ borderBottom: '4px solid ' + (element.player?.detailed_stats?.rarity_color || '#c5c6c7') }"
                         @click="handleBenchClick(element)">

                        <div v-if="isBulkMode" class="bulk-checkbox">
                            <span v-if="selectedBulk.includes(element.id)">✓</span>
                        </div>

                        <div v-if="getTotalMultiplier(element) > 1.0" class="premium-badge"
                             :style="{ backgroundColor: getTotalMultiplier(element) >= 1.5 ? '#00ffcc' : '#f2a900', color: '#000' }">
                            <span>⚡ x{{ getTotalMultiplier(element) }}</span>
                        </div>

                        <div v-if="!isBulkMode && getCopiesCount(element.fantasy_real_player_id, element.level_multiplier) >= 3" class="fusion-ready-tag">
                            🧬 LISTO
                        </div>

                        <img v-if="element.player?.detailed_stats?.avatar_url" :src="element.player.detailed_stats.avatar_url" class="cromo-avatar" alt="">
                        <span class="player-name" v-if="element.player && element.player.user">{{ element.player.user.name }}</span>
                        <span v-if="element.player?.detailed_stats?.region_name" class="cromo-region">{{ element.player.detailed_stats.region_name }}</span>
                        <span v-if="element.player?.detailed_stats?.has_upcoming_event" style="font-size: 0.65rem; color: #00ffcc; font-family: 'Share Tech Mono'; margin-top: 2px;">📅 JUEGA PRONTO</span>
                        <div class="player-price-badge"><span class="coin-icon">⟠</span> {{ element.player?.detailed_stats?.dynamic_price || element.buy_price }}</div>

                        <button v-if="!isBulkMode" @click.stop="sellPlayerConfirm(element.id, getSellPrice(element))" class="sell-btn">
                            VENDER ({{ getSellPrice(element) }})
                        </button>
                    </div>
                </draggable>
            </div>
        </div>

        <div v-if="currentView === 'market'" class="market-view">
            <h2 class="cyber-title" style="text-align: center; margin-bottom: 20px;">// MERCADO</h2>
            <div class="market-filters">
                <input type="text" v-model="searchQuery" placeholder="BUSCAR BLADER..." class="cyber-input">
                <div class="filter-row">
                    <select v-model="selectedRarity" class="cyber-select">
                        <option value="ALL">TODAS LAS RAREZAS</option>
                        <option value="COMÚN">COMÚN</option>
                        <option value="RARO">RARO</option><option value="ÉPICO">ÉPICO</option><option value="LEGENDARIO">LEGENDARIO</option>
                    </select>
                    <select v-model="sortBy" class="cyber-select">
                        <option value="price_desc">PRECIO: MAYOR A MENOR</option><option value="price_asc">PRECIO: MENOR A MAYOR</option>
                    </select>
                </div>
                <div class="filter-row" style="margin-top: 4px;">
                    <select v-model="marketActivityFilter" class="cyber-select">
                        <option value="ACTIVE">ACTIVOS DE TEMPORADA</option>
                        <option value="UPCOMING">CON TORNEO PRÓXIMO 📅</option>
                        <option value="ALL">TODOS LOS BLADERS</option>
                    </select>
                    <select v-model="selectedRegion" class="cyber-select">
                        <option value="ALL">TODAS LAS REGIONES</option>
                        <option v-for="reg in availableRegions" :key="'m-'+reg" :value="reg">{{ reg }}</option>
                    </select>
                </div>
            </div>
            <div class="drag-grid">
                <div v-for="player in filteredMarketPlayers" :key="player.id"
                     class="cyber-card market-card"
                     :style="{ borderBottom: '4px solid ' + (player.detailed_stats?.rarity_color || '#c5c6c7') }"
                     @click="openPlayerModal(player, 'market')">
                    <img v-if="player.detailed_stats?.avatar_url" :src="player.detailed_stats.avatar_url" class="cromo-avatar" alt="">
                    <span class="player-name">{{ player.name }}</span>
                    <span v-if="player.detailed_stats?.region_name" class="cromo-region">{{ player.detailed_stats.region_name }}</span>
                    <span v-if="player.has_upcoming_event" style="font-size: 0.65rem; color: #00ffcc; font-family: 'Share Tech Mono'; margin-top: 2px;">📅 JUEGA PRONTO</span>
                    <div class="player-price-badge" style="margin: 4px 0;"><span class="coin-icon">⟠</span> {{ player.price }}</div>
                    <button @click.stop="buyPlayer(player.id)" class="buy-btn">COMPRAR</button>
                </div>
            </div>
        </div>

        <div v-if="currentView === 'gacha'" class="market-view" style="text-align: center; margin-top: 10px;">
            <h2 class="cyber-title" style="color: #e0129a; margin-bottom: 6px; letter-spacing: 3px;">// CÁMARA DE EXTRACCIÓN</h2>
            <p style="color: #c5c6c7; margin-bottom: 18px; font-size: 0.85rem;">Top 80 Bladers Activos · Cartas con multiplicador y equipamiento.</p>

            <div class="gacha-pack-container" style="display: flex; flex-direction: column; align-items: center; gap: 18px;">
                <div class="pack-box epic-pack-standard">
                    <span class="pack-tier-pill" style="background: rgba(224,18,154,0.2); color: #ff4ec4; border-color: #e0129a;">⭐ GARANTIZADO: 1 RARO+ EN x10</span>
                    <div class="cube-visual cube-float" :class="{'shake-animation': isOpeningPack}">📦</div>
                    <h4 style="margin: 6px 0 2px 0; color: #fff; font-size: 1.25rem; letter-spacing: 1px;">CÁPSULA ESTÁNDAR (x1.0)</h4>
                    <div style="font-family: 'Share Tech Mono'; font-size: 0.68rem; color: #c5c6c7; margin-bottom: 10px;">75% Común · 15% Raro · 8% Épico · 2% Legendario</div>
                    <div style="display: flex; gap: 10px; width: 100%;">
                        <button @click="openPack('standard', 1)" class="gacha-btn" :disabled="isOpeningPack">x1 (40 💎)</button>
                        <button @click="openPack('standard', 10)" class="gacha-btn" :disabled="isOpeningPack" style="background: linear-gradient(90deg, #9d0b6c, #e0129a);">x10 (350 💎)</button>
                    </div>
                </div>

                <div class="pack-box premium-pack epic-pack-premium">
                    <span class="pack-tier-pill" style="background: rgba(242,169,0,0.2); color: #ffd700; border-color: #f2a900;">👑 GARANTIZADO: 1 ÉPICO+ EN x10</span>
                    <div class="cube-visual cube-float" :class="{'shake-animation': isOpeningPack}" style="filter: drop-shadow(0 0 24px #f2a900);">✨📦✨</div>
                    <h4 style="margin: 6px 0 2px 0; color: #ffd700; font-size: 1.25rem; letter-spacing: 1px;">CÁPSULA PREMIUM (x1.2)</h4>
                    <div style="font-family: 'Share Tech Mono'; font-size: 0.68rem; color: #f7d774; margin-bottom: 10px;">Todas las cartas salen evolucionadas a ⚡ x1.2</div>
                    <div style="display: flex; gap: 10px; width: 100%;">
                        <button @click="openPack('premium', 1)" class="gacha-btn premium-btn" :disabled="isOpeningPack">x1 (100 💎)</button>
                        <button @click="openPack('premium', 10)" class="gacha-btn premium-btn" :disabled="isOpeningPack" style="background: linear-gradient(90deg, #c78600, #ffd700) !important;">x10 (850 💎)</button>
                    </div>
                </div>

                <div class="pack-box item-pack epic-pack-supply">
                    <span class="pack-tier-pill" style="background: rgba(102,252,241,0.15); color: #66fcf1; border-color: #45a29e;">🚀 LANZADORES · 👕 EQUIPACIÓN · 🧤 GUANTES · 🎭 MÁSCARAS</span>
                    <div class="cube-visual cube-float" :class="{'shake-animation': isOpeningItem}" style="filter: drop-shadow(0 0 20px #66fcf1);">🎒</div>
                    <h4 style="margin: 6px 0 2px 0; color: #66fcf1; font-size: 1.2rem; letter-spacing: 1px;">CAJA DE SUMINISTROS</h4>
                    <div style="font-family: 'Share Tech Mono'; font-size: 0.68rem; color: #c5c6c7; margin-bottom: 10px;">70% Común (+0.01) · 22% Raro (+0.03) · 8% Épico (+0.05)</div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; width: 100%;">
                        <button @click="openItemGacha('coins', 1)" class="gacha-btn" :disabled="isOpeningItem" style="background:#45a29e; color:#0b0c10;">x1 (200 ⟠)</button>
                        <button @click="openItemGacha('coins', 5)" class="gacha-btn" :disabled="isOpeningItem" style="background: linear-gradient(90deg, #2b7a78, #66fcf1); color:#0b0c10;">x5 (900 ⟠)</button>
                        <button @click="openItemGacha('gems', 1)" class="gacha-btn" :disabled="isOpeningItem" style="background:#e0129a;">x1 (25 💎)</button>
                        <button @click="openItemGacha('gems', 5)" class="gacha-btn" :disabled="isOpeningItem" style="background: linear-gradient(90deg, #9d0b6c, #e0129a);">x5 (110 💎)</button>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="currentView === 'ranking'" class="market-view">
            <div style="display: flex; justify-content: center; align-items: center; gap: 10px; margin-bottom: 16px;">
                <h2 class="cyber-title" style="margin: 0; color: #f2a900;">// TOP SPONSORS</h2>
                <button @click="showScoringInfo = !showScoringInfo"
                        style="background: rgba(102, 252, 241, 0.12); border: 1px solid #66fcf1; color: #66fcf1; border-radius: 20px; padding: 4px 10px; font-family: 'Share Tech Mono'; font-size: 0.72rem; cursor: pointer;">
                    ℹ️ ¿CÓMO SE PUNTÚA?
                </button>
            </div>

            <div v-if="showScoringInfo" class="cyber-zone" style="margin-bottom: 18px; border-left: 4px solid #66fcf1; padding: 14px; font-size: 0.82rem; line-height: 1.45;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                    <strong style="color: #66fcf1; font-family: 'Share Tech Mono';">// SISTEMA DE PUNTUACIÓN FANTASY</strong>
                    <button @click="showScoringInfo = false" style="background: none; border: none; color: #c5c6c7; cursor: pointer; font-weight: bold;">✖</button>
                </div>
                <ul style="margin: 0; padding-left: 16px; color: #e2e8f0; display: flex; flex-direction: column; gap: 5px;">
                    <li><strong>Torneos válidos:</strong> solo puntúan torneos oficiales <strong>Ranking</strong> y <strong>Ranking+</strong> con tus <strong>3 titulares</strong> (foto al empezar en <code>LIVE</code>).</li>
                    <li><strong>Puesto final (Base):</strong> puntos oficiales SBBL del puesto conseguido <em>(0 pts si termina con 0 victorias)</em>.</li>
                    <li><strong>Victorias en Arena:</strong> <strong>+2 pts</strong> por cada partida ganada (Suizo o Doble Eliminación).</li>
                    <li><strong>Finishes (BeyLab):</strong> <strong>+1 pt</strong> por cada <strong>Xtreme Finish</strong> y <strong>+0,5 pts</strong> por cada <strong>Burst / Over Finish</strong> ganado.</li>
                    <li><strong>Multiplicadores:</strong> <strong>Capitán (👑 x2)</strong>, <strong>Evolución (⚡ x1.2 / x1.5)</strong> y <strong>Objetos equipados</strong> (+0.01 Común, +0.03 Raro, +0.05 Épico).</li>
                    <li><strong>Créditos y Premios:</strong> cada punto Fantasy da <strong>×10 ⟠</strong> créditos + Top 3 semanal (💎), Mánager del Mes (+250 💎 + 1 mes Aura) y Duelo 1v1 semanal (+250 ⟠ + 20 💎).</li>
                </ul>
            </div>
            <div class="market-filters" style="border-color: #f2a900; margin-bottom: 25px;">
                <input type="text" v-model="searchRanking" placeholder="FILTRAR POR NOMBRE..." class="cyber-input" style="border-color: #f2a900; margin-bottom: 10px;">
                <div class="filter-row">
                    <select v-model="sortRankingBy" class="cyber-select" style="border-color: #f2a900;">
                        <option value="points_desc">MAYOR PUNTUACIÓN</option><option value="name_asc">ALFABÉTICO</option>
                    </select>
                    <select v-model="rankingLimit" class="cyber-select" style="border-color: #f2a900; max-width: 100px;">
                        <option value="25">TOP 25</option><option value="100">TOP 100</option><option value="ALL">TODOS</option>
                    </select>
                </div>
            </div>
            <div class="ranking-list" style="display: flex; flex-direction: column; gap: 8px;">
                <div v-for="manager in filteredRanking" :key="manager.position" class="cyber-card" style="min-height: 0; height: auto; flex-direction: row; padding: 10px 14px; border-left: 4px solid #f2a900;">
                    <div style="font-size: 1.15rem; font-weight: 700; color: #45a29e; width: 42px;">#{{ manager.position }}</div>
                    <div style="flex-grow: 1; min-width: 0;">
                        <div style="font-size: 1rem; color: #fff; font-weight: bold; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ manager.name }}</div>
                        <div v-if="manager.sponsor_badge" style="font-size: 0.7rem; color: #f2a900; font-family: 'Share Tech Mono';">{{ manager.sponsor_badge }}</div>
                    </div>
                    <div class="player-price-badge" style="background: rgba(242, 169, 0, 0.2);"><span class="icon">🏆</span> {{ manager.points }}</div>
                </div>
            </div>
        </div>

        <nav class="bottom-nav">
            <button @click="changeView('roster')" :class="{'active': currentView === 'roster'}"><span style="font-size: 1.2rem;">⊞</span><span>EQUIPO</span></button>
            <button @click="changeView('market')" :class="{'active': currentView === 'market'}"><span style="font-size: 1.2rem;">⚑</span><span>MERC</span></button>
            <div class="nav-center-wrapper" @click="changeView('home')">
                <div class="nav-center-btn" :class="{'active': currentView === 'home'}"><span style="font-size: 1.8rem; margin-bottom: 4px;">⌂</span></div>
            </div>
            <button @click="changeView('gacha')" :class="{'active': currentView === 'gacha'}"><span style="font-size: 1.2rem;">💎</span><span>TIENDA</span></button>
            <button @click="changeView('ranking')" :class="{'active': currentView === 'ranking'}"><span style="font-size: 1.2rem;">🏆</span><span>RANK</span></button>
        </nav>

        <div class="action-bar" v-if="currentView === 'roster'">
            <button v-if="!isBulkMode" @click="saveLineup" class="cyber-btn-save" :disabled="isSaving">
                <span v-if="!isSaving" class="btn-text">GUARDAR ALINEACIÓN</span><span v-else class="btn-text">PROCESANDO...</span>
            </button>
            <button v-else @click="executeBulkSellConfirm" class="cyber-btn-save" style="background: #ff0055; border:none;" :disabled="selectedBulk.length === 0 || isSaving">
                VENDER {{ selectedBulk.length }} BLADERS (+{{ bulkSellTotal }} ⟠)
            </button>
        </div>

        <div v-if="gachaFlash" class="gacha-flash-overlay" :class="'flash-' + gachaFlash.toLowerCase()">
            <div class="gacha-flash-ring"></div>
            <div class="gacha-flash-label">
                <span v-if="gachaFlash === 'LEGENDARIO'">🔥 ¡SEÑAL LEGENDARIA! 🔥</span>
                <span v-else-if="gachaFlash === 'ÉPICO'">⚡ ¡SEÑAL ÉPICA! ⚡</span>
                <span v-else>✨ ¡SEÑAL RARA! ✨</span>
            </div>
        </div>

        <div v-if="gachaResults.length > 0" class="cyber-modal-overlay" @click.self="closeGachaModal" style="z-index: 2000; align-items: flex-start; overflow-y: auto; padding-top: 50px;">
            <div class="cyber-modal-content gacha-reveal" :class="'reveal-tier-' + gachaBestRarity" style="max-width: 500px; margin-bottom: 50px;">
                <h3 class="gacha-title" style="margin-bottom: 16px;">
                    <span v-if="gachaBestRarity === 'legendario'" style="color: #ffd700; text-shadow: 0 0 14px #f2a900;">👑 ¡EXTRACCIÓN LEGENDARIA!</span>
                    <span v-else-if="gachaBestRarity === 'epico'" style="color: #ff2a9d; text-shadow: 0 0 12px #e0129a;">⚡ ¡EXTRACCIÓN ÉPICA!</span>
                    <span v-else-if="gachaBestRarity === 'raro'" style="color: #66fcf1;">✨ ¡DATOS RAROS EXTRAÍDOS!</span>
                    <span v-else>¡DATOS EXTRAÍDOS!</span>
                </h3>

                <div style="display: flex; flex-direction: column; gap: 15px;">
                    <div v-for="(result, index) in gachaResults" :key="index"
                         class="cyber-card starter-card gacha-card-anim"
                         :class="'pull-' + normalizeRarity(result.detailed_stats?.rarity)"
                         style="height: auto; min-height: 0; padding: 15px;"
                         :style="{ borderBottom: '4px solid ' + (result.detailed_stats?.rarity_color || '#c5c6c7'), animationDelay: (index * 85) + 'ms' }">

                        <div v-if="result.level_multiplier > 1.0" class="premium-badge">⚡ x{{ result.level_multiplier }}</div>
                        <span class="rarity-badge" :style="{ color: result.detailed_stats?.rarity_color, borderColor: result.detailed_stats?.rarity_color }">{{ result.detailed_stats?.rarity || 'COMÚN' }}</span>
                        <img v-if="result.detailed_stats?.avatar_url" :src="result.detailed_stats.avatar_url" class="cromo-avatar-lg" style="margin-top: 8px;" alt="">
                        <span class="player-name" style="font-size: 1.2rem; margin: 6px 0 2px 0;">{{ result.name }}</span>
                        <span v-if="result.detailed_stats?.region_name" class="cromo-region" style="margin-bottom: 6px;">📍 {{ result.detailed_stats.region_name }}</span>

                        <div v-if="result.is_duplicate" class="duplicate-warning" style="width: 100%; padding: 5px; margin-bottom: 5px; background: rgba(242, 169, 0, 0.2); border-color: #f2a900; color: #f2a900;">
                            <p style="margin:0;">⚠️ YA LO TENÍAS (Guárdalo para fusionar)</p>
                        </div>

                        <div style="width: 100%; display: flex; gap: 10px; margin-top: 5px;">
                            <div style="flex: 1; text-align: center; color: #66fcf1; font-family: 'Share Tech Mono'; font-size: 0.8rem; padding: 8px; border: 1px solid #1f2833; border-radius: 4px;">✅ Banquillo</div>
                            <button @click="sellFromGacha(index, result.roster_id, result.price)" class="sell-btn" style="flex: 1; margin: 0; padding: 8px;">VENDER (+{{ Math.round(result.price * 0.8) }} ⟠)</button>
                        </div>
                    </div>
                </div>

                <button class="modal-action-btn buy" style="width: 100%; margin-top: 20px;" @click="closeGachaModal">ACEPTAR TODO</button>
            </div>
        </div>

        <div v-if="supplyResults.length > 0" class="cyber-modal-overlay" @click.self="supplyResults = []" style="z-index: 2100;">
            <div class="cyber-modal-content gacha-reveal" style="max-width: 440px; border-top-color: #66fcf1;">
                <h3 class="gacha-title" style="color: #66fcf1; margin-bottom: 14px;">🎒 SUMINISTROS DESENCRIPTADOS</h3>
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <div v-for="(it, idx) in supplyResults" :key="idx" class="inv-item" :style="{ borderLeftColor: it.rarity_color, borderLeftWidth: '4px' }">
                        <div>
                            <div style="color: #fff; font-weight: bold; font-size: 0.9rem;">{{ it.name }}</div>
                            <div style="font-size: 0.72rem; font-family: 'Share Tech Mono';" :style="{ color: it.rarity_color }">{{ it.rarity }} · {{ it.slot_type.toUpperCase() }}</div>
                        </div>
                        <strong style="color: #66fcf1; align-self: center;">x{{ it.stat_multiplier }}</strong>
                    </div>
                </div>
                <button class="modal-action-btn buy" style="width: 100%; margin-top: 16px;" @click="supplyResults = []">GUARDAR EN MOCHILA</button>
            </div>
        </div>

        <div v-if="showRewardModal" class="cyber-modal-overlay" style="z-index: 3000;">
            <div class="cyber-modal-content" style="border-top-color: #66fcf1; text-align: center; animation: popIn 0.5s ease-out forwards;">
                <h2 style="color: #66fcf1; margin-bottom: 5px; font-size: 2rem;">¡BONO DIARIO!</h2>
                <p style="color: #c5c6c7; margin-bottom: 20px; font-family: 'Share Tech Mono';">Día {{ dailyReward?.day || 1 }} de tu racha de conexión.</p>

                <div v-if="dailyReward && dailyReward.coins > 0" style="font-size: 3rem; color: #f2a900; font-weight: bold; margin-bottom: 20px; text-shadow: 0 0 20px rgba(242, 169, 0, 0.4);">
                    +{{ dailyReward.coins }} <span class="coin-icon" style="font-size: 2rem;">⟠</span>
                </div>
                <div v-if="dailyReward && dailyReward.gems > 0" style="font-size: 3rem; color: #e0129a; font-weight: bold; margin-bottom: 20px; text-shadow: 0 0 20px rgba(224, 18, 154, 0.4);">
                    +{{ dailyReward.gems }} <span style="font-size: 2rem;">💎</span>
                </div>

                <div style="display: flex; justify-content: space-between; margin-bottom: 25px; padding: 10px; background: rgba(0,0,0,0.5); border-radius: 8px;">
                    <div v-for="n in 7" :key="n" :style="{
                        width: '35px', height: '35px', borderRadius: '50%',
                        background: n < (dailyReward?.day || 1) ? '#66fcf1' : (n === (dailyReward?.day || 1) ? '#f2a900' : '#1f2833'),
                        color: n <= (dailyReward?.day || 1) ? '#000' : '#45a29e',
                        display: 'flex', alignItems: 'center', justifyContent: 'center', fontWeight: 'bold', fontSize: '0.9rem',
                        boxShadow: n === (dailyReward?.day || 1) ? '0 0 10px #f2a900' : 'none'
                    }">{{ n }}</div>
                </div>

                <button @click="showRewardModal = false" class="cyber-btn-save" style="width: 100%; font-size: 1.2rem;">RECLAMAR</button>
            </div>
        </div>

        <div v-if="selectedPlayer && !isBulkMode" class="cyber-modal-overlay" @click.self="closeModal">
            <div class="cyber-modal-content" :style="{ borderTopColor: selectedPlayer.stats?.rarity_color || '#c5c6c7' }">
                <button class="close-modal-btn" @click="closeModal">X</button>

                <div class="modal-header">
                    <img v-if="selectedPlayer.stats?.avatar_url" :src="selectedPlayer.stats.avatar_url" class="cromo-avatar-lg" alt="">
                    <h2 :style="{ color: selectedPlayer.stats?.rarity_color || '#fff' }">{{ selectedPlayer.name }}</h2>

                    <div style="display: flex; gap: 8px; flex-wrap: wrap; justify-content: center; align-items: center; margin-top: 5px;">
                        <span class="rarity-badge" :style="{ borderColor: selectedPlayer.stats?.rarity_color || '#c5c6c7', color: selectedPlayer.stats?.rarity_color || '#c5c6c7' }">
                            {{ selectedPlayer.stats?.rarity || 'DESCONOCIDO' }}
                        </span>
                        <span v-if="selectedPlayer.stats?.region_name" class="rarity-badge" style="border-color: #45a29e; color: #66fcf1;">
                            📍 {{ selectedPlayer.stats.region_name }}
                        </span>
                        <span v-if="selectedPlayer.stats?.specialty" class="rarity-badge" style="border-color: #e0129a; color: #fff;">
                            {{ selectedPlayer.stats.specialty }}
                        </span>

                        <span v-if="selectedPlayer.total_multiplier > 1.0" class="rarity-badge" style="background: #f2a900; color: #000; border-color: #f2a900; font-weight: bold;">
                            ⚡ TOTAL x{{ selectedPlayer.total_multiplier }}
                        </span>
                    </div>

                    <div v-if="selectedPlayer.stats?.signature_combo" style="margin-top: 8px; padding: 6px 12px; background: rgba(102, 252, 241, 0.08); border: 1px solid #1f2833; border-radius: 6px; font-family: 'Share Tech Mono'; font-size: 0.78rem; color: #66fcf1; text-align: center;">
                        🌀 COMBO FIRMA: <strong style="color: #fff;">{{ selectedPlayer.stats.signature_combo }}</strong>
                    </div>
                </div>

                <div v-if="selectedPlayer.context === 'roster'" class="equipment-slots-grid">
                    <div v-for="slot in ['lanzador', 'equipacion', 'guantes', 'mascara']" :key="slot"
                         class="slot-box" @click="showItemSelector = slot">
                        <div class="slot-label">{{ slot.toUpperCase() }}</div>

                        <div v-if="selectedPlayer.equipped_items && selectedPlayer.equipped_items[slot]" class="equipped-item-info">
                            <div class="item-dot" :style="{ background: selectedPlayer.equipped_items[slot].rarity_color }"></div>
                            <span class="item-name-mini">{{ selectedPlayer.equipped_items[slot].name }}</span>
                            <span class="item-mult-mini">x{{ selectedPlayer.equipped_items[slot].stat_multiplier }}</span>
                        </div>

                        <div v-else class="slot-empty">
                            <span v-if="slot === 'lanzador'">🚀</span><span v-if="slot === 'equipacion'">👕</span>
                            <span v-if="slot === 'guantes'">🧤</span><span v-if="slot === 'mascara'">🎭</span>
                            <p>VACÍO</p>
                        </div>
                    </div>
                </div>

                <div v-if="showItemSelector" class="inventory-selector-overlay">
                    <div class="inventory-content">
                        <div class="inv-header">
                            <h3>ELEGIR {{ showItemSelector.toUpperCase() }}</h3>
                            <button class="close-modal-btn" style="position:relative; top:0; right:0;" @click="showItemSelector = null">X</button>
                        </div>
                        <div class="inv-list">
                            <div class="inv-item none" @click="handleEquip(selectedPlayer.id, null, showItemSelector)">
                                ❌ DESEQUIPAR ACTUAL
                            </div>
                            <div v-for="item in sortedSlotItems"
                                 :key="item.id" class="inv-item"
                                 :style="{borderLeftColor: item.rarity_color}"
                                 @click="handleEquip(selectedPlayer.id, item.id, showItemSelector)">
                                <div>
                                    <div style="color: #fff; font-size: 0.85rem;">{{ item.name }}</div>
                                    <div style="font-size: 0.68rem; font-family: 'Share Tech Mono';" :style="{ color: item.rarity_color }">{{ item.rarity }}</div>
                                </div>
                                <strong style="color: #66fcf1; align-self: center;">x{{ item.stat_multiplier }}</strong>
                            </div>
                            <p v-if="sortedSlotItems.length === 0" style="text-align:center; padding:20px; color:#45a29e; font-family: 'Share Tech Mono';">
                                No tienes objetos sueltos de este tipo.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="performance-chart" style="background: rgba(0,0,0,0.4); padding: 15px; border-radius: 8px; margin: 15px 0;">
                    <p class="chart-title" style="font-size: 0.8rem; color: #45a29e; font-family: 'Share Tech Mono'; text-align: center; margin-bottom: 15px; margin-top: 0;">RENDIMIENTO RECIENTE (Max 7 pts)</p>
                    <div class="chart-bars" style="display: flex; justify-content: space-around; align-items: flex-end; height: 80px;">
                        <div v-for="(score, index) in (selectedPlayer.stats?.scores || [0,0,0,0,0])" :key="index" style="display: flex; flex-direction: column; align-items: center; gap: 5px;">
                            <span style="font-size: 0.75rem; color: #fff; font-weight: bold;">{{ score }}</span>
                            <div style="width: 14px; height: 60px; background: #000; border-radius: 2px; display: flex; align-items: flex-end; overflow: hidden;">
                                <div :style="{ height: Math.min((score / 7 * 100), 100) + '%', backgroundColor: selectedPlayer.stats?.rarity_color || '#66fcf1', width: '100%', transition: 'height 0.5s ease-out' }"></div>
                            </div>
                            <span style="font-size: 0.65rem; color: #c5c6c7; font-family: 'Share Tech Mono';">T-{{ 5 - index }}</span>
                        </div>
                    </div>
                </div>
                <div style="text-align: center; margin-bottom: 15px; color: #f2a900; font-family: 'Share Tech Mono'; font-size: 1.1rem;">
                    🏆 Suma últimos 5: {{ selectedPlayer.stats?.total_last_5 || 0 }} pts
                </div>

                <div v-if="selectedPlayer.context === 'roster' && selectedPlayer.level_multiplier < 1.5" style="margin: 15px 0; padding: 12px; background: rgba(18, 20, 26, 0.8); border: 1px dashed #45a29e; border-radius: 8px; text-align: center;">
                    <p style="font-family: 'Share Tech Mono'; font-size: 0.75rem; color: #45a29e; margin: 0 0 10px 0; letter-spacing: 1px;">// CÁMARA DE ALQUIMIA</p>

                    <button @click="fusePlayerConfirm(selectedPlayer.fantasy_real_player_id, selectedPlayer.level_multiplier)"
                            class="modal-action-btn"
                            :disabled="selectedPlayer.copies_count < 3"
                            :style="{ width: '100%', padding: '10px', background: selectedPlayer.copies_count >= 3 ? 'linear-gradient(45deg, #00ffcc, #e0129a)' : '#242831', color: selectedPlayer.copies_count >= 3 ? '#000' : '#45a29e', fontWeight: 'bold', border: 'none', cursor: selectedPlayer.copies_count >= 3 ? 'pointer' : 'not-allowed', boxShadow: selectedPlayer.copies_count >= 3 ? '0 0 15px rgba(0, 255, 204, 0.4)' : 'none' }">
                        🧬 FUSIONAR RANGO ({{ selectedPlayer.copies_count }} / 3)
                    </button>

                    <p v-if="selectedPlayer.copies_count >= 3" style="font-size: 0.7rem; color: #00ffcc; margin: 6px 0 0 0; font-family: 'Share Tech Mono';">¡MUTACIÓN LISTA! Evoluciona al siguiente rango.</p>
                    <p v-else style="font-size: 0.7rem; color: #ff0055; margin: 6px 0 0 0; font-family: 'Share Tech Mono';">Faltan {{ 3 - selectedPlayer.copies_count }} copias idénticas de nivel x{{ selectedPlayer.level_multiplier }} en el banquillo.</p>
                </div>

                <div v-if="selectedPlayer.context === 'roster' && selectedPlayer.level_multiplier >= 1.5" style="margin: 15px 0; padding: 10px; text-align: center; color: #00ffcc; border: 1px solid #00ffcc; background: rgba(0,255,204,0.1); border-radius: 8px; font-family: 'Share Tech Mono'; font-size: 0.8rem; box-shadow: 0 0 10px rgba(0,255,204,0.2);">
                    ✨ CRONOS EVOLUTION: ESTE BLADER SE ENCUENTRA EN SU MÁXIMO RANGO POSIBLE (⚡ x{{ selectedPlayer.level_multiplier }})
                </div>

                <div class="modal-footer" style="display: flex; justify-content: center; margin-top: 10px;">
                    <button v-if="selectedPlayer.context === 'market'" @click.stop="buyPlayer(selectedPlayer.id); closeModal()" class="modal-action-btn buy" style="width: 100%; padding: 12px; font-size: 1rem;">FICHAR (⟠ {{ selectedPlayer.price }})</button>
                    <button v-if="selectedPlayer.context === 'roster'" @click.stop="sellPlayerConfirm(selectedPlayer.id, selectedPlayer.sell_price); closeModal()" class="modal-action-btn sell" style="width: 100%; padding: 12px; font-size: 1rem;">VENDER (⟠ {{ selectedPlayer.sell_price }})</button>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import draggable from 'vuedraggable';
import axios from 'axios';

export default {
    components: { draggable },
    data() {
        return {
            // Notifications Custom
            toast: { show: false, message: '', type: 'info' },
            confirmDialog: { show: false, message: '', onConfirm: null },

            isSaving: false,
            currentView: 'home',
            titulares: [],
            banquillo: [],
            marketPlayers: [],
            inventoryItems: [],
            wallet: { coins: 0, gems: 0 },
            totalPoints: 0,
            rankingPlayers: [],
            selectedPlayer: null,
            captainId: null,
            searchQuery: '',
            selectedRarity: 'ALL',
            selectedRegion: 'ALL',
            marketActivityFilter: 'ACTIVE',
            sortBy: 'price_desc',
            benchSearch: '',
            benchFilter: 'ALL',
            benchRegion: 'ALL',
            benchSort: 'price_desc',
            searchRanking: '',
            sortRankingBy: 'points_desc',
            rankingLimit: 25,
            showScoringInfo: false,
            historyData: [],
            gachaResults: [],
            supplyResults: [],
            gachaFlash: null,
            gachaBestRarity: 'comun',
            isOpeningPack: false,
            isOpeningItem: false,
            showItemSelector: null,
            isBulkMode: false,
            selectedBulk: [],
            dailyReward: null,
            showRewardModal: false,
            cosmetics: { theme: 'default', card_frame: 'default', sponsor_badge: null, has_season_pass: false, has_qol_pro: false, monthly_titles_count: 0 },
            lastRoundSummary: null,
            weeklyDuel: null,
            weeklyMissions: [],
            weeklyMissionsWeek: '',
            achievements: [],
            shopCatalog: null,
            selectedPayPalProduct: null,
            presets: [],
            maxPresetSlots: 1,
            newPresetName: '',
            proAnalytics: null,
        };
    },
    computed: {
        availableRegions() {
            const set = new Set();
            this.marketPlayers.forEach(p => { if (p.detailed_stats?.region_name) set.add(p.detailed_stats.region_name); });
            this.banquillo.forEach(b => { if (b.player?.detailed_stats?.region_name) set.add(b.player.detailed_stats.region_name); });
            return Array.from(set).sort((a, b) => a.localeCompare(b));
        },
        sortedSlotItems() {
            if (!this.showItemSelector) return [];
            return this.inventoryItems
                .filter(i => i.slot_type === this.showItemSelector)
                .slice()
                .sort((a, b) => (parseFloat(b.stat_multiplier) - parseFloat(a.stat_multiplier)) || a.name.localeCompare(b.name));
        },
        filteredMarketPlayers() {
            let result = [...this.marketPlayers];
            if (this.marketActivityFilter === 'ACTIVE') result = result.filter(p => p.is_active_player);
            else if (this.marketActivityFilter === 'UPCOMING') result = result.filter(p => p.has_upcoming_event);
            if (this.selectedRegion !== 'ALL') result = result.filter(p => p.detailed_stats?.region_name === this.selectedRegion);
            if (this.searchQuery.trim() !== '') result = result.filter(p => p.name.toLowerCase().includes(this.searchQuery.toLowerCase()));
            if (this.selectedRarity !== 'ALL') result = result.filter(p => p.detailed_stats?.rarity === this.selectedRarity);
            result = result.sort((a, b) => (this.sortBy === 'price_desc') ? b.price - a.price : a.price - b.price);
            return result;
        },
        filteredRanking() {
            let result = [...this.rankingPlayers];
            if (this.searchRanking.trim() !== '') result = result.filter(m => m.name.toLowerCase().includes(this.searchRanking.toLowerCase()));
            result = result.sort((a, b) => {
                if (this.sortRankingBy === 'points_desc') return b.points - a.points;
                if (this.sortRankingBy === 'name_asc') return a.name.localeCompare(b.name);
                return 0;
            });
            if (this.rankingLimit !== 'ALL') result = result.slice(0, parseInt(this.rankingLimit));
            return result;
        },
        bulkSellTotal() {
            return this.banquillo.filter(p => this.selectedBulk.includes(p.id)).reduce((total, p) => total + this.getSellPrice(p), 0);
        }
    },
    created() {
        axios.interceptors.response.use(
            response => response,
            error => {
                if (error.response && error.response.status === 401) { window.location.href = '/login'; }
                return Promise.reject(error);
            }
        );
    },
    mounted() {
        this.loadTeam(); this.loadMarket(); this.loadHistory(); this.checkDailyReward();
    },
    methods: {
        // --- CUSTOM UI HELPERS ---
        showToast(message, type = 'info') {
            this.toast = { show: true, message, type };
            setTimeout(() => { this.toast.show = false; }, 3000);
        },
        showConfirm(message, callback) {
            this.confirmDialog = { show: true, message, onConfirm: callback };
        },
        closeConfirm() { this.confirmDialog.show = false; },
        executeConfirm() {
            if (this.confirmDialog.onConfirm) this.confirmDialog.onConfirm();
            this.closeConfirm();
        },

        changeView(view) {
            this.currentView = view;
            this.isBulkMode = false;
            this.selectedBulk = [];
            if (view === 'ranking') this.loadRanking();
            if (view === 'achievements') { this.loadAchievements(); this.loadWeeklyMissions(); }
            if (view === 'paypal_shop') this.loadShopCatalog();
            if (view === 'roster') this.loadPresets();
            if (view === 'history' && this.cosmetics.has_qol_pro) this.loadProAnalytics();
        },
        async checkDailyReward() {
            try {
                const response = await axios.post('/api/claim-daily-reward');
                if (response.data.status === 'claimed') {
                    this.dailyReward = response.data;
                    this.showRewardModal = true;
                    this.wallet = response.data.wallet;
                }
            } catch (error) { console.log('Sin premio diario nuevo.'); }
        },
        async loadTeam() {
            try {
                const response = await axios.get('/api/my-team');
                const roster = response.data.roster || [];
                this.titulares = roster.filter(p => p.status === 'starter');
                this.banquillo = roster.filter(p => p.status === 'bench');
                this.inventoryItems = response.data.inventory_items || [];
                this.wallet = response.data.wallet || { coins: 0, gems: 0 };
                this.totalPoints = response.data.total_points || 0;
                this.lastRoundSummary = response.data.last_round_summary || null;
                this.weeklyDuel = response.data.weekly_duel || null;
                if (response.data.cosmetics) this.cosmetics = response.data.cosmetics;
                if (!this.captainId && this.titulares.length > 0) {
                    const cap = this.titulares.find(p => p.is_captain);
                    this.captainId = cap ? cap.id : this.titulares[0].id;
                }
                this.sortBench();
            } catch (error) { console.error(error); }
        },
        matchesBenchFilter(element) {
            if (this.benchSearch.trim() !== '') {
                const name = (element.player?.user?.name || '').toLowerCase();
                if (!name.includes(this.benchSearch.toLowerCase())) return false;
            }
            if (this.benchRegion !== 'ALL') {
                if (element.player?.detailed_stats?.region_name !== this.benchRegion) return false;
            }
            if (this.benchFilter === 'UPCOMING') {
                if (!element.player?.detailed_stats?.has_upcoming_event) return false;
            } else if (this.benchFilter === 'FUSION') {
                if (this.getCopiesCount(element.fantasy_real_player_id, element.level_multiplier) < 3) return false;
            }
            return true;
        },
        sortBench() {
            const getPrice = (el) => el.player?.detailed_stats?.dynamic_price || el.buy_price || 0;
            this.banquillo.sort((a, b) => {
                if (this.benchSort === 'price_desc') return getPrice(b) - getPrice(a);
                if (this.benchSort === 'price_asc') return getPrice(a) - getPrice(b);
                if (this.benchSort === 'mult_desc') return this.getTotalMultiplier(b) - this.getTotalMultiplier(a);
                if (this.benchSort === 'name_asc') return (a.player?.user?.name || '').localeCompare(b.player?.user?.name || '');
                return 0;
            });
        },
        async loadMarket() {
            try {
                const response = await axios.get('/api/market-players');
                this.marketPlayers = response.data || [];
            } catch (error) { console.error(error); }
        },
        async loadHistory() {
            try {
                const response = await axios.get('/api/fantasy-history');
                this.historyData = response.data || [];
            } catch (error) { console.error(error); }
        },
        async loadRanking() {
            try {
                const response = await axios.get('/api/fantasy-ranking');
                this.rankingPlayers = response.data || [];
            } catch (error) { console.error(error); }
        },
        async buyPlayer(playerId) {
            try {
                const response = await axios.post('/api/buy-player', { player_id: playerId });
                this.showToast(response.data.message, 'success');
                this.loadTeam(); this.loadMarket();
            } catch (error) { this.showToast(error.response?.data?.error || 'Error al comprar', 'error'); }
        },

        getSellPrice(element) {
            const marketVal = element?.player?.detailed_stats?.dynamic_price || element?.buy_price || 0;
            return Math.round(marketVal * 0.8);
        },

        sellPlayerConfirm(rosterId, sellPrice) {
            this.showConfirm(`¿Vender este Blader por ${sellPrice} Créditos? Los objetos equipados volverán al inventario.`, async () => {
                try {
                    const res = await axios.post('/api/sell-player', { roster_id: rosterId });
                    this.showToast(res.data.message || `Blader vendido por ${sellPrice} Créditos.`, 'success');
                    this.loadTeam(); this.loadMarket();
                } catch (error) { this.showToast('Error al vender', 'error'); }
            });
        },

        setCaptain(rosterId) { this.captainId = rosterId; },
        checkLimit() {
            if (this.titulares.length > 3) {
                this.showToast('⚠️ Máximo 3 titulares permitidos.', 'error');
                this.banquillo.push(this.titulares.pop());
            }
        },
        async saveLineup() {
            this.isSaving = true;
            const allPlayers = [
                ...this.titulares.map(p => ({ id: p.id, status: 'starter', is_captain: p.id === this.captainId })),
                ...this.banquillo.map(p => ({ id: p.id, status: 'bench', is_captain: false }))
            ];
            try {
                await axios.post('/api/save-lineup', { roster: allPlayers });
                this.showToast('✅ Alineación Guardada', 'success');
                this.loadTeam();
            } catch (error) { this.showToast('❌ Error al guardar', 'error'); }
            finally { this.isSaving = false; }
        },

        // --- SISTEMA GACHA (JUGADORES) ---
        normalizeRarity(r) {
            if (!r) return 'comun';
            return r.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        },
        triggerEpicFlash(rarityLabel) {
            if (!['LEGENDARIO', 'ÉPICO', 'RARO'].includes(rarityLabel)) return 0;
            this.gachaFlash = rarityLabel;
            if (typeof navigator !== 'undefined' && navigator.vibrate) {
                if (rarityLabel === 'LEGENDARIO') navigator.vibrate([50, 35, 90, 35, 120]);
                else if (rarityLabel === 'ÉPICO') navigator.vibrate([35, 25, 65]);
                else navigator.vibrate(25);
            }
            const duration = rarityLabel === 'LEGENDARIO' ? 750 : (rarityLabel === 'ÉPICO' ? 580 : 380);
            setTimeout(() => { this.gachaFlash = null; }, duration);
            return duration;
        },
        async openPack(type, amount) {
            let cost = 40;
            if (type === 'premium') cost = (amount === 10) ? 850 : (100 * amount);
            else cost = (amount === 10) ? 350 : (40 * amount);
            if (this.wallet.gems < cost) return this.showToast(`Necesitas ${cost} 💎`, 'error');
            this.isOpeningPack = true;
            try {
                const response = await axios.post('/api/open-pack', { type: type, amount: amount });
                const players = response.data.players || [];
                const order = { 'COMÚN': 1, 'RARO': 2, 'ÉPICO': 3, 'LEGENDARIO': 4 };
                let best = 'COMÚN';
                players.forEach(p => {
                    const r = p.detailed_stats?.rarity || 'COMÚN';
                    if ((order[r] || 1) > (order[best] || 1)) best = r;
                });
                this.gachaBestRarity = this.normalizeRarity(best);

                setTimeout(() => {
                    this.isOpeningPack = false;
                    const flashMs = this.triggerEpicFlash(best);
                    setTimeout(() => {
                        this.gachaResults = players;
                        this.loadTeam();
                    }, flashMs > 0 ? Math.round(flashMs * 0.72) : 0);
                }, 550);
            } catch (error) {
                this.isOpeningPack = false;
                this.showToast(error.response?.data?.error || 'Error al abrir', 'error');
            }
        },
        async sellFromGacha(index, rosterId, price) {
            try {
                await axios.post('/api/sell-player', { roster_id: rosterId });
                this.showToast(`Vendido por ${Math.round(price * 0.8)} ⟠`, 'success');
                this.gachaResults.splice(index, 1);
                this.loadTeam();
                if (this.gachaResults.length === 0) this.closeGachaModal();
            } catch (error) { this.showToast('Error al vender', 'error'); }
        },
        closeGachaModal() { this.gachaResults = []; },

        // --- SISTEMA GACHA (OBJETOS RPG) ---
        async openItemGacha(currency, amount = 1) {
            const costCoins = amount === 5 ? 900 : 200;
            const costGems = amount === 5 ? 110 : 25;
            if (currency === 'coins' && this.wallet.coins < costCoins) return this.showToast(`Necesitas ${costCoins} ⟠`, 'error');
            if (currency === 'gems' && this.wallet.gems < costGems) return this.showToast(`Necesitas ${costGems} 💎`, 'error');

            this.isOpeningItem = true;
            try {
                const response = await axios.post('/api/open-item-pack', { currency: currency, amount: amount });
                const items = response.data.items || (response.data.item ? [response.data.item] : []);
                let best = 'COMÚN';
                items.forEach(it => {
                    if (it.rarity === 'ÉPICO') best = 'ÉPICO';
                    else if (it.rarity === 'RARO' && best !== 'ÉPICO') best = 'RARO';
                });
                setTimeout(() => {
                    this.isOpeningItem = false;
                    if (best === 'ÉPICO' || best === 'RARO') {
                        this.triggerEpicFlash(best);
                    }
                    if (items.length > 1) {
                        this.supplyResults = items;
                    } else if (items[0]) {
                        this.showToast(`¡${items[0].rarity}: ${items[0].name} (x${items[0].stat_multiplier})!`, 'success');
                    }
                    this.loadTeam();
                }, 550);
            } catch (error) {
                this.isOpeningItem = false;
                this.showToast(error.response?.data?.error || 'Error de suministros', 'error');
            }
        },

        // --- SISTEMA EQUIPAMIENTO ---
        async handleEquip(rosterId, itemId, slotType) {
            try {
                await axios.post('/api/equip-item', { roster_id: rosterId, item_id: itemId, slot_type: slotType });
                this.showItemSelector = null;
                this.showToast(itemId ? 'Objeto equipado.' : 'Objeto desequipado.', 'success');
                await this.loadTeam();
                const updatedPlayer = this.titulares.find(p => p.id === rosterId) || this.banquillo.find(p => p.id === rosterId);
                if (updatedPlayer) this.selectedPlayer.equipped_items = updatedPlayer.equipped_items;
            } catch (error) { this.showToast(error.response?.data?.error || 'Error al equipar', 'error'); }
        },
        getTotalMultiplier(player) {
            if (!player) return 1.0;
            let total = parseFloat(player.level_multiplier || 1.0);

            if (player.equipped_items) {
                Object.values(player.equipped_items).forEach(item => {
                    if (item && item.stat_multiplier) {
                        // Sumamos solo el extra (Ej: 1.05 aporta +0.05)
                        total += (parseFloat(item.stat_multiplier) - 1.0);
                    }
                });
            }
            return parseFloat(total.toFixed(2));
        },

        // --- SISTEMA FUSIÓN (ALQUIMIA) ---
        getCopiesCount(realPlayerId, multiplier) {
            return this.banquillo.filter(p => p.fantasy_real_player_id === realPlayerId && p.level_multiplier === multiplier).length;
        },
        fusePlayerConfirm(realPlayerId, currentLevel) {
            const txt = currentLevel === 1.0 ? 'Premium x1.2' : 'Súper Cibernético x1.5';
            this.showConfirm(`¿Fusionar 3 copias y evolucionar a versión ${txt}?`, async () => {
                try {
                    const response = await axios.post('/api/fuse-players', { fantasy_real_player_id: realPlayerId, current_level: currentLevel });
                    this.showToast(response.data.message, 'success');
                    this.closeModal();
                    this.loadTeam();
                } catch (error) { this.showToast(error.response?.data?.error || 'Error en fusión', 'error'); }
            });
        },

        // --- MODAL Y BULK SELL ---
        openPlayerModal(item, context) {
            if (context === 'roster') {
                const realPlayerId = item.fantasy_real_player_id;
                const currentMult = item.level_multiplier;
                const marketVal = item.player?.detailed_stats?.dynamic_price || item.buy_price;
                this.selectedPlayer = {
                    id: item.id, fantasy_real_player_id: realPlayerId, name: item.player.user.name, price: marketVal, sell_price: Math.round(marketVal * 0.8), stats: item.player.detailed_stats,
                    context: 'roster', level_multiplier: currentMult, copies_count: this.getCopiesCount(realPlayerId, currentMult),
                    equipped_items: item.equipped_items || {},
                    total_multiplier: this.getTotalMultiplier(item)
                };
            } else {
                this.selectedPlayer = { id: item.id, name: item.name, price: item.price, stats: item.detailed_stats, context: 'market' };
            }
        },
        closeModal() { this.selectedPlayer = null; this.showItemSelector = null; },
        toggleBulkMode() { this.isBulkMode = !this.isBulkMode; this.selectedBulk = []; },
        handleBenchClick(element) {
            if (this.isBulkMode) {
                const idx = this.selectedBulk.indexOf(element.id);
                if (idx > -1) this.selectedBulk.splice(idx, 1);
                else this.selectedBulk.push(element.id);
            } else { this.openPlayerModal(element, 'roster'); }
        },
        executeBulkSellConfirm() {
            this.showConfirm(`¿Vender ${this.selectedBulk.length} jugadores por ${this.bulkSellTotal} Créditos?`, async () => {
                this.isSaving = true;
                try {
                    await axios.post('/api/bulk-sell', { roster_ids: this.selectedBulk });
                    this.showToast(`Ganaste ${this.bulkSellTotal} Créditos`, 'success');
                    this.toggleBulkMode();
                    this.loadTeam();
                } catch (error) { this.showToast(error.response?.data?.error || 'Error venta', 'error'); }
                finally { this.isSaving = false; }
            });
        },

        // --- A.4 LOGROS ---
        async loadAchievements() {
            try {
                const res = await axios.get('/api/achievements');
                this.achievements = res.data || [];
            } catch (e) { console.error(e); }
        },
        async claimAchievement(key) {
            try {
                const res = await axios.post('/api/achievements/claim', { achievement_key: key });
                this.showToast(res.data.message, 'success');
                if (res.data.wallet) this.wallet = res.data.wallet;
                this.loadAchievements();
            } catch (e) { this.showToast(e.response?.data?.error || 'Error al reclamar', 'error'); }
        },
        async loadWeeklyMissions() {
            try {
                const res = await axios.get('/api/weekly-missions');
                this.weeklyMissions = res.data.missions || [];
                this.weeklyMissionsWeek = res.data.week_key || '';
            } catch (e) { console.error(e); }
        },
        async claimWeeklyMission(key) {
            try {
                const res = await axios.post('/api/weekly-missions/claim', { mission_key: key });
                this.showToast(res.data.message, 'success');
                if (res.data.wallet) this.wallet = res.data.wallet;
                this.loadWeeklyMissions();
            } catch (e) { this.showToast(e.response?.data?.error || 'Error al reclamar misión', 'error'); }
        },

        // --- C.1 - C.4 TIENDA PAYPAL NO-P2W Y COSMÉTICOS ---
        async loadShopCatalog() {
            try {
                const res = await axios.get('/api/shop-catalog');
                this.shopCatalog = res.data;
                if (res.data?.active) this.cosmetics = { ...this.cosmetics, ...res.data.active };
            } catch (e) { console.error(e); }
        },
        async equipCosmetic(type, key) {
            try {
                const res = await axios.post('/api/cosmetics/equip', { cosmetic_type: type, cosmetic_key: key || null });
                this.showToast(res.data.message, 'success');
                this.loadTeam();
                this.loadShopCatalog();
            } catch (e) { this.showToast(e.response?.data?.error || 'Error cosmético', 'error'); }
        },
        loadPayPalSdk(clientId, currency) {
            return new Promise((resolve, reject) => {
                if (window.paypal) return resolve(window.paypal);
                const script = document.createElement('script');
                script.src = `https://www.paypal.com/sdk/js?client-id=${encodeURIComponent(clientId)}&currency=${encodeURIComponent(currency || 'EUR')}`;
                script.onload = () => resolve(window.paypal);
                script.onerror = () => reject(new Error('No se pudo cargar PayPal SDK'));
                document.head.appendChild(script);
            });
        },
        async openPayPalCheckout(product) {
            this.selectedPayPalProduct = product;
            if (!this.shopCatalog?.paypal?.configured) return;
            try {
                const paypal = await this.loadPayPalSdk(this.shopCatalog.paypal.client_id, this.shopCatalog.paypal.currency);
                this.$nextTick(() => {
                    const container = document.getElementById('fantasy-paypal-buttons');
                    if (!container) return;
                    container.innerHTML = '';
                    paypal.Buttons({
                        createOrder: async () => {
                            const res = await axios.post('/api/shop/paypal/order', { product_key: product.key });
                            return res.data.order_id;
                        },
                        onApprove: async (data) => {
                            try {
                                const res = await axios.post('/api/shop/paypal/capture', { order_id: data.orderID });
                                this.showToast(res.data.message, 'success');
                                this.closePayPalCheckout();
                                await this.loadTeam();
                                await this.loadShopCatalog();
                            } catch (err) {
                                this.showToast(err.response?.data?.error || 'Error capturando pago', 'error');
                            }
                        },
                        onError: () => {
                            this.showToast('Error procesando el pago en PayPal.', 'error');
                        }
                    }).render('#fantasy-paypal-buttons');
                });
            } catch (e) {
                this.showToast('No se pudo iniciar PayPal.', 'error');
            }
        },
        closePayPalCheckout() { this.selectedPayPalProduct = null; },

        // --- C.3 QOL PRESETS Y ANALÍTICA PRO ---
        async loadPresets() {
            try {
                const res = await axios.get('/api/presets');
                this.presets = res.data.presets || [];
                this.maxPresetSlots = res.data.max_slots || 1;
            } catch (e) { console.error(e); }
        },
        async savePreset() {
            if (!this.newPresetName.trim()) return this.showToast('Escribe un nombre para el preset.', 'error');
            try {
                const res = await axios.post('/api/presets', { name: this.newPresetName.trim() });
                this.showToast(res.data.message, 'success');
                this.newPresetName = '';
                this.loadPresets();
            } catch (e) { this.showToast(e.response?.data?.error || 'Error guardando preset', 'error'); }
        },
        async applyPreset(id) {
            try {
                const res = await axios.post(`/api/presets/${id}/apply`);
                this.showToast(res.data.message, 'success');
                await this.loadTeam();
            } catch (e) { this.showToast(e.response?.data?.error || 'Error aplicando preset', 'error'); }
        },
        async deletePreset(id) {
            try {
                await axios.delete(`/api/presets/${id}`);
                this.showToast('Preset eliminado.', 'info');
                this.loadPresets();
            } catch (e) { this.showToast('Error eliminando preset', 'error'); }
        },
        async loadProAnalytics() {
            try {
                const res = await axios.get('/api/analytics-pro');
                this.proAnalytics = res.data;
            } catch (e) { console.error(e); }
        }
    }
}
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Rajdhani:wght@500;700&family=Share+Tech+Mono&display=swap');
.fantasy-app-container { background-color: #0b0c10; color: #c5c6c7; min-height: 100vh; padding: 20px 15px 100px 15px; font-family: 'Rajdhani', sans-serif; max-width: 600px; margin: 0 auto; position: relative; overflow-x: hidden; box-sizing: border-box; }

/* TOAST NOTIFICATIONS */
.cyber-toast { position: fixed; top: 20px; left: 50%; transform: translateX(-50%); padding: 12px 18px; background: rgba(18, 20, 26, 0.95); border: 1px solid #333; border-radius: 8px; font-family: 'Share Tech Mono'; font-size: 0.85rem; z-index: 5000; box-shadow: 0 10px 25px rgba(0,0,0,0.8); display: flex; align-items: center; gap: 10px; color: #fff; min-width: 240px; max-width: 90vw; box-sizing: border-box; text-align: center; }
.cyber-toast.success { border-bottom: 3px solid #00ffcc; }
.cyber-toast.error { border-bottom: 3px solid #ff0055; }
.cyber-toast.info { border-bottom: 3px solid #66fcf1; }
.slide-down-enter-active, .slide-down-leave-active { transition: all 0.3s ease; }
.slide-down-enter, .slide-down-leave-to { transform: translate(-50%, -100px); opacity: 0; }

.cyber-header { display: flex; flex-direction: column; gap: 15px; border-bottom: 1px solid #1f2833; padding-bottom: 20px; margin-bottom: 25px; }
.header-top { display: flex; justify-content: space-between; align-items: center; }
.cyber-title { font-size: 1.5rem; font-weight: 700; letter-spacing: 2px; }
.neon-text { color: #66fcf1; text-shadow: 0 0 10px rgba(102, 252, 241, 0.5); }
.status-bar { font-family: 'Share Tech Mono', monospace; font-size: 0.8rem; color: #45a29e; display: flex; align-items: center; gap: 5px; }
.status-dot { width: 8px; height: 8px; background-color: #66fcf1; border-radius: 50%; box-shadow: 0 0 8px #66fcf1; }
.hud-stats { display: flex; gap: 10px; }
.stat-box { flex: 1; background: #12141a; border: 1px solid #1f2833; border-radius: 8px; padding: 10px; border-left: 3px solid #ccc; }
.stat-box.coins { border-left-color: #f2a900; }
.stat-box.gems { border-left-color: #e0129a; }
.stat-box.points { border-left-color: #00ffcc; }
.stat-label { font-size: 0.7rem; color: #45a29e; font-family: 'Share Tech Mono'; display: block; }
.stat-value { font-size: 1.1rem; font-weight: 700; color: #fff; }
.drag-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; min-height: 185px; }
.cyber-card { min-height: 195px; height: auto; min-width: 0; display: flex; flex-direction: column; align-items: center; justify-content: space-between; gap: 4px; padding: 10px 6px; border-radius: 8px; position: relative; overflow: hidden; background: #12141a; border: 1px solid #333; cursor: pointer; transition: 0.2s; box-sizing: border-box; }
.disabled-card { opacity: 0.5; filter: grayscale(100%); pointer-events: none; }
.is-cap-card { border-top: 3px solid #f2a900 !important; box-shadow: 0 0 10px rgba(242, 169, 0, 0.3); }

/* Etiquetas Adaptadas */
.premium-badge { position: absolute; top: 0; right: 0; background: #f2a900; color: #000; font-size: 0.6rem; font-weight: bold; padding: 3px 5px; border-bottom-left-radius: 8px; font-family: 'Share Tech Mono', monospace; z-index: 10; }
.captain-btn { background: rgba(0,0,0,0.5); border: 1px solid #f2a900; color: #f2a900; font-size: 0.6rem; padding: 2px 4px; border-radius: 4px; z-index: 5; font-family: 'Share Tech Mono'; cursor: pointer; }
.captain-btn.active { background: #f2a900; color: #000; font-weight: bold; }
.player-name { font-size: 0.85rem; color: #fff; font-weight: 700; text-align: center; z-index: 2; width: 100%; padding: 0 4px; margin-top: 2px; box-sizing: border-box; line-height: 1.15; white-space: normal; word-break: break-word; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
.player-price-badge { background: rgba(0,0,0,0.6); color: #f2a900; padding: 2px 6px; border-radius: 4px; font-family: 'Share Tech Mono'; font-size: 0.75rem; }
.cyber-zone { background: #12141a; padding: 15px; border-radius: 12px; margin-bottom: 20px; border: 1px solid #1f2833; }
.zone-starters { border-top: 3px solid #66fcf1; }
.zone-bench { border-top: 3px solid #ff0055; transition: 0.3s; }
.zone-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; }
.zone-header h3 { margin: 0; font-size: 1.2rem; color: #fff; }
.counter { font-family: 'Share Tech Mono', monospace; background: #1f2833; padding: 2px 8px; border-radius: 4px; }
.limit-reached { background: #66fcf1; color: #0b0c10; }
.buy-btn { width: 90%; background: #66fcf1; color: #0b0c10; border: none; padding: 5px; font-family: 'Rajdhani', sans-serif; font-weight: 700; font-size: 0.8rem; border-radius: 4px; cursor: pointer; z-index: 10; transition: 0.2s; text-transform: uppercase; letter-spacing: 1px; }
.sell-btn { width: 90%; background: transparent; color: #ff0055; border: 1px solid #ff0055; padding: 3px; font-family: 'Rajdhani', sans-serif; font-weight: 700; font-size: 0.7rem; border-radius: 4px; cursor: pointer; z-index: 10; transition: 0.2s; margin-top: 5px; }

/* BULK MODE & FUSION CHIVATO */
.bulk-toggle-btn { background: transparent; color: #45a29e; border: 1px solid #45a29e; font-family: 'Share Tech Mono'; font-size: 0.7rem; padding: 4px 8px; border-radius: 4px; cursor: pointer; }
.bulk-toggle-btn.active { background: #ff0055; border-color: #ff0055; color: white; }
.bulk-mode-active { border-color: #ff0055; box-shadow: inset 0 0 20px rgba(255,0,85,0.1); }
.bulk-checkbox { position: absolute; top: 5px; left: 5px; width: 20px; height: 20px; border: 2px solid #ff0055; border-radius: 4px; display: flex; align-items: center; justify-content: center; background: rgba(0,0,0,0.5); color: #ff0055; font-weight: bold; z-index: 20;}
.selected-for-sell { border-color: #ff0055 !important; background: rgba(255,0,85,0.2) !important; }

.fusion-ready-tag { position: absolute; top: 0; left: 0; background: #00ffcc; color: #000; font-size: 0.55rem; font-weight: 900; padding: 3px 6px; border-bottom-right-radius: 8px; font-family: 'Share Tech Mono', monospace; z-index: 10; letter-spacing: 0.5px; box-shadow: 0 0 8px #00ffcc; animation: neonPulse 1.5s infinite ease-in-out; }
@keyframes neonPulse { 0% { opacity: 0.7; box-shadow: 0 0 4px #00ffcc; } 50% { opacity: 1; box-shadow: 0 0 12px #00ffcc; } 100% { opacity: 0.7; box-shadow: 0 0 4px #00ffcc; } }

/* RPG SLOTS & INVENTORY */
.equipment-slots-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin: 15px 0; }
.slot-box { background: rgba(0,0,0,0.5); border: 1px dashed #45a29e; border-radius: 6px; padding: 8px; height: 65px; display: flex; flex-direction: column; justify-content: center; align-items: center; position: relative; cursor: pointer; transition: 0.2s;}
.slot-box:hover { border-color: #66fcf1; background: rgba(102, 252, 241, 0.1); }
.slot-label { position: absolute; top: 2px; left: 4px; font-size: 0.55rem; color: #45a29e; font-family: 'Share Tech Mono'; }
.slot-empty { text-align: center; opacity: 0.4; }
.slot-empty p { font-size: 0.6rem; margin: 0; }
.equipped-item-info { display: flex; flex-direction: column; align-items: center; text-align: center; }
.item-dot { width: 6px; height: 6px; border-radius: 50%; margin-bottom: 3px; }
.item-name-mini { font-size: 0.64rem; color: #fff; font-weight: bold; width: 100%; line-height: 1.15; white-space: normal; word-break: break-word; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
.item-mult-mini { font-size: 0.6rem; color: #66fcf1; font-family: 'Share Tech Mono'; }
.inventory-selector-overlay { position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: #0b0c10; z-index: 50; border-radius: 12px; display: flex; flex-direction: column; }
.inventory-content { padding: 15px; display: flex; flex-direction: column; height: 100%; box-sizing: border-box; }
.inv-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; }
.inv-header h3 { font-size: 1rem; color: #66fcf1; margin: 0; }
.inv-list { overflow-y: auto; flex-grow: 1; display: flex; flex-direction: column; gap: 8px; }
.inv-item { background: #12141a; padding: 10px; border-radius: 4px; border-left: 3px solid #333; display: flex; justify-content: space-between; gap: 8px; cursor: pointer; }
.inv-item.none { border-left-color: #ff0055; color: #ff0055; font-size: 0.8rem; }

.market-filters { background: #12141a; padding: 12px; border-radius: 8px; margin-bottom: 16px; display: flex; flex-direction: column; gap: 8px; border: 1px solid #1f2833; box-sizing: border-box; }
.cyber-input { width: 100%; box-sizing: border-box; background: #0b0c10; border: 1px solid #45a29e; color: #fff; padding: 8px; border-radius: 4px; font-family: 'Share Tech Mono'; }
.filter-row { display: flex; gap: 8px; min-width: 0; }
.cyber-select { flex: 1; min-width: 0; width: 100%; background: #0b0c10; color: #fff; border: 1px solid #333; padding: 6px; border-radius: 4px; font-size: 0.78rem; text-overflow: ellipsis; }
.bottom-nav { position: fixed; bottom: 0; left: 0; width: 100%; height: 75px; display: flex; justify-content: space-around; align-items: center; background: #0b0c10; border-top: 1px solid #1f2833; z-index: 100; padding: 0 10px; padding-bottom: calc(10px + env(safe-area-inset-bottom)); box-sizing: border-box; }
.bottom-nav button { flex: 1; background: none; border: none; color: #45a29e; font-family: 'Share Tech Mono', monospace; font-size: 0.65rem; cursor: pointer; display: flex; flex-direction: column; align-items: center; gap: 4px; transition: 0.3s; }
.bottom-nav button.active { color: #66fcf1; text-shadow: 0 0 8px rgba(102, 252, 241, 0.5); }
.nav-center-wrapper { position: relative; display: flex; justify-content: center; width: 70px; cursor: pointer; transform: translateY(-25px); z-index: 101; }
.nav-center-btn { width: 60px; height: 60px; background: #12141a; border-radius: 50%; display: flex; justify-content: center; align-items: center; border: 3px solid #1f2833; color: #45a29e; box-shadow: 0 5px 15px rgba(0,0,0,0.6); transition: 0.3s; }
.nav-center-btn.active { border-color: #66fcf1; color: #66fcf1; box-shadow: 0 0 20px rgba(102, 252, 241, 0.4); }
.action-bar { position: fixed; bottom: 85px; left: 0; width: 100%; padding: 0 15px; z-index: 90; box-sizing: border-box; }
.cyber-btn-save { width: 100%; background: #66fcf1; color: #000; border: none; padding: 12px; font-weight: 700; clip-path: polygon(10px 0, 100% 0, 100% calc(100% - 10px), calc(100% - 10px) 100%, 0 100%, 0 10px); cursor: pointer;}
.cyber-modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.85); backdrop-filter: blur(8px); z-index: 1000; display: flex; align-items: center; justify-content: center; padding: 12px; box-sizing: border-box; }
.cyber-modal-content { background: #12141a; border: 1px solid #1f2833; border-top: 4px solid #fff; border-radius: 12px; padding: 20px; width: 100%; max-width: 420px; max-height: 86vh; overflow-y: auto; box-sizing: border-box; position: relative; }
.close-modal-btn { position: absolute; top: 15px; right: 15px; background: transparent !important; border: none !important; color: #c5c6c7; font-size: 1.5rem; font-family: 'Share Tech Mono', monospace; cursor: pointer; transition: 0.2s; padding: 0; z-index: 10; }
.modal-header { display: flex; flex-direction: column; align-items: center; gap: 10px; margin-bottom: 10px; margin-top: 10px; }
.modal-header h2 { margin: 0; font-size: 1.8rem; text-transform: uppercase; word-break: break-word; text-align: center; line-height: 1.1; }
.rarity-badge { padding: 4px 15px; border: 1px solid; border-radius: 20px; font-family: 'Share Tech Mono', monospace; font-size: 0.8rem; background: rgba(0,0,0,0.6); display: inline-block; }
.modal-footer { display: flex; justify-content: space-between; align-items: center; margin-top: 15px; border-top: 1px solid #333; padding-top: 15px; }
.modal-action-btn { padding: 8px 12px; border-radius: 4px; border: none; font-weight: 700; cursor: pointer; }
.modal-action-btn.buy { background: #66fcf1; color: #000; }
.modal-action-btn.sell { background: none; border: 1px solid #ff0055; color: #ff0055; }
.pack-box { background: #12141a; border: 1px solid #1f2833; padding: 18px; border-radius: 12px; width: 100%; max-width: 360px; box-sizing: border-box; display: flex; flex-direction: column; align-items: center; justify-content: center; position: relative; overflow: hidden; }
.pack-tier-pill { font-family: 'Share Tech Mono', monospace; font-size: 0.65rem; font-weight: bold; padding: 4px 10px; border: 1px solid; border-radius: 20px; margin-bottom: 10px; letter-spacing: 0.5px; }
.epic-pack-standard { border: 1px solid #e0129a; background: linear-gradient(160deg, #210718 0%, #100914 100%); box-shadow: 0 0 24px rgba(224, 18, 154, 0.25); }
.epic-pack-premium { border: 2px solid #f2a900; background: linear-gradient(160deg, #2b1e04 0%, #120d04 100%); box-shadow: 0 0 30px rgba(242, 169, 0, 0.35), inset 0 0 20px rgba(242, 169, 0, 0.15); }
.epic-pack-supply { border: 1px solid #45a29e; background: linear-gradient(160deg, #071e22 0%, #0b0c10 100%); box-shadow: 0 0 22px rgba(102, 252, 241, 0.18); }
.cube-float { animation: cubeFloat 2.8s ease-in-out infinite; }
@keyframes cubeFloat { 0%, 100% { transform: translateY(0px); } 50% { transform: translateY(-6px); } }

@media (max-width: 420px) {
    .fantasy-app-container { padding: 14px 10px 100px 10px; }
    .cyber-zone { padding: 12px 10px; }
    .drag-grid { gap: 7px; }
    .filter-row { flex-wrap: wrap; }
    .cyber-select { flex: 1 1 45%; font-size: 0.75rem; }
}
.premium-pack { border-color: #f2a900; box-shadow: inset 0 0 15px rgba(242, 169, 0, 0.2); }
.premium-btn { background: #f2a900 !important; color: #0b0c10 !important; box-shadow: 0 5px 15px rgba(242, 169, 0, 0.3) !important; }
.gacha-btn { background: #e0129a; color: #fff; border:none; padding:8px; border-radius:4px; font-weight:bold; cursor:pointer; width: 100%; transition: 0.2s;}
.cube-visual { font-size: 3.5rem; filter: drop-shadow(0 0 20px rgba(224, 18, 154, 0.5)); transition: transform 0.1s; text-align: center; margin-bottom: 10px; line-height: 1; }
.shake-animation { animation: shake 0.5s infinite; filter: drop-shadow(0 0 40px rgba(224, 18, 154, 0.8)); }
@keyframes shake { 0% { transform: translate(1px, 1px) rotate(0deg) scale(1); } 20% { transform: translate(-3px, 0px) rotate(5deg) scale(1.1); } 40% { transform: translate(1px, -1px) rotate(5deg) scale(1.1); } 60% { transform: translate(-3px, 1px) rotate(0deg) scale(1.1); } 80% { transform: translate(-1px, -1px) rotate(5deg) scale(1.1); } 100% { transform: translate(1px, -2px) rotate(-5deg) scale(1); } }
.gacha-reveal { animation: popIn 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards; }
@keyframes popIn { 0% { opacity: 0; transform: scale(0.5) translateY(100px); } 100% { opacity: 1; transform: scale(1) translateY(0); } }
.gacha-title { text-align: center; color: #fff; font-family: 'Share Tech Mono', monospace; margin: 0; }
.history-list { display: flex; flex-direction: column; gap: 15px; padding-bottom: 20px; }
.history-card { padding: 0; overflow: hidden; border-left: 4px solid #45a29e; }
.history-header { display: flex; justify-content: space-between; align-items: center; background: rgba(69, 162, 158, 0.1); padding: 10px 15px; border-bottom: 1px solid #1f2833; }
.history-date { font-family: 'Share Tech Mono', monospace; color: #c5c6c7; font-size: 0.9rem; }
.history-points { font-weight: 700; color: #f2a900; font-size: 1.2rem; }
.history-lineup { padding: 15px; }
.history-lineup ul { list-style: none; padding: 0; margin: 0; }
.history-player-row { display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px dashed #1f2833; }
.history-player-name { color: #fff; font-size: 0.95rem; font-weight: 500; }
.history-badges { display: flex; gap: 5px; }
.h-badge { padding: 2px 6px; border-radius: 4px; font-family: 'Share Tech Mono', monospace; font-size: 0.7rem; font-weight: bold; }
.h-badge.cap { background: #f2a900; color: #000; }
.h-badge.prem { background: #66fcf1; color: #000; }

/* C.1 TEMAS DEL TERMINAL (REDISEÑO COMPLETO DE IDENTIDAD VISUAL) */
.theme-reactor {
    background: linear-gradient(180deg, #2b0612 0%, #120409 45%, #070204 100%) !important;
    background-image: radial-gradient(circle at 50% 0%, rgba(255, 23, 68, 0.35), transparent 55%), repeating-linear-gradient(0deg, rgba(255, 0, 85, 0.04) 0px, rgba(255, 0, 85, 0.04) 1px, transparent 1px, transparent 4px) !important;
}
.theme-reactor .cyber-header { border-bottom: 2px solid #ff1744; box-shadow: 0 8px 20px -12px rgba(255, 23, 68, 0.7); }
.theme-reactor .neon-text { color: #ff2a5f !important; text-shadow: 0 0 14px rgba(255, 42, 95, 0.85) !important; }
.theme-reactor .cyber-zone { background: linear-gradient(160deg, #1d0810 0%, #100509 100%) !important; border: 1px solid rgba(255, 23, 68, 0.45) !important; box-shadow: 0 0 18px rgba(255, 0, 68, 0.14); }
.theme-reactor .stat-box { background: #1a070e !important; border-color: rgba(255, 23, 68, 0.35) !important; }
.theme-reactor .cyber-btn-save, .theme-reactor .buy-btn { background: linear-gradient(90deg, #ff0055, #ff6a00) !important; color: #fff !important; box-shadow: 0 4px 15px rgba(255, 0, 85, 0.45); }
.theme-reactor .bottom-nav { background: #14040a !important; border-top: 2px solid #ff1744 !important; }
.theme-reactor .bottom-nav button.active, .theme-reactor .nav-center-btn.active { color: #ff2a5f !important; border-color: #ff2a5f !important; box-shadow: 0 0 18px rgba(255, 42, 95, 0.55) !important; }

.theme-obsidian_gold {
    background: linear-gradient(180deg, #211803 0%, #0e0b04 50%, #050402 100%) !important;
    background-image: radial-gradient(circle at 50% 0%, rgba(255, 215, 0, 0.28), transparent 55%), linear-gradient(135deg, rgba(242, 169, 0, 0.05) 25%, transparent 25%) !important;
}
.theme-obsidian_gold .cyber-header { border-bottom: 2px solid #f2a900; box-shadow: 0 8px 22px -10px rgba(242, 169, 0, 0.6); }
.theme-obsidian_gold .neon-text { color: #ffd700 !important; text-shadow: 0 0 16px rgba(255, 215, 0, 0.85) !important; }
.theme-obsidian_gold .cyber-zone { background: linear-gradient(160deg, #1b1507 0%, #0d0a04 100%) !important; border: 1px solid rgba(242, 169, 0, 0.5) !important; box-shadow: 0 0 20px rgba(242, 169, 0, 0.14); }
.theme-obsidian_gold .stat-box { background: #171206 !important; border-color: rgba(242, 169, 0, 0.4) !important; }
.theme-obsidian_gold .cyber-btn-save, .theme-obsidian_gold .buy-btn { background: linear-gradient(90deg, #d48c00, #ffd700) !important; color: #000 !important; box-shadow: 0 4px 16px rgba(255, 215, 0, 0.4); }
.theme-obsidian_gold .bottom-nav { background: #100c03 !important; border-top: 2px solid #f2a900 !important; }
.theme-obsidian_gold .bottom-nav button.active, .theme-obsidian_gold .nav-center-btn.active { color: #ffd700 !important; border-color: #ffd700 !important; box-shadow: 0 0 20px rgba(255, 215, 0, 0.55) !important; }

.theme-cyber_matrix {
    background: #020c07 !important;
    background-image: radial-gradient(circle at 50% 0%, rgba(0, 255, 136, 0.25), transparent 55%), repeating-linear-gradient(0deg, rgba(0, 255, 136, 0.05) 0px, rgba(0, 255, 136, 0.05) 1px, transparent 1px, transparent 3px) !important;
}
.theme-cyber_matrix .cyber-header { border-bottom: 2px solid #00ff88; box-shadow: 0 8px 20px -10px rgba(0, 255, 136, 0.65); }
.theme-cyber_matrix .neon-text { color: #00ff88 !important; text-shadow: 0 0 14px rgba(0, 255, 136, 0.9) !important; }
.theme-cyber_matrix .cyber-zone { background: #04160d !important; border: 1px solid rgba(0, 255, 136, 0.45) !important; box-shadow: inset 0 0 18px rgba(0, 255, 136, 0.07); }
.theme-cyber_matrix .stat-box { background: #03130b !important; border-color: rgba(0, 255, 136, 0.35) !important; }
.theme-cyber_matrix .cyber-btn-save, .theme-cyber_matrix .buy-btn { background: linear-gradient(90deg, #00c853, #00ff88) !important; color: #021208 !important; box-shadow: 0 4px 15px rgba(0, 255, 136, 0.45); }
.theme-cyber_matrix .bottom-nav { background: #031109 !important; border-top: 2px solid #00ff88 !important; }
.theme-cyber_matrix .bottom-nav button.active, .theme-cyber_matrix .nav-center-btn.active { color: #00ff88 !important; border-color: #00ff88 !important; box-shadow: 0 0 18px rgba(0, 255, 136, 0.6) !important; }

.theme-valkyrie_blue {
    background: linear-gradient(180deg, #071e42 0%, #050f24 50%, #030712 100%) !important;
    background-image: radial-gradient(circle at 50% 0%, rgba(56, 189, 248, 0.34), transparent 55%), radial-gradient(circle at 90% 80%, rgba(139, 92, 246, 0.18), transparent 45%) !important;
}
.theme-valkyrie_blue .cyber-header { border-bottom: 2px solid #38bdf8; box-shadow: 0 8px 20px -10px rgba(56, 189, 248, 0.65); }
.theme-valkyrie_blue .neon-text { color: #38bdf8 !important; text-shadow: 0 0 14px rgba(56, 189, 248, 0.9) !important; }
.theme-valkyrie_blue .cyber-zone { background: linear-gradient(160deg, #0a1c3a 0%, #061024 100%) !important; border: 1px solid rgba(56, 189, 248, 0.5) !important; box-shadow: 0 0 18px rgba(56, 189, 248, 0.15); }
.theme-valkyrie_blue .stat-box { background: #081730 !important; border-color: rgba(56, 189, 248, 0.4) !important; }
.theme-valkyrie_blue .cyber-btn-save, .theme-valkyrie_blue .buy-btn { background: linear-gradient(90deg, #00d2ff, #3a7bd5) !important; color: #fff !important; box-shadow: 0 4px 16px rgba(0, 210, 255, 0.45); }
.theme-valkyrie_blue .bottom-nav { background: #050f24 !important; border-top: 2px solid #38bdf8 !important; }
.theme-valkyrie_blue .bottom-nav button.active, .theme-valkyrie_blue .nav-center-btn.active { color: #38bdf8 !important; border-color: #38bdf8 !important; box-shadow: 0 0 20px rgba(56, 189, 248, 0.6) !important; }

/* C.1 MARCOS HOLOGRÁFICOS ANIMADOS DE CARTAS */
.frame-neon_crimson {
    border: 2px solid #ff1744 !important;
    background: linear-gradient(160deg, #290814 0%, #12040a 100%) !important;
    box-shadow: 0 0 18px rgba(255, 23, 68, 0.7), inset 0 0 14px rgba(255, 0, 85, 0.35) !important;
    animation: crimsonPulse 2.4s infinite ease-in-out;
}
@keyframes crimsonPulse { 0%, 100% { box-shadow: 0 0 14px rgba(255, 23, 68, 0.6), inset 0 0 10px rgba(255, 0, 85, 0.25); } 50% { box-shadow: 0 0 24px rgba(255, 23, 68, 0.95), inset 0 0 18px rgba(255, 0, 85, 0.45); } }

.frame-gold_national {
    border: 2px solid #ffd700 !important;
    background: linear-gradient(155deg, #2b2006 0%, #120d03 100%) !important;
    box-shadow: 0 0 20px rgba(255, 215, 0, 0.7), inset 0 0 14px rgba(242, 169, 0, 0.3) !important;
}
.frame-gold_national::after, .frame-chrome_prism::after {
    content: ""; position: absolute; top: -50%; left: -75%; width: 50%; height: 200%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.28), transparent);
    transform: rotate(25deg); animation: holoSweep 3.2s infinite ease-in-out; pointer-events: none;
}
@keyframes holoSweep { 0% { left: -75%; } 45%, 100% { left: 140%; } }

.frame-cyber_glitch {
    border: 2px solid #00ffcc !important;
    background: linear-gradient(155deg, #062121 0%, #1c051a 100%) !important;
    box-shadow: -3px 0 12px rgba(0, 255, 204, 0.65), 3px 0 12px rgba(224, 18, 154, 0.65) !important;
    animation: glitchGlow 2s infinite alternate;
}
@keyframes glitchGlow { 0% { box-shadow: -3px 0 12px rgba(0, 255, 204, 0.7), 3px 0 12px rgba(224, 18, 154, 0.6); } 100% { box-shadow: 3px 0 14px rgba(0, 255, 204, 0.85), -3px 0 14px rgba(224, 18, 154, 0.85); } }

.frame-chrome_prism {
    border: 2px solid #e2e8f0 !important;
    background: linear-gradient(145deg, #1b2838 0%, #1e1330 50%, #0e242b 100%) !important;
    box-shadow: 0 0 20px rgba(102, 252, 241, 0.7), 0 0 10px rgba(224, 18, 154, 0.5) !important;
    animation: prismShift 5s infinite linear;
}
@keyframes prismShift { 0% { filter: hue-rotate(0deg); } 100% { filter: hue-rotate(360deg); } }

/* APERTURA ÉPICA DE CAJAS (FLUIDA CON FLASH + FLIP 3D) */
.gacha-flash-overlay { position: fixed; inset: 0; z-index: 4500; display: flex; flex-direction: column; align-items: center; justify-content: center; pointer-events: none; animation: flashFade 0.75s ease-out forwards; }
.flash-legendario { background: radial-gradient(circle, rgba(255, 215, 0, 0.85) 0%, rgba(242, 169, 0, 0.35) 45%, rgba(0,0,0,0.85) 100%); }
.flash-épico { background: radial-gradient(circle, rgba(224, 18, 154, 0.82) 0%, rgba(168, 85, 247, 0.35) 45%, rgba(0,0,0,0.85) 100%); }
.flash-raro { background: radial-gradient(circle, rgba(102, 252, 241, 0.65) 0%, rgba(0,0,0,0.75) 100%); }
.gacha-flash-ring { width: 120px; height: 120px; border-radius: 50%; border: 4px solid #fff; animation: shockwave 0.65s ease-out forwards; position: absolute; }
.gacha-flash-label { font-family: 'Share Tech Mono', monospace; font-size: 1.4rem; font-weight: bold; color: #fff; text-shadow: 0 0 20px #000; letter-spacing: 2px; z-index: 2; animation: popIn 0.25s ease-out; }
@keyframes shockwave { 0% { transform: scale(0.4); opacity: 1; } 100% { transform: scale(4.2); opacity: 0; } }
@keyframes flashFade { 0% { opacity: 0; } 20% { opacity: 1; } 75% { opacity: 1; } 100% { opacity: 0; } }

.reveal-tier-legendario { border-top: 4px solid #ffd700 !important; box-shadow: 0 0 40px rgba(255, 215, 0, 0.45); }
.reveal-tier-epico { border-top: 4px solid #e0129a !important; box-shadow: 0 0 32px rgba(224, 18, 154, 0.4); }
.reveal-tier-raro { border-top: 4px solid #66fcf1 !important; box-shadow: 0 0 24px rgba(102, 252, 241, 0.3); }

.gacha-card-anim { opacity: 0; animation: cardFlipReveal 0.45s cubic-bezier(0.2, 0.9, 0.3, 1.15) forwards; }
@keyframes cardFlipReveal { 0% { opacity: 0; transform: perspective(700px) rotateY(70deg) scale(0.85); } 100% { opacity: 1; transform: perspective(700px) rotateY(0deg) scale(1); } }
.pull-legendario { border: 2px solid #ffd700 !important; background: linear-gradient(155deg, #2d2105 0%, #120d03 100%) !important; box-shadow: 0 0 24px rgba(255, 215, 0, 0.55) !important; }
.pull-epico { border: 2px solid #e0129a !important; background: linear-gradient(155deg, #29071d 0%, #120512 100%) !important; box-shadow: 0 0 20px rgba(224, 18, 154, 0.45) !important; }
.pull-raro { border: 1px solid #66fcf1 !important; box-shadow: 0 0 12px rgba(102, 252, 241, 0.25) !important; }

/* 2.1 CROMO REAL: AVATAR Y REGIÓN */
.cromo-avatar { width: 34px; height: 34px; border-radius: 50%; object-fit: cover; border: 2px solid #45a29e; margin: 2px auto 4px auto; display: block; }
.cromo-avatar-lg { width: 64px; height: 64px; border-radius: 50%; object-fit: cover; border: 2px solid #66fcf1; box-shadow: 0 0 12px rgba(102, 252, 241, 0.4); }
.cromo-region { font-size: 0.62rem; color: #45a29e; font-family: 'Share Tech Mono', monospace; text-transform: uppercase; letter-spacing: 0.5px; }
</style>
