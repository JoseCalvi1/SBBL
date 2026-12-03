<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FantasyManager extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'coins_balance',
        'gems_balance',
        'total_points',
        'last_login_reward_at',
        'login_streak',
        'active_theme',
        'active_card_frame',
        'sponsor_badge',
        'has_season_pass',
        'has_qol_pro',
        'monthly_titles_count',
        'h2h_wins',
        'h2h_win_streak',
    ];

    protected $casts = [
        'has_season_pass' => 'boolean',
        'has_qol_pro'     => 'boolean',
    ];
}
