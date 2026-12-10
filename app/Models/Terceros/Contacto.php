<?php

namespace App\Models\Terceros;

use Database\Factories\Terceros\ContactoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contacto extends Model
{
    /** @use HasFactory<ContactoFactory> */
    use HasFactory;

    protected $table = 'contactos';

    protected $fillable = [
        'tercero_id',
        'nombre',
        'cargo',
        'email',
        'telefono',
        'recibe_comprobantes',
        'recibe_posventa',
        'es_principal',
    ];

    /**
     * @return BelongsTo<Tercero, $this>
     */
    public function tercero(): BelongsTo
    {
        return $this->belongsTo(Tercero::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'recibe_comprobantes' => 'boolean',
            'recibe_posventa' => 'boolean',
            'es_principal' => 'boolean',
        ];
    }
}
