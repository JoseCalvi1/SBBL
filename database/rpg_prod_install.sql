-- =============================================================================
-- SBBL RPG (rpg.sbbl.es) - Script SQL de instalacion en Produccion
-- Generado el: 2026-12-10 10:18:56
-- Incluye: 9 tablas rpg_* limpias + datos iniciales (settings, bladers, piezas)
-- =============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Estructura de `rpg_profiles`
CREATE TABLE IF NOT EXISTS `rpg_profiles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `blader_name` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `avatar_config` json DEFAULT NULL,
  `current_act` tinyint unsigned NOT NULL DEFAULT '1',
  `map_id` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'jerez_plaza',
  `pos_x` int NOT NULL DEFAULT '0',
  `pos_y` int NOT NULL DEFAULT '0',
  `seals` int unsigned NOT NULL DEFAULT '0',
  `coins` int unsigned NOT NULL DEFAULT '300',
  `scrap` int unsigned NOT NULL DEFAULT '25',
  `kits` int unsigned NOT NULL DEFAULT '2',
  `contracts_json` json DEFAULT NULL,
  `xp_total` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `rpg_profiles_user_id_unique` (`user_id`),
  CONSTRAINT `rpg_profiles_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Estructura de `rpg_recruits`
CREATE TABLE IF NOT EXISTS `rpg_recruits` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `rpg_profile_id` bigint unsigned NOT NULL,
  `real_user_id` bigint unsigned DEFAULT NULL,
  `custom_name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rarity` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'common',
  `seed` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `passive_code` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `base_stats` json DEFAULT NULL,
  `level` smallint unsigned NOT NULL DEFAULT '1',
  `xp` int unsigned NOT NULL DEFAULT '0',
  `affinity` smallint unsigned NOT NULL DEFAULT '0',
  `integrity` tinyint unsigned NOT NULL DEFAULT '100',
  `blade_id` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ratchet_id` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bit_id` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '0',
  `slot_order` tinyint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `rpg_recruits_real_user_id_foreign` (`real_user_id`),
  KEY `rpg_recruits_profile_active_idx` (`rpg_profile_id`,`is_active`,`slot_order`),
  CONSTRAINT `rpg_recruits_real_user_id_foreign` FOREIGN KEY (`real_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `rpg_recruits_rpg_profile_id_foreign` FOREIGN KEY (`rpg_profile_id`) REFERENCES `rpg_profiles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Estructura de `rpg_inventories`
CREATE TABLE IF NOT EXISTS `rpg_inventories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `rpg_profile_id` bigint unsigned NOT NULL,
  `part_category` enum('blade','ratchet','bit') COLLATE utf8mb4_unicode_ci NOT NULL,
  `part_code` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` int unsigned NOT NULL DEFAULT '1',
  `upgrade_level` tinyint unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `rpg_inv_profile_part_lvl_uq` (`rpg_profile_id`,`part_category`,`part_code`,`upgrade_level`),
  KEY `rpg_inv_profile_cat_idx` (`rpg_profile_id`,`part_category`),
  CONSTRAINT `rpg_inventories_rpg_profile_id_foreign` FOREIGN KEY (`rpg_profile_id`) REFERENCES `rpg_profiles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Estructura de `rpg_progress`
CREATE TABLE IF NOT EXISTS `rpg_progress` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `rpg_profile_id` bigint unsigned NOT NULL,
  `flag_key` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `flag_value` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `rpg_progress_profile_flag_uq` (`rpg_profile_id`,`flag_key`),
  CONSTRAINT `rpg_progress_rpg_profile_id_foreign` FOREIGN KEY (`rpg_profile_id`) REFERENCES `rpg_profiles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Estructura de `rpg_user_settings`
CREATE TABLE IF NOT EXISTS `rpg_user_settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `sfx_enabled` tinyint(1) NOT NULL DEFAULT '1',
  `bgm_enabled` tinyint(1) NOT NULL DEFAULT '1',
  `text_speed` enum('slow','normal','fast') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'normal',
  `show_dpad` tinyint(1) NOT NULL DEFAULT '1',
  `default_battle_mode` enum('tactical','auto') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'tactical',
  `battle_cry` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `allow_as_npc` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `rpg_user_settings_user_id_unique` (`user_id`),
  CONSTRAINT `rpg_user_settings_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Estructura de `rpg_settings`
CREATE TABLE IF NOT EXISTS `rpg_settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` text COLLATE utf8mb4_unicode_ci,
  `group` enum('acts','combat','economy','community') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'acts',
  `label` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `rpg_settings_key_unique` (`key`),
  KEY `rpg_settings_group_idx` (`group`)
) ENGINE=InnoDB AUTO_INCREMENT=83 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Estructura de `rpg_featured_bladers`
CREATE TABLE IF NOT EXISTS `rpg_featured_bladers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `display_name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title_role` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `act_number` tinyint unsigned NOT NULL DEFAULT '1',
  `map_id` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'jerez_plaza',
  `pos_x` int NOT NULL DEFAULT '0',
  `pos_y` int NOT NULL DEFAULT '0',
  `npc_type` enum('park_boss','dialogue_npc','judge','tournament_ace') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'dialogue_npc',
  `avatar_seed` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dialogue_intro` json DEFAULT NULL,
  `dialogue_win` text COLLATE utf8mb4_unicode_ci,
  `dialogue_lose` text COLLATE utf8mb4_unicode_ci,
  `custom_deck` json DEFAULT NULL,
  `reward_coins` int unsigned NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `rpg_featured_bladers_user_id_foreign` (`user_id`),
  KEY `rpg_featured_act_map_active_idx` (`act_number`,`map_id`,`is_active`),
  CONSTRAINT `rpg_featured_bladers_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Estructura de `rpg_active_battles`
CREATE TABLE IF NOT EXISTS `rpg_active_battles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `battle_kind` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'park',
  `stadium_type` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'street',
  `modifier_code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'none',
  `player_score` tinyint unsigned NOT NULL DEFAULT '0',
  `enemy_score` tinyint unsigned NOT NULL DEFAULT '0',
  `round_number` smallint unsigned NOT NULL DEFAULT '1',
  `player_team_json` json NOT NULL,
  `enemy_team_json` json NOT NULL,
  `active_player_idx` tinyint unsigned NOT NULL DEFAULT '0',
  `active_enemy_idx` tinyint unsigned NOT NULL DEFAULT '0',
  `last_player_move` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `battle_log_json` json DEFAULT NULL,
  `status` enum('active','won','lost') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `rpg_active_battles_user_status_idx` (`user_id`,`status`),
  CONSTRAINT `rpg_active_battles_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Estructura de `rpg_parts_config`
