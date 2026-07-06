<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Depense extends Model
{
    use HasUuids;

    protected $fillable = ['libelle', 'montant', 'categorie', 'date', 'note', 'created_by'];

    protected function casts(): array
    {
        return [
            'montant' => 'decimal:2',
            'date'    => 'datetime',
        ];
    }
}
