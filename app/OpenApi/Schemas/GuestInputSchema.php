<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'GuestInput',
    type: 'object',
    required: ['first_name', 'last_name', 'email'],
    properties: [
        new OA\Property(property: 'first_name', type: 'string', maxLength: 100, example: 'Awa'),
        new OA\Property(property: 'last_name', type: 'string', maxLength: 100, example: 'Diop'),
        new OA\Property(property: 'email', type: 'string', format: 'email', maxLength: 255, example: 'awa.diop@example.com'),
        new OA\Property(property: 'phone', type: 'string', maxLength: 30, nullable: true, example: '+221771234567'),
    ]
)]
class GuestInputSchema
{
}
