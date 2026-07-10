<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateRoomRequest;
use App\Http\Requests\UpdateRoomRequest;
use App\Http\Requests\UpdateRoomStatusRequest;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class RoomController extends Controller
{
    /**
     * GET /api/rooms
     */
    #[OA\Get(
        path: '/rooms',
        summary: 'Lister les chambres',
        description: 'Liste paginée des chambres avec filtres, tri et inclusion optionnelle du client occupant.',
        security: [['sanctum' => []]],
        tags: ['Rooms'],
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', default: 1)),
            new OA\Parameter(name: 'limit', in: 'query', schema: new OA\Schema(type: 'integer', default: 20, maximum: 100)),
            new OA\Parameter(name: 'floor', in: 'query', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'type', in: 'query', schema: new OA\Schema(type: 'string', enum: ['SINGLE', 'DOUBLE', 'SUITE'])),
            new OA\Parameter(name: 'status', in: 'query', schema: new OA\Schema(type: 'string', enum: ['LIBRE', 'OCCUPEE', 'TRAVAUX', 'NETTOYAGE'])),
            new OA\Parameter(name: 'q', in: 'query', description: 'Recherche sur le numéro de chambre', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'minPrice', in: 'query', schema: new OA\Schema(type: 'number')),
            new OA\Parameter(name: 'maxPrice', in: 'query', schema: new OA\Schema(type: 'number')),
            new OA\Parameter(name: 'guestId', in: 'query', schema: new OA\Schema(type: 'string', format: 'uuid')),
            new OA\Parameter(name: 'include', in: 'query', description: "Relations à inclure, ex: 'guest'", schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'sortBy', in: 'query', schema: new OA\Schema(type: 'string', enum: ['floor', 'number', 'price', 'status', 'type'])),
            new OA\Parameter(name: 'order', in: 'query', schema: new OA\Schema(type: 'string', enum: ['asc', 'desc'], default: 'asc')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Liste paginée des chambres',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Room')),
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

        $query = Room::query();

        // Filters
        if ($request->filled('floor')) {
            $query->where('floor', (int) $request->floor);
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('q')) {
            $query->where('number', 'ilike', '%' . $request->q . '%');
        }
        if ($request->filled('minPrice')) {
            $query->where('price', '>=', (float) $request->minPrice);
        }
        if ($request->filled('maxPrice')) {
            $query->where('price', '<=', (float) $request->maxPrice);
        }
        if ($request->filled('guestId')) {
            $query->where('guest_id', $request->guestId);
        }

        // Includes
        if ($request->filled('include') && str_contains($request->include, 'guest')) {
            $query->with('guest');
        }

        // Sorting
        $allowedSort = ['floor', 'number', 'price', 'status', 'type'];
        $sortBy      = in_array($request->input('sortBy'), $allowedSort) ? $request->input('sortBy') : 'floor';
        $order       = strtolower($request->input('order', 'asc')) === 'desc' ? 'desc' : 'asc';
        $query->orderBy($sortBy, $order);

        $total  = $query->count();
        $rooms  = $query->skip(($page - 1) * $limit)->take($limit)->get();

        return $this->paginatedResponse($rooms, $total, $page, $limit);
    }

    /**
     * GET /api/rooms/{id}
     */
    #[OA\Get(
        path: '/rooms/{id}',
        summary: "Détail d'une chambre",
        description: 'Retourne une chambre avec son client occupant et ses 5 dernières réservations (avec services).',
        security: [['sanctum' => []]],
        tags: ['Rooms'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Chambre trouvée', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Room')])),
            new OA\Response(response: 404, description: 'Chambre introuvable', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    public function show(Request $request, int $id): JsonResponse
    {
        $room = Room::with([
            'guest',
            'reservations' => function ($q) {
                $q->with('services')->orderBy('check_in', 'desc')->limit(5);
            },
        ])->find($id);

        if (! $room) {
            return $this->errorResponse('Room not found', 404, $request);
        }

        return $this->dataResponse($room);
    }

    /**
     * POST /api/rooms
     */
    #[OA\Post(
        path: '/rooms',
        summary: 'Créer une chambre',
        security: [['sanctum' => []]],
        tags: ['Rooms'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/RoomInput')),
        responses: [
            new OA\Response(response: 201, description: 'Chambre créée', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Room')])),
            new OA\Response(response: 409, description: 'Numéro de chambre déjà utilisé', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 422, description: 'Erreur de validation'),
        ]
    )]
    public function store(CreateRoomRequest $request): JsonResponse
    {
        if (Room::where('number', $request->number)->exists()) {
            return $this->errorResponse(
                "Room number '{$request->number}' already in use",
                409,
                $request,
                'Conflict'
            );
        }

        $room = Room::create($request->validated());

        return $this->dataResponse($room, 201);
    }

    /**
     * PATCH /api/rooms/{id}
     */
    #[OA\Patch(
        path: '/rooms/{id}',
        summary: 'Mettre à jour une chambre',
        security: [['sanctum' => []]],
        tags: ['Rooms'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/RoomUpdateInput')),
        responses: [
            new OA\Response(response: 200, description: 'Chambre mise à jour', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Room')])),
            new OA\Response(response: 404, description: 'Chambre introuvable', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 409, description: 'Numéro de chambre déjà utilisé', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 422, description: 'Erreur de validation'),
        ]
    )]
    public function update(UpdateRoomRequest $request, int $id): JsonResponse
    {
        $room = Room::find($id);

        if (! $room) {
            return $this->errorResponse('Room not found', 404, $request);
        }

        $data = $request->validated();

        // 409 if number is already used by another room
        if (isset($data['number']) && Room::where('number', $data['number'])->where('id', '!=', $id)->exists()) {
            return $this->errorResponse(
                "Room number '{$data['number']}' already in use",
                409,
                $request,
                'Conflict'
            );
        }

        $room->update($data);

        return $this->dataResponse($room->fresh('guest'));
    }

    /**
     * PATCH /api/rooms/{id}/status
     */
    #[OA\Patch(
        path: '/rooms/{id}/status',
        summary: "Changer le statut d'une chambre",
        security: [['sanctum' => []]],
        tags: ['Rooms'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/RoomStatusInput')),
        responses: [
            new OA\Response(response: 200, description: 'Statut mis à jour', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Room')])),
            new OA\Response(response: 404, description: 'Chambre introuvable', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 422, description: 'Erreur de validation'),
        ]
    )]
    public function updateStatus(UpdateRoomStatusRequest $request, int $id): JsonResponse
    {
        $room = Room::find($id);

        if (! $room) {
            return $this->errorResponse('Room not found', 404, $request);
        }

        $room->update(['status' => $request->status]);

        return $this->dataResponse($room->fresh());
    }

    /**
     * DELETE /api/rooms/{id}
     */
    #[OA\Delete(
        path: '/rooms/{id}',
        summary: 'Supprimer une chambre',
        description: "Réservé au rôle admin. Échoue si la chambre a des réservations associées.",
        security: [['sanctum' => []]],
        tags: ['Rooms'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Chambre supprimée'),
            new OA\Response(response: 404, description: 'Chambre introuvable', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 422, description: 'Chambre avec réservations associées', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    public function destroy(Request $request, int $id): JsonResponse
    {
        $room = Room::find($id);

        if (! $room) {
            return $this->errorResponse('Room not found', 404, $request);
        }

        if ($room->reservations()->exists()) {
            return $this->errorResponse(
                'Cannot delete room with associated reservations',
                422,
                $request,
                'Unprocessable Entity'
            );
        }

        $room->delete();

        return response()->json(null, 204);
    }
}
