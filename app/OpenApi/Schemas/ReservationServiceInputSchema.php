<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ReservationServiceInput',
    type: 'object',
    required: ['serviceId'],
    properties: [
        new OA\Property(property: 'serviceId', type: 'string', format: 'uuid'),
        new OA\Property(property: 'quantity', type: 'integer', minimum: 1, example: 1),
    ]
)]
class ReservationServiceInputSchema
{
}
