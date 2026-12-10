<?php

namespace App\Models\Rpg;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RpgUserSetting extends Model
{
    use HasFactory;

    protected $table = 'rpg_user_settings';

    protected $fillable = [
        'user_id',
        'sfx_enabled',
        'bgm_enabled',
        'text_speed',
        'show_dpad',
        'default_battle_mode',
        'battle_cry',
        'allow_as_npc',
    ];

    protected $casts = [
        'sfx_enabled'  => 'boolean',
        'bgm_enabled'  => 'boolean',
        'show_dpad'    => 'boolean',
        'allow_as_npc' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
