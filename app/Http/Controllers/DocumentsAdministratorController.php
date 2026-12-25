<?php

namespace App\Http\Controllers;

use App\Firebase;
use App\Models\Document;
use App\Models\DocumentFolder;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DocumentsAdministratorController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/Documents', [
            'folders' => DocumentFolder::with('documents')->get(),
            'jwt' => Firebase::makeAdminJwt(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required',
            'url' => 'required',
            'document_folder_id' => 'required',
        ]);

        Document::create($data);

        return back();
    }

    public function destroy(Document $document)
    {
        $document->delete();

        return back();
    }

    public function update(Document $document, Request $request)
    {
        $data = $request->validate([
            'name' => 'required',
            'url' => 'required',
        ]);

        $document->update($data);

        return back();
    }
}
