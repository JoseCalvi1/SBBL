<?php

namespace App\Models\Rpg;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RpgPartConfig extends Model
{
    use HasFactory;

    protected $table = 'rpg_parts_config';

    protected $fillable = [
        'part_category',
        'part_code',
        'is_enabled',
        'part_type',
        'atk',
        'def',
        'sta',
        'spd',
        'rarity',
        'shop_price',
        'point_cost',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'atk'        => 'integer',
        'def'        => 'integer',
        'sta'        => 'integer',
        'spd'        => 'integer',
        'shop_price' => 'integer',
        'point_cost' => 'integer',
    ];
}
