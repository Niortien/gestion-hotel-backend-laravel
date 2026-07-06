<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Service extends Model
{
    use HasUuids;

    protected $fillable = ['name', 'price', 'currency'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2'];
    }

    public function reservations(): BelongsToMany
    {
        return $this->belongsToMany(Reservation::class, 'reservation_service')
            ->withPivot('quantity', 'date');
    }
}
