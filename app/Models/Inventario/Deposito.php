<?php

namespace App\Models\Inventario;

use Database\Factories\Inventario\DepositoFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Un lugar donde IVIX guarda mercadería.
 *
 * @property-read int $id
 * @property string $codigo
 * @property string $nombre
 * @property bool $activo
 */
class Deposito extends Model
{
    /** @use HasFactory<DepositoFactory> */
    use HasFactory;

    protected $table = 'depositos';

    protected $fillable = ['codigo', 'nombre', 'direccion', 'activo'];

    protected $attributes = ['activo' => true];

    /**
     * @return HasMany<Serie, $this>
     */
    public function series(): HasMany
    {
        return $this->hasMany(Serie::class);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function activos(Builder $query): void
    {
        $query->where('activo', true);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }
}
