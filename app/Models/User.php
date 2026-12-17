<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    use Notifiable;

    protected $fillable = [
        'division_id',
        'username',
        'password',
        'role',
        'is_default_password',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'is_default_password' => 'boolean',
        ];
    }

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [
            'role' => $this->role,
            'division_id' => $this->division_id,
        ];
    }

    public function division()
    {
        return $this->belongsTo(Division::class);
    }

    public function polls()
    {
        return $this->hasMany(Poll::class, 'created_by');
    }

    public function votes()
    {
        return $this->hasMany(Vote::class);
    }
}
