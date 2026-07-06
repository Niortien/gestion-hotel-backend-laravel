<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    /**
     * GET /api/reports/receipt/{id}
     */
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
