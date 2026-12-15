<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CommunityRaceCycle extends Model
{
    use HasFactory;

    protected $table = 'community_race_cycles';

    protected $fillable = [
        'season_year',
        'month',
        'code',
        'squad_size',
        'status',
        'starts_at',
        'ends_at',
        'closed_at',
    ];

    protected $casts = [
        'season_year' => 'integer',
        'month' => 'integer',
        'squad_size' => 'integer',
        'starts_at' => 'date',
        'ends_at' => 'date',
        'closed_at' => 'datetime',
    ];

    public function squads()
    {
        return $this->hasMany(CommunityRaceSquad::class, 'cycle_id');
    }

    public function members()
    {
        return $this->hasMany(CommunityRaceSquadMember::class, 'cycle_id');
    }

    public function pointLogs()
    {
        return $this->hasMany(CommunityRacePointLog::class, 'cycle_id');
    }
}
