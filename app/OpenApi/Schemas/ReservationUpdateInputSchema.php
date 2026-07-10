<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ReservationUpdateInput',
    type: 'object',
    properties: [
        new OA\Property(property: 'check_in', type: 'string', format: 'date-time'),
        new OA\Property(property: 'check_out', type: 'string', format: 'date-time'),
        new OA\Property(property: 'stay_type', type: 'string', enum: ['NUIT', 'PASSAGE']),
        new OA\Property(property: 'duration_hours', type: 'integer', minimum: 1, nullable: true),
        new OA\Property(property: 'total_amount', type: 'number', format: 'float', minimum: 0),
        new OA\Property(property: 'currency', type: 'string', enum: ['EUR', 'FCFA', 'USD']),
        new OA\Property(property: 'is_walk_in', type: 'boolean'),
        new OA\Property(property: 'services', type: 'array', items: new OA\Items(ref: '#/components/schemas/ReservationServiceInput')),
    ]
)]
class ReservationUpdateInputSchema
{
}
