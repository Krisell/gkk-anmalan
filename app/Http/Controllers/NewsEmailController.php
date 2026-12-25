<?php

namespace App\Http\Controllers;

use App\Mail\NewsMail;
use App\Models\NewsItem;
use App\Models\User;
use App\Services\MemberEmails;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;

class NewsEmailController extends Controller
{
    public function show(NewsItem $item)
    {
        return Inertia::render('Admin/NewsEmail', [
            'item' => $item,
        ]);
    }

    public function preview()
    {
        $item = new NewsItem([
            'body' => request('body'),
            'title' => request('title'),
        ]);

        return new NewsMail($item);
    }

    public function test()
    {
        $item = new NewsItem([
            'body' => request('body'),
            'title' => request('title'),
        ]);

        Mail::to(auth()->user())->send(new NewsMail($item));
    }

    public function recipients(NewsItem $item)
    {
        $users = User::whereNull('inactivated_at')
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get(['id', 'first_name', 'last_name', 'email']);

        return response()->json([
            'recipients' => MemberEmails::recipients($item, $users),
            'sent_count' => MemberEmails::sentAt($item)->count(),
        ]);
    }

    public function send(Request $request, NewsItem $item)
    {
        $data = $request->validate([
            'title' => 'required|string',
            'body' => 'required|string',
            // Without a list the email goes to everyone, so an empty one must not count as no list.
            'user_ids' => 'sometimes|required|array',
            'user_ids.*' => 'integer|exists:users,id',
        ]);

        $payload = new NewsItem([
            'id' => $item->id,
            'title' => $data['title'],
            'body' => $data['body'],
        ]);
        $payload->exists = true;

        $query = User::whereNull('inactivated_at');

        if (isset($data['user_ids'])) {
            $query->whereIn('id', $data['user_ids']);
        }

        return response()->json(MemberEmails::send($item, $query->get(), fn () => new NewsMail($payload)));
    }
}
