<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CommunityRaceSquadMember extends Model
{
    use HasFactory;

    protected $table = 'community_race_squad_members';

    protected $fillable = [
        'cycle_id',
        'squad_id',
        'user_id',
        'region_id',
        'province_id',
        'seed_points',
        'contributed_points',
        'tournaments_played',
        'is_eligible',
        'awarded_points',
        'joined_at',
    ];

    protected $casts = [
        'cycle_id' => 'integer',
        'squad_id' => 'integer',
        'user_id' => 'integer',
        'region_id' => 'integer',
        'province_id' => 'integer',
        'seed_points' => 'integer',
        'contributed_points' => 'integer',
        'tournaments_played' => 'integer',
        'is_eligible' => 'boolean',
        'awarded_points' => 'integer',
        'joined_at' => 'datetime',
    ];

    public function cycle()
    {
        return $this->belongsTo(CommunityRaceCycle::class, 'cycle_id');
    }

    public function squad()
    {
        return $this->belongsTo(CommunityRaceSquad::class, 'squad_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function region()
    {
        return $this->belongsTo(Region::class, 'region_id');
    }

    public function province()
    {
        return $this->belongsTo(Province::class, 'province_id');
    }
}
