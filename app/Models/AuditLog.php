<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class AuditLog extends Model
{
    use HasFactory;

    protected $table = 'audit_log';

    protected $fillable = [
        'usuario_id',
        'accion',
        'entidad',
        'entidad_id',
        'payload_prev',
        'payload_new',
        'ip_origen',
    ];

    protected $casts = [
        'payload_prev' => 'array',
        'payload_new' => 'array',
        'created_at' => 'datetime',
    ];

    public $timestamps = false;

    // Constants
    const ACCION_CREAR = 'CREAR';
    const ACCION_ACTUALIZAR = 'ACTUALIZAR';
    const ACCION_ELIMINAR = 'ELIMINAR';
    const ACCION_LOGIN = 'LOGIN';
    const ACCION_LOGOUT = 'LOGOUT';
    const ACCION_APROBAR = 'APROBAR';
    const ACCION_RECHAZAR = 'RECHAZAR';

    // Relationships
    public function usuario()
    {
        return $this->belongsTo(Usuario::class);
    }

    // Scopes
    public function scopePorUsuario($query, int $usuarioId)
    {
        return $query->where('usuario_id', $usuarioId);
    }

    public function scopePorAccion($query, string $accion)
    {
        return $query->where('accion', $accion);
    }

    public function scopePorEntidad($query, string $entidad)
    {
        return $query->where('entidad', $entidad);
    }

    public function scopePorEntidadId($query, int $entidadId)
    {
        return $query->where('entidad_id', $entidadId);
    }

    public function scopePorRangoFechas($query, string $fechaInicio, string $fechaFin)
    {
        return $query->whereBetween('created_at', [$fechaInicio, $fechaFin]);
    }

    public function scopeUltimos($query, int $cantidad = 100)
    {
        return $query->orderBy('created_at', 'desc')->limit($cantidad);
    }

    // Accessors
    public function getAccionTextoAttribute(): string
    {
        return match($this->accion) {
            self::ACCION_CREAR => 'Crear',
            self::ACCION_ACTUALIZAR => 'Actualizar',
            self::ACCION_ELIMINAR => 'Eliminar',
            self::ACCION_LOGIN => 'Inicio de sesión',
            self::ACCION_LOGOUT => 'Cierre de sesión',
            self::ACCION_APROBAR => 'Aprobar',
            self::ACCION_RECHAZAR => 'Rechazar',
            default => $this->accion,
        };
    }

    public function getNombreUsuarioAttribute(): string
    {
        return $this->usuario?->nombre_completo ?? 'Sistema';
    }

    public function getIpFormateadaAttribute(): string
    {
        return $this->ip_origen ?? 'No disponible';
    }

    public function getFechaFormateadaAttribute(): string
    {
        return $this->created_at->format('Y-m-d H:i:s');
    }

    public function getResumenAttribute(): string
    {
        $usuario = $this->nombre_usuario;
        $accion = $this->accion_texto;
        $entidad = $this->entidad;
        $fecha = $this->fecha_formateada;
        
        return "{$usuario} {$accion} {$entidad} - {$fecha}";
    }

    public function getTieneCambiosAttribute(): bool
    {
        return !is_null($this->payload_prev) || !is_null($this->payload_new);
    }

    public function getCambiosAttribute(): string
    {
        if (!$this->tiene_cambios) {
            return 'Sin cambios registrados';
        }

        $cambios = [];
        
        if ($this->payload_prev) {
            $cambios[] = 'Anterior: ' . json_encode($this->payload_prev, JSON_PRETTY_PRINT);
        }
        
        if ($this->payload_new) {
            $cambios[] = 'Nuevo: ' . json_encode($this->payload_new, JSON_PRETTY_PRINT);
        }
        
        return implode("\n\n", $cambios);
    }

    // Methods
    public function esCreacion(): bool
    {
        return $this->accion === self::ACCION_CREAR;
    }

    public function esActualizacion(): bool
    {
        return $this->accion === self::ACCION_ACTUALIZAR;
    }

    public function esEliminacion(): bool
    {
        return $this->accion === self::ACCION_ELIMINAR;
    }

    public function esLogin(): bool
    {
        return $this->accion === self::ACCION_LOGIN;
    }

    public function esLogout(): bool
    {
        return $this->accion === self::ACCION_LOGOUT;
    }

    public function esAprobacion(): bool
    {
        return $this->accion === self::ACCION_APROBAR;
    }

    public function esRechazo(): bool
    {
        return $this->accion === self::ACCION_RECHAZAR;
    }

    public static function registrar(string $accion, string $entidad, ?int $entidadId = null, ?int $usuarioId = null, ?array $payloadPrev = null, ?array $payloadNew = null, ?string $ip = null): self
    {
        return static::create([
            'usuario_id' => $usuarioId,
            'accion' => $accion,
            'entidad' => $entidad,
            'entidad_id' => $entidadId,
            'payload_prev' => $payloadPrev,
            'payload_new' => $payloadNew,
            'ip_origen' => $ip,
        ]);
    }

    public static function registrarLogin(int $usuarioId, ?string $ip = null): self
    {
        return static::registrar(
            self::ACCION_LOGIN,
            'Usuario',
            $usuarioId,
            $usuarioId,
            null,
            null,
            $ip
        );
    }

    public static function registrarLogout(int $usuarioId, ?string $ip = null): self
    {
        return static::registrar(
            self::ACCION_LOGOUT,
            'Usuario',
            $usuarioId,
            $usuarioId,
            null,
            null,
            $ip
        );
    }

    public static function registrarCreacion(string $entidad, int $entidadId, ?int $usuarioId = null, ?array $payloadNew = null, ?string $ip = null): self
    {
        return static::registrar(
            self::ACCION_CREAR,
            $entidad,
            $entidadId,
            $usuarioId,
            null,
            $payloadNew,
            $ip
        );
    }

    public static function registrarActualizacion(string $entidad, int $entidadId, ?int $usuarioId = null, ?array $payloadPrev = null, ?array $payloadNew = null, ?string $ip = null): self
    {
        return static::registrar(
            self::ACCION_ACTUALIZAR,
            $entidad,
            $entidadId,
            $usuarioId,
            $payloadPrev,
            $payloadNew,
            $ip
        );
    }

    public static function registrarEliminacion(string $entidad, int $entidadId, ?int $usuarioId = null, ?array $payloadPrev = null, ?string $ip = null): self
    {
        return static::registrar(
            self::ACCION_ELIMINAR,
            $entidad,
            $entidadId,
            $usuarioId,
            $payloadPrev,
            null,
            $ip
        );
    }
}
