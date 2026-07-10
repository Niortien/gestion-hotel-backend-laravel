<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'Hotel PMS API',
    description: "API REST pour la gestion d'un hôtel : chambres, clients, réservations, services additionnels, dépenses, tableau de bord et rapports (reçus, factures, séjours).",
    contact: new OA\Contact(name: 'Hotel PMS', email: 'contact@hotelpms.sn')
)]
#[OA\Server(url: '/api', description: 'Serveur API')]
#[OA\Tag(name: 'Auth', description: 'Authentification et gestion des tokens (Sanctum)')]
#[OA\Tag(name: 'Rooms', description: 'Gestion des chambres')]
#[OA\Tag(name: 'Guests', description: 'Gestion des clients')]
#[OA\Tag(name: 'Reservations', description: 'Gestion des réservations')]
#[OA\Tag(name: 'Services', description: 'Gestion des services additionnels (mini-bar, blanchisserie, etc.)')]
#[OA\Tag(name: 'Depenses', description: "Gestion des dépenses de l'hôtel")]
#[OA\Tag(name: 'Dashboard', description: 'Statistiques et tableau de bord')]
#[OA\Tag(name: 'Reports', description: 'Rapports (reçus, factures, résumés de séjour)')]
class OpenApiSpec
{
}
