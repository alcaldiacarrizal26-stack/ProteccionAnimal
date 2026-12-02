<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CitizenRequest extends Model
{
    protected $table = 'citizen_requests';

    protected $fillable = [
        'user_id',
        'animal_id',
        'request_type_id',
        'status_id',
        // Compatibilidad con los formularios/controladores anteriores.
        'tipo',
        'estado',
        'numero_solicitud',
        'datos',
        'documentos',
        'motivo_rechazo',
        'fecha_aprobacion',
        'aprobado_at',
        'leido_at',
        'fecha_inspeccion',
        'hora_inspeccion',
    ];

    protected $casts = [
        'datos' => 'array',
        'documentos' => 'array',
        'fecha_aprobacion' => 'datetime',
        'aprobado_at' => 'datetime',
        'leido_at' => 'datetime',
        'fecha_inspeccion' => 'date',
    ];

    protected static function booted(): void
    {
        static::created(function (self $item) {
            User::query()->whereHas('roles', fn ($query) => $query->whereIn('nombre', ['director', 'administrador']))
                ->with('roles')->each(function ($user) use ($item) {
                    $role = $user->roles->first()?->nombre;
                    PortalNotification::create([
                        'user_id' => $user->id,
                        'rol_destino' => $role,
                        'titulo' => 'Nueva solicitud recibida',
                        'mensaje' => 'Se registró la solicitud '.$item->numero_solicitud.' ('.$item->tipo.').',
                        'tipo' => 'solicitud',
                        'url' => url('/director/solicitudes/'.$item->id),
                    ]);
                });
        });

        static::updated(function (self $item) {
            if (! $item->wasChanged('status_id')) {
                return;
            }

            $status = $item->estado;
            $label = ucfirst(str_replace('_', ' ', (string) $status));
            $message = 'El estado de tu solicitud '.$item->numero_solicitud.' cambió a '.$label.'.';

            if ($status === 'rechazada' && $item->motivo_rechazo) {
                $message .= ' Motivo: '.$item->motivo_rechazo;
            }

            PortalNotification::create([
                'user_id' => $item->user_id,
                'titulo' => $status === 'aprobada'
                    ? 'Solicitud aprobada'
                    : ($status === 'rechazada' ? 'Solicitud rechazada' : 'Actualización de solicitud'),
                'mensaje' => $message,
                'tipo' => 'solicitud',
                'url' => route('ciudadano.solicitudes'),
            ]);
        });
    }

    /** @return BelongsTo<RequestType, $this> */
    public function requestType(): BelongsTo
    {
        return $this->belongsTo(RequestType::class, 'request_type_id');
    }

    /** @return BelongsTo<RequestStatus, $this> */
    public function requestStatus(): BelongsTo
    {
        return $this->belongsTo(RequestStatus::class, 'status_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Animal, $this> */
    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    /**
     * Legacy display/logic alias. The actual schema stores request_type_id.
     */
    public function getTipoAttribute($value): ?string
    {
        if ($value !== null) {
            return $value;
        }

        return $this->requestType?->codigo;
    }

    public function setTipoAttribute($value): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (is_numeric($value)) {
            $this->attributes['request_type_id'] = (int) $value;

            return;
        }

        $id = RequestType::query()->where('codigo', (string) $value)->value('id');
        if ($id !== null) {
            $this->attributes['request_type_id'] = $id;
        }
    }

    /**
     * Legacy display/logic alias. The actual schema stores status_id.
     */
    public function getEstadoAttribute($value): ?string
    {
        if ($value !== null) {
            return $value;
        }

        return $this->requestStatus?->codigo;
    }

    public function setEstadoAttribute($value): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (is_numeric($value)) {
            $this->attributes['status_id'] = (int) $value;

            return;
        }

        $id = RequestStatus::query()->where('codigo', (string) $value)->value('id');
        if ($id !== null) {
            $this->attributes['status_id'] = $id;
        }
    }

    /**
     * Alias retained for old code; the database column is fecha_aprobacion.
     */
    public function getAprobadoAtAttribute($value)
    {
        return $value ?? $this->attributes['fecha_aprobacion'] ?? null;
    }

    public function setAprobadoAtAttribute($value): void
    {
        $this->attributes['fecha_aprobacion'] = $value;
    }
}
