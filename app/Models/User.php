<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'email',
        'region',
        'password',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::created(function ($user) {
            $user->profile()->create();
        });
    }

    public function profile()
    {
        return $this->hasOne(Profile::class);
    }

    public function events()
    {
        return $this->belongsToMany(Event::class, 'assist_event');
    }

    public function versus_1()
    {
        return $this->belongsToMany(Versus::class, 'user_id_1');
    }

    public function versus_2()
    {
        return $this->belongsToMany(Versus::class, 'user_id_2');
    }

    public function assistsEvents()
    {
        return $this->belongsToMany(Event::class, 'assist_user_event', 'user_id' /* de user */, 'event_id' /* de subject */)->withPivot('puesto');
    }

    public function equipo()
    {
        return $this->belongsTo(Team::class);
    }

    public function teams()
    {
        return $this->belongsToMany(Team::class, 'team_user')->withPivot('is_captain')->withTimestamps();
    }

    // HELPER ÚTIL PARA EL JUEGO:
    // Como un usuario suele competir solo por UN equipo principal a la vez,
    // creamos este "acceso directo" para no volvernos locos en la vista.
    public function getActiveTeamAttribute()
    {
        // Devuelve el primer equipo al que pertenece (o null si no tiene)
        return $this->teams->first();
    }

    public function isCaptainOf(?Team $team = null): bool
    {
        $targetTeam = $team ?? $this->active_team;
        if (!$targetTeam) {
            return false;
        }

        if ((int) ($targetTeam->captain_id ?? 0) === (int) $this->id) {
            return true;
        }

        return (bool) ($targetTeam->pivot->is_captain ?? false);
    }

    public function trophies()
    {
        return $this->belongsToMany(Trophy::class, 'profilestrophies', 'profiles_id', 'trophies_id')
                    ->withPivot('count'); // Incluye la columna count
    }

    public function activeSubscription()
    {
        return $this->hasOne(Subscription::class)
                    ->where('status', 'active')
                    ->where(function ($q) {
                        $q->whereNull('ended_at')->orWhere('ended_at', '>=', now());
                    })
                    ->orderByDesc('ended_at');
    }

    public function hasPlan($slug)
    {
        return $this->subscriptionTier() === strtolower((string) $slug);
    }

    public function subscriptionTier(): ?string
    {
        return app(\App\Services\Subscription\SubscriptionService::class)->getActiveTier($this);
    }

    public function subscriptionRank(): int
    {
        return app(\App\Services\Subscription\SubscriptionService::class)->getTierRank($this);
    }

    public function hasSubscriptionAtLeast(string $tier): bool
    {
        return app(\App\Services\Subscription\SubscriptionService::class)->hasAtLeast($this, $tier);
    }

    public function auraMeta(): array
    {
        return app(\App\Services\Subscription\SubscriptionService::class)->getAuraMeta($this->subscriptionTier());
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }

    public function getCoinsAttribute()
    {
        if (!$this->profile) {
            return 0;
        }

        $trophy = $this->profile->trophies()->where('name', 'SBBL Coin')->first();
        return $trophy ? intval($trophy->pivot->count) : 0;
    }

    public function addCoins($amount)
    {
        if (!$this->profile || $amount <= 0) {
            return false;
        }

        $coinTrophy = \App\Models\Trophy::where('name', 'SBBL Coin')->first();

        if (!$coinTrophy) {
            return false;
        }

        $exists = $this->profile->trophies()->where('trophies_id', $coinTrophy->id)->exists();

        if ($exists) {
            $current = $this->getCoinsAttribute();
            $this->profile->trophies()->updateExistingPivot($coinTrophy->id, [
                'count' => $current + $amount,
            ]);
        } else {
            $this->profile->trophies()->attach($coinTrophy->id, ['count' => $amount]);
        }

        return true;
    }

    public function payCoins($amount)
    {
        if (!$this->profile || $amount < 0) {
            return false;
        }

        $current = $this->coins;
        if ($current < $amount) {
            return false;
        }

        $coinTrophy = \App\Models\Trophy::where('name', 'SBBL Coin')->first();
        if (!$coinTrophy) {
            return false;
        }

        $this->profile->trophies()->updateExistingPivot($coinTrophy->id, [
            'count' => $current - $amount,
        ]);

        return true;
    }

    public function publicProfileUrl(): string
    {
        $slug = mb_strtolower($this->name);
        $slug = preg_replace('/\s+/', '-', trim($slug));
        $slug = preg_replace('/[^a-z0-9\-_.]/', '', $slug);

        return route('blader.public', [
            'slug' => $slug . '-' . str_pad($this->id, 4, '0', STR_PAD_LEFT)
        ]);
    }

    public function getPublicProfileUrlAttribute(): string
    {
        return $this->publicProfileUrl();
    }

    // 1. Relación: Un usuario tiene muchos roles
    public function roles()
    {
        return $this->belongsToMany(Role::class);
    }

    // 2. Comprobar si tiene un rol específico
    public function hasRole($roleName)
    {
        return $this->roles->contains('name', $roleName);
    }

    // 3. Comprobar si tiene AL MENOS UNO de los roles del array
    public function hasAnyRole(array $roleNames)
    {
        return $this->roles->whereIn('name', $roleNames)->isNotEmpty();
    }

    // 4. Asignar un rol de forma segura
    public function assignRole($roleName)
    {
        $role = Role::firstOrCreate(['name' => $roleName]);
        $this->roles()->syncWithoutDetaching([$role->id]);
    }

    // 5. Quitar un rol
    public function removeRole($roleName)
    {
        $role = Role::where('name', $roleName)->first();
        if ($role) {
            $this->roles()->detach($role->id);
        }
    }

    // El usuario como Mánager (el que juega)
    public function fantasyManager()
    {
        return $this->hasOne(FantasyManager::class);
    }

    // El usuario como Carta (el que es comprado)
    public function fantasyRealPlayer()
    {
        return $this->hasOne(FantasyRealPlayer::class);
    }

    public function pointLogs()
    {
        return $this->hasMany(PointLog::class, 'user_id', 'id');
    }
}
