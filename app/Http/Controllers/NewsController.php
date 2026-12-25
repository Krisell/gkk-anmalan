<?php

namespace App\Http\Controllers;

use App\Firebase;
use App\Models\NewsItem;
use Illuminate\Http\Request;
use Inertia\Inertia;

class NewsController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/News', [
            'news' => null,
            'jwt' => Firebase::makeAdminJwt(),
        ]);
    }

    public function edit(NewsItem $news)
    {
        return Inertia::render('Admin/News', [
            'news' => $news,
            'jwt' => Firebase::makeAdminJwt(),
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
            'published_at_date' => $data['published_at_date'],
        ]);

        return redirect('/insidan');
    }

    public function destroy(NewsItem $news)
    {
        $news->delete();

        return redirect('/insidan');
    }
}
