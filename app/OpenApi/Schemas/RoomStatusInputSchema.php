<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'RoomStatusInput',
    type: 'object',
    required: ['status'],
    properties: [
        new OA\Property(property: 'status', type: 'string', enum: ['LIBRE', 'OCCUPEE', 'TRAVAUX', 'NETTOYAGE'], example: 'NETTOYAGE'),
    ]
)]
class RoomStatusInputSchema
{
}
