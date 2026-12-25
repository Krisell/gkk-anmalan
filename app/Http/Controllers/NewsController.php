<?php

namespace App\Http\Controllers;

use App\Models\NewsItem;
use Illuminate\Http\Request;
use Inertia\Inertia;

class NewsController extends Controller
{
    /** For the members, when they want to see more than the latest year. */
    public function older()
    {
        return NewsItem::forMembers()->older()->get();
    }

    public function index()
    {
        return Inertia::render('Admin/News', ['news' => null]);
    }

    public function edit(NewsItem $news)
    {
        return Inertia::render('Admin/News', [
            'news' => $news,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required',
            'body' => 'required',
            'published_at_date' => 'nullable',
        ]);

        if (empty($data['published_at_date'])) {
            $data['published_at_date'] = now()->format('Y-m-d');
        }

        NewsItem::create($data);

        return redirect('/insidan');
    }

    public function update(Request $request, NewsItem $news)
    {
        $data = $request->validate([
            'title' => 'required',
            'body' => 'required',
            'published_at_date' => 'nullable',
        ]);

        $news->update([
            'title' => $data['title'],
            'body' => $data['body'],
            // Without a date it would be the first in the list, however old it is.
            'published_at_date' => $data['published_at_date'] ?? $news->created_at->format('Y-m-d'),
        ]);

        return redirect('/insidan');
    }

    public function destroy(NewsItem $news)
    {
        $news->delete();

        return redirect('/insidan');
    }
}
