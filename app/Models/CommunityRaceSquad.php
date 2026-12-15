<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CommunityRaceSquad extends Model
{
    use HasFactory;

    protected $table = 'community_race_squads';

    protected $fillable = [
        'cycle_id',
        'name',
        'icon',
        'color_token',
        'total_points',
        'effective_points',
        'members_count',
        'avg_seed_points',
    ];

    protected $casts = [
        'cycle_id' => 'integer',
        'total_points' => 'integer',
        'effective_points' => 'integer',
        'members_count' => 'integer',
        'avg_seed_points' => 'float',
    ];

    public function cycle()
    {
        return $this->belongsTo(CommunityRaceCycle::class, 'cycle_id');
    }

    public function members()
    {
        return $this->hasMany(CommunityRaceSquadMember::class, 'squad_id');
    }

    public function messages()
    {
        return $this->hasMany(CommunityRaceSquadMessage::class, 'squad_id');
    }

    public function pointLogs()
    {
        return $this->hasMany(CommunityRacePointLog::class, 'squad_id');
    }
}
