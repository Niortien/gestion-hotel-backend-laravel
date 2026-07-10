<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ErrorResponse',
    type: 'object',
    properties: [
        new OA\Property(property: 'statusCode', type: 'integer', example: 404),
        new OA\Property(property: 'message', type: 'string', example: 'Resource not found'),
        new OA\Property(property: 'error', type: 'string', example: 'Not Found'),
        new OA\Property(property: 'path', type: 'string', example: '/api/rooms/999'),
        new OA\Property(property: 'timestamp', type: 'string', format: 'date-time'),
    ]
)]
class ErrorResponseSchema
{
}
