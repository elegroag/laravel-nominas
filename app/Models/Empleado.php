<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Empleado extends Model
{
    use HasFactory;

    protected $table = 'empleado';

    protected $fillable = [
        'tipo_doc',
        'num_doc',
        'primer_nombre',
        'segundo_nombre',
        'primer_apellido',
        'segundo_apellido',
        'fecha_nacimiento',
        'genero',
        'email',
        'telefono',
    ];

    protected $casts = [
        'fecha_nacimiento' => 'date',
    ];

    protected $hidden = [
        // No hay campos ocultos por ahora
    ];

    // Constants
    const GENERO_MASCULINO = 'M';
    const GENERO_FEMENINO = 'F';
    const GENERO_NO_BINARIO = 'N';

    // Relationships
    public function contratos()
    {
        return $this->hasMany(Contrato::class);
    }

    public function contratoActivo()
    {
        return $this->hasOne(Contrato::class)->where('estado', 'ACTIVO');
    }

    public function bancos()
    {
        return $this->hasMany(BancoEmpleado::class);
    }

    public function bancoPrincipal()
    {
        return $this->hasOne(BancoEmpleado::class)->where('principal', true);
    }

    public function usuario()
    {
        return $this->hasOne(Usuario::class);
    }

    // Scopes
    public function scopePorDocumento($query, string $tipoDoc, string $numDoc)
    {
        return $query->where('tipo_doc', $tipoDoc)->where('num_doc', $numDoc);
    }

    public function scopePorGenero($query, string $genero)
    {
        return $query->where('genero', $genero);
    }

    public function scopeConEmail($query)
    {
        return $query->whereNotNull('email')->where('email', '!=', '');
    }

    // Accessors
    public function getNombreCompletoAttribute(): string
    {
        $nombre = trim("{$this->primer_nombre} {$this->segundo_nombre}");
        $apellido = trim("{$this->primer_apellido} {$this->segundo_apellido}");

        return trim("$nombre $apellido");
    }

    public function getNombreConDocumentoAttribute(): string
    {
        return "{$this->nombre_completo} ({$this->tipo_doc} {$this->num_doc})";
    }

    public function getEdadAttribute(): int
    {
        return $this->fecha_nacimiento->age;
    }

    public function getGeneroTextoAttribute(): string
    {
        return match ($this->genero) {
            self::GENERO_MASCULINO => 'Masculino',
            self::GENERO_FEMENINO => 'Femenino',
            self::GENERO_NO_BINARIO => 'No binario',
            default => 'No especificado',
        };
    }

    // Methods
    public function esMasculino(): bool
    {
        return $this->genero === self::GENERO_MASCULINO;
    }

    public function esFemenino(): bool
    {
        return $this->genero === self::GENERO_FEMENINO;
    }

    public function esNoBinario(): bool
    {
        return $this->genero === self::GENERO_NO_BINARIO;
    }

    public function tieneContratoActivo(): bool
    {
        return $this->contratoActivo()->exists();
    }

    public function getContratoActivo(): ?Contrato
    {
        return $this->contratoActivo()->first();
    }

    public function tieneEmail(): bool
    {
        return !empty($this->email);
    }

    public function tieneTelefono(): bool
    {
        return !empty($this->telefono);
    }

    public function getEmpresaActual(): ?Empresa
    {
        $contrato = $this->getContratoActivo();
        return $contrato?->empresa;
    }

    public function getCargoActual(): ?Cargo
    {
        $contrato = $this->getContratoActivo();
        return $contrato?->cargo;
    }

    public function getCentroCostoActual(): ?CentroCosto
    {
        $contrato = $this->getContratoActivo();
        return $contrato?->centroCosto;
    }

    public function getTipoContratoActual(): ?TipoContrato
    {
        $contrato = $this->getContratoActivo();
        return $contrato?->tipoContrato;
    }

    public static function buscarPorDocumento(string $tipoDoc, string $numDoc): ?self
    {
        return static::porDocumento($tipoDoc, $numDoc)->first();
    }
}
