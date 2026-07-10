<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Reservation',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'string', format: 'uuid'),
        new OA\Property(property: 'guest_id', type: 'string', format: 'uuid'),
        new OA\Property(property: 'room_id', type: 'integer', example: 1),
        new OA\Property(property: 'check_in', type: 'string', format: 'date-time'),
        new OA\Property(property: 'check_out', type: 'string', format: 'date-time'),
        new OA\Property(property: 'stay_type', type: 'string', enum: ['NUIT', 'PASSAGE'], example: 'NUIT'),
        new OA\Property(property: 'duration_hours', type: 'integer', nullable: true, example: 24),
        new OA\Property(property: 'status', type: 'string', enum: ['CONFIRMEE', 'CHECKIN', 'CHECKOUT', 'NOSHOW', 'ANNULEE'], example: 'CONFIRMEE'),
        new OA\Property(property: 'total_amount', type: 'string', example: '25000.00'),
        new OA\Property(property: 'currency', type: 'string', enum: ['EUR', 'FCFA', 'USD'], example: 'FCFA'),
        new OA\Property(property: 'is_walk_in', type: 'boolean', example: false),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'guest', ref: '#/components/schemas/Guest', nullable: true),
        new OA\Property(property: 'room', ref: '#/components/schemas/Room', nullable: true),
        new OA\Property(property: 'services', type: 'array', items: new OA\Items(ref: '#/components/schemas/Service')),
    ]
)]
class ReservationSchema
{
}
