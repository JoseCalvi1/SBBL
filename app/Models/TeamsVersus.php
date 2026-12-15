<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TeamsVersus extends Model
{
    use HasFactory;

    protected $table = 'teams_versus';

    protected $fillable = [
        'team_id_1',
        'team_id_2',
        'result_1',
        'result_2',
        'matchup',
        'url',
        'status',
    ];

    public function versus_1()
    {
        return $this->belongsTo(Team::class, 'team_id_1');
    }

    public function versus_2()
    {
        return $this->belongsTo(Team::class, 'team_id_2');
    }
}
