<?php

namespace App\Models\Rpg;

use Illuminate\Database\Eloquent\Model;

class RpgCosmetic extends Model
{
    protected $table = 'rpg_cosmetics';

    protected $fillable = [
        'code',
        'name',
        'category',
        'rarity',
        'price_coins',
        'price_eur',
        'is_purchasable',
        'preview_data',
        'is_active',
    ];

    protected $casts = [
        'price_coins'    => 'integer',
        'price_eur'      => 'float',
        'is_purchasable' => 'boolean',
        'preview_data'   => 'array',
        'is_active'      => 'boolean',
    ];

    public function userCosmetics()
    {
        return $this->hasMany(RpgUserCosmetic::class, 'rpg_cosmetic_id');
    }
}
