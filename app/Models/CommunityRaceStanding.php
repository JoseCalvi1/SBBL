<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CommunityRaceStanding extends Model
{
    use HasFactory;

    protected $table = 'community_race_standings';

    protected $fillable = [
        'season_year',
        'user_id',
        'total_points',
        'cycles_played',
        'best_squad_points',
    ];

    protected $casts = [
        'season_year' => 'integer',
        'user_id' => 'integer',
        'total_points' => 'integer',
        'cycles_played' => 'integer',
        'best_squad_points' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
