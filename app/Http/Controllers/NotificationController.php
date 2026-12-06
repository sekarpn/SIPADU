<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class NotificationController extends Controller
{
    public function markRead(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user || !Schema::hasTable('user_notification_states')) {
            return response()->json(['ok' => false], 403);
        }

        $ids = collect($request->input('ids', []))
            ->filter(fn($id) => is_string($id) || is_numeric($id))
            ->map(fn($id) => trim((string) $id))
            ->filter()
            ->unique()
            ->values();

        $now = now();

        foreach ($ids as $notifId) {
            DB::table('user_notification_states')->updateOrInsert(
                [
                    'user_id' => $user->id,
                    'notification_id' => $notifId,
                ],
                [
                    'read_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }

        return response()->json(['ok' => true]);
    }

    public function delete(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user || !Schema::hasTable('user_notification_states')) {
            return response()->json(['ok' => false], 403);
        }

        $clearAll = (bool) $request->boolean('all', false);
        $ids = collect($request->input('ids', []))
            ->filter(fn($id) => is_string($id) || is_numeric($id))
            ->map(fn($id) => trim((string) $id))
            ->filter()
            ->unique()
            ->values();

        $now = now();

        if ($clearAll) {
            DB::table('user_notification_states')->updateOrInsert(
                [
                    'user_id' => $user->id,
                    'notification_id' => '__all__',
                ],
                [
                    'read_at' => $now,
                    'deleted_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }

        foreach ($ids as $notifId) {
            DB::table('user_notification_states')->updateOrInsert(
                [
                    'user_id' => $user->id,
                    'notification_id' => $notifId,
                ],
                [
                    'read_at' => $now,
                    'deleted_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }

        return response()->json(['ok' => true]);
    }
}
