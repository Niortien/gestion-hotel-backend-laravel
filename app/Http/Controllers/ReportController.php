<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class ReportController extends Controller
{
    /**
     * GET /api/reports/receipt/{id}
     */
    #[OA\Get(
        path: '/reports/receipt/{id}',
        summary: 'Reçu de séjour',
        description: 'Génère un reçu simplifié (chambre + services + total) pour une réservation.',
        security: [['sanctum' => []]],
        tags: ['Reports'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Reçu généré',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'data', properties: [
                        new OA\Property(property: 'type', type: 'string', example: 'receipt'),
                        new OA\Property(property: 'reference', type: 'string', example: 'REC-1a2b3c4d'),
                        new OA\Property(property: 'guest', ref: '#/components/schemas/Guest'),
                        new OA\Property(property: 'room', ref: '#/components/schemas/Room'),
                        new OA\Property(property: 'checkIn', type: 'string', format: 'date-time'),
                        new OA\Property(property: 'checkOut', type: 'string', format: 'date-time'),
                        new OA\Property(property: 'nights', type: 'integer'),
                        new OA\Property(property: 'roomSubtotal', type: 'number'),
                        new OA\Property(property: 'services', type: 'array', items: new OA\Items(
                            properties: [
                                new OA\Property(property: 'name', type: 'string'),
                                new OA\Property(property: 'quantity', type: 'integer'),
                                new OA\Property(property: 'unitPrice', type: 'number'),
                                new OA\Property(property: 'subtotal', type: 'number'),
                            ],
                            type: 'object'
                        )),
                        new OA\Property(property: 'servicesSubtotal', type: 'number'),
                        new OA\Property(property: 'total', type: 'number'),
                        new OA\Property(property: 'currency', type: 'string'),
                        new OA\Property(property: 'generatedAt', type: 'string', format: 'date-time'),
                    ], type: 'object'),
                ])
            ),
            new OA\Response(response: 404, description: 'Réservation introuvable', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    public function receipt(Request $request, string $id): JsonResponse
    {
        $reservation = Reservation::with(['guest', 'room', 'services'])->find($id);

        if (! $reservation) {
            return $this->errorResponse('Reservation not found', 404, $request);
        }

        $checkIn  = $reservation->check_in;
        $checkOut = $reservation->check_out;
        $nights   = max(1, $checkIn->diffInDays($checkOut));

        $roomSubtotal = $nights * (float) optional($reservation->room)->price;

        $servicesData     = [];
        $servicesSubtotal = 0;

        foreach ($reservation->services as $svc) {
            $qty      = $svc->pivot->quantity ?? 1;
            $subtotal = $qty * (float) $svc->price;

            $servicesData[] = [
                'name'      => $svc->name,
                'quantity'  => $qty,
                'unitPrice' => (float) $svc->price,
                'subtotal'  => $subtotal,
            ];

            $servicesSubtotal += $subtotal;
        }

        $total = $roomSubtotal + $servicesSubtotal;

        return response()->json([
            'data' => [
                'type'             => 'receipt',
                'reference'        => 'REC-' . substr(str_replace('-', '', $id), 0, 8),
                'guest'            => $reservation->guest,
                'room'             => $reservation->room,
                'checkIn'          => $checkIn,
                'checkOut'         => $checkOut,
                'nights'           => $nights,
                'roomSubtotal'     => $roomSubtotal,
                'services'         => $servicesData,
                'servicesSubtotal' => $servicesSubtotal,
                'total'            => $total,
                'currency'         => $reservation->currency ?? 'FCFA',
                'generatedAt'      => now()->toIso8601String(),
            ],
        ]);
    }

    /**
     * GET /api/reports/invoice/{id}
     */
    #[OA\Get(
        path: '/reports/invoice/{id}',
        summary: 'Facture détaillée (HT/TVA/TTC)',
        description: 'Génère une facture avec lignes détaillées (chambre + services), TVA à 18% et informations hôtel.',
        security: [['sanctum' => []]],
        tags: ['Reports'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Facture générée',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'data', properties: [
                        new OA\Property(property: 'type', type: 'string', example: 'invoice'),
                        new OA\Property(property: 'reference', type: 'string', example: 'INV-2026-1A2B3C4D'),
                        new OA\Property(property: 'hotel', properties: [
                            new OA\Property(property: 'name', type: 'string'),
                            new OA\Property(property: 'address', type: 'string'),
                            new OA\Property(property: 'phone', type: 'string'),
                            new OA\Property(property: 'email', type: 'string'),
                        ], type: 'object'),
                        new OA\Property(property: 'guest', ref: '#/components/schemas/Guest'),
                        new OA\Property(property: 'lines', type: 'array', items: new OA\Items(
                            properties: [
                                new OA\Property(property: 'description', type: 'string'),
                                new OA\Property(property: 'qty', type: 'integer'),
                                new OA\Property(property: 'unitHT', type: 'number'),
                                new OA\Property(property: 'totalHT', type: 'number'),
                            ],
                            type: 'object'
                        )),
                        new OA\Property(property: 'subtotalHT', type: 'number'),
                        new OA\Property(property: 'tva', type: 'number'),
                        new OA\Property(property: 'totalTTC', type: 'number'),
                        new OA\Property(property: 'currency', type: 'string'),
                        new OA\Property(property: 'generatedAt', type: 'string', format: 'date-time'),
                    ], type: 'object'),
                ])
            ),
            new OA\Response(response: 404, description: 'Réservation introuvable', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    public function invoice(Request $request, string $id): JsonResponse
    {
        $reservation = Reservation::with(['guest', 'room', 'services'])->find($id);

        if (! $reservation) {
            return $this->errorResponse('Reservation not found', 404, $request);
        }

        $checkIn  = $reservation->check_in;
        $checkOut = $reservation->check_out;
        $nights   = max(1, $checkIn->diffInDays($checkOut));
        $tvaRate  = 0.18;

        $lines       = [];
        $subtotalHT  = 0;

        // Room line
        $roomPrice   = (float) optional($reservation->room)->price;
        $roomTTC     = $nights * $roomPrice;
        $roomUnitHT  = $roomPrice > 0 ? round($roomPrice / (1 + $tvaRate)) : 0;
        $roomTotalHT = $nights * $roomUnitHT;

        $lines[] = [
            'description' => 'Chambre ' . optional($reservation->room)->number
                . ' (' . $reservation->stay_type . ')',
            'qty'     => $nights,
            'unitHT'  => $roomUnitHT,
            'totalHT' => $roomTotalHT,
        ];
        $subtotalHT += $roomTotalHT;

        // Service lines
        foreach ($reservation->services as $svc) {
            $qty      = $svc->pivot->quantity ?? 1;
            $priceTTC = (float) $svc->price;
            $unitHT   = $priceTTC > 0 ? round($priceTTC / (1 + $tvaRate)) : 0;
            $totalHT  = $qty * $unitHT;

            $lines[] = [
                'description' => $svc->name,
                'qty'         => $qty,
                'unitHT'      => $unitHT,
                'totalHT'     => $totalHT,
            ];
            $subtotalHT += $totalHT;
        }

        $tva      = round($subtotalHT * $tvaRate);
        $totalTTC = $subtotalHT + $tva;

        $year = now()->year;
        $ref  = 'INV-' . $year . '-' . strtoupper(substr(str_replace('-', '', $id), 0, 8));

        return response()->json([
            'data' => [
                'type'      => 'invoice',
                'reference' => $ref,
                'hotel'     => [
                    'name'    => 'Hotel PMS',
                    'address' => 'Dakar, Sénégal',
                    'phone'   => '+221 33 000 00 00',
                    'email'   => 'contact@hotelpms.sn',
                ],
                'guest'       => $reservation->guest,
                'lines'       => $lines,
                'subtotalHT'  => $subtotalHT,
                'tva'         => $tva,
                'totalTTC'    => $totalTTC,
                'currency'    => $reservation->currency ?? 'FCFA',
                'generatedAt' => now()->toIso8601String(),
            ],
        ]);
    }

    /**
     * GET /api/reports/stay/{id}
     */
    #[OA\Get(
        path: '/reports/stay/{id}',
        summary: "Résumé du séjour (timeline)",
        description: "Chronologie du séjour (check-in, services, check-out), paiements (simulés) et solde.",
        security: [['sanctum' => []]],
        tags: ['Reports'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Résumé du séjour',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'data', properties: [
                        new OA\Property(property: 'type', type: 'string', example: 'stay'),
                        new OA\Property(property: 'reservation', ref: '#/components/schemas/Reservation'),
                        new OA\Property(property: 'timeline', type: 'array', items: new OA\Items(
                            properties: [
                                new OA\Property(property: 'event', type: 'string', example: 'checkin'),
                                new OA\Property(property: 'date', type: 'string', format: 'date-time'),
                                new OA\Property(property: 'description', type: 'string'),
                            ],
                            type: 'object'
                        )),
                        new OA\Property(property: 'payments', type: 'array', items: new OA\Items(
                            properties: [
                                new OA\Property(property: 'method', type: 'string', example: 'cash'),
                                new OA\Property(property: 'amount', type: 'number'),
                                new OA\Property(property: 'date', type: 'string', format: 'date-time'),
                            ],
                            type: 'object'
                        )),
                        new OA\Property(property: 'totalPaid', type: 'number'),
                        new OA\Property(property: 'balance', type: 'number'),
                    ], type: 'object'),
                ])
            ),
            new OA\Response(response: 404, description: 'Réservation introuvable', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    public function stay(Request $request, string $id): JsonResponse
    {
        $reservation = Reservation::with(['guest', 'room', 'services'])->find($id);

        if (! $reservation) {
            return $this->errorResponse('Reservation not found', 404, $request);
        }

        $timeline = [];

        // Check-in event
        $timeline[] = [
            'event'       => 'checkin',
            'date'        => $reservation->check_in,
            'description' => 'Arrivée chambre ' . optional($reservation->room)->number,
        ];

        // Service events
        foreach ($reservation->services as $svc) {
            $qty          = $svc->pivot->quantity ?? 1;
            $timeline[] = [
                'event'       => 'service',
                'date'        => $svc->pivot->date ?? $reservation->check_in,
                'description' => "{$svc->name} x{$qty}",
            ];
        }

        // Check-out event
        $timeline[] = [
            'event'       => 'checkout',
            'date'        => $reservation->check_out,
            'description' => 'Départ',
        ];

        // Sort timeline by date
        usort($timeline, fn ($a, $b) => strcmp((string) $a['date'], (string) $b['date']));

        $totalPaid = (float) $reservation->total_amount;

        // Payments mock (single payment assumed = total_amount)
        $payments = [
            [
                'method' => 'cash',
                'amount' => $totalPaid,
                'date'   => $reservation->check_out ?? now(),
            ],
        ];

        $balance = 0; // fully paid

        return response()->json([
            'data' => [
                'type'        => 'stay',
                'reservation' => $reservation,
                'timeline'    => $timeline,
                'payments'    => $payments,
                'totalPaid'   => $totalPaid,
                'balance'     => $balance,
            ],
        ]);
    }
}
