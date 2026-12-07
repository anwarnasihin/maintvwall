<?php

namespace App\Http\Controllers;

use App\Models\Display;
use App\Models\group;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DisplayMonitoringController extends Controller
{
    /**
     * Menampilkan halaman monitoring Display.
     */
    public function index()
    {
        return view('DisplayMonitoring.index');
    }

    /**
     * Mengambil status seluruh perangkat Display
     * beserta seluruh Group yang tersedia.
     */
    public function status(Request $request)
    {
        $now = now();
        $offlineThreshold = 90;

        // Ambil seluruh Group yang tidak dihapus (soft delete).
        $availableGroups = group::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(function ($group) {
                return [
                    'id' => $group->id,
                    'name' => $group->name,
                ];
            })
            ->values();

        $displays = Display::with(['groups', 'activeGroup'])
            ->orderBy('display_name')
            ->get()
            ->map(function ($display) use ($now, $offlineThreshold) {

                if (!$display->is_enabled) {
                    $status = 'disabled';
                } elseif (
                    $display->last_seen_at &&
                    $display->last_seen_at->lte($now) &&
                    $display->last_seen_at->diffInSeconds($now) <= $offlineThreshold
                ) {
                    $status = 'online';
                } else {
                    $status = 'offline';
                }

                return [
                    'id' => $display->id,
                    'display_code' => $display->display_code,
                    'display_name' => $display->display_name,
                    'hostname' => $display->hostname,
                    'ip_address' => $display->ip_address,

                    'status' => $status,
                    'is_enabled' => $display->is_enabled,

                    'last_seen_at' => $display->last_seen_at?->toIso8601String(),
                    'last_sync_at' => $display->last_sync_at?->toIso8601String(),
                    'last_sync_version' => $display->last_sync_version,
                    'agent_version' => $display->agent_version,

                    // Relasi penugasan lama tetap ditampilkan.
                    'groups' => $display->groups->map(function ($group) {
                        return [
                            'id' => $group->id,
                            'name' => $group->name,
                        ];
                    })->values(),

                    // Group yang sedang aktif.
                    'active_group' => $display->activeGroup
                        ? [
                            'id' => $display->activeGroup->id,
                            'name' => $display->activeGroup->name,
                        ]
                        : null,
                ];
            });

        return response()->json([
            'success' => true,
            'server_time' => $now->toIso8601String(),
            'offline_threshold_seconds' => $offlineThreshold,

            'summary' => [
                'total' => $displays->count(),
                'online' => $displays->where('status', 'online')->count(),
                'offline' => $displays->where('status', 'offline')->count(),
                'disabled' => $displays->where('status', 'disabled')->count(),
            ],

            // Daftar seluruh Group untuk dropdown Dashboard.
            'available_groups' => $availableGroups,

            'displays' => $displays->values(),
        ]);
    }

    /**
     * Mendaftarkan perangkat Display baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'display_name' => 'required|string|max:150',
            'group_ids' => 'required|array|min:1',
            'group_ids.*' => 'required|integer|distinct',
            'active_group_id' => 'required|integer',
        ]);

        $groupIds = array_map('intval', $validated['group_ids']);

        $groups = group::query()
            ->whereIn('id', $groupIds)
            ->get();

        if ($groups->count() !== count($groupIds)) {
            return response()->json([
                'success' => false,
                'message' => 'Ada Group yang tidak ditemukan atau sudah dihapus.',
            ], 422);
        }

        if (!in_array((int) $validated['active_group_id'], $groupIds, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Active Group harus termasuk Group yang ditugaskan.',
            ], 422);
        }

        $plainToken = bin2hex(random_bytes(32));

        do {
            $displayCode = 'DISPLAY-' . strtoupper(bin2hex(random_bytes(4)));
        } while (Display::where('display_code', $displayCode)->exists());

        $display = DB::transaction(function () use (
            $validated,
            $groupIds,
            $plainToken,
            $displayCode
        ) {
            $display = Display::create([
                'display_code' => $displayCode,
                'display_name' => $validated['display_name'],
                'api_token_hash' => hash('sha256', $plainToken),
                'active_group_id' => (int) $validated['active_group_id'],
                'is_enabled' => true,
            ]);

            $display->groups()->attach($groupIds);

            return $display;
        });

        return response()->json([
            'success' => true,
            'message' => 'Display berhasil didaftarkan.',
            'display' => [
                'id' => $display->id,
                'display_code' => $display->display_code,
                'display_name' => $display->display_name,
                'active_group_id' => $display->active_group_id,
            ],
            'api_token' => $plainToken,
        ], 201);
    }

    /**
     * Mengganti Group aktif pada perangkat Display.
     */
    public function changeActiveGroup(Request $request, Display $display)
    {
        $validated = $request->validate([
            'group_id' => 'required|integer',
        ]);

        // Group harus tersedia dan tidak dalam kondisi soft deleted.
        $selectedGroup = $display->groups()
            ->where('groups.id', $validated['group_id'])
            ->first();

        if (!$selectedGroup) {
            return response()->json([
                'success' => false,
                'message' => 'Group tidak ditemukan atau belum ditugaskan ke Display ini.',
            ], 422);
        }

        // Simpan pilihan Group aktif.
        $display->active_group_id = $selectedGroup->id;
        $display->save();

        return response()->json([
            'success' => true,
            'message' => 'Group aktif berhasil diperbarui.',
            'active_group' => [
                'id' => $selectedGroup->id,
                'name' => $selectedGroup->name,
            ],
        ]);
    }
    /**
     * Memperbarui Group yang ditugaskan ke perangkat Display.
     */
    public function updateGroups(Request $request, Display $display)
    {
        $validated = $request->validate([
            'group_ids' => 'required|array|min:1',
            'group_ids.*' => 'required|integer|distinct',
        ]);

        $groupIds = array_map('intval', $validated['group_ids']);

        $result = DB::transaction(function () use ($display, $groupIds) {

            // Kunci data Display selama proses perubahan.
            $lockedDisplay = Display::whereKey($display->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Pastikan semua Group tersedia dan tidak dihapus.
            $groups = group::query()
                ->whereIn('id', $groupIds)
                ->get();

            if ($groups->count() !== count($groupIds)) {
                return [
                    'success' => false,
                    'message' => 'Ada Group yang tidak ditemukan atau sudah dihapus.',
                ];
            }

            // Group aktif wajib tetap ditugaskan.
            if (
                $lockedDisplay->active_group_id &&
                !in_array((int) $lockedDisplay->active_group_id, $groupIds, true)
            ) {
                return [
                    'success' => false,
                    'message' => 'Group aktif harus tetap termasuk dalam daftar Group yang ditugaskan.',
                ];
            }

            // Perbarui penugasan tanpa mengubah Group aktif.
            $lockedDisplay->groups()->sync($groupIds);

            return [
                'success' => true,
                'message' => 'Penugasan Group berhasil diperbarui.',
            ];
        });

        return response()->json($result, $result['success'] ? 200 : 422);
    }

    /**
     * Memperbarui nama Display tanpa mengganti API Token.
     */
    public function update(Request $request, Display $display)
    {
        $validated = $request->validate([
            'display_name' => 'required|string|max:150',
        ]);

        $display->display_name = $validated['display_name'];
        $display->save();

        return response()->json([
            'success' => true,
            'message' => 'Nama Display berhasil diperbarui.',
        ]);
    }

    /**
     * Menghapus Display dan seluruh relasi Group-nya.
     */
    public function destroy(Display $display)
    {
        DB::transaction(function () use ($display) {
            $display->groups()->detach();
            $display->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Display berhasil dihapus. Token lama tidak berlaku lagi.',
        ]);
    }

}
