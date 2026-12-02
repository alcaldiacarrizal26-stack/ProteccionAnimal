<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property array<int, mixed>|null $evidencias */
class CaseReport extends Model
{
    protected $fillable = [
        'user_id',
        'tipo',
        'ubicacion',
        'descripcion',
        'estado',
        'motivo_rechazo',
        'numero_reporte',
        'evidencias',
    ];

    protected function casts(): array
    {
        return ['evidencias' => 'array'];
    }

    protected static function booted(): void
    {
        static::created(function (self $item): void {
            User::query()->whereHas('roles', fn ($query) => $query->whereIn('nombre', ['director', 'administrador']))
                ->with('roles')
                ->each(function (User $user) use ($item): void {
                    PortalNotification::create([
                        'user_id' => $user->id,
                        'rol_destino' => $user->roles->first()?->nombre,
                        'titulo' => 'Nuevo reporte ciudadano',
                        'mensaje' => 'Se registró el reporte '.$item->numero_reporte.' ('.$item->tipo.').',
                        'tipo' => 'reporte',
                        'url' => url('/director/reportes/'.$item->id),
                    ]);
                });
        });

        static::updated(function (self $item): void {
            if (! $item->wasChanged('estado')) {
                return;
            }

            $message = 'El estado de tu reporte '.$item->numero_reporte.' cambió a '.ucfirst(str_replace('_', ' ', $item->estado)).'.';
            if ($item->estado === 'rechazada' && $item->motivo_rechazo) {
                $message .= ' Motivo: '.$item->motivo_rechazo;
            }

            PortalNotification::create([
                'user_id' => $item->user_id,
                'titulo' => $item->estado === 'rechazada' ? 'Reporte rechazado' : 'Actualización de reporte',
                'mensaje' => $message,
                'tipo' => 'reporte',
                'url' => route('ciudadano.reportes'),
            ]);
        });
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
