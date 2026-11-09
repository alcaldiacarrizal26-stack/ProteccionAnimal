<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PortalNotification extends Model
{
    protected $fillable = [
        'user_id',
        'rol_destino',
        'titulo',
        'mensaje',
        'tipo',
        'url',
        'leida_at',
    ];

    protected $casts = ['leida_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(function (PortalNotification $notification): void {
            if (!$notification->rol_destino && $notification->user_id) {
                $notification->rol_destino = User::query()
                    ->whereKey($notification->user_id)
                    ->first()?->role ?? 'ciudadano';
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
