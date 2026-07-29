<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'outlet_id',
        'role_id',
        'nama',
        'email',
        'username',
        'password_hash',
        'is_active',
        'anonymized_at',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected $casts = [
        'password_hash' => 'hashed',
        'is_active'     => 'boolean',
        'anonymized_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($user) {
            if (empty($user->id)) {
                $user->id = (string) Str::uuid();
            }
        });
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class, 'outlet_id');
    }

    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    // Admin & Supervisor sama-sama "mengawasi", bukan mengoperasikan kasir/menyesuaikan stok
    // sendiri — dipakai di berbagai tempat buat cek "boleh lihat semua data outlet" vs "cuma milik sendiri".
    public function isManagerial(): bool
    {
        return in_array($this->role?->nama_peran, ['Admin', 'Supervisor']);
    }

    // Cek apakah user ini sudah dianonimkan (COMNFR-02)
    public function isAnonymized(): bool
    {
        return ! is_null($this->anonymized_at);
    }
}