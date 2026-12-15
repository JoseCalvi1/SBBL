<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CommunityRaceSquadMessage extends Model
{
    use HasFactory;

    protected $table = 'community_race_squad_messages';

    protected $fillable = [
        'squad_id',
        'user_id',
        'is_system',
        'message',
    ];

    protected $casts = [
        'squad_id' => 'integer',
        'user_id' => 'integer',
        'is_system' => 'boolean',
    ];

    public function squad()
    {
        return $this->belongsTo(CommunityRaceSquad::class, 'squad_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
