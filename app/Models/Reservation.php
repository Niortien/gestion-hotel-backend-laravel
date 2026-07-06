<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Reservation extends Model
{
    use HasUuids;

    protected $fillable = [
        'guest_id', 'room_id', 'check_in', 'check_out',
        'stay_type', 'duration_hours', 'status',
        'total_amount', 'currency', 'is_walk_in',
    ];

    protected function casts(): array
    {
        return [
            'check_in'     => 'datetime',
            'check_out'    => 'datetime',
            'total_amount' => 'decimal:2',
            'is_walk_in'   => 'boolean',
        ];
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'reservation_service')
            ->withPivot('quantity', 'date');
    }
}
