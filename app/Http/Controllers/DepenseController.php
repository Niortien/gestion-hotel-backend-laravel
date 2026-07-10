<?php

namespace App\Http\Controllers;

use App\Models\Depense;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class DepenseController extends Controller
{
    /**
     * GET /api/depenses  (public)
     */
    #[OA\Get(
        path: '/depenses',
        summary: 'Lister les dépenses',
        description: 'Endpoint public. Liste paginée des dépenses avec filtres, recherche et tri.',
        tags: ['Depenses'],
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', default: 1)),
            new OA\Parameter(name: 'limit', in: 'query', schema: new OA\Schema(type: 'integer', default: 50, maximum: 100)),
            new OA\Parameter(name: 'categorie', in: 'query', schema: new OA\Schema(type: 'string', enum: ['FOURNITURES', 'ALIMENTATION', 'ENTRETIEN', 'SALAIRES', 'SERVICES', 'EQUIPEMENT', 'AUTRE'])),
            new OA\Parameter(name: 'from', in: 'query', schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'to', in: 'query', schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'q', in: 'query', description: 'Recherche sur libellé ou note', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'sortBy', in: 'query', schema: new OA\Schema(type: 'string', enum: ['date', 'montant', 'libelle', 'categorie', 'createdAt'])),
            new OA\Parameter(name: 'order', in: 'query', schema: new OA\Schema(type: 'string', enum: ['asc', 'desc'], default: 'desc')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Liste paginée des dépenses',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Depense')),
                        new OA\Property(property: 'meta', ref: '#/components/schemas/PaginationMeta'),
                    ]
                )
            ),
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        $page  = max(1, (int) $request->input('page', 1));
        $limit = min(100, max(1, (int) $request->input('limit', 50)));

        $query = Depense::query();

        if ($request->filled('categorie')) {
            $query->where('categorie', $request->categorie);
        }
        if ($request->filled('from')) {
            $query->where('date', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->where('date', '<=', $request->to);
        }
        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('libelle', 'ilike', "%{$q}%")
                    ->orWhere('note', 'ilike', "%{$q}%");
            });
        }

        $allowedSort = ['date', 'montant', 'libelle', 'categorie', 'createdAt'];
        $sortMap     = [
            'date'      => 'date',
            'montant'   => 'montant',
            'libelle'   => 'libelle',
            'categorie' => 'categorie',
            'createdAt' => 'created_at',
        ];
        $sortBy = $request->input('sortBy', 'date');
        $column = $sortMap[$sortBy] ?? 'date';
        $order  = strtolower($request->input('order', 'desc')) === 'asc' ? 'asc' : 'desc';
        $query->orderBy($column, $order);

        $total    = $query->count();
        $depenses = $query->skip(($page - 1) * $limit)->take($limit)->get();

        return $this->paginatedResponse($depenses, $total, $page, $limit);
    }

    /**
     * GET /api/depenses/{id}  (public)
     */
    #[OA\Get(
        path: '/depenses/{id}',
        summary: "Détail d'une dépense",
        description: 'Endpoint public.',
        tags: ['Depenses'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Dépense trouvée', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Depense')])),
            new OA\Response(response: 404, description: 'Dépense introuvable', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    public function show(Request $request, string $id): JsonResponse
    {
        $depense = Depense::find($id);

        if (! $depense) {
            return $this->errorResponse('Depense not found', 404, $request);
        }

        return $this->dataResponse($depense);
    }

    /**
     * POST /api/depenses  (auth required)
     */
    #[OA\Post(
        path: '/depenses',
        summary: 'Créer une dépense',
        security: [['sanctum' => []]],
        tags: ['Depenses'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/DepenseInput')),
        responses: [
            new OA\Response(response: 201, description: 'Dépense créée', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Depense')])),
            new OA\Response(response: 422, description: 'Erreur de validation'),
        ]
    )]
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'libelle'   => 'required|string|max:255',
            'montant'   => 'required|numeric|min:0',
            'categorie' => 'sometimes|in:FOURNITURES,ALIMENTATION,ENTRETIEN,SALAIRES,SERVICES,EQUIPEMENT,AUTRE',
            'date'      => 'sometimes|date',
            'note'      => 'sometimes|nullable|string',
        ]);

        $data['created_by'] = optional($request->user())->email;

        $depense = Depense::create($data);

        return $this->dataResponse($depense, 201);
    }

    /**
     * PATCH /api/depenses/{id}  (auth required)
     */
    #[OA\Patch(
        path: '/depenses/{id}',
        summary: 'Mettre à jour une dépense',
        security: [['sanctum' => []]],
        tags: ['Depenses'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/DepenseInput')),
        responses: [
            new OA\Response(response: 200, description: 'Dépense mise à jour', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Depense')])),
            new OA\Response(response: 404, description: 'Dépense introuvable', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 422, description: 'Erreur de validation'),
        ]
    )]
    public function update(Request $request, string $id): JsonResponse
    {
        $depense = Depense::find($id);

        if (! $depense) {
            return $this->errorResponse('Depense not found', 404, $request);
        }

        $data = $request->validate([
            'libelle'   => 'sometimes|string|max:255',
            'montant'   => 'sometimes|numeric|min:0',
            'categorie' => 'sometimes|in:FOURNITURES,ALIMENTATION,ENTRETIEN,SALAIRES,SERVICES,EQUIPEMENT,AUTRE',
            'date'      => 'sometimes|date',
            'note'      => 'sometimes|nullable|string',
        ]);

        $depense->update($data);

        return $this->dataResponse($depense->fresh());
    }

    /**
     * DELETE /api/depenses/{id}  (auth + admin)
     */
    #[OA\Delete(
        path: '/depenses/{id}',
        summary: 'Supprimer une dépense',
        description: 'Réservé au rôle admin.',
        security: [['sanctum' => []]],
        tags: ['Depenses'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Dépense supprimée'),
            new OA\Response(response: 404, description: 'Dépense introuvable', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    public function destroy(Request $request, string $id): JsonResponse
    {
        $depense = Depense::find($id);

        if (! $depense) {
            return $this->errorResponse('Depense not found', 404, $request);
        }

        $depense->delete();

        return response()->json(null, 204);
    }
}
