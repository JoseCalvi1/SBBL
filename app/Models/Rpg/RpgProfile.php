<?php

namespace App\Models\Rpg;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RpgProfile extends Model
{
    use HasFactory;

    protected $table = 'rpg_profiles';

    protected $fillable = [
        'user_id',
        'blader_name',
        'title_badge',
        'avatar_config',
        'current_act',
        'map_id',
        'pos_x',
        'pos_y',
        'seals',
        'coins',
        'scrap',
        'kits',
        'contracts_json',
        'xp_total',
    ];

    protected $casts = [
        'avatar_config'  => 'array',
        'contracts_json' => 'array',
        'current_act'    => 'integer',
        'pos_x'          => 'integer',
        'pos_y'          => 'integer',
        'seals'          => 'integer',
        'coins'          => 'integer',
        'scrap'          => 'integer',
        'kits'           => 'integer',
        'xp_total'       => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function recruits()
    {
        return $this->hasMany(RpgRecruit::class, 'rpg_profile_id');
    }

    public function activeRecruits()
    {
        return $this->hasMany(RpgRecruit::class, 'rpg_profile_id')
            ->where('is_active', true)
            ->orderBy('slot_order');
    }

    public function inventories()
    {
        return $this->hasMany(RpgInventory::class, 'rpg_profile_id');
    }

    public function progress()
    {
        return $this->hasMany(RpgProgress::class, 'rpg_profile_id');
    }
}
