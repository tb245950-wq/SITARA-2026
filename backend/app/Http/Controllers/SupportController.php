<?php

namespace App\Http\Controllers;

use App\Security\Audit;
use App\Security\LocalDemo;
use App\Security\StaffSupport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

final class SupportController extends Controller
{
    private function protect(Request $request, bool $write = false): void
    {
        abort_unless(LocalDemo::enabled(), 404);
        $key = 'support:'.($write ? 'write:' : 'read:').hash('sha256', (string) $request->ip());
        abort_if(RateLimiter::tooManyAttempts($key, $write ? 30 : 180), 429);
        RateLimiter::hit($key, 60);
    }

    private function owner(Request $request): string
    {
        return hash_hmac('sha256', $request->session()->getId(), config('app.key'));
    }

    private function read(string $id): ?array
    {
        $value = Cache::store('local_staff')->get('support-thread:'.$id);

        return $value ? json_decode(Crypt::decryptString($value), true, flags: JSON_THROW_ON_ERROR) : null;
    }

    private function save(string $id, array $thread): void
    {
        Cache::store('local_staff')->put('support-thread:'.$id, Crypt::encryptString(json_encode($thread, JSON_THROW_ON_ERROR)), 3600);
    }

    public function status(Request $request)
    {
        $this->protect($request);

        return response()->json(['online' => StaffSupport::online()])->header('Cache-Control', 'no-store');
    }

    public function presence(Request $request)
    {
        $this->protect($request);
        abort_unless(LocalDemo::workspace($request->user()) === 'admin', 403);
        $data = $request->validate(['online' => ['required', 'boolean']]);
        StaffSupport::presence($request, $data['online']);

        return response()->noContent();
    }

    public function conversation(Request $request)
    {
        $this->protect($request);
        $thread = $this->read($request->session()->get('support_thread', 'none'));
        if (! $thread || ! hash_equals($thread['owner'], $this->owner($request))) {
            $thread = null;
        }

        return response()->json(['messages' => $thread['messages'] ?? [], 'online' => StaffSupport::online()])->header('Cache-Control', 'no-store');
    }

    public function send(Request $request)
    {
        $this->protect($request, true);
        $data = $request->validate(['message' => ['required', 'string', 'max:1000']]);
        abort_if(trim($data['message']) === '', 422);
        abort_unless(StaffSupport::online(), 409);
        $id = $request->session()->get('support_thread');
        $thread = $id ? $this->read($id) : null;
        if (! $thread || ! hash_equals($thread['owner'], $this->owner($request))) {
            $id = Str::random(40);
            $thread = ['owner' => $this->owner($request), 'messages' => []];
            $request->session()->put('support_thread', $id);
            $this->save($id, $thread);
        }
        $this->append($id, 'staff', trim($data['message']), $request->user()?->id);

        return response()->noContent();
    }

    private function append(string $id, string $sender, string $text, ?int $actor): void
    {
        Cache::store('local_staff')->lock('support-thread-lock:'.$id, 5)->block(2, function () use ($id, $sender, $text, $actor) {
            $thread = $this->read($id);
            abort_unless($thread, 404);
            abort_if(count($thread['messages']) >= 100, 429);
            Cache::store('local_staff')->lock('support-index:lock', 5)->block(2, function () use ($id, $sender, $text, $actor, $thread) {
                $ids = array_values(array_filter(Cache::store('local_staff')->get('support-index', []), fn ($item) => Cache::store('local_staff')->has('support-thread:'.$item)));
                if (! in_array($id, $ids, true)) {
                    abort_if(count($ids) >= 100, 429);
                    $ids[] = $id;
                }
                Audit::record($sender === 'admin' ? 'support_reply' : 'support_message', $actor);
                $thread['messages'][] = ['sender' => $sender, 'text' => $text, 'time' => now()->toIso8601String()];
                $this->save($id, $thread);
                Cache::store('local_staff')->put('support-index', $ids, 3600);
            });
        });
    }

    public function inbox(Request $request)
    {
        $this->protect($request);
        abort_unless(LocalDemo::workspace($request->user()) === 'admin', 403);
        $threads = [];
        foreach (Cache::store('local_staff')->get('support-index', []) as $id) {
            if ($thread = $this->read($id)) {
                $threads[] = ['id' => $id, 'messages' => $thread['messages']];
            }
        }

        return response()->json(['threads' => $threads])->header('Cache-Control', 'no-store');
    }

    public function reply(Request $request, string $id)
    {
        $this->protect($request, true);
        abort_unless(LocalDemo::workspace($request->user()) === 'admin', 403);
        $data = $request->validate(['message' => ['required', 'string', 'max:1000']]);
        abort_if(trim($data['message']) === '', 422);
        $this->append($id, 'admin', trim($data['message']), $request->user()->id);

        return response()->noContent();
    }
}
