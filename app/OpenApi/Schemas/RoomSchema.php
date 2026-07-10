<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Room',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'number', type: 'string', example: '101'),
        new OA\Property(property: 'floor', type: 'integer', example: 1),
        new OA\Property(property: 'type', type: 'string', enum: ['SINGLE', 'DOUBLE', 'SUITE'], example: 'DOUBLE'),
        new OA\Property(property: 'status', type: 'string', enum: ['LIBRE', 'OCCUPEE', 'TRAVAUX', 'NETTOYAGE'], example: 'LIBRE'),
        new OA\Property(property: 'price', type: 'string', example: '25000.00'),
        new OA\Property(property: 'currency', type: 'string', enum: ['EUR', 'FCFA', 'USD'], example: 'FCFA'),
        new OA\Property(property: 'guest_id', type: 'string', format: 'uuid', nullable: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'guest', ref: '#/components/schemas/Guest', nullable: true),
    ]
)]
class RoomSchema
{
}
