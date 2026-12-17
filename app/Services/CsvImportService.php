<?php

namespace App\Services;

use App\Enums\EmploymentType;
use App\Enums\SchoolUnit;
use App\Enums\UserRole;
use App\Models\Building;
use App\Models\Room;
use App\Models\Schedule;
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
     * @return array{imported: int, updated: int, skipped: int, errors: list<string>}
     */
    public function importSchedules(UploadedFile $file, bool $replaceExisting = false): array
    {
        $rows = $this->readCsvRows($file);
        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        $usersByNip = User::query()
            ->whereNotNull('nip')
            ->get()
            ->keyBy(fn (User $u): string => strtolower(trim((string) $u->nip)));
        $usersByName = User::query()
            ->get()
            ->keyBy(fn (User $u): string => mb_strtolower(trim($u->name)));

        $roomsByCode = Room::query()
            ->get()
            ->keyBy(fn (Room $r): string => strtolower(trim($r->code)));
        $roomsByName = Room::query()
            ->get()
            ->keyBy(fn (Room $r): string => mb_strtolower(trim($r->name)));

        $parsedPayloads = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2;

            $nip = strtolower(trim((string) ($row['nuptk'] ?? $row['nip'] ?? '')));
            $teacherName = mb_strtolower(trim((string) ($row['nama_guru'] ?? $row['guru'] ?? $row['teacher_name'] ?? $row['name'] ?? '')));

            $user = ($nip !== '' ? $usersByNip->get($nip) : null)
                ?? ($teacherName !== '' ? $usersByName->get($teacherName) : null);

            if (! $user) {
                $skipped++;
                $errors[] = "Baris {$line}: Guru tidak ditemukan (nuptk/nama_guru tidak cocok).";

                continue;
            }

            $roomCode = strtolower(trim((string) ($row['kode_ruangan'] ?? $row['room_code'] ?? $row['room'] ?? '')));
            $roomName = mb_strtolower(trim((string) ($row['nama_ruangan'] ?? $row['ruangan'] ?? '')));

            $room = ($roomCode !== '' ? $roomsByCode->get($roomCode) : null)
                ?? ($roomName !== '' ? $roomsByName->get($roomName) : null)
                ?? ($roomCode !== '' ? $roomsByName->get($roomCode) : null);

            if (! $room) {
                $skipped++;
                $errors[] = "Baris {$line}: Ruangan tidak ditemukan (kode_ruangan/nama_ruangan tidak cocok).";

                continue;
            }

            $dayOfWeek = $this->parseDayOfWeek($row['hari'] ?? $row['day_of_week'] ?? $row['day'] ?? '');
            if ($dayOfWeek === null) {
                $skipped++;
                $errors[] = "Baris {$line}: Hari tidak valid (isi Senin-Minggu atau 1-7).";

                continue;
            }

            $startTime = $this->normalizeTimeString($row['jam_mulai'] ?? $row['start_time'] ?? $row['mulai'] ?? '');
            $endTime = $this->normalizeTimeString($row['jam_selesai'] ?? $row['end_time'] ?? $row['selesai'] ?? '');

            if ($startTime === null || $endTime === null || $endTime <= $startTime) {
                $skipped++;
                $errors[] = "Baris {$line}: Jam mulai/selesai tidak valid atau jam selesai <= jam mulai.";

                continue;
            }

            $subjectName = trim((string) ($row['mapel'] ?? $row['subject_name'] ?? $row['subject'] ?? $row['mata_pelajaran'] ?? ''));
            $className = trim((string) ($row['kelas'] ?? $row['class_name'] ?? $row['class'] ?? $row['rombel'] ?? ''));

            if ($subjectName === '' || $className === '') {
                $skipped++;
                $errors[] = "Baris {$line}: Kolom mapel dan kelas wajib diisi.";

                continue;
            }

            $notes = trim((string) ($row['catatan'] ?? $row['notes'] ?? $row['keterangan'] ?? '')) ?: null;

            $parsedPayloads[] = [
                'user_id' => $user->id,
                'room_id' => $room->id,
                'day_of_week' => $dayOfWeek,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'subject_name' => $subjectName,
                'class_name' => $className,
                'notes' => $notes,
            ];
        }

        if ($replaceExisting && $parsedPayloads !== []) {
            $userIds = array_values(array_unique(array_column($parsedPayloads, 'user_id')));
            Schedule::query()->whereIn('user_id', $userIds)->delete();
        }

        foreach ($parsedPayloads as $payload) {
            $existing = Schedule::query()
                ->where('user_id', $payload['user_id'])
                ->where('day_of_week', $payload['day_of_week'])
                ->where('start_time', $payload['start_time'])
                ->first();

            if ($existing) {
                $existing->update($payload);
                $updated++;
            } else {
                Schedule::create($payload);
                $imported++;
            }
        }

        return compact('imported', 'updated', 'skipped', 'errors');
    }

    public function scheduleTemplateCsv(): string
    {
        return "nuptk,nama_guru,kode_ruangan,hari,jam_mulai,jam_selesai,mapel,kelas,catatan\n"
            ."198501012010011001,Siti Aminah S.Pd,G2.3.1,Senin,07:30,09:00,Matematika,X MP 1,Jam ke 1-2\n"
            ."198501012010011001,Siti Aminah S.Pd,G6.1.1,Selasa,09:30,11:00,Matematika,XI MP 1,\n";
    }

    private function parseDayOfWeek(?string $raw): ?int
    {
        $val = strtolower(trim((string) $raw));
        if ($val === '') {
            return null;
        }

        if (ctype_digit($val)) {
            $num = (int) $val;

            return ($num >= 1 && $num <= 7) ? $num : null;
        }

        $normalized = str_replace("'", '', $val);

        return match ($normalized) {
            'senin', 'monday', 'mon' => 1,
            'selasa', 'tuesday', 'tue' => 2,
            'rabu', 'wednesday', 'wed' => 3,
            'kamis', 'thursday', 'thu' => 4,
            'jumat', 'friday', 'fri' => 5,
            'sabtu', 'saturday', 'sat' => 6,
            'minggu', 'ahad', 'sunday', 'sun' => 7,
            default => null,
        };
    }

    private function normalizeTimeString(?string $raw): ?string
    {
        $val = str_replace('.', ':', trim((string) $raw));
        if (! preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', $val, $m)) {
            return null;
        }

        $hour = (int) $m[1];
        $minute = (int) $m[2];
        $second = isset($m[3]) ? (int) $m[3] : 0;

        if ($hour < 0 || $hour > 23 || $minute < 0 || $minute > 59 || $second < 0 || $second > 59) {
            return null;
        }

        return sprintf('%02d:%02d:%02d', $hour, $minute, $second);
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
