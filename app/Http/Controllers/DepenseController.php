<?php

namespace App\Http\Controllers;

use App\Models\Depense;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DepenseController extends Controller
{
    /**
     * GET /api/depenses  (public)
     */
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
