<?php

namespace App\Http\Controllers;

use App\Models\DocumentFolder;
use Illuminate\Http\Request;

class DocumentFolderController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required',
            'order' => 'required',
            'only_administrators' => 'sometimes|boolean',
        ]);

        DocumentFolder::create($data);

        return back();
    }

    public function update(DocumentFolder $folder, Request $request)
    {
        $data = $request->validate([
            'name' => 'required',
            'order' => 'required',
            'only_administrators' => 'sometimes|boolean',
        ]);

        $folder->update($data);

        // Dragging folders saves several at once, without showing the page again after each.
        return $request->expectsJson() ? response()->noContent() : back();
    }

    public function destroy(DocumentFolder $folder)
    {
        $folder->delete();

        return back();
    }
}
