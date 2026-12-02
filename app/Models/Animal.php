<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property string $nombre */
class Animal extends Model
{
    protected static function booted(): void
    {
        static::created(function (self $item) {
            User::query()->whereHas('roles', fn ($query) => $query->whereIn('nombre', ['director', 'administrador']))
                ->with('roles')->each(function ($user) use ($item) {
                    PortalNotification::create([
                        'user_id' => $user->id,
                        'rol_destino' => $user->roles->first()?->nombre,
                        'titulo' => 'Nuevo registro de animal',
                        'mensaje' => 'Se registró el animal '.$item->nombre.' en el censo.',
                        'tipo' => 'animal',
                        'url' => url('/director/censo'),
                    ]);
                });
        });
    }

    protected $fillable = [
        'user_id',
        'nombre',
        'especie',
        'raza',
        'edad_valor',
        'edad_unidad',
        'sexo',
        'peso_valor',
        'peso_unidad',
        'color',
        'esterilizado',
        'patologias',
        'foto_path',
        'direccion',
        'cedula_path',
        'residencia_path',
        'vacunas_path',
        'numero_planilla',
        'cuidador_nombre',
        'cuidador_apellido',
        'cuidador_cedula',
        'cuidador_telefono',
    ];

    protected $casts = [
        'esterilizado' => 'boolean',
        'edad_valor' => 'integer',
        'peso_valor' => 'decimal:2',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<AnimalSterilization, $this> */
    public function sterilizations(): HasMany
    {
        return $this->hasMany(AnimalSterilization::class)->latest('sterilized_at');
    }

    /** @return HasMany<AnimalVeterinaryAttention, $this> */
    public function veterinaryAttentions(): HasMany
    {
        return $this->hasMany(AnimalVeterinaryAttention::class)->latest('attended_at');
    }

    /** @return HasMany<AnimalRabiesVaccination, $this> */
    public function rabiesVaccinations(): HasMany
    {
        return $this->hasMany(AnimalRabiesVaccination::class)->latest('vaccinated_at');
    }
}
