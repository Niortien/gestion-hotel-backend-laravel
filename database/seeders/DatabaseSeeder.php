<?php

namespace Database\Seeders;

use App\Models\Guest;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // -----------------------------------------------------------------------
        // Users
        // -----------------------------------------------------------------------
        $admin = User::firstOrCreate(
            ['email' => 'admin@hotel.com'],
            ['password' => 'Admin1234!', 'role' => 'admin']
        );

        User::firstOrCreate(
            ['email' => 'staff@hotel.com'],
            ['password' => 'Staff1234!', 'role' => 'staff']
        );

        // -----------------------------------------------------------------------
        // Services
        // -----------------------------------------------------------------------
        $services = [];
        $serviceData = [
            ['name' => 'Petit-déjeuner', 'price' => 15000, 'currency' => 'FCFA'],
            ['name' => 'Room Service',   'price' => 25000, 'currency' => 'FCFA'],
            ['name' => 'Parking',        'price' => 20000, 'currency' => 'FCFA'],
            ['name' => 'Mini-bar',       'price' => 35000, 'currency' => 'FCFA'],
            ['name' => 'Spa',            'price' => 50000, 'currency' => 'FCFA'],
            ['name' => 'Pressing',       'price' => 30000, 'currency' => 'FCFA'],
        ];

        foreach ($serviceData as $s) {
            $services[] = Service::firstOrCreate(['name' => $s['name']], $s);
        }

        // -----------------------------------------------------------------------
        // Guests (10 total, 7 will be linked to rooms)
        // -----------------------------------------------------------------------
        $guestData = [
            ['first_name' => 'Amadou',   'last_name' => 'Diallo',   'email' => 'amadou.diallo@example.com',   'phone' => '+221 77 100 0001'],
            ['first_name' => 'Fatou',    'last_name' => 'Sow',      'email' => 'fatou.sow@example.com',       'phone' => '+221 77 100 0002'],
            ['first_name' => 'Ibrahim',  'last_name' => 'Ba',       'email' => 'ibrahim.ba@example.com',      'phone' => '+221 77 100 0003'],
            ['first_name' => 'Mariama',  'last_name' => 'Camara',   'email' => 'mariama.camara@example.com',  'phone' => '+221 77 100 0004'],
            ['first_name' => 'Oumar',    'last_name' => 'Ndiaye',   'email' => 'oumar.ndiaye@example.com',    'phone' => '+221 77 100 0005'],
            ['first_name' => 'Aissatou', 'last_name' => 'Diop',     'email' => 'aissatou.diop@example.com',  'phone' => '+221 77 100 0006'],
            ['first_name' => 'Cheikh',   'last_name' => 'Fall',     'email' => 'cheikh.fall@example.com',    'phone' => '+221 77 100 0007'],
            ['first_name' => 'Sophie',   'last_name' => 'Martin',   'email' => 'sophie.martin@example.com',  'phone' => '+33 6 10 00 00 08'],
            ['first_name' => 'Jean',     'last_name' => 'Dupont',   'email' => 'jean.dupont@example.com',    'phone' => '+33 6 10 00 00 09'],
            ['first_name' => 'Marie',    'last_name' => 'Bernard',  'email' => 'marie.bernard@example.com',  'phone' => '+33 6 10 00 00 10'],
        ];

        $guests = [];
        foreach ($guestData as $g) {
            $guests[] = Guest::firstOrCreate(['email' => $g['email']], $g);
        }

        // -----------------------------------------------------------------------
        // Rooms (20 rooms across 4 floors)
        // -----------------------------------------------------------------------
        $roomData = [
            // Floor 1
            ['number' => '101', 'floor' => 1, 'type' => 'SINGLE', 'status' => 'OCCUPEE',   'price' => 25000],
            ['number' => '102', 'floor' => 1, 'type' => 'SINGLE', 'status' => 'OCCUPEE',   'price' => 25000],
            ['number' => '103', 'floor' => 1, 'type' => 'DOUBLE', 'status' => 'OCCUPEE',   'price' => 45000],
            ['number' => '104', 'floor' => 1, 'type' => 'DOUBLE', 'status' => 'LIBRE',     'price' => 45000],
            ['number' => '105', 'floor' => 1, 'type' => 'SINGLE', 'status' => 'NETTOYAGE', 'price' => 25000],
            // Floor 2
            ['number' => '201', 'floor' => 2, 'type' => 'SINGLE', 'status' => 'OCCUPEE',   'price' => 30000],
            ['number' => '202', 'floor' => 2, 'type' => 'DOUBLE', 'status' => 'OCCUPEE',   'price' => 50000],
            ['number' => '203', 'floor' => 2, 'type' => 'SUITE',  'status' => 'OCCUPEE',   'price' => 95000],
            ['number' => '204', 'floor' => 2, 'type' => 'DOUBLE', 'status' => 'LIBRE',     'price' => 50000],
            ['number' => '205', 'floor' => 2, 'type' => 'SINGLE', 'status' => 'LIBRE',     'price' => 30000],
            // Floor 3
            ['number' => '301', 'floor' => 3, 'type' => 'SINGLE', 'status' => 'OCCUPEE',   'price' => 32000],
            ['number' => '302', 'floor' => 3, 'type' => 'DOUBLE', 'status' => 'LIBRE',     'price' => 55000],
            ['number' => '303', 'floor' => 3, 'type' => 'SUITE',  'status' => 'LIBRE',     'price' => 100000],
            ['number' => '304', 'floor' => 3, 'type' => 'SINGLE', 'status' => 'TRAVAUX',   'price' => 32000],
            ['number' => '305', 'floor' => 3, 'type' => 'DOUBLE', 'status' => 'LIBRE',     'price' => 55000],
            // Floor 4
            ['number' => '401', 'floor' => 4, 'type' => 'SUITE',  'status' => 'LIBRE',     'price' => 110000],
            ['number' => '402', 'floor' => 4, 'type' => 'SUITE',  'status' => 'LIBRE',     'price' => 110000],
            ['number' => '403', 'floor' => 4, 'type' => 'DOUBLE', 'status' => 'LIBRE',     'price' => 60000],
            ['number' => '404', 'floor' => 4, 'type' => 'SINGLE', 'status' => 'LIBRE',     'price' => 35000],
            ['number' => '405', 'floor' => 4, 'type' => 'DOUBLE', 'status' => 'LIBRE',     'price' => 60000],
        ];

        $rooms = [];
        foreach ($roomData as $r) {
            $rooms[] = Room::firstOrCreate(
                ['number' => $r['number']],
                array_merge($r, ['currency' => 'FCFA'])
            );
        }

        // -----------------------------------------------------------------------
        // Link 7 guests to OCCUPEE rooms
        // -----------------------------------------------------------------------
        $occupiedRooms = array_filter($rooms, fn ($room) => $room->status === 'OCCUPEE');
        $occupiedRooms = array_values($occupiedRooms);
        $linkedGuests  = array_slice($guests, 0, 7);

        foreach ($linkedGuests as $i => $guest) {
            if (isset($occupiedRooms[$i])) {
                $occupiedRooms[$i]->update(['guest_id' => $guest->id]);
            }
        }

        // Reload rooms after linking
        foreach ($rooms as &$room) {
            $room->refresh();
        }

        // -----------------------------------------------------------------------
        // Reservations (3 CHECKIN, 2 CONFIRMEE) with services
        // -----------------------------------------------------------------------
        $now = Carbon::now();

        $reservationData = [
            [
                'guest'      => $guests[0],
                'room'       => $rooms[0], // 101
                'check_in'   => $now->copy()->subDays(2),
                'check_out'  => $now->copy()->addDays(3),
                'stay_type'  => 'NUIT',
                'status'     => 'CHECKIN',
                'is_walk_in' => false,
                'services'   => [
                    ['service' => $services[0], 'quantity' => 2], // Petit-déjeuner
                    ['service' => $services[1], 'quantity' => 1], // Room Service
                ],
            ],
            [
                'guest'      => $guests[1],
                'room'       => $rooms[1], // 102
                'check_in'   => $now->copy()->subDay(),
                'check_out'  => $now->copy()->addDays(2),
                'stay_type'  => 'NUIT',
                'status'     => 'CHECKIN',
                'is_walk_in' => true,
                'services'   => [
                    ['service' => $services[2], 'quantity' => 1], // Parking
                ],
            ],
            [
                'guest'      => $guests[2],
                'room'       => $rooms[2], // 103
                'check_in'   => $now->copy()->subDays(3),
                'check_out'  => $now->copy()->addDay(),
                'stay_type'  => 'NUIT',
                'status'     => 'CHECKIN',
                'is_walk_in' => false,
                'services'   => [
                    ['service' => $services[3], 'quantity' => 1], // Mini-bar
                    ['service' => $services[4], 'quantity' => 1], // Spa
                ],
            ],
            [
                'guest'      => $guests[3],
                'room'       => $rooms[5], // 201
                'check_in'   => $now->copy()->addDays(2),
                'check_out'  => $now->copy()->addDays(5),
                'stay_type'  => 'NUIT',
                'status'     => 'CONFIRMEE',
                'is_walk_in' => false,
                'services'   => [],
            ],
            [
                'guest'      => $guests[4],
                'room'       => $rooms[6], // 202
                'check_in'   => $now->copy()->addDays(1),
                'check_out'  => $now->copy()->addDays(4),
                'stay_type'  => 'NUIT',
                'status'     => 'CONFIRMEE',
                'is_walk_in' => false,
                'services'   => [
                    ['service' => $services[5], 'quantity' => 2], // Pressing
                ],
            ],
        ];

        foreach ($reservationData as $rd) {
            $checkIn   = $rd['check_in'];
            $checkOut  = $rd['check_out'];
            $nights    = max(1, $checkIn->diffInDays($checkOut));
            $room      = $rd['room'];
            $totalAmount = $nights * (float) $room->price;

            // Check if reservation for this guest+room already exists
            $exists = Reservation::where('guest_id', $rd['guest']->id)
                ->where('room_id', $room->id)
                ->where('check_in', $checkIn)
                ->exists();

            if (! $exists) {
                $reservation = Reservation::create([
                    'guest_id'     => $rd['guest']->id,
                    'room_id'      => $room->id,
                    'check_in'     => $checkIn,
                    'check_out'    => $checkOut,
                    'stay_type'    => $rd['stay_type'],
                    'status'       => $rd['status'],
                    'total_amount' => $totalAmount,
                    'currency'     => 'FCFA',
                    'is_walk_in'   => $rd['is_walk_in'],
                ]);

                foreach ($rd['services'] as $svcData) {
                    $reservation->services()->attach($svcData['service']->id, [
                        'quantity' => $svcData['quantity'],
                        'date'     => $now,
                    ]);
                }
            }
        }
    }
}
