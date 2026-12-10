<?php

namespace App\Models\Rpg;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RpgRecruit extends Model
{
    use HasFactory;

    protected $table = 'rpg_recruits';

    protected $fillable = [
        'rpg_profile_id',
        'real_user_id',
        'custom_name',
        'rarity',
        'seed',
        'passive_code',
        'base_stats',
        'level',
        'xp',
        'affinity',
        'integrity',
        'blade_id',
        'ratchet_id',
        'bit_id',
        'is_active',
        'slot_order',
    ];

    protected $casts = [
        'base_stats' => 'array',
        'level'      => 'integer',
        'xp'         => 'integer',
        'affinity'   => 'integer',
        'integrity'  => 'integer',
        'is_active'  => 'boolean',
        'slot_order' => 'integer',
    ];

    public function profile()
    {
        return $this->belongsTo(RpgProfile::class, 'rpg_profile_id');
    }

    public function realUser()
    {
        return $this->belongsTo(User::class, 'real_user_id');
    }
}
