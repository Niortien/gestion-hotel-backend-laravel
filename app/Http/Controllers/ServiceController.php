<?php

namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    /**
     * GET /api/services  (public)
     */
    public function index(Request $request): JsonResponse
    {
        $page  = max(1, (int) $request->input('page', 1));
        $limit = min(100, max(1, (int) $request->input('limit', 20)));

        $query = Service::query();

        if ($request->filled('q')) {
            $query->where('name', 'ilike', '%' . $request->q . '%');
        }
        if ($request->filled('minPrice')) {
            $query->where('price', '>=', (float) $request->minPrice);
        }
        if ($request->filled('maxPrice')) {
            $query->where('price', '<=', (float) $request->maxPrice);
        }

        $allowedSort = ['name', 'price'];
        $sortBy      = in_array($request->input('sortBy'), $allowedSort) ? $request->input('sortBy') : 'name';
        $order       = strtolower($request->input('order', 'asc')) === 'desc' ? 'desc' : 'asc';
        $query->orderBy($sortBy, $order);

        $total    = $query->count();
        $services = $query->skip(($page - 1) * $limit)->take($limit)->get();

        return $this->paginatedResponse($services, $total, $page, $limit);
    }

    /**
     * POST /api/services
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'     => 'required|string|max:255',
            'price'    => 'required|numeric|min:0',
            'currency' => 'sometimes|in:EUR,FCFA,USD',
        ]);

        if (Service::where('name', $data['name'])->exists()) {
            return $this->errorResponse(
                "Service name '{$data['name']}' already in use",
                409,
                $request,
                'Conflict'
            );
        }

        $service = Service::create($data);

        return $this->dataResponse($service, 201);
    }

    /**
     * PATCH /api/services/{id}
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $service = Service::find($id);

        if (! $service) {
            return $this->errorResponse('Service not found', 404, $request);
        }

        $data = $request->validate([
            'name'     => "sometimes|string|max:255|unique:services,name,{$id}",
            'price'    => 'sometimes|numeric|min:0',
            'currency' => 'sometimes|in:EUR,FCFA,USD',
        ]);

        $service->update($data);

        return $this->dataResponse($service->fresh());
    }

    /**
     * DELETE /api/services/{id}
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $service = Service::find($id);

        if (! $service) {
            return $this->errorResponse('Service not found', 404, $request);
        }

        $service->delete();

        return response()->json(null, 204);
    }
}
