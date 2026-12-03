<?php

namespace App\Console\Commands;

use App\Models\Team;
use App\Models\User;
use App\Models\WarNews;
use App\Models\Zone;
use App\Services\Conquest\ConquestService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ResolveGameTurn extends Command
{
    protected $signature = 'game:resolve {--force : Ejecuta la resolución incluso en semana impar}';
    protected $description = 'Resuelve el turno de Conquista: Defensa Global, MVPs, Bonos Regionales, Historial y Reportes';

    private ConquestService $conquestService;

    public function __construct(ConquestService $conquestService)
    {
        parent::__construct();
        $this->conquestService = $conquestService;
    }

    public function handle()
    {
        $ctx = $this->conquestService->getTurnContext();
        $turnNumber = $ctx['current_round'];
        $modifierCode = $ctx['modifier']['code'] ?? 'standard_war';

        if (!$ctx['is_resolution_week'] && !$this->option('force')) {
            $this->info('📅 Semana 1/2 (Desgaste). El turno continúa hasta la semana de resolución.');
            return 0;
        }

        $this->info("⚔️ INICIANDO RESOLUCIÓN DEL TURNO R{$turnNumber} ({$ctx['modifier']['name']})...");

        $zones = Zone::all();
        $zonesById = $zones->keyBy('id');
        $zonesBySlug = $zones->keyBy('slug');
        $teamsCache = Team::select('id', 'name', 'color', 'points_x3')->get()->keyBy('id');
        $changesCount = 0;

        $discordConquests = [];
        $discordDefenses = [];

        $startDate = $ctx['start_date'];
        $endDate = Carbon::now()->endOfWeek();

        // Buffs, efectos de zona y regiones controladas
        $activeBuffs = DB::table('team_active_buffs')
            ->where('expires_at', '>', now())
            ->get()
            ->groupBy('team_id');

        $fortifiedZones = DB::table('conquest_zone_effects')
            ->where('effect_type', 'fortify')
            ->where('expires_at', '>', now())
            ->pluck('team_id', 'zone_id');

        $controlledRegions = $this->conquestService->getTeamControlledRegions($zones);

        $allVotes = DB::table('conquest_votes')->get();
        $teamGlobalDefense = [];
        $zoneAttacks = [];
        $zoneVotersByTeam = [];

        $teamVoters = [];
        $userIds = [];
        foreach ($allVotes as $vote) {
            $teamVoters[(int) $vote->team_id][] = (int) $vote->user_id;
            $userIds[] = (int) $vote->user_id;
        }

        $luckyMembers = [];
        foreach ($teamVoters as $tId => $uids) {
            $uniqueUsers = array_values(array_unique($uids));
            if (!empty($uniqueUsers)) {
                $luckyMembers[$tId] = $uniqueUsers[array_rand($uniqueUsers)];
            }
        }

        $usersCache = User::whereIn('id', array_unique($userIds))->get(['id', 'name', 'faction'])->keyBy('id');
        $userPointsMap = $this->conquestService->calculateUsersTournamentPoints($userIds, $startDate, $endDate, $modifierCode);
        $localProvincesMap = $this->conquestService->calculateUsersLocalProvinces($userIds, $startDate, $endDate);
        $borderBonus = ($modifierCode === 'xtreme_blitz') ? 1.30 : 1.15;

        $mvpAttackUserId = null;
        $mvpAttackPower = 0;
        $mvpDefenseUserId = null;
        $mvpDefensePower = 0;

        foreach ($allVotes as $vote) {
            $teamId = (int) $vote->team_id;
            $userId = (int) $vote->user_id;
            $zoneId = (int) $vote->zone_id;

            if (!isset($teamsCache[$teamId]) || !isset($zonesById[$zoneId])) {
                continue;
            }

            $zone = $zonesById[$zoneId];
            $user = $usersCache[$userId] ?? null;
            $faction = $user ? $user->faction : null;
            $teamPoints = (float) ($teamsCache[$teamId]->points_x3 ?? 0);
            $userTurnPoints = $userPointsMap[$userId] ?? 0;

            $basePower = $this->conquestService->computeBasePower($userTurnPoints, $teamPoints, $faction);
            $mults = $this->conquestService->getTeamBuffMultipliers($teamId, $activeBuffs);

            // --- ATAQUE ---
            $finalAttackPower = $basePower * $mults['attack'];
            if ($faction === 'burst' && rand(1, 100) <= 20) {
                $finalAttackPower *= 1.2;
            }
            if ($this->conquestService->hasAdjacentTerritory($teamId, $zone->slug, $zonesBySlug)) {
                $finalAttackPower *= $borderBonus;
            }
            $zoneNameKey = mb_strtolower(trim($zone->name));
            if (!empty($localProvincesMap[$userId][$zoneNameKey])) {
                $finalAttackPower *= 1.25;
            }

            if ($finalAttackPower > $mvpAttackPower) {
                $mvpAttackPower = (int) round($finalAttackPower);
                $mvpAttackUserId = $userId;
            }

            if (!isset($zoneAttacks[$zoneId][$teamId])) {
                $zoneAttacks[$zoneId][$teamId] = 0;
            }
            $zoneAttacks[$zoneId][$teamId] += $finalAttackPower;
            $zoneVotersByTeam[$zoneId][$teamId][] = $userId;

            // --- DEFENSA ---
            $defenseBasePower = $basePower;
            if (isset($luckyMembers[$teamId]) && $luckyMembers[$teamId] === $userId) {
                $defenseBasePower *= 2;
            }
            if ($faction === 'metal' && rand(1, 100) <= 33) {
                $defenseBasePower *= 1.1;
            }

            $finalDefensePower = $defenseBasePower * $mults['defense'];
            if (!empty($controlledRegions[$teamId])) {
                $finalDefensePower *= 1.10;
            }

            if ($finalDefensePower > $mvpDefensePower) {
                $mvpDefensePower = (int) round($finalDefensePower);
                $mvpDefenseUserId = $userId;
            }

            if (!isset($teamGlobalDefense[$teamId])) {
                $teamGlobalDefense[$teamId] = 0;
            }
            $teamGlobalDefense[$teamId] += $finalDefensePower;
        }

        $battleOfTurnZoneId = null;
        $tightestScore = PHP_INT_MAX;

        DB::transaction(function () use (
            $zones,
            $teamsCache,
            $usersCache,
            $teamGlobalDefense,
            $zoneAttacks,
            $zoneVotersByTeam,
            $fortifiedZones,
            $luckyMembers,
            $turnNumber,
            $modifierCode,
            $mvpAttackUserId,
            $mvpAttackPower,
            $mvpDefenseUserId,
            $mvpDefensePower,
            &$battleOfTurnZoneId,
            &$tightestScore,
            &$changesCount,
            &$discordConquests,
            &$discordDefenses
        ) {
            foreach ($zones as $zone) {
                $this->line("--- Analizando {$zone->name} ---");

                $currentOwnerId = $zone->team_id ? (int) $zone->team_id : null;
                $zoneDefBonus = max(1, (int) ($zone->defense_bonus ?? 1));
                $defensePower = ($currentOwnerId && isset($teamGlobalDefense[$currentOwnerId]))
                    ? (int) round($teamGlobalDefense[$currentOwnerId] * $zoneDefBonus)
                    : ($modifierCode === 'fortified_wilds' ? 30 : 0);

                // Fortificación activa sobre esta zona concreta (x1.5 defensa)
                $isFortified = ($currentOwnerId && isset($fortifiedZones[$zone->id]) && (int) $fortifiedZones[$zone->id] === $currentOwnerId);
                if ($isFortified) {
                    $defensePower = (int) round($defensePower * 1.5);
                }

                $ownerName = ($currentOwnerId && isset($teamsCache[$currentOwnerId]))
                    ? $teamsCache[$currentOwnerId]->name
                    : 'Zona Neutral';

                $attackers = $zoneAttacks[$zone->id] ?? [];
                if ($currentOwnerId && isset($attackers[$currentOwnerId])) {
                    unset($attackers[$currentOwnerId]);
                }

                if (empty($attackers)) {
                    if ($currentOwnerId) {
                        $zone->streak = ((int) $zone->streak) + 1;
                        $zone->save();
                    }
                    continue;
                }

                arsort($attackers);
                $bestAttackerId = array_key_first($attackers);
                $bestAttackerPower = (int) round($attackers[$bestAttackerId]);
                $bestAttackerName = $teamsCache[$bestAttackerId]->name ?? 'Desconocido';

                $margin = abs($bestAttackerPower - $defensePower);
                if ($bestAttackerPower > 0 && $margin < $tightestScore) {
                    $tightestScore = $margin;
                    $battleOfTurnZoneId = $zone->id;
                }

                $otherAttackers = $attackers;
                unset($otherAttackers[$bestAttackerId]);
                $topOthers = array_slice($otherAttackers, 0, 3, true);

                $secondBestPower = !empty($otherAttackers) ? (int) round(reset($otherAttackers)) : 0;
                $isAttackerTie = ($bestAttackerPower > 0 && $bestAttackerPower === $secondBestPower);

                if ($bestAttackerPower > $defensePower && !$isAttackerTie) {
                    $diff = $bestAttackerPower - $defensePower;
                    $oldOwnerName = $currentOwnerId ? $ownerName : 'Zona Neutral';
                    $previousStreak = (int) $zone->streak;

                    $zone->team_id = $bestAttackerId;
                    $zone->streak = 1;
                    $zone->save();
                    $changesCount++;

                    DB::table('conquest_history')->insert([
                        'turn_number' => $turnNumber,
                        'zone_id' => $zone->id,
                        'winner_team_id' => $bestAttackerId,
                        'loser_team_id' => $currentOwnerId,
                        'date_won' => now()->toDateString(),
                        'points_spent' => $bestAttackerPower,
                        'defense_power' => $defensePower,
                        'was_conquest' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    // Desbloquear logro Conquistador a los votantes ganadores
                    foreach (array_unique($zoneVotersByTeam[$zone->id][$bestAttackerId] ?? []) as $winnerUid) {
                        $this->conquestService->unlockAchievement((int) $winnerUid, 'conqueror');
                    }

                    $discordConquests[] = "🚩 **{$zone->name}**: {$oldOwnerName} ➔ **{$bestAttackerName}**";

                    $narrative = $this->generateNarrative('conquest', [
                        'winner' => $bestAttackerName,
                        'loser' => $oldOwnerName,
                        'zone' => $zone->name,
                        'diff' => $diff,
                        'previous_streak' => $previousStreak,
                    ]);

                    $breakdown = "\n\n📊 **REPORTE DE BATALLA:**";
                    $breakdown .= "\n• 👑 **{$bestAttackerName}** (Ataque): **{$bestAttackerPower}** pts";
                    $breakdown .= "\n• 🛡️ {$oldOwnerName} (Defensa): {$defensePower} pts" . ($isFortified ? ' [FORTIFICADA]' : '');

                    foreach ($topOthers as $tId => $dmg) {
                        $tName = $teamsCache[$tId]->name ?? 'Desconocido';
                        $breakdown .= "\n• ⚔️ {$tName}: " . round($dmg) . ' pts';
                    }
                    $narrative['content'] .= $breakdown;

                    WarNews::create([
                        'title' => $narrative['title'],
                        'content' => $narrative['content'],
                        'type' => 'conquest',
                    ]);

                    $this->info("🚩 {$zone->name}: GANA {$bestAttackerName}");
                } else {
                    if ($currentOwnerId) {
                        $zone->streak = ((int) $zone->streak) + 1;
                        $zone->save();

                        // Desbloquear logro Muralla al MVP defensivo del equipo
                        if (isset($luckyMembers[$currentOwnerId])) {
                            $this->conquestService->unlockAchievement((int) $luckyMembers[$currentOwnerId], 'fortress_keeper');
                        }
                    }

                    if ($isAttackerTie && $bestAttackerPower > $defensePower) {
                        $narrativeTitle = 'EMPATE TÁCTICO EN ' . strtoupper($zone->name);
                        $narrativeContent = 'Múltiples facciones atacantes colisionaron con la misma intensidad. ';
                        if ($currentOwnerId) {
                            $narrativeContent .= "**{$ownerName}** aprovechó el caos para mantener la posición intacta.";
                            $discordDefenses[] = "⚖️ **{$zone->name}**: **{$ownerName}** resistió gracias a un empate entre atacantes.";
                        } else {
                            $narrativeContent .= 'La zona sigue siendo territorio neutral.';
                        }
                    } else {
                        $narrativeData = $this->generateNarrative('defense', [
                            'winner' => $ownerName,
                            'loser' => $bestAttackerName,
                            'zone' => $zone->name,
                            'streak' => (int) $zone->streak,
                        ]);
                        $narrativeTitle = $narrativeData['title'];
                        $narrativeContent = $narrativeData['content'];

                        if ($currentOwnerId) {
                            $discordDefenses[] = "🛡️ **{$zone->name}**: **{$ownerName}** repelió a **{$bestAttackerName}**.";
                        }
                    }

                    $breakdown = "\n\n📊 **REPORTE DE BATALLA:**";
                    $breakdown .= "\n• 🛡️ **{$ownerName}** (Defensa): **{$defensePower}** pts" . ($isFortified ? ' [FORTIFICADA]' : '');
                    $breakdown .= "\n• ⚔️ {$bestAttackerName} (Ataque): {$bestAttackerPower} pts";

                    foreach ($topOthers as $tId => $dmg) {
                        $tName = $teamsCache[$tId]->name ?? 'Desconocido';
                        $breakdown .= "\n• ⚔️ {$tName}: " . round($dmg) . ' pts';
                    }
                    $narrativeContent .= $breakdown;

                    WarNews::create([
                        'title' => $narrativeTitle,
                        'content' => $narrativeContent,
                        'type' => 'defense',
                    ]);

                    $this->line("🛡️ {$zone->name}: DEFIENDE {$ownerName} ({$defensePower})");
                }
            }

            // Boletín de cierre de turno en WarNews con MVPs reales
            $mvpAtkName = $mvpAttackUserId && isset($usersCache[$mvpAttackUserId]) ? $usersCache[$mvpAttackUserId]->name : null;
            $mvpDefName = $mvpDefenseUserId && isset($usersCache[$mvpDefenseUserId]) ? $usersCache[$mvpDefenseUserId]->name : null;
            if ($mvpAtkName || $mvpDefName) {
                $summaryLines = ["El Turno **R{$turnNumber}** ha concluido con **{$changesCount} cambios de territorio**."];
                if ($mvpAtkName) {
                    $summaryLines[] = "⚔️ **Ariete del Turno:** {$mvpAtkName} ({$mvpAttackPower} pts de ataque)";
                }
                if ($mvpDefName) {
                    $summaryLines[] = "🛡️ **MVP Defensivo:** {$mvpDefName} ({$mvpDefensePower} pts de defensa)";
                }
                WarNews::create([
                    'title' => "📡 BOLETÍN FINAL — TURNO R{$turnNumber}",
                    'content' => implode("\n", $summaryLines),
                    'type' => 'general',
                ]);
            }

            // Actualizar resumen en conquest_turns
            DB::table('conquest_turns')->where('turn_number', $turnNumber)->update([
                'mvp_attack_user_id' => $mvpAttackUserId,
                'mvp_attack_power' => $mvpAttackPower,
                'mvp_defense_user_id' => $mvpDefenseUserId,
                'mvp_defense_power' => $mvpDefensePower,
                'battle_of_turn_zone_id' => $battleOfTurnZoneId,
                'changes_count' => $changesCount,
                'resolved_at' => now(),
                'updated_at' => now(),
            ]);

            $this->info('🧹 Limpiando votos, chat de turno, efectos y buffs expirados...');
            DB::table('conquest_votes')->delete();
            DB::table('team_chat_messages')->delete();
            DB::table('team_active_buffs')->delete();
            DB::table('conquest_zone_effects')->delete();
        });

        $this->sendDiscordReport($changesCount, $discordConquests, $discordDefenses);

        $this->newLine();
        $this->info("✅ TURNO FINALIZADO. Zonas cambiadas: {$changesCount}");
        return 0;
    }

    private function generateNarrative(string $type, array $data): array
    {
        if ($type === 'conquest') {
            if (($data['previous_streak'] ?? 0) >= 3) {
                return [
                    'title' => 'CAÍDA DE LA FORTALEZA: ' . strtoupper($data['zone']),
                    'content' => "¡Golpe histórico! Tras {$data['previous_streak']} ciclos invicta, **{$data['loser']}** pierde **{$data['zone']}** ante **{$data['winner']}** por {$data['diff']} pts.",
                ];
            }

            $titles = [
                'CAÍDA DE ' . strtoupper($data['zone']),
                'NUEVO ORDEN EN ' . strtoupper($data['zone']),
                'INCURSIÓN EXITOSA: ' . strtoupper($data['winner']),
                'CAMBIO DE BANDERA EN ' . strtoupper($data['zone']),
            ];
            $contents = [
                "Las defensas de **{$data['loser']}** han colapsado. Las tropas de **{$data['winner']}** marchan victoriosas sobre las ruinas.",
                "¡Brutalidad táctica! **{$data['winner']}** ha expulsado a **{$data['loser']}** de la región con una diferencia de {$data['diff']} puntos.",
                "Se ha detectado una firma de energía masiva. **{$data['winner']}** reclama el control absoluto de la zona.",
            ];
        } else {
            $streakTag = (($data['streak'] ?? 0) >= 3) ? " ({$data['streak']} turnos invicta)" : '';
            $titles = [
                'MURALLA EN ' . strtoupper($data['zone']) . $streakTag,
                'DEFENSA FÉRREA EN ' . strtoupper($data['zone']),
                'ASALTO REPELIDO EN ' . strtoupper($data['zone']),
            ];
            $contents = [
                "**{$data['winner']}** se mantiene firme. Las tropas de **{$data['loser']}** se estrellaron contra sus escudos.",
                "A pesar de los intentos de incursión por parte de **{$data['loser']}**, el territorio sigue bajo el control de **{$data['winner']}**.",
            ];
        }

        return ['title' => $titles[array_rand($titles)], 'content' => $contents[array_rand($contents)]];
    }

    private function sendDiscordReport(int $changesCount, array $conquests, array $defenses): void
    {
        if (!app()->environment('production')) {
            return;
        }

        $webhookUrl = config('services.discord.warfeed');
        if (!$webhookUrl) {
            return;
        }

        $embedDescription = "El ciclo de guerra ha terminado. Se han registrado **{$changesCount} cambios de territorio**.";

        if (!empty($conquests)) {
            $embedDescription .= "\n\n**🔥 CONQUISTAS DESTACADAS:**\n" . implode("\n", $conquests);
        }

        if (!empty($defenses)) {
            $embedDescription .= "\n\n**🛡️ DEFENSAS HEROICAS:**\n" . implode("\n", $defenses);
        }

        if (empty($conquests) && empty($defenses)) {
            $embedDescription .= "\n\n💤 *El mapa se mantiene estable. Ninguna facción ha realizado movimientos agresivos destacados.*";
        }

        $embedDescription .= "\n\n📡 [Ver Reporte Completo en la Web](https://conquista.sbbl.es)";

        try {
            Http::timeout(5)->post($webhookUrl, [
                'content' => '@everyone 📢 **RESULTADOS DEL TURNO**',
                'embeds' => [[
                    'title' => '🌍 Actualización del Mapa Táctico',
                    'description' => $embedDescription,
                    'color' => hexdec('ffcc00'),
                    'timestamp' => now()->toIso8601String(),
                    'footer' => ['text' => 'Sistema WAR-NET AI v2.2'],
                ]],
                'allowed_mentions' => ['parse' => ['everyone']],
            ]);
        } catch (\Exception $e) {
            Log::error('Error enviando reporte a Discord: ' . $e->getMessage());
        }
    }
}
