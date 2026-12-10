<?php

namespace App\Models\Rpg;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RpgProgress extends Model
{
    use HasFactory;

    protected $table = 'rpg_progress';

    protected $fillable = [
        'rpg_profile_id',
        'flag_key',
        'flag_value',
    ];

    public function profile()
    {
        return $this->belongsTo(RpgProfile::class, 'rpg_profile_id');
    }

    public function getDecodedValueAttribute()
    {
        if ($this->flag_value === null) {
            return null;
        }

        $decoded = json_decode($this->flag_value, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : $this->flag_value;
    }

    public static function setFlag(int $profileId, string $key, $value): self
    {
        $serialized = is_array($value) || is_object($value)
            ? json_encode($value, JSON_UNESCAPED_UNICODE)
            : (is_bool($value) ? ($value ? 'true' : 'false') : (string) $value);

        return static::updateOrCreate(
            ['rpg_profile_id' => $profileId, 'flag_key' => $key],
            ['flag_value' => $serialized]
        );
    }
}
