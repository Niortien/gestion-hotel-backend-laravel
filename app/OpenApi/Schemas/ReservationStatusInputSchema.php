<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ReservationStatusInput',
    type: 'object',
    required: ['status'],
    properties: [
        new OA\Property(property: 'status', type: 'string', enum: ['CONFIRMEE', 'CHECKIN', 'CHECKOUT', 'NOSHOW', 'ANNULEE'], example: 'CHECKIN'),
    ]
)]
class ReservationStatusInputSchema
{
}
