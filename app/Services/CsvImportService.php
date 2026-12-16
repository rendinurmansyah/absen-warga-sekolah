<?php

namespace App\Services;

use App\Enums\EmploymentType;
use App\Enums\SchoolUnit;
use App\Enums\UserRole;
use App\Models\Building;
use App\Models\Room;
use App\Models\User;
use Illuminate\Http\UploadedFile;

class CsvImportService
{
    /**
     * @return array{imported: int, updated: int, skipped: int, errors: list<string>}
     */
    public function importUsers(UploadedFile $file): array
    {
        $rows = $this->readCsvRows($file);
        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $name = trim((string) ($row['name'] ?? $row['nama'] ?? ''));
            if ($name === '') {
                $skipped++;
                $errors[] = "Baris {$line}: Nama kosong.";

                continue;
            }

            $nip = trim((string) ($row['nuptk'] ?? $row['nip'] ?? '')) ?: null;
            $rawRole = strtolower(trim((string) ($row['role'] ?? 'guru')));
            $role = UserRole::tryFrom($rawRole) ?? UserRole::Guru;

            $rawEmpType = strtolower(trim((string) ($row['employment_type'] ?? $row['status_kepegawaian'] ?? '')));
            $employmentType = $role === UserRole::Guru && in_array($rawEmpType, ['tidak_tetap', 'gtt', 'guru tidak tetap', 'honorer'], true)
                ? EmploymentType::TidakTetap
                : EmploymentType::Tetap;

            $unit = SchoolUnit::fromFlexible($row['unit'] ?? $row['unit_sekolah'] ?? null);

            $subjectsRaw = trim((string) ($row['subjects'] ?? $row['mapel'] ?? ''));
            $subjects = $subjectsRaw !== ''
                ? array_values(array_filter(array_map('trim', preg_split('/[|,]/', $subjectsRaw) ?: [])))
                : [];

            $workRoomCode = trim((string) ($row['work_room_code'] ?? $row['kode_ruangan'] ?? ''));
            $workRoomId = $workRoomCode !== ''
                ? Room::query()->where('code', $workRoomCode)->value('id')
                : null;

            $payload = [
                'nip' => $nip,
                'name' => $name,
                'email' => trim((string) ($row['email'] ?? '')) ?: null,
                'role' => $role,
                'employment_type' => $employmentType,
                'unit' => $unit,
                'phone' => trim((string) ($row['phone'] ?? $row['telepon'] ?? '')) ?: null,
                'gender' => strtoupper(trim((string) ($row['gender'] ?? $row['jk'] ?? ''))) ?: null,
                'address' => trim((string) ($row['address'] ?? $row['alamat'] ?? '')) ?: null,
                'position' => trim((string) ($row['position'] ?? $row['jabatan'] ?? '')) ?: null,
                'additional_duty' => trim((string) ($row['additional_duty'] ?? $row['tugas_tambahan'] ?? '')) ?: null,
                'subjects' => $subjects,
                'work_room_id' => $workRoomId,
                'work_shift' => trim((string) ($row['work_shift'] ?? $row['shift'] ?? '')) ?: null,
            ];

            $existing = $nip ? User::query()->where('nip', $nip)->first() : null;
            if ($existing) {
                $existing->update($payload);
                $updated++;
            } else {
                User::create($payload);
                $imported++;
            }
        }

        return compact('imported', 'updated', 'skipped', 'errors');
    }

    /**
     * @return array{imported: int, updated: int, skipped: int, errors: list<string>}
     */
    public function importRooms(UploadedFile $file): array
    {
        $rows = $this->readCsvRows($file);
        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $code = trim((string) ($row['code'] ?? $row['kode'] ?? ''));
            $name = trim((string) ($row['name'] ?? $row['nama'] ?? ''));
            $buildingCode = trim((string) ($row['building_code'] ?? $row['kode_gedung'] ?? ''));

            if ($code === '' || $name === '' || $buildingCode === '') {
                $skipped++;
                $errors[] = "Baris {$line}: code, name, dan building_code wajib diisi.";

                continue;
            }

            $building = Building::query()->where('code', $buildingCode)->first();
            if (! $building) {
                $building = Building::create([
                    'code' => $buildingCode,
                    'name' => 'Gedung '.$buildingCode,
                    'floors' => 1,
                ]);
            }

            $payload = [
                'building_id' => $building->id,
                'floor' => max(1, (int) ($row['floor'] ?? $row['lantai'] ?? 1)),
                'code' => $code,
                'name' => $name,
                'type' => trim((string) ($row['type'] ?? $row['tipe'] ?? 'kelas')) ?: 'kelas',
                'iso_x' => (int) ($row['iso_x'] ?? 100),
                'iso_y' => (int) ($row['iso_y'] ?? 100),
                'iso_w' => (int) ($row['iso_w'] ?? 140),
                'iso_h' => (int) ($row['iso_h'] ?? 100),
                'latitude' => is_numeric($row['latitude'] ?? null) ? (float) $row['latitude'] : null,
                'longitude' => is_numeric($row['longitude'] ?? null) ? (float) $row['longitude'] : null,
                'radius_meters' => max(10, (int) ($row['radius_meters'] ?? 35)),
            ];

            $existing = Room::query()->where('code', $code)->first();
            if ($existing) {
                $existing->update($payload);
                $updated++;
            } else {
                Room::create($payload);
                $imported++;
            }
        }

        return compact('imported', 'updated', 'skipped', 'errors');
    }

    /**
     * @return list<array<string, string>>
     */
    private function readCsvRows(UploadedFile $file): array
    {
        $path = $file->getRealPath();
        if (! $path || ! is_readable($path)) {
            return [];
        }

        $content = file_get_contents($path);
        if ($content === false) {
            return [];
        }

        // Remove UTF-8 BOM if present
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
        $lines = preg_split('/\r\n|\r|\n/', trim($content)) ?: [];
        if (count($lines) < 2) {
            return [];
        }

        $delimiter = substr_count($lines[0], ';') > substr_count($lines[0], ',') ? ';' : ',';
        $headers = array_map(
            fn (?string $h): string => strtolower(trim((string) $h)),
            str_getcsv($lines[0], $delimiter)
        );

        $rows = [];
        for ($i = 1; $i < count($lines); $i++) {
            if (trim($lines[$i]) === '') {
                continue;
            }
            $values = str_getcsv($lines[$i], $delimiter);
            $assoc = [];
            foreach ($headers as $idx => $header) {
                if ($header !== '') {
                    $assoc[$header] = $values[$idx] ?? '';
                }
            }
            $rows[] = $assoc;
        }

        return $rows;
    }
}
