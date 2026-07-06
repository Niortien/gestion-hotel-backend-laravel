<?php

namespace App\Http\Controllers;

use App\Models\Guest;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GuestController extends Controller
{
    /**
     * GET /api/guests
     */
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
