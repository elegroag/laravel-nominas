<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TipoDeduccion extends Model
{
    use HasFactory;

    protected $table = 'tipo_deduccion';

    protected $fillable = [
        'codigo',
        'nombre',
        'es_ley',
        'tope_pct',
    ];

    protected $casts = [
        'es_ley' => 'boolean',
        'tope_pct' => 'decimal:2',
    ];

    // Relationships
    public function deduccionesEmpleado()
    {
        return $this->hasMany(DeduccionEmpleado::class);
    }

    // Scopes
    public function scopeDeLey($query)
    {
        return $query->where('es_ley', true);
    }

    public function scopeNoDeLey($query)
    {
        return $query->where('es_ley', false);
    }

    public function scopeConTope($query)
    {
        return $query->whereNotNull('tope_pct');
    }

    public function scopeSinTope($query)
    {
        return $query->whereNull('tope_pct');
    }

    public function scopePorCodigo($query, string $codigo)
    {
        return $query->where('codigo', $codigo);
    }

    // Accessors
    public function getEsLeyTextoAttribute(): string
    {
        return $this->es_ley ? 'Sí' : 'No';
    }

    public function getTopeFormateadoAttribute(): string
    {
        if ($this->tieneTope()) {
            return $this->tope_pct . '%';
        }
        
        return 'Sin tope';
    }

    public function getNombreConCodigoAttribute(): string
    {
        return "{$this->codigo} - {$this->nombre}";
    }

    public function getDescripcionCompletaAttribute(): string
    {
        $desc = $this->nombre_con_codigo;
        
        if ($this->es_ley) {
            $desc .= ' [Ley]';
        }
        
        if ($this->tieneTope()) {
            $desc .= " [Tope: {$this->tope_formateado}]";
        }
        
        return $desc;
    }

    public function getTotalDeduccionesAttribute(): int
    {
        return $this->deduccionesEmpleado()->count();
    }

    public function getTotalDeduccionesActivasAttribute(): int
    {
        return $this->deduccionesEmpleado()->where('activa', true)->count();
    }

    // Methods
    public function esDeLey(): bool
    {
        return $this->es_ley;
    }

    public function noEsDeLey(): bool
    {
        return !$this->es_ley;
    }

    public function tieneTope(): bool
    {
        return !is_null($this->tope_pct);
    }

    public function tieneTopePorcentual(): bool
    {
        return $this->tieneTope() && $this->tope_pct > 0;
    }

    public function getTopeMaximo(float $salario): float
    {
        if (!$this->tieneTopePorcentual()) {
            return $salario;
        }
        
        return $salario * ($this->tope_pct / 100);
    }

    public function calcularValorMaximo(float $salario): float
    {
        return $this->getTopeMaximo($salario);
    }

    public function puedeAplicarse(float $salario, float $valorDeduccion): bool
    {
        if (!$this->tieneTopePorcentual()) {
            return true;
        }
        
        $topeMaximo = $this->getTopeMaximo($salario);
        return $valorDeduccion <= $topeMaximo;
    }

    public function getValorConTope(float $salario, float $valorDeseado): float
    {
        if (!$this->tieneTopePorcentual()) {
            return $valorDeseado;
        }
        
        $topeMaximo = $this->getTopeMaximo($salario);
        return min($valorDeseado, $topeMaximo);
    }

    public function esRetencionFuente(): bool
    {
        return $this->codigo === 'RETFUENTE';
    }

    public function esLibranza(): bool
    {
        return $this->codigo === 'LIBRANZA';
    }

    public function esEmbargo(): bool
    {
        return $this->codigo === 'EMBARGO';
    }

    public function esPrestamo(): bool
    {
        return in_array($this->codigo, ['PRESTAMO', 'PRESTAMO_EMP', 'PRESTAMO_BANCO']);
    }

    public function esSeguro(): bool
    {
        return in_array($this->codigo, ['SEGURO', 'SEGURO_MEDICO', 'SEGURO_VIDA']);
    }

    public function esCuotaMensual(): bool
    {
        return in_array($this->codigo, ['CUOTA', 'CUOTA_MANUAL', 'CUOTA_FINANCIERA']);
    }

    public static function getTiposDeLey(): array
    {
        return static::deLey()->orderBy('nombre')->get()->toArray();
    }

    public static function getTiposNoDeLey(): array
    {
        return static::noDeLey()->orderBy('nombre')->get()->toArray();
    }

    public static function getTiposConTope(): array
    {
        return static::conTope()->orderBy('nombre')->get()->toArray();
    }

    public static function buscarPorCodigo(string $codigo): ?self
    {
        return static::porCodigo($codigo)->first();
    }

    public static function getRetencionFuente(): ?self
    {
        return static::buscarPorCodigo('RETFUENTE');
    }

    public static function crearTipoDeduccion(string $codigo, string $nombre, bool $esLey = false, ?float $topePct = null): self
    {
        return static::create([
            'codigo' => $codigo,
            'nombre' => $nombre,
            'es_ley' => $esLey,
            'tope_pct' => $topePct,
        ]);
    }

    public function actualizarTope(?float $nuevoTope): void
    {
        $this->tope_pct = $nuevoTope;
        $this->save();
    }

    public function marcarComoLey(): void
    {
        $this->es_ley = true;
        $this->save();
    }

    public function desmarcarComoLey(): void
    {
        $this->es_ley = false;
        $this->save();
    }

    public function getEstadisticasUso(): array
    {
        $deducciones = $this->deduccionesEmpleado;
        
        return [
            'total_deducciones' => $deducciones->count(),
            'activas' => $deducciones->where('activa', true)->count(),
            'inactivas' => $deducciones->where('activa', false)->count(),
            'valor_total' => $deducciones->where('activa', true)->sum('valor_cuota'),
            'promedio_cuota' => $deducciones->where('activa', true)->avg('valor_cuota'),
        ];
    }
}
