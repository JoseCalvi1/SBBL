<?php

namespace App\Models\Rpg;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RpgSetting extends Model
{
    use HasFactory;

    protected $table = 'rpg_settings';

    protected $fillable = [
        'key',
        'value',
        'group',
        'label',
        'description',
    ];

    public static function getValue(string $key, $default = null)
    {
        $val = static::where('key', $key)->value('value');

        return $val !== null ? $val : $default;
    }

    public static function allAsMap(): array
    {
        return static::pluck('value', 'key')->toArray();
    }
}
