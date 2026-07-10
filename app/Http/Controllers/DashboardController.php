<?php

namespace App\Http\Controllers;

use App\Models\Depense;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use OpenApi\Attributes as OA;

class DashboardController extends Controller
{
    /**
     * GET /api/dashboard/stats
     */
    #[OA\Get(
        path: '/dashboard/stats',
        summary: 'Statistiques générales du tableau de bord',
        description: "Taux d'occupation, revenus du jour/semaine, arrivées/départs du jour, répartition des chambres par statut et alertes actives.",
        security: [['sanctum' => []]],
        tags: ['Dashboard'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Statistiques du tableau de bord',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'data', properties: [
                            new OA\Property(property: 'occupancyRate', type: 'number', example: 62.5),
                            new OA\Property(property: 'todayRevenue', type: 'number'),
                            new OA\Property(property: 'weekRevenue', type: 'number'),
                            new OA\Property(property: 'todayCheckIns', type: 'integer'),
                            new OA\Property(property: 'todayCheckOuts', type: 'integer'),
                            new OA\Property(property: 'roomsByStatus', type: 'object', additionalProperties: new OA\AdditionalProperties(type: 'integer')),
                            new OA\Property(property: 'alerts', type: 'array', items: new OA\Items(type: 'object')),
                        ], type: 'object'),
                    ]
                )
            ),
        ]
    )]
    public function stats(): JsonResponse
    {
        $today     = today();
        $weekStart = today()->startOfWeek();

        $totalRooms   = Room::count();
        $occupiedCount = Room::where('status', 'OCCUPEE')->count();
        $occupancyRate = $totalRooms > 0 ? round(($occupiedCount / $totalRooms) * 100, 2) : 0;

        $todayRevenue = Reservation::where('status', 'CHECKOUT')
            ->whereDate('check_out', $today)
            ->sum('total_amount');

        $weekRevenue = Reservation::where('status', 'CHECKOUT')
            ->where('check_out', '>=', $weekStart)
            ->where('check_out', '<', $today->copy()->addDay())
            ->sum('total_amount');

        $todayCheckIns = Reservation::whereDate('check_in', $today)
            ->where('status', 'CHECKIN')
            ->count();

        $todayCheckOuts = Reservation::whereDate('check_out', $today)
            ->where('status', 'CHECKOUT')
            ->count();

        $roomsByStatus = Room::selectRaw("status, count(*) as total")
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        // Ensure all statuses are present
        foreach (['LIBRE', 'OCCUPEE', 'TRAVAUX', 'NETTOYAGE'] as $s) {
            $roomsByStatus[$s] = (int) ($roomsByStatus[$s] ?? 0);
        }

        $alerts = $this->buildAlerts();

        return response()->json([
            'data' => [
                'occupancyRate'  => $occupancyRate,
                'todayRevenue'   => (float) $todayRevenue,
                'weekRevenue'    => (float) $weekRevenue,
                'todayCheckIns'  => $todayCheckIns,
                'todayCheckOuts' => $todayCheckOuts,
                'roomsByStatus'  => $roomsByStatus,
                'alerts'         => $alerts,
            ],
        ]);
    }

    /**
     * GET /api/dashboard/alerts
     */
    #[OA\Get(
        path: '/dashboard/alerts',
        summary: 'Alertes actives',
        description: 'Check-ins/check-outs prévus aujourd’hui, chambres en nettoyage (priorité medium) et en travaux (priorité urgent).',
        security: [['sanctum' => []]],
        tags: ['Dashboard'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Liste des alertes',
                content: new OA\JsonContent(properties: [new OA\Property(property: 'data', type: 'array', items: new OA\Items(type: 'object'))])
            ),
        ]
    )]
    public function alerts(): JsonResponse
    {
        return response()->json(['data' => $this->buildAlerts()]);
    }

    /**
     * GET /api/dashboard/events?date=YYYY-MM-DD
     */
    #[OA\Get(
        path: '/dashboard/events',
        summary: "Événements d'une journée",
        description: 'Check-ins, check-outs et services consommés pour une date donnée (par défaut aujourd’hui).',
        security: [['sanctum' => []]],
        tags: ['Dashboard'],
        parameters: [
            new OA\Parameter(name: 'date', in: 'query', schema: new OA\Schema(type: 'string', format: 'date')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Liste des événements',
                content: new OA\JsonContent(properties: [new OA\Property(property: 'data', type: 'array', items: new OA\Items(type: 'object'))])
            ),
        ]
    )]
    public function events(Request $request): JsonResponse
    {
        $date = $request->filled('date') ? Carbon::parse($request->date) : today();

        $events = [];

        // Check-ins scheduled for this day
        $checkIns = Reservation::with(['guest', 'room'])
            ->whereDate('check_in', $date)
            ->get();

        foreach ($checkIns as $r) {
            $events[] = [
                'type'        => 'checkin',
                'date'        => $r->check_in,
                'reservation' => $r,
                'description' => 'Arrivée chambre ' . optional($r->room)->number,
            ];
        }

        // Check-outs scheduled for this day
        $checkOuts = Reservation::with(['guest', 'room'])
            ->whereDate('check_out', $date)
            ->get();

        foreach ($checkOuts as $r) {
            $events[] = [
                'type'        => 'checkout',
                'date'        => $r->check_out,
                'reservation' => $r,
                'description' => 'Départ chambre ' . optional($r->room)->number,
            ];
        }

        // Services on active reservations this day
        $activeReservations = Reservation::with(['services', 'room'])
            ->whereIn('status', ['CONFIRMEE', 'CHECKIN'])
            ->where('check_in', '<=', $date->copy()->endOfDay())
            ->where('check_out', '>=', $date->copy()->startOfDay())
            ->get();

        foreach ($activeReservations as $r) {
            foreach ($r->services as $svc) {
                $qty      = $svc->pivot->quantity ?? 1;
                $events[] = [
                    'type'        => 'service',
                    'date'        => $svc->pivot->date ?? $date,
                    'description' => "{$svc->name} x{$qty}",
                    'reservation' => ['id' => $r->id],
                    'service'     => $svc,
                ];
            }
        }

        return response()->json(['data' => $events]);
    }

    /**
     * GET /api/dashboard/revenue?days=7
     */
    #[OA\Get(
        path: '/dashboard/revenue',
        summary: 'Revenu quotidien sur N jours',
        description: 'Revenu chambres + services par jour, sur une fenêtre glissante (max 30 jours).',
        security: [['sanctum' => []]],
        tags: ['Dashboard'],
        parameters: [
            new OA\Parameter(name: 'days', in: 'query', schema: new OA\Schema(type: 'integer', default: 7, maximum: 30)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Revenu par jour',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'data', type: 'array', items: new OA\Items(
                        properties: [
                            new OA\Property(property: 'date', type: 'string', format: 'date'),
                            new OA\Property(property: 'roomRevenue', type: 'number'),
                            new OA\Property(property: 'serviceRevenue', type: 'number'),
                            new OA\Property(property: 'total', type: 'number'),
                        ],
                        type: 'object'
                    )),
                ])
            ),
        ]
    )]
    public function revenue(Request $request): JsonResponse
    {
        $days = min(30, max(1, (int) $request->input('days', 7)));

        $result = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = today()->subDays($i);
            $dateStr = $date->toDateString();

            $roomRevenue = Reservation::where('status', 'CHECKOUT')
                ->whereDate('check_out', $date)
                ->sum('total_amount');

            // Service revenue from reservations checked-out that day
            $serviceRevenue = DB::table('reservation_service as rs')
                ->join('reservations as r', 'r.id', '=', 'rs.reservation_id')
                ->join('services as s', 's.id', '=', 'rs.service_id')
                ->where('r.status', 'CHECKOUT')
                ->whereDate('r.check_out', $date)
                ->selectRaw('SUM(s.price * rs.quantity) as total')
                ->value('total') ?? 0;

            $result[] = [
                'date'           => $dateStr,
                'roomRevenue'    => (float) $roomRevenue,
                'serviceRevenue' => (float) $serviceRevenue,
                'total'          => (float) $roomRevenue + (float) $serviceRevenue,
            ];
        }

        return response()->json(['data' => $result]);
    }

    /**
     * GET /api/dashboard/revenue-range?from=&to=
     */
    #[OA\Get(
        path: '/dashboard/revenue-range',
        summary: 'Revenu, dépenses et profit sur une période',
        security: [['sanctum' => []]],
        tags: ['Dashboard'],
        parameters: [
            new OA\Parameter(name: 'from', in: 'query', required: true, schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'to', in: 'query', required: true, schema: new OA\Schema(type: 'string', format: 'date')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Revenu / dépenses / profit',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'data', properties: [
                        new OA\Property(property: 'revenue', type: 'number'),
                        new OA\Property(property: 'depenses', type: 'number'),
                        new OA\Property(property: 'profit', type: 'number'),
                    ], type: 'object'),
                ])
            ),
            new OA\Response(response: 422, description: 'Erreur de validation (dates requises)'),
        ]
    )]
    public function revenueRange(Request $request): JsonResponse
    {
        $request->validate([
            'from' => 'required|date',
            'to'   => 'required|date|after_or_equal:from',
        ]);

        $from = Carbon::parse($request->from)->startOfDay();
        $to   = Carbon::parse($request->to)->endOfDay();

        $revenue = Reservation::where('status', 'CHECKOUT')
            ->whereBetween('check_out', [$from, $to])
            ->sum('total_amount');

        $depenses = Depense::whereBetween('date', [$from, $to])
            ->sum('montant');

        $profit = (float) $revenue - (float) $depenses;

        return response()->json([
            'data' => [
                'revenue'  => (float) $revenue,
                'depenses' => (float) $depenses,
                'profit'   => $profit,
            ],
        ]);
    }

    /**
     * GET /api/dashboard/resume?from=&to=
     */
    #[OA\Get(
        path: '/dashboard/resume',
        summary: "Résumé d'activité sur une période",
        description: 'Réservations par statut, événements (max 200), revenu, dépenses, bénéfice et snapshot des statuts de chambres.',
        security: [['sanctum' => []]],
        tags: ['Dashboard'],
        parameters: [
            new OA\Parameter(name: 'from', in: 'query', required: true, schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'to', in: 'query', required: true, schema: new OA\Schema(type: 'string', format: 'date')),
        ],
        responses: [
            new OA\Response(response: 200, description: "Résumé d'activité"),
            new OA\Response(response: 422, description: 'Erreur de validation (dates requises)'),
        ]
    )]
    public function resume(Request $request): JsonResponse
    {
        $request->validate([
            'from' => 'required|date',
            'to'   => 'required|date|after_or_equal:from',
        ]);

        $from = Carbon::parse($request->from)->startOfDay();
        $to   = Carbon::parse($request->to)->endOfDay();

        // Reservations by status
        $reservationsByStatus = Reservation::whereBetween('check_in', [$from, $to])
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        // Events (max 200)
        $events = Reservation::with(['guest', 'room'])
            ->whereBetween('check_in', [$from, $to])
            ->orWhereBetween('check_out', [$from, $to])
            ->limit(200)
            ->get();

        // Revenue
        $revenue = Reservation::where('status', 'CHECKOUT')
            ->whereBetween('check_out', [$from, $to])
            ->sum('total_amount');

        // Depenses
        $depenses = Depense::whereBetween('date', [$from, $to])
            ->get();
        $totalDepenses = $depenses->sum('montant');

        $benefice = (float) $revenue - (float) $totalDepenses;

        // Room status snapshot
        $roomStatus = Room::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        return response()->json([
            'data' => [
                'reservationsByStatus' => $reservationsByStatus,
                'events'               => $events,
                'depenses'             => $depenses,
                'revenue'              => (float) $revenue,
                'benefice'             => $benefice,
                'roomStatus'           => $roomStatus,
            ],
        ]);
    }

    /**
     * GET /api/dashboard/rapport-mensuel?mois=YYYY-MM
     */
    #[OA\Get(
        path: '/dashboard/rapport-mensuel',
        summary: 'Rapport mensuel revenu/dépenses',
        description: 'Détail jour par jour du revenu, des dépenses et du net sur un mois complet.',
        security: [['sanctum' => []]],
        tags: ['Dashboard'],
        parameters: [
            new OA\Parameter(name: 'mois', in: 'query', required: true, description: 'Format YYYY-MM', schema: new OA\Schema(type: 'string', example: '2026-07')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Rapport mensuel',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'data', properties: [
                        new OA\Property(property: 'mois', type: 'string', example: '2026-07'),
                        new OA\Property(property: 'days', type: 'array', items: new OA\Items(
                            properties: [
                                new OA\Property(property: 'date', type: 'string', format: 'date'),
                                new OA\Property(property: 'revenue', type: 'number'),
                                new OA\Property(property: 'depenses', type: 'number'),
                                new OA\Property(property: 'net', type: 'number'),
                            ],
                            type: 'object'
                        )),
                        new OA\Property(property: 'totalRevenue', type: 'number'),
                        new OA\Property(property: 'totalDepenses', type: 'number'),
                        new OA\Property(property: 'totalNet', type: 'number'),
                    ], type: 'object'),
                ])
            ),
            new OA\Response(response: 422, description: 'Format de mois invalide'),
        ]
    )]
    public function rapportMensuel(Request $request): JsonResponse
    {
        $request->validate([
            'mois' => 'required|date_format:Y-m',
        ]);

        $month = Carbon::parse($request->mois . '-01');
        $start = $month->copy()->startOfMonth();
        $end   = $month->copy()->endOfMonth();

        $days   = [];
        $totRev = 0;
        $totDep = 0;

        $current = $start->copy();

        while ($current->lte($end)) {
            $dateStr = $current->toDateString();

            $rev = Reservation::where('status', 'CHECKOUT')
                ->whereDate('check_out', $current)
                ->sum('total_amount');

            $dep = Depense::whereDate('date', $current)->sum('montant');

            $net = (float) $rev - (float) $dep;

            $days[] = [
                'date'     => $dateStr,
                'revenue'  => (float) $rev,
                'depenses' => (float) $dep,
                'net'      => $net,
            ];

            $totRev += (float) $rev;
            $totDep += (float) $dep;

            $current->addDay();
        }

        return response()->json([
            'data' => [
                'mois'         => $request->mois,
                'days'         => $days,
                'totalRevenue' => $totRev,
                'totalDepenses' => $totDep,
                'totalNet'     => $totRev - $totDep,
            ],
        ]);
    }

    // ---------------------------------------------------------------------------
    // Private helpers
    // ---------------------------------------------------------------------------

    private function buildAlerts(): array
    {
        $alerts = [];
        $today  = today();

        // Expected check-ins (CONFIRMEE) today
        $checkIns = Reservation::with(['room', 'guest'])
            ->where('status', 'CONFIRMEE')
            ->whereDate('check_in', $today)
            ->get();

        foreach ($checkIns as $r) {
            $alerts[] = [
                'type'        => 'checkin',
                'priority'    => 'high',
                'reservation' => $r,
                'message'     => 'Check-in prévu: chambre ' . optional($r->room)->number
                    . ' — ' . optional($r->guest)->last_name,
            ];
        }

        // Expected check-outs (CHECKIN) today
        $checkOuts = Reservation::with(['room', 'guest'])
            ->where('status', 'CHECKIN')
            ->whereDate('check_out', $today)
            ->get();

        foreach ($checkOuts as $r) {
            $alerts[] = [
                'type'        => 'checkout',
                'priority'    => 'high',
                'reservation' => $r,
                'message'     => 'Check-out prévu: chambre ' . optional($r->room)->number
                    . ' — ' . optional($r->guest)->last_name,
            ];
        }

        // Rooms in NETTOYAGE
        $cleaning = Room::where('status', 'NETTOYAGE')->get();
        foreach ($cleaning as $room) {
            $alerts[] = [
                'type'    => 'nettoyage',
                'priority' => 'medium',
                'room'    => $room,
                'message' => "Chambre {$room->number} en cours de nettoyage",
            ];
        }

        // Rooms in TRAVAUX
        $maintenance = Room::where('status', 'TRAVAUX')->get();
        foreach ($maintenance as $room) {
            $alerts[] = [
                'type'    => 'travaux',
                'priority' => 'urgent',
                'room'    => $room,
                'message' => "Chambre {$room->number} en travaux",
            ];
        }

        return $alerts;
    }
}
