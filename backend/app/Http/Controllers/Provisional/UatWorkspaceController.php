<?php

namespace App\Http\Controllers\Provisional;

use App\Foundation\Admin\TechnicalAccess;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class UatWorkspaceController extends Controller
{
    public function profile(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->is_active, 401);

        return response()->json(['data' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email,
            'roles' => TechnicalAccess::roles($user), 'synthetic_only' => true]]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->is_active, 401);
        $data = $request->validate(['name' => ['required', 'string', 'min:2', 'max:120'],
            'current_password' => ['required_with:new_password', 'string'],
            'new_password' => ['nullable', 'string', 'min:12', 'max:128', 'confirmed']]);
        if (isset($data['new_password'])) {
            abort_unless(Hash::check($data['current_password'], $user->password), 422, 'Current password is incorrect.');
        }
        $user->name = trim($data['name']);
        if (isset($data['new_password'])) {
            $user->password = Hash::make($data['new_password']);
        }
        $user->save();

        return response()->json(['data' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email]]);
    }

    public function settings(Request $request): JsonResponse
    {
        $actor = $this->admin($request);
        $row = DB::table('uat_settings')->where('setting_key', 'scheduling_policy')->first();
        $value = $row ? json_decode($row->setting_value, true, 512, JSON_THROW_ON_ERROR) : [
            'timezone' => 'Asia/Jakarta', 'start_time' => '09:00', 'end_time' => '17:00', 'duration_minutes' => 45,
            'buffer_minutes' => 15, 'workdays' => [1, 2, 3, 4, 5],
        ];

        return response()->json(['data' => $value, 'updated_by' => $row?->updated_by ?? $actor->id, 'synthetic_only' => true]);
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $actor = $this->admin($request);
        $data = $request->validate([
            'start_time' => ['required', 'date_format:H:i'], 'end_time' => ['required', 'date_format:H:i'],
            'duration_minutes' => ['required', 'integer', 'min:15', 'max:240'], 'buffer_minutes' => ['required', 'integer', 'min:0', 'max:60'],
            'workdays' => ['required', 'array', 'min:1', 'max:7'], 'workdays.*' => ['required', 'integer', 'between:1,7'],
        ]);
        abort_unless($data['start_time'] < $data['end_time'], 422, 'End time must be after start time.');
        $profileIds = DB::table('practitioner_profiles')->where('credential_reference', 'SYNTHETIC-UAT-ONLY')->pluck('id');
        DB::transaction(function () use ($data, $profileIds, $actor): void {
            $days = array_unique(array_map('intval', $data['workdays']));
            $startMinute = $this->minutes($data['start_time']);
            $endMinute = $this->minutes($data['end_time']);
            foreach ($profileIds as $profileId) {
                DB::table('uat_practitioner_availability')->where('practitioner_profile_id', $profileId)->whereNull('effective_to')->update([
                    'effective_to' => now()->subDay()->toDateString(), 'updated_at' => now(),
                ]);
                foreach ($days as $day) {
                    DB::table('uat_practitioner_availability')->insert([
                        'practitioner_profile_id' => $profileId, 'weekday' => $day, 'start_minute' => $startMinute,
                        'end_minute' => $endMinute, 'effective_from' => now()->toDateString(), 'is_active' => true,
                        'recorded_by' => $actor->id, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
            $value = ['timezone' => 'Asia/Jakarta', ...$data, 'workdays' => $days];
            DB::table('uat_settings')->updateOrInsert(['setting_key' => 'scheduling_policy'], [
                'setting_value' => json_encode($value, JSON_THROW_ON_ERROR), 'updated_by' => $actor->id,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        });

        return response()->json(['data' => ['timezone' => 'Asia/Jakarta', ...$data], 'synthetic_only' => true]);
    }

    public function notifications(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->is_active, 401);
        $preference = DB::table('uat_notification_preferences')->where('user_id', $user->id)->first();
        $enabled = $preference?->in_app_enabled ?? true;
        $categories = $this->notificationCategories($preference?->categories ?? null);
        $query = DB::table('administrative_session_history as h')->leftJoin('uat_notification_reads as r', function ($join) use ($user): void {
            $join->on('r.history_event_id', '=', 'h.id')->where('r.user_id', '=', $user->id);
        })->where('h.actor_id', $user->id);
        $this->applyNotificationCategories($query, $categories);
        $unreadCount = $enabled ? (clone $query)->whereNull('r.id')->count() : 0;
        $events = $enabled ? $query->orderByDesc('h.occurred_at')->limit(50)
            ->get(['h.id', 'h.event_type', 'h.result', 'h.occurred_at', 'r.read_at']) : collect();

        return response()->json(['data' => $events, 'unread_count' => $unreadCount,
            'preferences' => ['in_app_enabled' => (bool) $enabled, 'categories' => $categories, 'external_channels_enabled' => false],
            'synthetic_only' => true])->header('Cache-Control', 'no-store');
    }

    public function updateNotificationPreferences(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->is_active, 401);
        $data = $request->validate([
            'in_app_enabled' => ['sometimes', 'required', 'boolean'],
            'categories' => ['sometimes', 'required', 'array'],
            'categories.appointments' => ['sometimes', 'required', 'boolean'],
            'categories.clinical' => ['sometimes', 'required', 'boolean'],
            'categories.patients' => ['sometimes', 'required', 'boolean'],
            'categories.administration' => ['sometimes', 'required', 'boolean'],
        ]);
        abort_if(! array_key_exists('in_app_enabled', $data) && ! array_key_exists('categories', $data), 422,
            'At least one notification preference must be supplied.');
        $before = DB::table('uat_notification_preferences')->where('user_id', $user->id)->first();
        $categories = $this->notificationCategories($before?->categories ?? null);
        foreach (($data['categories'] ?? []) as $key => $value) {
            $categories[$key] = (bool) $value;
        }
        $enabled = (bool) ($data['in_app_enabled'] ?? $before?->in_app_enabled ?? true);
        $now = now();
        DB::table('uat_notification_preferences')->upsert([[
            'user_id' => $user->id, 'in_app_enabled' => $enabled,
            'categories' => json_encode($categories, JSON_THROW_ON_ERROR), 'created_at' => $now, 'updated_at' => $now,
        ]], ['user_id'], ['in_app_enabled', 'categories', 'updated_at']);

        return response()->json(['data' => ['in_app_enabled' => $enabled, 'categories' => $categories,
            'external_channels_enabled' => false, 'synthetic_only' => true]])->header('Cache-Control', 'no-store');
    }

    /** @return array{appointments: bool, clinical: bool, patients: bool, administration: bool} */
    private function notificationCategories(mixed $value): array
    {
        if (is_string($value)) {
            $value = json_decode($value, true);
        }
        $defaults = ['appointments' => true, 'clinical' => true, 'patients' => true, 'administration' => true];

        return array_replace($defaults, is_array($value) ? array_intersect_key($value, $defaults) : []);
    }

    private function applyNotificationCategories($query, array $categories): void
    {
        $patterns = [
            'appointments' => ['%appointment%', '%attendance%', '%schedule%', '%assignment%'],
            'clinical' => ['%clinical%', '%draft%', '%session%', '%document%', '%signature%', '%amend%'],
            'patients' => ['%patient%', '%registration%', '%guardian%', '%consent%'],
        ];
        $query->where(function ($scope) use ($categories, $patterns): void {
            foreach ($patterns as $category => $categoryPatterns) {
                if (! $categories[$category]) {
                    continue;
                }
                $scope->orWhere(function ($match) use ($categoryPatterns): void {
                    foreach ($categoryPatterns as $pattern) {
                        $match->orWhere('h.event_type', 'ilike', $pattern);
                    }
                });
            }
            if ($categories['administration']) {
                $allExcluded = array_merge(...array_values($patterns));
                $scope->orWhere(function ($other) use ($allExcluded): void {
                    foreach ($allExcluded as $pattern) {
                        $other->where('h.event_type', 'not ilike', $pattern);
                    }
                });
            }
        });
    }

    public function markNotificationRead(Request $request, int $historyEvent): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->is_active, 401);
        abort_unless(DB::table('administrative_session_history')->where('id', $historyEvent)->where('actor_id', $user->id)->exists(), 404);
        $now = now();
        DB::table('uat_notification_reads')->insertOrIgnore([
            'user_id' => $user->id, 'history_event_id' => $historyEvent, 'read_at' => $now,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $readAt = DB::table('uat_notification_reads')->where('user_id', $user->id)->where('history_event_id', $historyEvent)->value('read_at');

        return response()->json(['data' => ['history_event_id' => $historyEvent, 'read_at' => $readAt, 'synthetic_only' => true]])
            ->header('Cache-Control', 'no-store');
    }

    public function markAllNotificationsRead(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->is_active, 401);
        $now = now();
        $events = DB::table('administrative_session_history')->where('actor_id', $user->id)->pluck('id');
        $marked = 0;
        DB::transaction(function () use ($events, $user, $now, &$marked): void {
            foreach ($events as $eventId) {
                $marked += DB::table('uat_notification_reads')->insertOrIgnore([
                    'user_id' => $user->id, 'history_event_id' => $eventId, 'read_at' => $now,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        });

        return response()->json(['data' => ['marked_count' => $marked, 'synthetic_only' => true]])
            ->header('Cache-Control', 'no-store');
    }

    public function help(Request $request): JsonResponse
    {
        abort_unless($request->user()?->is_active, 401);

        return response()->json(['data' => [
            ['title' => 'Isolated UAT', 'body' => 'Data is synthetic and stored in a disposable local PostgreSQL sandbox. It is not shared staging.'],
            ['title' => 'Patient identifiers', 'body' => 'Use DEMO-UAT identifiers only. This environment does not issue official RM numbers.'],
            ['title' => 'Payments and reminders', 'body' => 'Payment rows are simulated only. Reminder previews are never sent to WhatsApp or another provider.'],
            ['title' => 'Clinical documents', 'body' => 'The UAT templates are synthetic. Signature actions only simulate a locked document lifecycle and are not professional or legal signatures. Do not use UAT drafts for care decisions.'],
        ], 'synthetic_only' => true]);
    }

    private function admin(Request $request): User
    {
        $user = $request->user();
        abort_unless($user && $user->is_active && in_array('admin_klinik', TechnicalAccess::roles($user), true)
            && TechnicalAccess::allows($user, 'patients.read'), 403);

        return $user;
    }

    private function minutes(string $time): int
    {
        [$hour, $minute] = array_map('intval', explode(':', $time));

        return ($hour * 60) + $minute;
    }
}
