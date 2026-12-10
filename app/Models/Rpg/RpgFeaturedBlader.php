<?php

namespace App\Models\Rpg;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RpgFeaturedBlader extends Model
{
    use HasFactory;

    protected $table = 'rpg_featured_bladers';

    protected $fillable = [
        'user_id',
        'display_name',
        'title_role',
        'act_number',
        'map_id',
        'pos_x',
        'pos_y',
        'npc_type',
        'story_role_key',
        'avatar_seed',
        'avatar_config',
        'dialogue_intro',
        'dialogue_win',
        'dialogue_lose',
        'custom_deck',
        'reward_coins',
        'is_active',
    ];

    protected $casts = [
        'act_number'     => 'integer',
        'pos_x'          => 'integer',
        'pos_y'          => 'integer',
        'dialogue_intro' => 'array',
        'avatar_config'  => 'array',
        'custom_deck'    => 'array',
        'reward_coins'   => 'integer',
        'is_active'      => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForMap($query, string $mapId)
    {
        return $query->where('map_id', $mapId);
    }
}
