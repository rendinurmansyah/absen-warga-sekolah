<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MapStudioController extends Controller
{
    public function index(): View
    {
        $buildings = Building::query()
            ->with(['rooms' => fn ($q) => $q->orderBy('floor')->orderBy('code')])
            ->orderBy('code')
            ->get();

        return view('admin.map-studio', [
            'buildings' => $buildings,
            'referenceFloorplanUrl' => file_exists(public_path('images/denah-sekolah.png'))
                ? asset('images/denah-sekolah.png')
                : null,
        ]);
    }

    public function import(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'building_code' => ['required', 'string', 'max:30'],
            'building_name' => ['required', 'string', 'max:120'],
            'building_floors' => ['required', 'integer', 'min:1', 'max:10'],
            'building_iso_x' => ['nullable', 'integer', 'min:0', 'max:800'],
            'building_iso_y' => ['nullable', 'integer', 'min:0', 'max:800'],
            'building_iso_w' => ['nullable', 'integer', 'min:40', 'max:400'],
            'building_iso_h' => ['nullable', 'integer', 'min:40', 'max:400'],
            'rooms' => ['required', 'array', 'min:1'],
            'rooms.*.code' => ['required', 'string', 'max:30'],
            'rooms.*.name' => ['required', 'string', 'max:120'],
            'rooms.*.floor' => ['required', 'integer', 'min:1', 'max:10'],
            'rooms.*.type' => ['required', 'string', 'max:30'],
            'rooms.*.preset' => ['nullable', 'string', 'max:40'],
            'rooms.*.iso_x' => ['required', 'integer', 'min:0', 'max:800'],
            'rooms.*.iso_y' => ['required', 'integer', 'min:0', 'max:800'],
            'rooms.*.iso_w' => ['required', 'integer', 'min:30', 'max:400'],
            'rooms.*.iso_h' => ['required', 'integer', 'min:30', 'max:400'],
        ]);

        $building = Building::query()->where('code', $validated['building_code'])->first();
        if (! $building) {
            $building = Building::create([
                'code' => $validated['building_code'],
                'name' => $validated['building_name'],
                'floors' => $validated['building_floors'],
                'iso_x' => $validated['building_iso_x'] ?? 150,
                'iso_y' => $validated['building_iso_y'] ?? 150,
                'iso_w' => $validated['building_iso_w'] ?? 140,
                'iso_h' => $validated['building_iso_h'] ?? 110,
                'color' => '#2563eb',
                'radius_meters' => 70,
            ]);
        } else {
            $building->update([
                'name' => $validated['building_name'],
                'floors' => max((int) $building->floors, (int) $validated['building_floors']),
            ]);
        }

        $createdCount = 0;
        $updatedCount = 0;

        foreach ($validated['rooms'] as $item) {
            $floor = (int) $item['floor'];
            $color = match ($floor) {
                1 => '#0ea5e9',
                2 => '#eab308',
                3 => '#10b981',
                default => '#6366f1',
            };

            $payload = [
                'building_id' => $building->id,
                'floor' => $floor,
                'name' => $item['name'],
                'type' => $item['type'],
                'iso_x' => (int) $item['iso_x'],
                'iso_y' => (int) $item['iso_y'],
                'iso_w' => (int) $item['iso_w'],
                'iso_h' => (int) $item['iso_h'],
                'color' => $color,
                'props' => ! empty($item['preset']) ? ['preset' => $item['preset']] : null,
                'is_active' => true,
            ];

            $existing = Room::query()->where('code', $item['code'])->first();
            if ($existing) {
                $existing->update($payload);
                $updatedCount++;
            } else {
                Room::create(['code' => $item['code'], ...$payload]);
                $createdCount++;
            }
        }

        return response()->json([
            'success' => true,
            'message' => "Konversi berhasil disimpan ke {$building->name}: {$createdCount} ruangan baru, {$updatedCount} diperbarui.",
            'building_id' => $building->id,
        ]);
    }

    public function uploadFloorplan(Request $request): JsonResponse
    {
        $request->validate([
            'floorplan' => ['required', 'image', 'max:8192'],
        ]);

        $dir = public_path('images');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $request->file('floorplan')->move($dir, 'denah-sekolah.png');

        return response()->json([
            'success' => true,
            'url' => asset('images/denah-sekolah.png').'?v='.time(),
        ]);
    }
}
