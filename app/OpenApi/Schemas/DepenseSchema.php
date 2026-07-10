<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Depense',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'string', format: 'uuid'),
        new OA\Property(property: 'libelle', type: 'string', example: 'Achat détergents'),
        new OA\Property(property: 'montant', type: 'string', example: '15000.00'),
        new OA\Property(property: 'categorie', type: 'string', enum: ['FOURNITURES', 'ALIMENTATION', 'ENTRETIEN', 'SALAIRES', 'SERVICES', 'EQUIPEMENT', 'AUTRE'], example: 'FOURNITURES'),
        new OA\Property(property: 'date', type: 'string', format: 'date-time'),
        new OA\Property(property: 'note', type: 'string', nullable: true),
        new OA\Property(property: 'created_by', type: 'string', nullable: true, example: 'admin@hotelpms.sn'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
class DepenseSchema
{
}
