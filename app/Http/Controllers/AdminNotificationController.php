<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Notifications\PushMessage;
use App\Services\PushNotifications;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminNotificationController extends Controller
{
    /** What a notification from an admin can open. */
    private const PAGES = [
        '/insidan' => 'Start',
        '/competitions' => 'Tävlingsanmälan',
        '/events' => 'Funktionärsanmälan',
        '/member-documents' => 'Dokument',
        '/profile' => 'Profil',
    ];

    public function index()
    {
        return view('admin.notifications', [
            'sent' => $this->sent(),
            'members' => User::active()
                ->withExists('pushSubscriptions as has_notifications')
                ->orderBy('first_name')
                ->orderBy('last_name')
                ->get(['id', 'first_name', 'last_name']),
            'pages' => self::PAGES,
            'view' => 'admin-notifications',
        ]);
    }

    /** Sends it to the chosen members. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'user_ids' => 'required|array',
            'user_ids.*' => 'integer',
            'title' => 'required|string|max:100',
            'body' => 'required|string|max:300',
            'url' => ['required', Rule::in(\array_keys(self::PAGES))],
        ]);
        $members = User::active()->with('pushSubscriptions')->findMany($data['user_ids']);
        abort_if($members->isEmpty(), 404);

        ActivityLog::create([
            'performed_by' => $request->user()->id,
            'action' => 'notification-sent',
            'user_id' => $members->count() === 1 ? $members->sole()->id : null,
            'data' => $data['title'].($members->count() > 1 ? " ({$members->count()} medlemmar)" : ''),
        ]);

        $message = new PushMessage($data['title'], $data['body'], $data['url'], sender: $request->user());
        $devices = $this->withMoreTime(fn () => PushNotifications::sendToSeveral($members, $message));

        return [
            'members' => $members->count(),
            'on_devices' => $devices->filter()->count(),
            'devices' => $devices->sum(),
            'sent' => $this->sent(),
        ];
    }

    /**
     * It is sent to one device at a time, which can take longer than the 30 seconds that Octane gives a request.
     * Cloudflare waits for 100.
     *
     * @template T
     *
     * @param  Closure(): T  $send
     * @return T
     */
    private function withMoreTime(Closure $send)
    {
        $limit = (int) \ini_get('max_execution_time');

        if ($limit === 0) {
            return $send();
        }

        \set_time_limit(90);

        try {
            return $send();
        } finally {
            // The same process handles other requests after this one.
            \set_time_limit($limit);
        }
    }

    /** The members who got a message in the list, given the id of the notification to one of them. */
    public function members(string $id)
    {
        $notification = DatabaseNotification::findOrFail($id);

        $notifications = DatabaseNotification::where('data', $notification->getRawOriginal('data'))
            ->whereDate('created_at', $notification->created_at)
            ->get();
        $names = $this->names($notifications->pluck('notifiable_id'));

        return $notifications->toBase()->map(fn (DatabaseNotification $notification) => [
            'id' => $notification->id,
            'name' => $names[$notification->notifiable_id] ?? 'Borttaget konto',
            'read' => $notification->read(),
            'on_device' => $notification->getAttribute('devices') > 0,
        ])->sortBy('name')->values();
    }

    /** The same message to several members on the same day is one row. */
    private function sent()
    {
        $rows = DatabaseNotification::query()->toBase()
            ->select('data')
            // Postgres has no min() for uuid.
            ->selectRaw('min(cast(id as varchar(36))) as id')
            ->selectRaw('min(created_at) as sent_at')
            ->selectRaw('count(*) as members')
            ->selectRaw('count(read_at) as read_by')
            ->selectRaw('sum(case when devices > 0 then 1 else 0 end) as on_devices')
            ->selectRaw('min(notifiable_id) as member_id')
            ->groupBy('data', DB::raw('date(created_at)'))
            ->orderByDesc('sent_at')
            ->limit(200)
            ->get()
            ->map(fn (object $row) => [...(array) $row, ...\json_decode($row->data, true)]);

        $names = $this->names($rows->pluck('member_id')->merge($rows->pluck('sent_by'))->filter()->unique());

        return $rows->map(fn (array $row) => [
            'id' => $row['id'],
            'title' => $row['title'],
            'body' => $row['body'],
            'url' => $row['url'],
            'is_test' => $row['is_test'],
            'sent_at' => Carbon::parse($row['sent_at']),
            'sent_by' => $names[$row['sent_by']] ?? null,
            'member' => (int) $row['members'] === 1 ? ($names[$row['member_id']] ?? null) : null,
            'members' => (int) $row['members'],
            'read_by' => (int) $row['read_by'],
            'on_devices' => (int) $row['on_devices'],
        ]);
    }

    /**
     * The names of the members, by their ids.
     *
     * @return Collection<int, string>
     */
    private function names(Collection $ids): Collection
    {
        return User::whereKey($ids)
            ->get(['id', 'first_name', 'last_name'])
            ->toBase()
            ->mapWithKeys(fn (User $user) => [$user->id => $user->fullName()]);
    }
}
