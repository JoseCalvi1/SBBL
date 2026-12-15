<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CommunityRacePointLog extends Model
{
    use HasFactory;

    protected $table = 'community_race_point_logs';

    protected $fillable = [
        'cycle_id',
        'squad_id',
        'user_id',
        'event_id',
        'points',
        'source',
    ];

    protected $casts = [
        'cycle_id' => 'integer',
        'squad_id' => 'integer',
        'user_id' => 'integer',
        'event_id' => 'integer',
        'points' => 'integer',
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

    public function event()
    {
        return $this->belongsTo(Event::class, 'event_id');
    }
}
