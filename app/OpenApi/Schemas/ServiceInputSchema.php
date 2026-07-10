<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ServiceInput',
    type: 'object',
    required: ['name', 'price'],
    properties: [
        new OA\Property(property: 'name', type: 'string', maxLength: 255, example: 'Petit-déjeuner'),
        new OA\Property(property: 'price', type: 'number', format: 'float', minimum: 0, example: 5000),
        new OA\Property(property: 'currency', type: 'string', enum: ['EUR', 'FCFA', 'USD'], example: 'FCFA'),
    ]
)]
class ServiceInputSchema
{
}
