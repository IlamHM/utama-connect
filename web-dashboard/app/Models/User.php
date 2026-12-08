<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use App\Models\UserProfile;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    /** @var array<int, string> */
    protected $fillable = [
        'username',
        'name',
        'email',
        'password',
        'status',
        'account_status',
        'approved_at',
        'approved_by',
    ];

    /** @var array<int, string> */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public function content()
    {
        return $this->hasMany(Content::class, 'user_id');
    }

    public function likes()
    {
        return $this->hasMany(Likes::class, 'user_id');
    }

    public function votes()
    {
        return $this->hasMany(Votes::class, 'user_id');
    }

    public function profile()
    {
        return $this->hasOne(UserProfile::class, 'user_id');
    }

    /** Admin yang meng-approve akun ini. */
    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** Akun aktif (sudah di-approve) dan boleh login. */
    public function isActive(): bool
    {
        return $this->account_status === 'active';
    }

    public function following()
    {
        return $this->hasMany(Friends::class, 'user_id_1');
    }

    public function followers()
    {
        return $this->hasMany(Friends::class, 'user_id_2');
    }
}
