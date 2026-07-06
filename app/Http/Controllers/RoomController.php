<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateRoomRequest;
use App\Http\Requests\UpdateRoomRequest;
use App\Http\Requests\UpdateRoomStatusRequest;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    /**
     * GET /api/rooms
     */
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
