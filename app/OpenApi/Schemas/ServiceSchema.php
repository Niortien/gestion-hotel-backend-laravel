<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Service',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'string', format: 'uuid'),
        new OA\Property(property: 'name', type: 'string', example: 'Petit-déjeuner'),
        new OA\Property(property: 'price', type: 'string', example: '5000.00'),
        new OA\Property(property: 'currency', type: 'string', enum: ['EUR', 'FCFA', 'USD'], example: 'FCFA'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
        new OA\Property(
            property: 'pivot',
            type: 'object',
            nullable: true,
            properties: [
                new OA\Property(property: 'quantity', type: 'integer', example: 2),
                new OA\Property(property: 'date', type: 'string', format: 'date-time'),
            ]
        ),
    ]
)]
class ServiceSchema
{
}