CREATE TABLE IF NOT EXISTS `rpg_parts_config` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `part_category` enum('blade','ratchet','bit') COLLATE utf8mb4_unicode_ci NOT NULL,
  `part_code` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_enabled` tinyint(1) NOT NULL DEFAULT '1',
  `part_type` enum('attack','defense','stamina','balance') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'balance',
  `atk` smallint unsigned NOT NULL DEFAULT '10',
  `def` smallint unsigned NOT NULL DEFAULT '10',
  `sta` smallint unsigned NOT NULL DEFAULT '10',
  `spd` smallint unsigned NOT NULL DEFAULT '10',
  `rarity` enum('silver','gold','epic','legendary','xtreme') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'silver',
  `shop_price` int unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `rpg_parts_cat_code_uq` (`part_category`,`part_code`),
  KEY `rpg_parts_cat_enabled_idx` (`part_category`,`is_enabled`)
) ENGINE=InnoDB AUTO_INCREMENT=112 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Datos iniciales de `rpg_settings` (82 filas)
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (1, 'active_max_act', '1', 'acts', 'Acto máximo activo', 'Número de Acto desbloqueado globalmente para todos los jugadores (Acto 1: Jerez).', '2026-12-09 16:02:32', '2026-12-09 16:02:32');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (2, 'starting_map_id', 'jerez_plaza', 'acts', 'Mapa inicial', 'Identificador del mapa de inicio para nuevos perfiles RPG.', '2026-12-09 16:02:32', '2026-12-09 16:02:32');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (3, 'points_spin', '1', 'combat', 'Puntos Spin Finish', 'Puntuación oficial otorgada por victoria Spin Finish.', '2026-12-09 16:02:32', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (4, 'points_over', '2', 'combat', 'Puntos Over Finish', 'Puntuación oficial otorgada por victoria Over Finish.', '2026-12-09 16:02:32', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (5, 'points_burst', '2', 'combat', 'Puntos Burst Finish', 'Puntuación oficial otorgada por victoria Burst Finish.', '2026-12-09 16:02:32', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (6, 'points_xtreme', '3', 'combat', 'Puntos Xtreme Finish', 'Puntuación oficial otorgada por victoria Xtreme Finish.', '2026-12-09 16:02:32', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (7, 'match_target_points', '4', 'combat', 'Puntos objetivo por duelo', 'Puntos necesarios para ganar un combate estándar.', '2026-12-09 16:02:32', '2026-12-09 16:02:32');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (8, 'capture_rate_base', '0.35', 'economy', 'Ratio base de reclutamiento', 'Probabilidad base (0-1) de reclutar a un blader rival estándar tras vencerle.', '2026-12-09 16:02:32', '2026-12-09 16:02:32');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (9, 'capture_rate_boss', '0.15', 'economy', 'Ratio de reclutamiento de Jefes', 'Probabilidad base (0-1) de reclutar a un Jefe de Parque o As de Torneo.', '2026-12-09 16:02:32', '2026-12-09 16:02:32');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (10, 'repair_kit_cost', '40', 'economy', 'Precio Kit de Reparación (Monedas)', 'Coste en monedas RPG de cada kit para restaurar integridad.', '2026-12-09 16:02:32', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (11, 'upgrade_scrap_base_cost', '10', 'economy', 'Coste base mejora Taller (Chatarra)', 'Chatarra base necesaria para mejorar una pieza (+0 a +5).', '2026-12-09 16:02:32', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (12, 'recruit_contract_cost', '150', 'economy', 'Coste de Contrato de Reclutamiento', 'Coste en monedas RPG para firmar un contrato de reclutamiento.', '2026-12-09 16:02:32', '2026-12-09 16:02:32');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (13, 'allow_real_bladers_pool', '1', 'community', 'Pool de bladers reales SBBL', 'Permite poblar encuentros con bladers reales de la SBBL que no hayan activado opt-out.', '2026-12-09 16:02:32', '2026-12-09 16:02:32');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (14, 'real_bladers_season_only', '1', 'community', 'Solo temporada actual', 'Filtra estadísticas y combos de bladers reales usando config(sbbl.season_start).', '2026-12-09 16:02:32', '2026-12-09 16:02:32');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (15, 'rpg_enabled', '1', 'acts', 'Juego RPG Activo Globalmente', 'Interruptor maestro para abrir o poner en mantenimiento rpg.sbbl.es.', '2026-12-09 16:07:31', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (16, 'act_1_enabled', '1', 'acts', 'Acto 1: Jerez', 'Habilita la zona inicial, misiones y Jefes de Parque de Jerez.', '2026-12-09 16:07:31', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (17, 'act_2_enabled', '0', 'acts', 'Acto 2: Sevilla', 'Habilita el viaje y progresión del Acto 2 en Sevilla.', '2026-12-09 16:07:31', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (18, 'act_3_enabled', '0', 'acts', 'Acto 3: Málaga', 'Habilita la expansión costera del Acto 3 en Málaga.', '2026-12-09 16:07:31', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (19, 'act_4_enabled', '0', 'acts', 'Acto 4: Circuito Nacional', 'Habilita el Gran Estadio SBBL y la fase final nacional.', '2026-12-09 16:07:31', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (20, 'feature_regional_tournaments', '1', 'acts', 'Torneos Regionales', 'Activa el modo de torneos regionales con llaves eliminatorias.', '2026-12-09 16:07:31', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (21, 'feature_upgrade_workshop', '1', 'acts', 'Taller de Mejora (+0 a +5)', 'Permite mejorar piezas con chatarra y monedas hasta nivel +5.', '2026-12-09 16:07:31', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (22, 'feature_wanted_posters', '1', 'acts', 'Carteles Se Busca', 'Activa recompensas diarias y objetivos especiales en el tablón.', '2026-12-09 16:07:31', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (23, 'feature_special_events', '0', 'acts', 'Eventos Especiales', 'Activa jefes limitados, estadios corruptos y drops temporales.', '2026-12-09 16:07:31', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (24, 'prob_spin', '45', 'combat', 'Probabilidad base Spin (%)', 'Peso base porcentual de resolución por Spin Finish.', '2026-12-09 16:07:31', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (25, 'prob_over', '25', 'combat', 'Probabilidad base Over (%)', 'Peso base porcentual de resolución por Over Finish.', '2026-12-09 16:07:31', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (26, 'prob_burst', '18', 'combat', 'Probabilidad base Burst (%)', 'Peso base porcentual de resolución por Burst Finish.', '2026-12-09 16:07:31', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (27, 'prob_xtreme', '12', 'combat', 'Probabilidad base Xtreme (%)', 'Peso base porcentual de resolución por Xtreme Finish.', '2026-12-09 16:07:31', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (28, 'stadium_mult_street', '1.00', 'combat', 'Multiplicador Estadio Callejero', 'Factor de daño/impacto en estadios callejeros estándar.', '2026-12-09 16:07:31', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (29, 'stadium_mult_xtreme', '1.25', 'combat', 'Multiplicador Estadio Xtreme', 'Factor de daño/velocidad en estadios Xtreme con riel acelerado.', '2026-12-09 16:07:31', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (30, 'stadium_mult_corrupted', '1.40', 'combat', 'Multiplicador Estadio Corrupto', 'Factor extremo de daño y riesgo en estadios corruptos.', '2026-12-09 16:07:31', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (31, 'type_advantage_bonus', '0.15', 'combat', 'Bono ventaja de tipo (decimal)', 'Multiplicador adicional (ej. 0.15 = +15%) cuando el tipo supera al rival.', '2026-12-09 16:07:31', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (32, 'on_fire_bonus', '0.20', 'combat', 'Bono estado On Fire (decimal)', 'Bono de rendimiento (ej. 0.20 = +20%) al encadenar racha ganadora.', '2026-12-09 16:07:31', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (33, 'tournament_integrity_wear', '12', 'combat', 'Desgaste de integridad en torneos', 'Puntos de integridad perdidos por ronda disputada en torneos.', '2026-12-09 16:07:31', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (34, 'recruit_rate_silver', '55', 'economy', 'Captura base Plata (%)', 'Probabilidad base de reclutamiento para bladers de rareza Plata.', '2026-12-09 16:07:31', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (35, 'recruit_rate_gold', '35', 'economy', 'Captura base Oro (%)', 'Probabilidad base de reclutamiento para bladers de rareza Oro.', '2026-12-09 16:07:31', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (36, 'recruit_rate_epic', '20', 'economy', 'Captura base Épico (%)', 'Probabilidad base de reclutamiento para bladers de rareza Épico.', '2026-12-09 16:07:31', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (37, 'recruit_rate_legendary', '10', 'economy', 'Captura base Legendario (%)', 'Probabilidad base de reclutamiento para bladers de rareza Legendario.', '2026-12-09 16:07:31', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (38, 'recruit_rate_xtreme', '5', 'economy', 'Captura base Xtreme (%)', 'Probabilidad base de reclutamiento para bladers de rareza Xtreme.', '2026-12-09 16:07:31', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (39, 'contract_mult_standard', '1.00', 'economy', 'Multiplicador Contrato Estándar', 'Factor de captura al usar un Contrato Estándar.', '2026-12-09 16:07:31', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (40, 'contract_mult_pro', '1.50', 'economy', 'Multiplicador Contrato Pro', 'Factor de captura al usar un Contrato Pro.', '2026-12-09 16:07:31', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (41, 'contract_mult_master', '2.25', 'economy', 'Multiplicador Contrato Maestro', 'Factor de captura al usar un Contrato Maestro.', '2026-12-09 16:07:31', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (42, 'level_cap_0_seals', '15', 'economy', 'Tope nivel Acto I (0 Sellos)', 'Nivel máximo de Blader, Beys y rivales sin sellos (Acto I: Jerez).', '2026-12-09 16:07:31', '2026-12-10 08:03:48');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (43, 'level_cap_1_seals', '25', 'economy', 'Tope nivel (1 Sello)', 'Nivel máximo de Blader, Beys y rivales con 1 sello regional.', '2026-12-09 16:07:31', '2026-12-10 08:03:48');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (44, 'level_cap_2_seals', '35', 'economy', 'Tope nivel (2 Sellos)', 'Nivel máximo de Blader, Beys y rivales con 2 sellos regionales.', '2026-12-09 16:07:31', '2026-12-10 08:03:48');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (45, 'level_cap_3_seals', '45', 'economy', 'Tope nivel (3 Sellos)', 'Nivel máximo de Blader, Beys y rivales con 3 sellos regionales.', '2026-12-09 16:07:31', '2026-12-10 08:03:48');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (46, 'level_cap_4_seals', '50', 'economy', 'Tope nivel (4+ Sellos)', 'Nivel máximo de reclutas con 4 o más sellos.', '2026-12-09 16:07:31', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (47, 'upgrade_coins_base_cost', '75', 'economy', 'Coste base mejora Taller (Monedas)', 'Monedas base necesarias por nivel de mejora en el taller.', '2026-12-09 16:07:31', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (48, 'contract_standard_cost', '150', 'economy', 'Precio Contrato Estándar (Monedas)', 'Precio en tienda del Contrato Estándar.', '2026-12-09 16:07:31', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (49, 'contract_pro_cost', '350', 'economy', 'Precio Contrato Pro (Monedas)', 'Precio en tienda del Contrato Pro.', '2026-12-09 16:07:31', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (50, 'contract_master_cost', '800', 'economy', 'Precio Contrato Maestro (Monedas)', 'Precio en tienda del Contrato Maestro.', '2026-12-09 16:07:31', '2026-12-09 16:07:31');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (51, 'move_xtreme_mult', '1.30', 'combat', 'Multiplicador Xtreme Dash', 'Multiplicador ofensivo al ejecutar la maniobra Xtreme Dash.', '2026-12-09 16:54:14', '2026-12-09 16:54:14');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (52, 'move_guard_reduction', '0.35', 'combat', 'Reducción Guardia Central (decimal)', 'Porcentaje de daño/estabilidad mitigado al usar Guardia Central (ej. 0.35 = -35%).', '2026-12-09 16:54:14', '2026-12-09 16:54:14');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (53, 'move_counter_bonus', '1.35', 'combat', 'Bono Contraataque', 'Multiplicador de impacto al interceptar con Contraataque (counter_rebound).', '2026-12-09 16:54:14', '2026-12-09 16:54:14');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (54, 'signature_move_mult', '1.65', 'combat', 'Multiplicador Técnica Firma (100% Hype)', 'Multiplicador crítico al activar la Técnica Firma con Hype al máximo.', '2026-12-09 16:54:14', '2026-12-09 16:54:14');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (55, 'perfect_launch_bonus', '0.18', 'combat', 'Bono Lanzamiento Perfecto (decimal)', 'Bono de potencia inicial y RPM al clavar la zona dorada en Go Shoot (ej. 0.18 = +18%).', '2026-12-09 16:54:14', '2026-12-09 16:54:14');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (56, 'maintenance_message', 'Las Murallas del Reino están en mantenimiento por el Consejo SBBL. Volvemos enseguida.', 'acts', 'Mensaje de mantenimiento', 'Texto mostrado en la portada cuando el RPG está desactivado globalmente.', '2026-12-09 21:01:35', '2026-12-09 21:01:35');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (57, 'feature_fast_travel', '1', 'acts', 'Mapa y Viaje Rápido', 'Permite a los jugadores viajar en 1 clic a distritos que ya hayan visitado.', '2026-12-09 21:01:35', '2026-12-09 21:01:35');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (58, 'allow_boss_recruitment', '0', 'community', 'Permitir reclutar Jueces y Jefes', 'Si está activo, también se pueden ofrecer contratos a Jueces y Jefes de historia.', '2026-12-09 21:01:35', '2026-12-09 21:01:35');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (59, 'initial_coins', '300', 'economy', 'Monedas iniciales (Nueva Partida)', 'Monedas con las que comienza un nuevo perfil RPG.', '2026-12-09 21:01:35', '2026-12-09 21:01:35');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (60, 'initial_scrap', '25', 'economy', 'Chatarra inicial (Nueva Partida)', 'Chatarra con la que comienza un nuevo perfil RPG.', '2026-12-09 21:01:35', '2026-12-09 21:01:35');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (61, 'initial_kits', '2', 'economy', 'Kits de Reparación iniciales', 'Kits iniciales al empezar Nueva Partida.', '2026-12-09 21:01:35', '2026-12-09 21:01:35');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (62, 'initial_standard_contracts', '2', 'economy', 'Contratos Estándar iniciales', 'Contratos Estándar entregados al iniciar Nueva Partida.', '2026-12-09 21:01:35', '2026-12-09 21:01:35');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (63, 'initial_pro_contracts', '0', 'economy', 'Contratos Pro iniciales', 'Contratos Pro entregados al iniciar Nueva Partida.', '2026-12-09 21:01:35', '2026-12-09 21:01:35');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (64, 'xp_per_level', '100', 'economy', 'XP base por nivel de Explorador', 'Puntos de experiencia requeridos por cada nivel del perfil.', '2026-12-09 21:01:35', '2026-12-09 21:01:35');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (65, 'triangle_advantage_mult', '1.26', 'combat', 'Multiplicador Triángulo Táctico', 'Multiplicador al ganar el cruce de maniobras (Contra > Xtreme > Guardia > Contra).', '2026-12-09 21:01:35', '2026-12-09 21:01:35');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (66, 'hype_gain_base', '26', 'combat', 'Ganancia base de Hype por turno', 'Porcentaje base de Hype ganado tras cada choque en la arena.', '2026-12-09 21:01:35', '2026-12-09 21:01:35');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (67, 'max_exchanges_per_bout', '3', 'combat', 'Máximo de choques por asalto', 'Número de intercambios antes de decidir el asalto por Spin Finish.', '2026-12-09 21:01:35', '2026-12-09 21:01:35');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (68, 'upgrade_power_per_level', '0.025', 'combat', 'Bono de poder por nivel de forja (+1..+5)', 'Incremento decimal por cada nivel de mejora equipada (0.025 = +2.5% por nivel).', '2026-12-09 21:01:35', '2026-12-09 21:01:35');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (69, 'passive_bonus_pct', '0.12', 'combat', 'Potencia de Habilidad Pasiva (decimal)', 'Intensidad del bono de la pasiva del recluta (0.12 = 12%).', '2026-12-09 21:01:35', '2026-12-09 21:01:35');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (70, 'battle_win_xp_base', '45', 'combat', 'XP base por victoria', 'Experiencia base otorgada al ganar un duelo estándar.', '2026-12-09 21:01:35', '2026-12-09 21:01:35');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (71, 'battle_win_coins_base', '60', 'combat', 'Monedas base por victoria', 'Monedas base otorgadas al vencer a un rival callejero.', '2026-12-09 21:01:35', '2026-12-09 21:01:35');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (72, 'battle_win_scrap_base', '8', 'combat', 'Chatarra base por victoria', 'Chatarra entregada al ganar un combate estándar.', '2026-12-09 21:01:35', '2026-12-09 21:01:35');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (73, 'bounty_reward_mult', '1.75', 'combat', 'Multiplicador Recompensa Se Busca', 'Multiplicador de monedas y chatarra en objetivos diarios del Tablón Se Busca.', '2026-12-09 21:01:35', '2026-12-09 21:01:35');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (74, 'tournament_seal_bonus_coins', '300', 'combat', 'Premio Monedas Campeón Regional', 'Monedas extra al conquistar por primera vez el Sello de un Estadio Real.', '2026-12-09 21:01:35', '2026-12-09 21:01:35');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (75, 'recruit_max_chance_cap', '95', 'economy', 'Tope máximo probabilidad captura (%)', 'Límite superior porcentual en una tirada de reclutamiento.', '2026-12-09 21:01:35', '2026-12-09 21:01:35');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (76, 'duplicate_affinity_xp', '60', 'economy', 'Bono XP por recluta repetido (+1★)', 'XP adicional que recibe un blader al subir +1★ de Afinidad.', '2026-12-09 21:01:35', '2026-12-09 21:01:35');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (77, 'workshop_max_upgrade_level', '5', 'economy', 'Nivel máximo de forja en Taller', 'Tope máximo de mejora de piezas (por defecto +5).', '2026-12-09 21:01:35', '2026-12-09 21:01:35');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (78, 'scrap_pack_cost', '60', 'economy', 'Precio Lote Chatarra (Monedas)', 'Coste en tienda del lote de chatarra refinada.', '2026-12-09 21:01:35', '2026-12-09 21:01:35');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (79, 'scrap_pack_amount', '10', 'economy', 'Cantidad por Lote de Chatarra', 'Unidades de chatarra que entrega cada lote comprado.', '2026-12-09 21:01:35', '2026-12-09 21:01:35');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (80, 'daily_blade_price', '260', 'economy', 'Precio Blade Rotativo Diario', 'Coste en monedas de los Blades del escaparate diario del Bodegón.', '2026-12-09 21:01:35', '2026-12-09 21:01:35');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (81, 'daily_ratchet_price', '145', 'economy', 'Precio Ratchet Rotativo Diario', 'Coste en monedas de los Ratchets del escaparate diario del Bodegón.', '2026-12-09 21:01:35', '2026-12-09 21:01:35');
INSERT IGNORE INTO `rpg_settings` (`id`, `key`, `value`, `group`, `label`, `description`, `created_at`, `updated_at`) VALUES (82, 'daily_bit_price', '155', 'economy', 'Precio Bit Rotativo Diario', 'Coste en monedas de los Bits del escaparate diario del Bodegón.', '2026-12-09 21:01:35', '2026-12-09 21:01:35');

-- Datos iniciales de `rpg_featured_bladers` (5 filas)
INSERT IGNORE INTO `rpg_featured_bladers` (`id`, `user_id`, `display_name`, `title_role`, `act_number`, `map_id`, `pos_x`, `pos_y`, `npc_type`, `avatar_seed`, `dialogue_intro`, `dialogue_win`, `dialogue_lose`, `custom_deck`, `reward_coins`, `is_active`, `created_at`, `updated_at`) VALUES (1, NULL, 'Árbitro Marcos', 'Juez Oficial de Jerez', 1, 'jerez_plaza', 12, 8, 'judge', 'jerez_judge_marcos', '[\"¡Bienvenido a la Plaza del Arenal de Jerez, Blader!\", \"Aquí rigen las normas oficiales de la SBBL: Spin 1 pt, Over y Burst 2 pts, Xtreme 3 pts.\", \"Consigue el Sello del Parque derrotando a los referentes locales antes de lanzarte al circuito regional.\"]', '¡Lanzamiento impecable! Tienes madera para competir en los torneos oficiales.', 'Revisa el equilibrio de tu Ratchet y vuelve cuando afines tu lanzamiento.', '[{\"bit\": \"Ball\", \"blade\": \"HellsScythe\", \"ratchet\": \"4-60\"}, {\"bit\": \"Needle\", \"blade\": \"KnightShield\", \"ratchet\": \"3-80\"}]', 80, 1, '2026-12-09 16:02:32', '2026-12-09 21:01:35');
INSERT IGNORE INTO `rpg_featured_bladers` (`id`, `user_id`, `display_name`, `title_role`, `act_number`, `map_id`, `pos_x`, `pos_y`, `npc_type`, `avatar_seed`, `dialogue_intro`, `dialogue_win`, `dialogue_lose`, `custom_deck`, `reward_coins`, `is_active`, `created_at`, `updated_at`) VALUES (2, NULL, 'Kiko \"X-Dash\"', 'Referente de Cádiz', 1, 'jerez_plaza', 16, 11, 'dialogue_npc', 'jerez_ref_kiko', '[\"¿Eres nuevo por el circuito gaditano? Por aquí entrenamos todos los fines de semana.\", \"Si buscas piezas para tunear tu deck, no malgastes la chatarra: mejora primero tu Blade principal.\", \"Cuando estés listo, pásate por el Jardín Escénico El Atillo; el Comandante Vega no perdona errores.\"]', '¡Brutal ese Xtreme Dash! Se nota que entrenas duro.', 'No te desanimes, en la SBBL cada derrota te enseña un matchup nuevo.', '[{\"bit\": \"Flat\", \"blade\": \"DranSword\", \"ratchet\": \"3-60\"}, {\"bit\": \"LowFlat\", \"blade\": \"SharkEdge\", \"ratchet\": \"3-60\"}]', 100, 1, '2026-12-09 16:02:32', '2026-12-10 09:37:47');
INSERT IGNORE INTO `rpg_featured_bladers` (`id`, `user_id`, `display_name`, `title_role`, `act_number`, `map_id`, `pos_x`, `pos_y`, `npc_type`, `avatar_seed`, `dialogue_intro`, `dialogue_win`, `dialogue_lose`, `custom_deck`, `reward_coins`, `is_active`, `created_at`, `updated_at`) VALUES (3, NULL, 'Comandante Vega', 'Jefe de El Atillo (Jerez)', 1, 'jerez_parque', 15, 6, 'park_boss', 'jerez_boss_vega', '[\"Bienvenido al Jardín Escénico El Atillo, retador...\", \"Muchos bladers llegan con combos de internet, pero en este estadio mandan el pulso y la estrategia.\", \"¡3, 2, 1... Go Shoot! Demuéstrame que mereces competir en el Estadio Real de Jerez.\"]', '¡Impresionante! Has superado la prueba de El Atillo. El Estadio Real te aguarda.', 'Todavía te falta potencia en el riel Xtreme. Repara tus Beys y vuelve a intentarlo.', '[{\"bit\": \"Rush\", \"blade\": \"PhoenixWing\", \"ratchet\": \"9-60\"}, {\"bit\": \"Ball\", \"blade\": \"WizardRod\", \"ratchet\": \"5-70\"}, {\"bit\": \"Elevate\", \"blade\": \"CobaltDragoon\", \"ratchet\": \"5-60\"}]', 250, 1, '2026-12-09 16:02:32', '2026-12-09 21:01:35');
INSERT IGNORE INTO `rpg_featured_bladers` (`id`, `user_id`, `display_name`, `title_role`, `act_number`, `map_id`, `pos_x`, `pos_y`, `npc_type`, `avatar_seed`, `dialogue_intro`, `dialogue_win`, `dialogue_lose`, `custom_deck`, `reward_coins`, `is_active`, `created_at`, `updated_at`) VALUES (4, NULL, 'Juez Curro', 'Juez Principal de Jerez', 1, 'jerez_juez', 10, 5, 'judge', 'jerez_juez_curro', '[\"Soy el Juez Curro, custodio del reglamento SBBL tras el cierre de las Murallas.\", \"Desde que los Bladers Descarriados del Equipo Aberración sabotearon los estadios del norte, nadie cruza hacia Sevilla sin el Sello Real de Jerez.\", \"Demuestra tu valía ante Comandante Vega en el Jardín Escénico El Atillo y conquista después el Estadio Real.\"]', '¡Combate limpio y reglamentario! Tienes mi autorización oficial para disputar el Torneo Real de Jerez.', 'Un campeón de la SBBL domina tanto la potencia como el control del estadio. ¡Inténtalo de nuevo!', '[{\"bit\": \"FreeBall\", \"blade\": \"SilverWolf\", \"ratchet\": \"3-80\"}, {\"bit\": \"Hexa\", \"blade\": \"KnightMail\", \"ratchet\": \"7-70\"}, {\"bit\": \"Accel\", \"blade\": \"DranBuster\", \"ratchet\": \"1-60\"}]', 140, 1, '2026-12-09 16:26:55', '2026-12-10 08:39:25');
INSERT IGNORE INTO `rpg_featured_bladers` (`id`, `user_id`, `display_name`, `title_role`, `act_number`, `map_id`, `pos_x`, `pos_y`, `npc_type`, `avatar_seed`, `dialogue_intro`, `dialogue_win`, `dialogue_lose`, `custom_deck`, `reward_coins`, `is_active`, `created_at`, `updated_at`) VALUES (5, NULL, 'Centinela Vex', 'Blader Descarriado · Equipo Aberración', 1, 'jerez_frontera', 10, 5, 'tournament_ace', 'aberracion_vex', '[\"¡Jajaja! ¿Así que el campeón de Jerez viene a desafiar a un Blader Descarriado frente al Portón Norte?\", \"Los Bladers Descarriados del Equipo Aberración imponemos nuestras propias reglas en cada estadio corrupto.\", \"¡Veamos si tu Sello Real aguanta la presión antes de que caigan las murallas!\"]', 'Tsk... Tienes fuerza, blader. Pero en Sevilla te esperan los verdaderos Bladers Descarriados.', '¡Tal como pensaba! Nadie de la liga oficial puede con un Blader Descarriado.', '[{\"bit\": \"Flat\", \"blade\": \"CobaltDrake\", \"ratchet\": \"4-60\"}, {\"bit\": \"Point\", \"blade\": \"TyrannoBeat\", \"ratchet\": \"5-70\"}, {\"bit\": \"Hexa\", \"blade\": \"HellsHammer\", \"ratchet\": \"3-70\"}]', 220, 1, '2026-12-09 16:26:55', '2026-12-10 08:39:25');

-- Datos iniciales de `rpg_parts_config` (111 filas)
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (1, 'blade', 'Aero Pegasus', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (2, 'blade', 'Bite Croc', 1, 'balance', 12, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (3, 'blade', 'Black Shell', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (4, 'blade', 'Cobalt Dragoon', 1, 'balance', 12, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (5, 'blade', 'Cobalt Drake', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (6, 'blade', 'Crimson Garuda', 1, 'balance', 12, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (7, 'blade', 'Darth Vader', 1, 'balance', 12, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (8, 'blade', 'Dran Buster', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (9, 'blade', 'Dran Dagger', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (10, 'blade', 'Dran Sword', 1, 'balance', 12, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (11, 'blade', 'Dranzer S', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (12, 'blade', 'Driger S', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (13, 'blade', 'Hells Chain', 1, 'balance', 12, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (14, 'blade', 'Hells Hammer', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (15, 'blade', 'Hells Scythe', 1, 'balance', 12, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (16, 'blade', 'Impact Drake', 1, 'balance', 12, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (17, 'blade', 'Iron Man', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (18, 'blade', 'Knife Shinobi', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (19, 'blade', 'Knight Lance', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (20, 'blade', 'Knight Mail', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (21, 'blade', 'Knight Shield', 1, 'balance', 12, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (22, 'blade', 'Lightning L-Drago\n            Assault', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (23, 'blade', 'Lightning L-Drago Barrage', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (24, 'blade', 'Leon Claw', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (25, 'blade', 'Leon Crest', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (26, 'blade', 'Lightning L-Drago', 1, 'balance', 12, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (27, 'blade', 'Luke Skywalker', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (28, 'blade', 'Megatron', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (29, 'blade', 'Moff Gideon', 1, 'balance', 12, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (30, 'blade', 'Optimus Primal', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (31, 'blade', 'Optimus Prime', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (32, 'blade', 'Phoenix Feather', 1, 'balance', 12, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (33, 'blade', 'Phoenix Rudder', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (34, 'blade', 'Phoenix Wing', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (35, 'blade', 'Rhino Horn', 1, 'balance', 12, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (36, 'blade', 'Roar Tyranno', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (37, 'blade', 'Samurai Saber', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (38, 'blade', 'Savage Bear', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (39, 'blade', 'Sharke Edge', 1, 'balance', 12, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (40, 'blade', 'Shinobi Shadow', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (41, 'blade', 'Silver Wolf', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (42, 'blade', 'Sphinx Cowl', 1, 'balance', 12, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (43, 'blade', 'Spider-Man', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (44, 'blade', 'Starscream', 1, 'balance', 12, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (45, 'blade', 'Steel Samurai', 1, 'balance', 12, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (46, 'blade', 'Talon Ptera', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (47, 'blade', 'Thanos', 1, 'balance', 12, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (48, 'blade', 'The Mandalorian', 1, 'balance', 12, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (49, 'blade', 'Tusk Mammoth', 1, 'balance', 12, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (50, 'blade', 'Tyranno Beat', 1, 'balance', 12, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (51, 'blade', 'Unicorn Sting', 1, 'balance', 12, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (52, 'blade', 'Venom', 1, 'balance', 12, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (53, 'blade', 'Viper Tail', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (54, 'blade', 'Weiss Tiger', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (55, 'blade', 'Whale Wave', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (56, 'blade', 'Wizard Arrow', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (57, 'blade', 'Wizard Rod', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (58, 'blade', 'Wyvern Gale', 1, 'balance', 11, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (59, 'blade', 'Yell Kong', 1, 'balance', 12, 11, 11, 11, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (60, 'ratchet', '0-80', 1, 'attack', 9, 5, 5, 7, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (61, 'ratchet', '1-60', 1, 'attack', 8, 5, 5, 7, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (62, 'ratchet', '1-80', 1, 'attack', 7, 5, 5, 7, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (63, 'ratchet', '2-60', 1, 'attack', 7, 5, 5, 7, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (64, 'ratchet', '2-70', 1, 'attack', 9, 5, 5, 7, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (65, 'ratchet', '2-80', 1, 'attack', 8, 5, 5, 7, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (66, 'ratchet', '3-60', 1, 'attack', 9, 5, 5, 7, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (67, 'ratchet', '3-70', 1, 'attack', 7, 5, 5, 7, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (68, 'ratchet', '3-80', 1, 'attack', 7, 5, 5, 7, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (69, 'ratchet', '3-85', 1, 'attack', 7, 5, 5, 7, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (70, 'ratchet', '4-60', 1, 'attack', 7, 5, 5, 7, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (71, 'ratchet', '4-70', 1, 'attack', 9, 5, 5, 7, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (72, 'ratchet', '4-80', 1, 'attack', 8, 5, 5, 7, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (73, 'ratchet', '5-60', 1, 'attack', 9, 5, 5, 7, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (74, 'ratchet', '5-70', 1, 'attack', 7, 5, 5, 7, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (75, 'ratchet', '5-80', 1, 'attack', 7, 5, 5, 7, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (76, 'ratchet', '7-60', 1, 'attack', 8, 5, 5, 7, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (77, 'ratchet', '7-70', 1, 'attack', 7, 5, 5, 7, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (78, 'ratchet', '9-60', 1, 'attack', 9, 5, 5, 7, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (79, 'ratchet', '9-70', 1, 'attack', 7, 5, 5, 7, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (80, 'ratchet', '9-80', 1, 'attack', 7, 5, 5, 7, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (81, 'bit', 'Accel', 1, 'balance', 7, 7, 7, 9, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (82, 'bit', 'Ball', 1, 'balance', 7, 7, 7, 8, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (83, 'bit', 'Bound Spike', 1, 'balance', 7, 7, 7, 8, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (84, 'bit', 'Cyclone', 1, 'balance', 7, 7, 7, 9, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (85, 'bit', 'Disc Ball', 1, 'balance', 7, 7, 7, 8, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (86, 'bit', 'Dot', 1, 'balance', 7, 7, 7, 9, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (87, 'bit', 'Elevate', 1, 'balance', 7, 7, 7, 9, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (88, 'bit', 'Flat', 1, 'balance', 7, 7, 7, 9, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (89, 'bit', 'Free Ball', 1, 'balance', 7, 7, 7, 8, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (90, 'bit', 'Gear Ball', 1, 'balance', 7, 7, 7, 9, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (91, 'bit', 'Gear Flat', 1, 'balance', 7, 7, 7, 8, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (92, 'bit', 'Gear Needle', 1, 'balance', 7, 7, 7, 9, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (93, 'bit', 'Gear Point', 1, 'balance', 7, 7, 7, 8, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (94, 'bit', 'Glide', 1, 'balance', 7, 7, 7, 8, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (95, 'bit', 'Hexa', 1, 'balance', 7, 7, 7, 8, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (96, 'bit', 'High Needle', 1, 'balance', 7, 7, 7, 8, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (97, 'bit', 'High Taper', 1, 'balance', 7, 7, 7, 8, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (98, 'bit', 'Level', 1, 'balance', 7, 7, 7, 9, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (99, 'bit', 'Low Flat', 1, 'balance', 7, 7, 7, 8, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (100, 'bit', 'Low Rush', 1, 'balance', 7, 7, 7, 9, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (101, 'bit', 'Metal Needle', 1, 'balance', 7, 7, 7, 9, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (102, 'bit', 'Needle', 1, 'balance', 7, 7, 7, 8, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (103, 'bit', 'Orb', 1, 'balance', 7, 7, 7, 9, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (104, 'bit', 'Point', 1, 'balance', 7, 7, 7, 8, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (105, 'bit', 'Quake', 1, 'balance', 7, 7, 7, 8, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (106, 'bit', 'Rubber Accel', 1, 'balance', 7, 7, 7, 8, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (107, 'bit', 'Rush', 1, 'balance', 7, 7, 7, 8, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (108, 'bit', 'Spike', 1, 'balance', 7, 7, 7, 8, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (109, 'bit', 'Taper', 1, 'balance', 7, 7, 7, 8, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (110, 'bit', 'Trans Point', 1, 'balance', 7, 7, 7, 9, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');
INSERT IGNORE INTO `rpg_parts_config` (`id`, `part_category`, `part_code`, `is_enabled`, `part_type`, `atk`, `def`, `sta`, `spd`, `rarity`, `shop_price`, `created_at`, `updated_at`) VALUES (111, 'bit', 'Unite', 1, 'balance', 7, 7, 7, 8, 'silver', NULL, '2026-12-09 21:16:26', '2026-12-09 21:16:26');

-- Registro de migraciones Laravel para evitar re-ejecucion futura
SET @rpg_batch = (SELECT COALESCE(MAX(batch), 0) + 1 FROM `migrations`);
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_09_170001_create_rpg_profiles_table', @rpg_batch FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_09_170001_create_rpg_profiles_table');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_09_170002_create_rpg_recruits_table', @rpg_batch FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_09_170002_create_rpg_recruits_table');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_09_170003_create_rpg_inventories_table', @rpg_batch FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_09_170003_create_rpg_inventories_table');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_09_170004_create_rpg_progress_table', @rpg_batch FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_09_170004_create_rpg_progress_table');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_09_170005_create_rpg_user_settings_table', @rpg_batch FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_09_170005_create_rpg_user_settings_table');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_09_170006_create_rpg_settings_table', @rpg_batch FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_09_170006_create_rpg_settings_table');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_09_170007_create_rpg_featured_bladers_table', @rpg_batch FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_09_170007_create_rpg_featured_bladers_table');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_09_174501_create_rpg_active_battles_table', @rpg_batch FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_09_174501_create_rpg_active_battles_table');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_09_221501_create_rpg_parts_config_table', @rpg_batch FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_09_221501_create_rpg_parts_config_table');

SET FOREIGN_KEY_CHECKS = 1;
