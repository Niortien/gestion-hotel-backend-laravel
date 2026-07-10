<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ReservationInput',
    type: 'object',
    required: ['guest_id', 'room_id', 'check_in'],
    properties: [
        new OA\Property(property: 'guest_id', type: 'string', format: 'uuid'),
        new OA\Property(property: 'room_id', type: 'integer', example: 1),
        new OA\Property(property: 'check_in', type: 'string', format: 'date-time'),
        new OA\Property(property: 'check_out', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'stay_type', type: 'string', enum: ['NUIT', 'PASSAGE'], example: 'NUIT'),
        new OA\Property(property: 'duration_hours', type: 'integer', minimum: 1, nullable: true, example: 24),
        new OA\Property(property: 'status', type: 'string', enum: ['CONFIRMEE', 'CHECKIN', 'CHECKOUT', 'NOSHOW', 'ANNULEE']),
        new OA\Property(property: 'total_amount', type: 'number', format: 'float', minimum: 0, nullable: true),
        new OA\Property(property: 'currency', type: 'string', enum: ['EUR', 'FCFA', 'USD']),
        new OA\Property(property: 'is_walk_in', type: 'boolean', example: false),
        new OA\Property(property: 'services', type: 'array', items: new OA\Items(ref: '#/components/schemas/ReservationServiceInput')),
    ]
)]
class ReservationInputSchema
{
}
