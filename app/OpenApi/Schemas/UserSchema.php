<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'User',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'string', format: 'uuid'),
        new OA\Property(property: 'email', type: 'string', format: 'email', example: 'admin@hotelpms.sn'),
        new OA\Property(property: 'role', type: 'string', example: 'admin'),
    ]
)]
class UserSchema
{
}
