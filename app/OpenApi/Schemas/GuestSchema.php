<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Guest',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'string', format: 'uuid'),
        new OA\Property(property: 'first_name', type: 'string', example: 'Awa'),
        new OA\Property(property: 'last_name', type: 'string', example: 'Diop'),
        new OA\Property(property: 'email', type: 'string', format: 'email', example: 'awa.diop@example.com'),
        new OA\Property(property: 'phone', type: 'string', nullable: true, example: '+221771234567'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'room', ref: '#/components/schemas/Room', nullable: true),
    ]
)]
class GuestSchema
{
}
