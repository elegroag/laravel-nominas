<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Usuario extends Authenticatable
{
    use HasApiTokens;
    /** @use HasFactory<UserFactory> */
    use HasFactory;
    use HasProfilePhoto;
    use Notifiable;
    use TwoFactorAuthenticatable;


    protected $table = 'usuario';

    protected $fillable = [
        'username',
        'email',
        'password',
        'activo',
        'ultimo_acceso',
        'rol_id',
    ];

    protected $casts = [
        'activo' => 'boolean',
        'ultimo_acceso' => 'datetime',
        'email_verified_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected $appends = [
        'profile_photo_url',
    ];

    // Métodos requeridos para autenticación
    public function getAuthIdentifier()
    {
        return $this->getKey();
    }

    public function getAuthPassword()
    {
        return $this->password;
    }

    public function getEmailForPasswordReset()
    {
        return $this->email;
    }

    public function getProfilePhotoUrlAttribute()
    {
        return 'https://ui-avatars.com/api/?name=' . urlencode($this->username) . '&color=7F9CF5&background=EBF4FF';
    }


    public function rol()
    {
        return $this->belongsTo(Rol::class);
    }

    public function usuarioRoles()
    {
        return $this->hasMany(UsuarioRol::class);
    }

    public function roles()
    {
        return $this->belongsToMany(Rol::class, 'usuario_rol')
            ->withPivot('created_at');
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class);
    }

    public function liquidacionesAprobadas()
    {
        return $this->hasMany(Liquidacion::class, 'aprobado_por');
    }

    public function novedadesCreadas()
    {
        return $this->hasMany(Novedad::class, 'created_by');
    }

    // Scopes
    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }

    public function scopeInactivos($query)
    {
        return $query->where('activo', false);
    }

    public function scopePorRol($query, int $rolId)
    {
        return $query->where('rol_id', $rolId);
    }

    public function getEstadoTextoAttribute(): string
    {
        return $this->activo ? 'Activo' : 'Inactivo';
    }

    public function getRolPrincipalAttribute(): ?Rol
    {
        return $this->rol;
    }

    public function getUltimoAccesoFormateadoAttribute(): string
    {
        if (!$this->ultimo_acceso) {
            return 'Nunca';
        }

        return $this->ultimo_acceso->format('Y-m-d H:i:s');
    }

    // Methods
    public function esActivo(): bool
    {
        return $this->activo;
    }

    public function esInactivo(): bool
    {
        return !$this->activo;
    }

    public function activar(): void
    {
        $this->activo = true;
        $this->save();
    }

    public function desactivar(): void
    {
        $this->activo = false;
        $this->save();
    }

    public function tieneRol(): bool
    {
        return !is_null($this->rol_id);
    }

    public function getRol(): ?Rol
    {
        return $this->rol;
    }

    public function tieneRolPorCodigo(string $codigoRol): bool
    {
        return $this->roles()->where('codigo', $codigoRol)->exists();
    }

    public function esAdmin(): bool
    {
        return $this->tieneRolPorCodigo('ADMIN');
    }

    public function esContador(): bool
    {
        return $this->tieneRolPorCodigo('CONTADOR');
    }

    public function esEmpleado(): bool
    {
        return $this->tieneRolPorCodigo('EMPLEADO');
    }

    public function actualizarUltimoAcceso(): void
    {
        $this->ultimo_acceso = now();
        $this->save();
    }

    public function registrarLog(string $accion, string $entidad, ?int $entidadId = null, ?array $payloadPrev = null, ?array $payloadNew = null, ?string $ip = null): void
    {
        $this->auditLogs()->create([
            'accion' => $accion,
            'entidad' => $entidad,
            'entidad_id' => $entidadId,
            'payload_prev' => $payloadPrev,
            'payload_new' => $payloadNew,
            'ip_origen' => $ip,
        ]);
    }
}
