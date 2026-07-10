<?php

namespace App\Http\Controllers;

use App\Models\Guest;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use OpenApi\Attributes as OA;

class GuestController extends Controller
{
    /**
     * GET /api/guests
     */
    #[OA\Get(
        path: '/guests',
        summary: 'Lister les clients',
        description: 'Liste paginée des clients avec recherche, filtres et tri.',
        security: [['sanctum' => []]],
        tags: ['Guests'],
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', default: 1)),
            new OA\Parameter(name: 'limit', in: 'query', schema: new OA\Schema(type: 'integer', default: 20, maximum: 100)),
            new OA\Parameter(name: 'q', in: 'query', description: 'Recherche sur nom, prénom, email ou téléphone', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'hasRoom', in: 'query', description: 'Filtrer les clients occupant/non occupant une chambre', schema: new OA\Schema(type: 'boolean')),
            new OA\Parameter(name: 'roomId', in: 'query', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'checkInFrom', in: 'query', schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'checkInTo', in: 'query', schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'include', in: 'query', description: "Relations à inclure, ex: 'room'", schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'sortBy', in: 'query', schema: new OA\Schema(type: 'string', enum: ['lastName', 'firstName', 'email', 'createdAt'])),
            new OA\Parameter(name: 'order', in: 'query', schema: new OA\Schema(type: 'string', enum: ['asc', 'desc'], default: 'asc')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Liste paginée des clients',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Guest')),
                        new OA\Property(property: 'meta', ref: '#/components/schemas/PaginationMeta'),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Non authentifié'),
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        $page  = max(1, (int) $request->input('page', 1));
        $limit = min(100, max(1, (int) $request->input('limit', 20)));

        $query = Guest::query();

        // Search
        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('last_name', 'ilike', "%{$q}%")
                    ->orWhere('first_name', 'ilike', "%{$q}%")
                    ->orWhere('email', 'ilike', "%{$q}%")
                    ->orWhere('phone', 'ilike', "%{$q}%");
            });
        }

        // hasRoom filter
        if ($request->filled('hasRoom')) {
            $has = filter_var($request->hasRoom, FILTER_VALIDATE_BOOLEAN);
            if ($has) {
                $query->whereHas('room');
            } else {
                $query->whereDoesntHave('room');
            }
        }

        if ($request->filled('roomId')) {
            $query->whereHas('room', fn ($q) => $q->where('id', (int) $request->roomId));
        }

        if ($request->filled('checkInFrom')) {
            $query->whereHas('reservations', fn ($q) => $q->where('check_in', '>=', $request->checkInFrom));
        }

        if ($request->filled('checkInTo')) {
            $query->whereHas('reservations', fn ($q) => $q->where('check_in', '<=', $request->checkInTo));
        }

        // Includes
        if ($request->filled('include') && str_contains($request->include, 'room')) {
            $query->with('room');
        }

        // Sorting
        $allowedSort = ['lastName', 'firstName', 'email', 'createdAt'];
        $sortMap     = [
            'lastName'  => 'last_name',
            'firstName' => 'first_name',
            'email'     => 'email',
            'createdAt' => 'created_at',
        ];
        $sortBy = $request->input('sortBy', 'lastName');
        $column = $sortMap[$sortBy] ?? 'last_name';
        $order  = strtolower($request->input('order', 'asc')) === 'desc' ? 'desc' : 'asc';
        $query->orderBy($column, $order);

        $total  = $query->count();
        $guests = $query->skip(($page - 1) * $limit)->take($limit)->get();

        return $this->paginatedResponse($guests, $total, $page, $limit);
    }

    /**
     * GET /api/guests/{id}
     */
    #[OA\Get(
        path: '/guests/{id}',
        summary: "Détail d'un client",
        description: 'Retourne un client avec sa chambre, ses statistiques de séjour et ses réservations paginées.',
        security: [['sanctum' => []]],
        tags: ['Guests'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
            new OA\Parameter(name: 'rPage', in: 'query', description: 'Page des réservations', schema: new OA\Schema(type: 'integer', default: 1)),
            new OA\Parameter(name: 'rLimit', in: 'query', description: 'Taille de page des réservations', schema: new OA\Schema(type: 'integer', default: 5)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Client trouvé'),
            new OA\Response(response: 404, description: 'Client introuvable', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    public function show(Request $request, string $id): JsonResponse
    {
        $guest = Guest::with('room')->find($id);

        if (! $guest) {
            return $this->errorResponse('Guest not found', 404, $request);
        }

        // Pagination for reservations
        $rPage  = max(1, (int) $request->input('rPage', 1));
        $rLimit = min(100, max(1, (int) $request->input('rLimit', 5)));

        $reservationsQuery = $guest->reservations()->with(['room', 'services'])->orderBy('check_in', 'desc');

        $totalReservations   = $reservationsQuery->count();
        $reservations        = $reservationsQuery->skip(($rPage - 1) * $rLimit)->take($rLimit)->get();

        // Stats
        $totalStays  = $guest->reservations()->count();
        $totalSpent  = $guest->reservations()->where('status', 'CHECKOUT')->sum('total_amount');
        $lastStay    = $guest->reservations()->orderBy('check_in', 'desc')->value('check_in');

        $data = $guest->toArray();
        $data['stats'] = [
            'totalStays' => $totalStays,
            'totalSpent' => (float) $totalSpent,
            'lastStay'   => $lastStay,
        ];
        $data['reservations'] = [
            'data' => $reservations,
            'meta' => [
                'total'           => $totalReservations,
                'page'            => $rPage,
                'limit'           => $rLimit,
                'totalPages'      => $rLimit > 0 ? (int) ceil($totalReservations / $rLimit) : 1,
                'hasNextPage'     => $rPage < (int) ceil($totalReservations / $rLimit),
                'hasPreviousPage' => $rPage > 1,
            ],
        ];

        return $this->dataResponse($data);
    }

    /**
     * POST /api/guests
     */
    #[OA\Post(
        path: '/guests',
        summary: 'Créer un client',
        security: [['sanctum' => []]],
        tags: ['Guests'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/GuestInput')),
        responses: [
            new OA\Response(response: 201, description: 'Client créé', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Guest')])),
            new OA\Response(response: 409, description: 'Email déjà utilisé', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 422, description: 'Erreur de validation'),
        ]
    )]
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name'  => 'required|string|max:100',
            'email'      => 'required|email|max:255',
            'phone'      => 'sometimes|nullable|string|max:30',
        ]);

        if (Guest::where('email', $data['email'])->exists()) {
            return $this->errorResponse(
                "Email '{$data['email']}' already in use",
                409,
                $request,
                'Conflict'
            );
        }

        $guest = Guest::create($data);

        return $this->dataResponse($guest, 201);
    }

    /**
     * PATCH /api/guests/{id}
     */
    #[OA\Patch(
        path: '/guests/{id}',
        summary: 'Mettre à jour un client',
        security: [['sanctum' => []]],
        tags: ['Guests'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/GuestInput')),
        responses: [
            new OA\Response(response: 200, description: 'Client mis à jour', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Guest')])),
            new OA\Response(response: 404, description: 'Client introuvable', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 422, description: 'Erreur de validation'),
        ]
    )]
    public function update(Request $request, string $id): JsonResponse
    {
        $guest = Guest::find($id);

        if (! $guest) {
            return $this->errorResponse('Guest not found', 404, $request);
        }

        $data = $request->validate([
            'first_name' => 'sometimes|string|max:100',
            'last_name'  => 'sometimes|string|max:100',
            'email'      => "sometimes|email|max:255|unique:guests,email,{$id}",
            'phone'      => 'sometimes|nullable|string|max:30',
        ]);

        $guest->update($data);

        return $this->dataResponse($guest->fresh('room'));
    }

    /**
     * DELETE /api/guests/{id}
     */
    #[OA\Delete(
        path: '/guests/{id}',
        summary: 'Supprimer un client',
        description: "Réservé au rôle admin. Détache le client de sa chambre (repassée LIBRE) et supprime ses réservations en cascade.",
        security: [['sanctum' => []]],
        tags: ['Guests'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Client supprimé'),
            new OA\Response(response: 404, description: 'Client introuvable', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    public function destroy(Request $request, string $id): JsonResponse
    {
        $guest = Guest::find($id);

        if (! $guest) {
            return $this->errorResponse('Guest not found', 404, $request);
        }

        DB::transaction(function () use ($guest): void {
            // Detach from any room
            Room::where('guest_id', $guest->id)->update([
                'guest_id' => null,
                'status'   => 'LIBRE',
            ]);

            // Delete guest (reservations cascade via FK)
            $guest->delete();
        });

        return response()->json(null, 204);
    }
}
