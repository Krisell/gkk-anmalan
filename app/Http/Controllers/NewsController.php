<?php

namespace App\Http\Controllers;

use App\Models\NewsItem;
use Illuminate\Http\Request;

class NewsController extends Controller
{
    /** For the members, when they want to see more than the latest year. */
    public function older()
    {
        return NewsItem::forMembers()->older()->get();
    }

    public function index()
    {
        return view('admin.news');
    }

    public function edit(NewsItem $news)
    {
        return view('admin.news', [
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

        return NewsItem::create($data);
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
    }

    public function destroy(NewsItem $news)
    {
        $news->delete();
    }
}
