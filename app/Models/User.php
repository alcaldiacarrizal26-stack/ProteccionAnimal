<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail as MustVerifyEmailContract;
use Illuminate\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class User extends Authenticatable implements MustVerifyEmailContract
{
    use HasFactory, Notifiable, MustVerifyEmail;

    protected $fillable = [
        'nombre', 'apellido', 'cedula', 'email', 'password', 'google_id',
        'acepto_politicas', 'telefono',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'deactivated_at' => 'datetime',
            'password' => 'hashed',
            'acepto_politicas' => 'boolean',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles')->withTimestamps();
    }

    // El rol se lee únicamente del catálogo roles/user_roles.
    public function getRoleAttribute(): ?string
    {
        if ($this->relationLoaded('roles')) {
            return $this->getRelation('roles')->first()?->nombre;
        }

        return $this->roles()->orderBy('roles.id')->value('nombre');
    }

    public function assignRole(string $name): void
    {
        $role = Role::firstOrCreate(['nombre' => $name]);
        $this->roles()->sync([$role->id]);
        $this->unsetRelation('roles');
    }

    /** Use the platform-branded email instead of Laravel's default notification. */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new \App\Notifications\BrandedVerifyEmailNotification());
    }

    public function animals() { return $this->hasMany(Animal::class); }
    public function citizenRequests() { return $this->hasMany(CitizenRequest::class); }
    public function caseReports() { return $this->hasMany(CaseReport::class); }
    public function supportTickets() { return $this->hasMany(SupportTicket::class); }
    public function portalNotifications()
    {
        // Las notificaciones pertenecen tanto al usuario como al rol para el que fueron creadas.
        // Si una cuenta cambia de rol, no debe arrastrar avisos de su rol anterior.
        return $this->hasMany(PortalNotification::class)->where('rol_destino', $this->role);
    }
}
