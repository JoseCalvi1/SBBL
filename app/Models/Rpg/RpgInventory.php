<?php

namespace App\Models\Rpg;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RpgInventory extends Model
{
    use HasFactory;

    protected $table = 'rpg_inventories';

    protected $fillable = [
        'rpg_profile_id',
        'part_category',
        'part_code',
        'quantity',
        'upgrade_level',
    ];

    protected $casts = [
        'quantity'      => 'integer',
        'upgrade_level' => 'integer',
    ];

    public function profile()
    {
        return $this->belongsTo(RpgProfile::class, 'rpg_profile_id');
    }
}
