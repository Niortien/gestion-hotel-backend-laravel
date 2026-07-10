<?php

namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class ServiceController extends Controller
{
    /**
     * GET /api/services  (public)
     */
    #[OA\Get(
        path: '/services',
        summary: 'Lister les services',
        description: 'Endpoint public. Liste paginée des services additionnels avec recherche, filtres de prix et tri.',
        tags: ['Services'],
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', default: 1)),
            new OA\Parameter(name: 'limit', in: 'query', schema: new OA\Schema(type: 'integer', default: 20, maximum: 100)),
            new OA\Parameter(name: 'q', in: 'query', description: 'Recherche sur le nom', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'minPrice', in: 'query', schema: new OA\Schema(type: 'number')),
            new OA\Parameter(name: 'maxPrice', in: 'query', schema: new OA\Schema(type: 'number')),
            new OA\Parameter(name: 'sortBy', in: 'query', schema: new OA\Schema(type: 'string', enum: ['name', 'price'])),
            new OA\Parameter(name: 'order', in: 'query', schema: new OA\Schema(type: 'string', enum: ['asc', 'desc'], default: 'asc')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Liste paginée des services',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Service')),
                        new OA\Property(property: 'meta', ref: '#/components/schemas/PaginationMeta'),
                    ]
                )
            ),
        ]
    )]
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
    #[OA\Post(
        path: '/services',
        summary: 'Créer un service',
        security: [['sanctum' => []]],
        tags: ['Services'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/ServiceInput')),
        responses: [
            new OA\Response(response: 201, description: 'Service créé', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Service')])),
            new OA\Response(response: 409, description: 'Nom de service déjà utilisé', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 422, description: 'Erreur de validation'),
        ]
    )]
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
    #[OA\Patch(
        path: '/services/{id}',
        summary: 'Mettre à jour un service',
        security: [['sanctum' => []]],
        tags: ['Services'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/ServiceInput')),
        responses: [
            new OA\Response(response: 200, description: 'Service mis à jour', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Service')])),
            new OA\Response(response: 404, description: 'Service introuvable', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 422, description: 'Erreur de validation'),
        ]
    )]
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
    #[OA\Delete(
        path: '/services/{id}',
        summary: 'Supprimer un service',
        description: 'Réservé au rôle admin.',
        security: [['sanctum' => []]],
        tags: ['Services'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Service supprimé'),
            new OA\Response(response: 404, description: 'Service introuvable', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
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
