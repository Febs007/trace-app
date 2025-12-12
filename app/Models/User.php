<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    use HasFactory, Notifiable;
    protected $connection = 'arise'; // <---- Tambahkan ini!


    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'username',
        'name',
        'email',
        'role_id',
        'dinas_id',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $appends = ['role'];
    /**
     * The attributes that should be cast.
     *
     * @var array<string,string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        // 'password' => 'hashed' // uncomment if using Laravel 10 auto-hash feature
    ];

    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function dinas()
    {
        return $this->belongsTo(Dinas::class, 'dinas_id');
    }

    public function getRoleAttribute()
    {
        return $this->role()->first()?->nama;
    }

    /**
     * Get the identifier that will be stored in the subject claim of the JWT.
     *
     * @return mixed
     */
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    /**
     * Return a key value array, containing any custom claims to be added to the JWT.
     *
     * @return array
     */
    public function getJWTCustomClaims()
    {
        return [];
    }

    /**
     * Check if user has specific role
     *
     * @param string $roleName
     * @return bool
     */
    public function hasRole($roleName)
    {
        $roleMapping = [
            'admin' => 1,
            'opd' => 2,
            'verifikator' => 3,
            'auditor' => 4,
            'admin dinas' => 5,
            'bidang' => 6,
            'seksi' => 7
        ];

        $roleId = $roleMapping[strtolower($roleName)] ?? null;

        return $roleId && $this->role_id == $roleId;
    }
}
