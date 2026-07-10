<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use OpenApi\Attributes as OA;

class ReservationController extends Controller
{
    /**
     * GET /api/reservations
     */
    #[OA\Get(
        path: '/reservations',
        summary: 'Lister les réservations',
        description: 'Liste paginée des réservations avec filtres, recherche, tri et inclusions.',
        security: [['sanctum' => []]],
        tags: ['Reservations'],
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', default: 1)),
            new OA\Parameter(name: 'limit', in: 'query', schema: new OA\Schema(type: 'integer', default: 20, maximum: 100)),
            new OA\Parameter(name: 'status', in: 'query', schema: new OA\Schema(type: 'string', enum: ['CONFIRMEE', 'CHECKIN', 'CHECKOUT', 'NOSHOW', 'ANNULEE'])),
            new OA\Parameter(name: 'roomId', in: 'query', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'guestId', in: 'query', schema: new OA\Schema(type: 'string', format: 'uuid')),
            new OA\Parameter(name: 'checkInFrom', in: 'query', schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'checkInTo', in: 'query', schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'checkOutFrom', in: 'query', schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'checkOutTo', in: 'query', schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'date', in: 'query', description: "'today' pour filtrer les arrivées du jour", schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'upcoming', in: 'query', schema: new OA\Schema(type: 'boolean')),
            new OA\Parameter(name: 'active', in: 'query', description: 'Statuts CONFIRMEE ou CHECKIN', schema: new OA\Schema(type: 'boolean')),
            new OA\Parameter(name: 'isWalkIn', in: 'query', schema: new OA\Schema(type: 'boolean')),
            new OA\Parameter(name: 'minAmount', in: 'query', schema: new OA\Schema(type: 'number')),
            new OA\Parameter(name: 'maxAmount', in: 'query', schema: new OA\Schema(type: 'number')),
            new OA\Parameter(name: 'q', in: 'query', description: 'Recherche sur le client ou le numéro de chambre', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'include', in: 'query', description: "Relations séparées par virgule: guest,room,services", schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'sortBy', in: 'query', schema: new OA\Schema(type: 'string', enum: ['checkIn', 'checkOut', 'createdAt', 'totalAmount', 'status'])),
            new OA\Parameter(name: 'order', in: 'query', schema: new OA\Schema(type: 'string', enum: ['asc', 'desc'], default: 'asc')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Liste paginée des réservations',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Reservation')),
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

        $query = Reservation::query();

        // Filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('roomId')) {
            $query->where('room_id', (int) $request->roomId);
        }
        if ($request->filled('guestId')) {
            $query->where('guest_id', $request->guestId);
        }
        if ($request->filled('checkInFrom')) {
            $query->where('check_in', '>=', $request->checkInFrom);
        }
        if ($request->filled('checkInTo')) {
            $query->where('check_in', '<=', $request->checkInTo);
        }
        if ($request->filled('checkOutFrom')) {
            $query->where('check_out', '>=', $request->checkOutFrom);
        }
        if ($request->filled('checkOutTo')) {
            $query->where('check_out', '<=', $request->checkOutTo);
        }
        if ($request->filled('date') && $request->date === 'today') {
            $query->whereDate('check_in', today());
        }
        if ($request->filled('upcoming') && filter_var($request->upcoming, FILTER_VALIDATE_BOOLEAN)) {
            $query->where('check_in', '>', now());
        }
        if ($request->filled('active') && filter_var($request->active, FILTER_VALIDATE_BOOLEAN)) {
            $query->whereIn('status', ['CONFIRMEE', 'CHECKIN']);
        }
        if ($request->filled('isWalkIn')) {
            $isWalkIn = filter_var($request->isWalkIn, FILTER_VALIDATE_BOOLEAN);
            $query->where('is_walk_in', $isWalkIn);
        }
        if ($request->filled('minAmount')) {
            $query->where('total_amount', '>=', (float) $request->minAmount);
        }
        if ($request->filled('maxAmount')) {
            $query->where('total_amount', '<=', (float) $request->maxAmount);
        }
        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->whereHas('guest', function ($gq) use ($q) {
                    $gq->where('last_name', 'ilike', "%{$q}%")
                        ->orWhere('first_name', 'ilike', "%{$q}%")
                        ->orWhere('email', 'ilike', "%{$q}%")
                        ->orWhere('phone', 'ilike', "%{$q}%");
                })->orWhereHas('room', function ($rq) use ($q) {
                    $rq->where('number', 'ilike', "%{$q}%");
                });
            });
        }

        // Includes
        $includes = [];
        if ($request->filled('include')) {
            $parts = explode(',', $request->include);
            if (in_array('guest', $parts)) {
                $includes[] = 'guest';
            }
            if (in_array('room', $parts)) {
                $includes[] = 'room';
            }
            if (in_array('services', $parts)) {
                $includes[] = 'services';
            }
        }
        if (! empty($includes)) {
            $query->with($includes);
        }

        // Sorting
        $allowedSort = ['checkIn', 'checkOut', 'createdAt', 'totalAmount', 'status'];
        $sortMap     = [
            'checkIn'     => 'check_in',
            'checkOut'    => 'check_out',
            'createdAt'   => 'created_at',
            'totalAmount' => 'total_amount',
            'status'      => 'status',
        ];
        $sortBy = $request->input('sortBy', 'checkIn');
        $column = $sortMap[$sortBy] ?? 'check_in';
        $order  = strtolower($request->input('order', 'asc')) === 'desc' ? 'desc' : 'asc';
        $query->orderBy($column, $order);

        $total        = $query->count();
        $reservations = $query->skip(($page - 1) * $limit)->take($limit)->get();

        return $this->paginatedResponse($reservations, $total, $page, $limit);
    }

    /**
     * GET /api/reservations/{id}
     */
    #[OA\Get(
        path: '/reservations/{id}',
        summary: "Détail d'une réservation",
        security: [['sanctum' => []]],
        tags: ['Reservations'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Réservation trouvée', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Reservation')])),
            new OA\Response(response: 404, description: 'Réservation introuvable', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    public function show(Request $request, string $id): JsonResponse
    {
        $reservation = Reservation::with(['guest', 'room', 'services'])->find($id);

        if (! $reservation) {
            return $this->errorResponse('Reservation not found', 404, $request);
        }

        return $this->dataResponse($reservation);
    }

    /**
     * POST /api/reservations
     */
    #[OA\Post(
        path: '/reservations',
        summary: 'Créer une réservation',
        description: "Calcule automatiquement le check_out (pour PASSAGE) et le total_amount si absents, vérifie la disponibilité de la chambre et l'absence de chevauchement, puis attache les services demandés.",
        security: [['sanctum' => []]],
        tags: ['Reservations'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/ReservationInput')),
        responses: [
            new OA\Response(response: 201, description: 'Réservation créée', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Reservation')])),
            new OA\Response(response: 422, description: 'Chambre indisponible, chevauchement de réservation ou erreur de validation', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'guest_id'       => 'required|uuid|exists:guests,id',
            'room_id'        => 'required|integer|exists:rooms,id',
            'check_in'       => 'required|date',
            'check_out'      => 'sometimes|nullable|date',
            'stay_type'      => 'sometimes|in:NUIT,PASSAGE',
            'duration_hours' => 'sometimes|nullable|integer|min:1',
            'status'         => 'sometimes|in:CONFIRMEE,CHECKIN,CHECKOUT,NOSHOW,ANNULEE',
            'total_amount'   => 'sometimes|nullable|numeric|min:0',
            'currency'       => 'sometimes|in:EUR,FCFA,USD',
            'is_walk_in'     => 'sometimes|boolean',
            'services'       => 'sometimes|array',
            'services.*.serviceId' => 'required_with:services|uuid|exists:services,id',
            'services.*.quantity'  => 'sometimes|integer|min:1',
        ]);

        $room      = Room::findOrFail($data['room_id']);
        $stayType  = $data['stay_type'] ?? 'NUIT';
        $checkIn   = Carbon::parse($data['check_in']);

        // Compute checkout for PASSAGE if absent
        if ($stayType === 'PASSAGE') {
            $durationHours = $data['duration_hours'] ?? 24;
            $checkOut      = isset($data['check_out']) && $data['check_out']
                ? Carbon::parse($data['check_out'])
                : $checkIn->copy()->addHours($durationHours);
            $data['duration_hours'] = $durationHours;
        } else {
            $checkOut = Carbon::parse($data['check_out'] ?? $checkIn->copy()->addDay());
        }

        $data['check_out'] = $checkOut;
        $data['stay_type'] = $stayType;

        // Compute total_amount if absent
        if (empty($data['total_amount'])) {
            if ($stayType === 'NUIT') {
                $nights = max(1, $checkIn->diffInDays($checkOut));
                $data['total_amount'] = $nights * (float) $room->price;
            } else {
                $hours = $data['duration_hours'] ?? $checkIn->diffInHours($checkOut);
                $data['total_amount'] = ($hours / 24) * (float) $room->price;
            }
        }

        // Check room availability
        if (! in_array($room->status, ['LIBRE', 'NETTOYAGE'])) {
            return $this->errorResponse(
                'Room is not available for reservation (must be LIBRE or NETTOYAGE)',
                422,
                $request,
                'Unprocessable Entity'
            );
        }

        // Check overlapping reservations
        $overlap = Reservation::where('room_id', $room->id)
            ->whereIn('status', ['CONFIRMEE', 'CHECKIN'])
            ->where('check_in', '<', $checkOut)
            ->where('check_out', '>', $checkIn)
            ->exists();

        if ($overlap) {
            return $this->errorResponse(
                'Room already has an overlapping confirmed or active reservation',
                422,
                $request,
                'Unprocessable Entity'
            );
        }

        $services = $data['services'] ?? [];
        unset($data['services']);

        $reservation = DB::transaction(function () use ($data, $services) {
            $reservation = Reservation::create($data);

            if (! empty($services)) {
                $syncData = [];
                foreach ($services as $svc) {
                    $syncData[$svc['serviceId']] = [
                        'quantity' => $svc['quantity'] ?? 1,
                        'date'     => now(),
                    ];
                }
                $reservation->services()->sync($syncData);
            }

            return $reservation->load(['guest', 'room', 'services']);
        });

        return $this->dataResponse($reservation, 201);
    }

    /**
     * PATCH /api/reservations/{id}
     */
    #[OA\Patch(
        path: '/reservations/{id}',
        summary: 'Mettre à jour une réservation',
        security: [['sanctum' => []]],
        tags: ['Reservations'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/ReservationUpdateInput')),
        responses: [
            new OA\Response(response: 200, description: 'Réservation mise à jour', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Reservation')])),
            new OA\Response(response: 404, description: 'Réservation introuvable', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 422, description: 'Erreur de validation'),
        ]
    )]
    public function update(Request $request, string $id): JsonResponse
    {
        $reservation = Reservation::find($id);

        if (! $reservation) {
            return $this->errorResponse('Reservation not found', 404, $request);
        }

        $data = $request->validate([
            'check_in'       => 'sometimes|date',
            'check_out'      => 'sometimes|date',
            'stay_type'      => 'sometimes|in:NUIT,PASSAGE',
            'duration_hours' => 'sometimes|nullable|integer|min:1',
            'total_amount'   => 'sometimes|numeric|min:0',
            'currency'       => 'sometimes|in:EUR,FCFA,USD',
            'is_walk_in'     => 'sometimes|boolean',
            'services'       => 'sometimes|array',
            'services.*.serviceId' => 'required_with:services|uuid|exists:services,id',
            'services.*.quantity'  => 'sometimes|integer|min:1',
        ]);

        $services = $data['services'] ?? null;
        unset($data['services']);

        $reservation = DB::transaction(function () use ($reservation, $data, $services) {
            $reservation->update($data);

            if ($services !== null) {
                $syncData = [];
                foreach ($services as $svc) {
                    $syncData[$svc['serviceId']] = [
                        'quantity' => $svc['quantity'] ?? 1,
                        'date'     => now(),
                    ];
                }
                $reservation->services()->sync($syncData);
            }

            return $reservation->load(['guest', 'room', 'services']);
        });

        return $this->dataResponse($reservation);
    }

    /**
     * PATCH /api/reservations/{id}/status
     */
    #[OA\Patch(
        path: '/reservations/{id}/status',
        summary: "Changer le statut d'une réservation",
        description: "Met à jour le statut et synchronise la chambre associée (OCCUPEE si CHECKIN, LIBRE si CHECKOUT/NOSHOW/CONFIRMEE/ANNULEE).",
        security: [['sanctum' => []]],
        tags: ['Reservations'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/ReservationStatusInput')),
        responses: [
            new OA\Response(response: 200, description: 'Statut mis à jour', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Reservation')])),
            new OA\Response(response: 404, description: 'Réservation introuvable', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 422, description: 'Erreur de validation'),
        ]
    )]
    public function updateStatus(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'status' => 'required|in:CONFIRMEE,CHECKIN,CHECKOUT,NOSHOW,ANNULEE',
        ]);

        $reservation = Reservation::with(['room', 'guest'])->find($id);

        if (! $reservation) {
            return $this->errorResponse('Reservation not found', 404, $request);
        }

        DB::transaction(function () use ($reservation, $data): void {
            $newStatus = $data['status'];
            $room      = $reservation->room;

            $reservation->update(['status' => $newStatus]);

            if ($room) {
                if ($newStatus === 'CHECKIN') {
                    $room->update([
                        'status'   => 'OCCUPEE',
                        'guest_id' => $reservation->guest_id,
                    ]);
                } elseif (in_array($newStatus, ['CHECKOUT', 'NOSHOW', 'CONFIRMEE', 'ANNULEE'])) {
                    $room->update([
                        'status'   => 'LIBRE',
                        'guest_id' => null,
                    ]);
                }
            }
        });

        return $this->dataResponse($reservation->load(['guest', 'room', 'services']));
    }

    /**
     * DELETE /api/reservations/{id}
     */
    #[OA\Delete(
        path: '/reservations/{id}',
        summary: 'Supprimer une réservation',
        description: 'Réservé au rôle admin.',
        security: [['sanctum' => []]],
        tags: ['Reservations'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Réservation supprimée'),
            new OA\Response(response: 404, description: 'Réservation introuvable', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    public function destroy(Request $request, string $id): JsonResponse
    {
        $reservation = Reservation::find($id);

        if (! $reservation) {
            return $this->errorResponse('Reservation not found', 404, $request);
        }

        $reservation->delete();

        return response()->json(null, 204);
    }
}
