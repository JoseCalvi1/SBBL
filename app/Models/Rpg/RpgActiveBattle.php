<?php

namespace App\Models\Rpg;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RpgActiveBattle extends Model
{
    use HasFactory;

    protected $table = 'rpg_active_battles';

    protected $fillable = [
        'user_id',
        'battle_kind',
        'stadium_type',
        'modifier_code',
        'player_score',
        'enemy_score',
        'round_number',
        'player_team_json',
        'enemy_team_json',
        'active_player_idx',
        'active_enemy_idx',
        'last_player_move',
        'battle_log_json',
        'status',
    ];

    protected $casts = [
        'player_score'      => 'integer',
        'enemy_score'       => 'integer',
        'round_number'      => 'integer',
        'player_team_json'  => 'array',
        'enemy_team_json'   => 'array',
        'active_player_idx' => 'integer',
        'active_enemy_idx'  => 'integer',
        'battle_log_json'   => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
