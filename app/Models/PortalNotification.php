<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
            if (! $notification->rol_destino && $notification->user_id) {
                $user = User::query()
                    ->whereKey($notification->user_id)
                    ->first();
                $notification->rol_destino = $user === null ? 'ciudadano' : $user->role;
            }
        });
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
