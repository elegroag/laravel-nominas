<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class UsuarioRol extends Model
{
    use HasFactory;

    protected $table = 'usuario_rol';

    protected $fillable = [
        'usuario_id',
        'rol_id',
        'empresa_id',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public $timestamps = false;

    // Relationships
    public function usuario()
    {
        return $this->belongsTo(Usuario::class);
    }

    public function rol()
    {
        return $this->belongsTo(Rol::class);
    }

    public function empresa()
    {
        return $this->belongsTo(Empresa::class);
    }

    // Scopes
    public function scopePorUsuario($query, int $usuarioId)
    {
        return $query->where('usuario_id', $usuarioId);
    }

    public function scopePorRol($query, int $rolId)
    {
        return $query->where('rol_id', $rolId);
    }

    public function scopePorEmpresa($query, int $empresaId)
    {
        return $query->where('empresa_id', $empresaId);
    }

    // Accessors
    public function getDescripcionCompletaAttribute(): string
    {
        return "{$this->usuario->nombre_completo} - {$this->rol->nombre} ({$this->empresa->razon_social})";
    }

    public function getFechaAsignacionAttribute(): string
    {
        return $this->created_at->format('Y-m-d H:i:s');
    }

    // Methods
    public function esRolAdmin(): bool
    {
        return $this->rol->esAdmin();
    }

    public function esRolContador(): bool
    {
        return $this->rol->esContador();
    }

    public function esRolEmpleado(): bool
    {
        return $this->rol->esEmpleado();
    }

    public static function asignarRolAUsuario(int $usuarioId, int $rolId, int $empresaId): self
    {
        return static::create([
            'usuario_id' => $usuarioId,
            'rol_id' => $rolId,
            'empresa_id' => $empresaId,
            'created_at' => now(),
        ]);
    }

    public static function revocarRolDeUsuario(int $usuarioId, int $rolId, int $empresaId): bool
    {
        return static::where('usuario_id', $usuarioId)
                    ->where('rol_id', $rolId)
                    ->where('empresa_id', $empresaId)
                    ->delete() > 0;
    }

    public static function usuarioTieneRolEnEmpresa(int $usuarioId, int $rolId, int $empresaId): bool
    {
        return static::where('usuario_id', $usuarioId)
                    ->where('rol_id', $rolId)
                    ->where('empresa_id', $empresaId)
                    ->exists();
    }

    public static function getRolesDeUsuarioEnEmpresa(int $usuarioId, int $empresaId): array
    {
        return static::where('usuario_id', $usuarioId)
                    ->where('empresa_id', $empresaId)
                    ->with('rol')
                    ->get()
                    ->pluck('rol')
                    ->toArray();
    }

    public static function getUsuariosConRolEnEmpresa(int $rolId, int $empresaId): array
    {
        return static::where('rol_id', $rolId)
                    ->where('empresa_id', $empresaId)
                    ->with('usuario')
                    ->get()
                    ->pluck('usuario')
                    ->toArray();
    }
}
