<?php

namespace Database\Seeders;

use App\Models\Building;
use App\Models\Room;
use Illuminate\Database\Seeder;

class SchoolFloorplanSeeder extends Seeder
{
    /**
     * Sinkronisasi data 8 gedung dan 57 ruangan sesuai Denah Kelas 2026-2027.
     *
     * @return array<string, Room>
     */
    public function run(): array
    {
        // Nonaktifkan atau bersihkan gedung dummy awal (GD-A, GD-B, GD-C) jika ada
        Building::query()
            ->whereIn('code', ['GD-A', 'GD-B', 'GD-C'])
            ->update(['is_active' => false]);

        Room::query()
            ->whereHas('building', fn ($q) => $q->whereIn('code', ['GD-A', 'GD-B', 'GD-C']))
            ->update(['is_active' => false]);

        $floorColor = fn (int $floor): string => match ($floor) {
            1 => '#0ea5e9',
            2 => '#eab308',
            3 => '#10b981',
            default => '#64748b',
        };

        $buildingDefs = [
            'GD-1' => [
                'code' => 'GD-1',
                'name' => 'Gedung 1 (Pimpinan & TU)',
                'description' => 'Security, Kepala Sekolah, Struktural, TU & PMB, XI AK, Ruang P5',
                'floors' => 2,
                'iso_x' => 330,
                'iso_y' => 45,
                'iso_w' => 95,
                'iso_h' => 145,
                'color' => '#2563eb',
                'latitude' => -6.6467500,
                'longitude' => 106.8471500,
                'radius_meters' => 60,
                'is_active' => true,
            ],
            'GD-2' => [
                'code' => 'GD-2',
                'name' => 'Gedung 2 (Lab, MP & AK)',
                'description' => 'Gedung L-shape di sekitar Lapangan Basket (Lab Komp 4-6, MP, AK, DKV, LPS, BR)',
                'floors' => 3,
                'iso_x' => 45,
                'iso_y' => 45,
                'iso_w' => 170,
                'iso_h' => 140,
                'color' => '#0ea5e9',
                'latitude' => -6.6467800,
                'longitude' => 106.8466500,
                'radius_meters' => 75,
                'is_active' => true,
            ],
            'GD-3' => [
                'code' => 'GD-3',
                'name' => 'Gedung 3 (RPL, TKJ, DKV & DPB)',
                'description' => 'Selatan Lapangan Sepak Bola (DPB, DKV, AN, RPL, TKJ)',
                'floors' => 3,
                'iso_x' => 85,
                'iso_y' => 420,
                'iso_w' => 220,
                'iso_h' => 90,
                'color' => '#10b981',
                'latitude' => -6.6472500,
                'longitude' => 106.8468000,
                'radius_meters' => 80,
                'is_active' => true,
            ],
            'GD-4' => [
                'code' => 'GD-4',
                'name' => 'Gedung 4 (Lab TKJ, RPL & Mushola)',
                'description' => 'XII TKJ 1-3, Mushola, Lab Komp 1-2, Lab Fiber Optik, XI AN, XI RPL 1-3',
                'floors' => 3,
                'iso_x' => 320,
                'iso_y' => 260,
                'iso_w' => 105,
                'iso_h' => 135,
                'color' => '#8b5cf6',
                'latitude' => -6.6470200,
                'longitude' => 106.8471800,
                'radius_meters' => 65,
                'is_active' => true,
            ],
            'GD-5' => [
                'code' => 'GD-5',
                'name' => 'Gedung 5 (Guru, Perpus & Aula)',
                'description' => 'Lab Komp 3 & 7, Perpustakaan, Ruang Gym, Ruang Guru, Gudang, Aula',
                'floors' => 3,
                'iso_x' => 85,
                'iso_y' => 220,
                'iso_w' => 205,
                'iso_h' => 85,
                'color' => '#f59e0b',
                'latitude' => -6.6469800,
                'longitude' => 106.8467800,
                'radius_meters' => 70,
                'is_active' => true,
            ],
            'GD-6' => [
                'code' => 'GD-6',
                'name' => 'Gedung 6 (XI MP & Jalur Masuk)',
                'description' => 'Sisi timur dekat Kantin 3 & FILKOM (XI MP 1-3, Jalur Masuk, XI LPS)',
                'floors' => 1,
                'iso_x' => 455,
                'iso_y' => 245,
                'iso_w' => 70,
                'iso_h' => 165,
                'color' => '#06b6d4',
                'latitude' => -6.6470400,
                'longitude' => 106.8474200,
                'radius_meters' => 60,
                'is_active' => true,
            ],
            'GD-7' => [
                'code' => 'GD-7',
                'name' => 'Gedung 7 (Tata Busana / DPB)',
                'description' => 'Sudut barat daya (Mesin Jahit, Ruang Pola, XII DPB)',
                'floors' => 2,
                'iso_x' => 85,
                'iso_y' => 530,
                'iso_w' => 120,
                'iso_h' => 75,
                'color' => '#ec4899',
                'latitude' => -6.6474200,
                'longitude' => 106.8466500,
                'radius_meters' => 55,
                'is_active' => true,
            ],
            'GD-8' => [
                'code' => 'GD-8',
                'name' => 'Gedung 8 (BR & Kelas Jepang)',
                'description' => 'Sisi paling timur dekat FILKOM (X BR 1-2, XI BR, Kelas Jepang)',
                'floors' => 2,
                'iso_x' => 555,
                'iso_y' => 335,
                'iso_w' => 75,
                'iso_h' => 115,
                'color' => '#f97316',
                'latitude' => -6.6471500,
                'longitude' => 106.8476800,
                'radius_meters' => 55,
                'is_active' => true,
            ],
        ];

        $buildings = [];
        foreach ($buildingDefs as $key => $def) {
            $buildings[$key] = Building::query()->updateOrCreate(
                ['code' => $def['code']],
                $def
            );
        }

        $roomsByCode = [];
        $addRoom = function (
            string $buildingKey,
            int $floor,
            string $code,
            string $name,
            string $type,
            int $x,
            int $y,
            int $w = 115,
            int $h = 85,
            float $latOffset = 0.0,
            float $lngOffset = 0.0
        ) use (&$buildings, &$roomsByCode, $floorColor): void {
            $building = $buildings[$buildingKey];
            $existing = Room::query()->where('code', $code)->first();

            $payload = [
                'building_id' => $building->id,
                'floor' => $floor,
                'name' => $name,
                'type' => $type,
                'iso_x' => $x,
                'iso_y' => $y,
                'iso_w' => $w,
                'iso_h' => $h,
                'color' => $floorColor($floor),
                'latitude' => round((float) $building->latitude + $latOffset, 7),
                'longitude' => round((float) $building->longitude + $lngOffset, 7),
                'radius_meters' => 35,
                'is_active' => true,
            ];

            if ($existing) {
                $existing->update($payload);
                $roomsByCode[$code] = $existing->fresh();
            } else {
                $roomsByCode[$code] = Room::create([
                    'code' => $code,
                    'qr_token' => 'RM-'.str_replace('.', '-', $code),
                    ...$payload,
                ]);
            }
        };

        // GEDUNG 1 (2 Lantai)
        $addRoom('GD-1', 1, 'G1.1.1', 'Ruang Security', 'kantor', 135, 35, 165, 85, 0.00002, 0.00001);
        $addRoom('GD-1', 1, 'G1.1.2', 'Ruang Kepala Sekolah', 'kantor', 135, 130, 165, 85, 0.00001, 0.00001);
        $addRoom('GD-1', 1, 'G1.1.3', 'Ruang Struktural', 'kantor', 135, 225, 165, 85, -0.00001, 0.00001);
        $addRoom('GD-1', 1, 'G1.1.4', 'TU & PMB', 'kantor', 135, 320, 165, 85, -0.00002, 0.00001);

        $addRoom('GD-1', 2, 'G1.2.1', 'Mikrobank & Studio Foto', 'lab', 135, 35, 165, 85, 0.00002, 0.00002);
        $addRoom('GD-1', 2, 'G1.2.2', 'XI AK 1', 'kelas', 135, 130, 165, 85, 0.00001, 0.00002);
        $addRoom('GD-1', 2, 'G1.2.3', 'XI AK 2', 'kelas', 135, 225, 165, 85, -0.00001, 0.00002);
        $addRoom('GD-1', 2, 'G1.2.4', 'Ruang P5', 'kelas', 135, 320, 165, 85, -0.00002, 0.00002);

        // GEDUNG 2 (3 Lantai, L-shape)
        foreach ([1, 2, 3] as $fl) {
            $topRooms = match ($fl) {
                1 => [['G2.1.3', 'Lab. Komp. 5', 'lab'], ['G2.1.2', 'Lab. Komp. 4', 'lab'], ['G2.1.1', 'Ruang Bendahara', 'kantor']],
                2 => [['G2.2.3', 'XII MP 3', 'kelas'], ['G2.2.2', 'XII MP 2', 'kelas'], ['G2.2.1', 'XII MP 1', 'kelas']],
                3 => [['G2.3.3', 'X MP 3', 'kelas'], ['G2.3.2', 'X MP 2', 'kelas'], ['G2.3.1', 'X MP 1', 'kelas']],
            };
            foreach ($topRooms as $idx => [$code, $name, $type]) {
                $addRoom('GD-2', $fl, $code, $name, $type, 135 + ($idx * 105), 40, 95, 85, 0.00002, $idx * 0.00002);
            }

            $leftRooms = match ($fl) {
                1 => [['G2.1.4', 'XI DKV', 'kelas'], ['G2.1.5', 'Lab. Komp. 6', 'lab'], ['G2.1.6', 'Micro Bank & AM Print', 'lab']],
                2 => [['G2.2.4', 'XII AK', 'kelas'], ['G2.2.5', 'XII LPS', 'kelas'], ['G2.2.6', 'XII BR', 'kelas']],
                3 => [['G2.3.4', 'X AK 1', 'kelas'], ['G2.3.5', 'X AK 2', 'kelas'], ['G2.3.6', 'X LPS', 'kelas']],
            };
            foreach ($leftRooms as $idx => [$code, $name, $type]) {
                $addRoom('GD-2', $fl, $code, $name, $type, 35, 135 + ($idx * 95), 95, 85, -$idx * 0.00002, -0.00002);
            }
        }

        // GEDUNG 3 (3 Lantai)
        $g3Rooms = [
            1 => [
                ['G3.1.6', 'X DPB', 'kelas'],
                ['G3.1.5', 'XI DPB', 'kelas'],
                ['G3.1.4', 'X DKV 2', 'kelas'],
                ['G3.1.3', 'X DKV 1', 'kelas'],
                ['G3.1.2', 'XII AN', 'kelas'],
                ['G3.1.1', 'Gudang', 'gudang'],
            ],
            2 => [
                ['G3.2.6', 'X RPL 3', 'kelas'],
                ['G3.2.5', 'X RPL 2', 'kelas'],
                ['G3.2.4', 'X RPL 1', 'kelas'],
                ['G3.2.3', 'XII RPL 3', 'kelas'],
                ['G3.2.2', 'XII RPL 2', 'kelas'],
                ['G3.2.1', 'XII RPL 1', 'kelas'],
            ],
            3 => [
                ['G3.3.6', 'X AN', 'kelas'],
                ['G3.3.5', 'X TKJ 3', 'kelas'],
                ['G3.3.4', 'X TKJ 2', 'kelas'],
                ['G3.3.3', 'X TKJ 1', 'kelas'],
                ['G3.3.2', 'XI TKJ 2', 'kelas'],
                ['G3.3.1', 'XI TKJ 1', 'kelas'],
            ],
        ];
        foreach ($g3Rooms as $fl => $list) {
            foreach ($list as $idx => [$code, $name, $type]) {
                $row = intdiv($idx, 3);
                $col = $idx % 3;
                $addRoom('GD-3', $fl, $code, $name, $type, 45 + ($col * 125), 95 + ($row * 130), 115, 105, 0, $idx * 0.000015);
            }
        }

        // GEDUNG 4 (3 Lantai)
        $addRoom('GD-4', 1, 'G4.1.1', 'XII TKJ 1', 'kelas', 135, 55, 165, 95, 0.00002, 0);
        $addRoom('GD-4', 1, 'G4.1.2', 'XII TKJ 2', 'kelas', 135, 165, 165, 95, 0, 0);
        $addRoom('GD-4', 1, 'G4.1.3', 'XII TKJ 3', 'kelas', 135, 275, 165, 95, -0.00002, 0);

        $addRoom('GD-4', 2, 'G4.2.1', 'Mushola', 'mushola', 135, 35, 165, 85, 0.00002, 0.00001);
        $addRoom('GD-4', 2, 'G4.2.2', 'Lab. Komp. 1', 'lab', 135, 130, 165, 85, 0.00001, 0.00001);
        $addRoom('GD-4', 2, 'G4.2.3', 'Lab. Komp. 2', 'lab', 135, 225, 165, 85, -0.00001, 0.00001);
        $addRoom('GD-4', 2, 'G4.2.4', 'Lab. Fiber Optik', 'lab', 135, 320, 165, 85, -0.00002, 0.00001);

        $addRoom('GD-4', 3, 'G4.3.1', 'XI AN', 'kelas', 135, 35, 165, 85, 0.00002, 0.00002);
        $addRoom('GD-4', 3, 'G4.3.2', 'XI RPL 3', 'kelas', 135, 130, 165, 85, 0.00001, 0.00002);
        $addRoom('GD-4', 3, 'G4.3.3', 'XI RPL 2', 'kelas', 135, 225, 165, 85, -0.00001, 0.00002);
        $addRoom('GD-4', 3, 'G4.3.4', 'XI RPL 1', 'kelas', 135, 320, 165, 85, -0.00002, 0.00002);

        // GEDUNG 5 (3 Lantai)
        $g5Lt1 = [
            ['G5.1.6', 'Lab Komp 7', 'lab'],
            ['G5.1.5', 'Perpustakaan', 'perpus'],
            ['G5.1.3', 'Lab. Komp. 3', 'lab'],
            ['G5.1.2', 'Ruang Gym', 'aula'],
            ['G5.1.1', 'Ruang Guru', 'kantor'],
        ];
        foreach ($g5Lt1 as $idx => [$code, $name, $type]) {
            $row = intdiv($idx, 3);
            $col = $idx % 3;
            $addRoom('GD-5', 1, $code, $name, $type, 45 + ($col * 125), 95 + ($row * 130), 115, 105, 0, $idx * 0.000015);
        }
        $addRoom('GD-5', 2, 'G5.1.7', 'Gudang Gedung 5', 'gudang', 135, 145, 180, 110, 0, 0.00002);
        $addRoom('GD-5', 3, 'G5.3.1', 'Aula Sekolah', 'aula', 135, 145, 195, 120, 0, 0.00002);

        // GEDUNG 6 (1 Lantai)
        $g6Rooms = [
            ['G6.1.1', 'XI MP 1', 'kelas'],
            ['G6.1.2', 'XI MP 2', 'kelas'],
            ['G6.1.3', 'XI MP 3', 'kelas'],
            ['G6.1.4', 'Jalur Masuk', 'lainnya'],
            ['G6.1.5', 'XI LPS', 'kelas'],
        ];
        foreach ($g6Rooms as $idx => [$code, $name, $type]) {
            $addRoom('GD-6', 1, $code, $name, $type, 135, 25 + ($idx * 78), 165, 68, (2 - $idx) * 0.00001, 0);
        }

        // GEDUNG 7 (2 Lantai)
        $addRoom('GD-7', 1, 'G7.1.3', 'Mesin Jahit 1', 'lab', 45, 145, 110, 105, 0, -0.00002);
        $addRoom('GD-7', 1, 'G7.1.2', 'Mesin Jahit 2', 'lab', 165, 145, 110, 105, 0, 0);
        $addRoom('GD-7', 1, 'G7.1.1', 'Ruang Pola', 'lab', 285, 145, 110, 105, 0, 0.00002);
        $addRoom('GD-7', 2, 'G7.2.1', 'XII DPB (G8.2.1)', 'kelas', 135, 145, 165, 115, 0, 0);

        // GEDUNG 8 (2 Lantai)
        $addRoom('GD-8', 1, 'G8.1.3', 'X BR 1', 'kelas', 45, 145, 110, 105, 0, -0.00002);
        $addRoom('GD-8', 1, 'G8.1.2', 'X BR 2', 'kelas', 165, 145, 110, 105, 0, 0);
        $addRoom('GD-8', 1, 'G8.1.1', 'XI BR', 'kelas', 285, 145, 110, 105, 0, 0.00002);
        $addRoom('GD-8', 2, 'G8.2.1', 'Kelas Jepang', 'kelas', 135, 145, 165, 115, 0, 0);

        return $roomsByCode;
    }
}
