<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Fecha de inicio de la temporada activa
    |--------------------------------------------------------------------------
    |
    | Fecha base (YYYY-MM-DD) utilizada para filtrar torneos, estadísticas
    | y rankings correspondientes a la temporada competitiva en curso.
    |
    */
    'season_start' => env('SBBL_SEASON_START', '2026-09-01'),

    /*
    |--------------------------------------------------------------------------
    | Fecha de corte del nuevo cálculo de Blader del Mes (Salón de la Fama)
    |--------------------------------------------------------------------------
    |
    | Los meses anteriores a esta fecha mantienen el histórico original basado
    | en tournament_results. A partir de este mes (inclusive), el ganador
    | mensual se calcula con los puntos ganados en torneos de ranking (points_log).
    |
    */
    'blader_month_v2_start' => env('SBBL_BLADER_MONTH_V2_START', '2026-11-01'),

    /*
    |--------------------------------------------------------------------------
    | Token de seguridad para tareas programadas (Cron) y mantenimiento
    |--------------------------------------------------------------------------
    */
    'cron_token' => env('SBBL_CRON_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | Community Race (Ruta de Alianzas)
    |--------------------------------------------------------------------------
    |
    | Mecánica competitiva paralela (enero a mayo) con escuadrones equilibrados
    | por nivel y mezcla geográfica. Cero impacto en el Ranking Nacional.
    |
    */
    'community_race' => [
        'squad_size' => (int) env('SBBL_COMMUNITY_RACE_SQUAD_SIZE', 5),
        'start_month' => (int) env('SBBL_COMMUNITY_RACE_START_MONTH', 1),
        'end_month' => (int) env('SBBL_COMMUNITY_RACE_END_MONTH', 5),
        'min_tournaments' => (int) env('SBBL_COMMUNITY_RACE_MIN_TOURNAMENTS', 1),
        'force_active' => (bool) env('SBBL_COMMUNITY_RACE_FORCE_ACTIVE', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Notificaciones Web Push (Hub PWA - Claves VAPID)
    |--------------------------------------------------------------------------
    */
    'webpush' => [
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        'subject' => env('VAPID_SUBJECT', env('APP_URL', 'https://hub.sbbl.es')),
    ],
];
