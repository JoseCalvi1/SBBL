<?php

namespace App\Models\Rpg;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class RpgUserCosmetic extends Model
{
    protected $table = 'rpg_user_cosmetics';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'rpg_cosmetic_id',
        'acquired_via',
        'created_at',
    ];

    protected $casts = [
        'user_id'         => 'integer',
        'rpg_cosmetic_id' => 'integer',
        'created_at'      => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function cosmetic()
    {
        return $this->belongsTo(RpgCosmetic::class, 'rpg_cosmetic_id');
    }
}
