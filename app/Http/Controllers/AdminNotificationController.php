<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Notifications\PushMessage;
use App\Services\PushNotifications;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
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

    /** To one member. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => 'required|integer',
            'title' => 'required|string|max:100',
            'body' => 'required|string|max:300',
            'url' => ['required', Rule::in(\array_keys(self::PAGES))],
        ]);
        $member = User::active()->findOrFail($data['user_id']);

        $devices = PushNotifications::send(
            $member,
            new PushMessage($data['title'], $data['body'], $data['url'], sender: $request->user()),
        );

        ActivityLog::create([
            'performed_by' => $request->user()->id,
            'action' => 'notification-sent',
            'user_id' => $member->id,
            'data' => $data['title'],
        ]);

        return ['devices' => $devices, 'sent' => $this->sent()];
    }

    /** The same message to several members on the same day is one row. */
    private function sent()
    {
        $rows = DatabaseNotification::query()->toBase()
            ->select('data')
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

        $names = User::whereKey($rows->pluck('member_id')->merge($rows->pluck('sent_by'))->filter()->unique())
            ->get(['id', 'first_name', 'last_name'])
            ->mapWithKeys(fn (User $user) => [$user->id => $user->fullName()]);

        return $rows->map(fn (array $row) => [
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
}
