<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'PaginationMeta',
    type: 'object',
    properties: [
        new OA\Property(property: 'total', type: 'integer', example: 42),
        new OA\Property(property: 'page', type: 'integer', example: 1),
        new OA\Property(property: 'limit', type: 'integer', example: 20),
        new OA\Property(property: 'totalPages', type: 'integer', example: 3),
        new OA\Property(property: 'hasNextPage', type: 'boolean', example: true),
        new OA\Property(property: 'hasPreviousPage', type: 'boolean', example: false),
    ]
)]
class PaginationMetaSchema
{
}
