<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'RoomUpdateInput',
    type: 'object',
    properties: [
        new OA\Property(property: 'number', type: 'string', maxLength: 20, example: '101'),
        new OA\Property(property: 'floor', type: 'integer', minimum: 0, example: 1),
        new OA\Property(property: 'type', type: 'string', enum: ['SINGLE', 'DOUBLE', 'SUITE'], example: 'DOUBLE'),
        new OA\Property(property: 'status', type: 'string', enum: ['LIBRE', 'OCCUPEE', 'TRAVAUX', 'NETTOYAGE'], example: 'LIBRE'),
        new OA\Property(property: 'price', type: 'number', format: 'float', minimum: 0, example: 25000),
        new OA\Property(property: 'currency', type: 'string', enum: ['EUR', 'FCFA', 'USD'], example: 'FCFA'),
        new OA\Property(property: 'guest_id', type: 'string', format: 'uuid', nullable: true),
    ]
)]
class RoomUpdateInputSchema
{
}
