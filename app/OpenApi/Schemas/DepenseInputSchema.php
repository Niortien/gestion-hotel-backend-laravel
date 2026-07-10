<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'DepenseInput',
    type: 'object',
    required: ['libelle', 'montant'],
    properties: [
        new OA\Property(property: 'libelle', type: 'string', maxLength: 255, example: 'Achat détergents'),
        new OA\Property(property: 'montant', type: 'number', format: 'float', minimum: 0, example: 15000),
        new OA\Property(property: 'categorie', type: 'string', enum: ['FOURNITURES', 'ALIMENTATION', 'ENTRETIEN', 'SALAIRES', 'SERVICES', 'EQUIPEMENT', 'AUTRE']),
        new OA\Property(property: 'date', type: 'string', format: 'date'),
        new OA\Property(property: 'note', type: 'string', nullable: true),
    ]
)]
class DepenseInputSchema
{
}
