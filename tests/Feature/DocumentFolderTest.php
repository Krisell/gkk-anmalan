<?php

use App\Models\DocumentFolder;

test('a non admin cant create a folder', function () {
    login();

    $this->post('/admin/document-folders', [
        'name' => 'MY DOCUMENT',
        'order' => 1,
    ])->assertUnauthorized();

    $this->assertCount(0, DocumentFolder::all());
});

test('an admin can create a folder', function () {
    loginAdmin();

    $this->post('/admin/document-folders', [
        'name' => 'MY DOCUMENT',
        'order' => 1,
    ])->assertRedirect();

    $this->assertCount(1, DocumentFolder::all());
});

test('an admin can create an administrators-only folder', function () {
    loginAdmin();

    $this->post('/admin/document-folders', [
        'name' => 'Styrelsedokument',
        'order' => 1,
        'only_administrators' => true,
    ])->assertRedirect();

    $this->assertDatabaseHas('document_folders', [
        'name' => 'Styrelsedokument',
        'only_administrators' => true,
    ]);
});

test('an admin can update a folder', function () {
    loginAdmin();

    $folder = DocumentFolder::factory()->create();

    $this->post("/admin/document-folders/{$folder->id}", [
        'name' => 'NEW NAME',
        'order' => 27,
    ])->assertRedirect();

    $this->assertDatabaseHas('document_folders', [
        'name' => 'NEW NAME',
        'order' => 27,
    ]);
});

test('an admin can make a folder administrators-only', function () {
    loginAdmin();

    $folder = DocumentFolder::factory()->create(['only_administrators' => false]);

    $this->post("/admin/document-folders/{$folder->id}", [
        'name' => $folder->name,
        'order' => $folder->order,
        'only_administrators' => true,
    ])->assertRedirect();

    $this->assertDatabaseHas('document_folders', [
        'id' => $folder->id,
        'only_administrators' => true,
    ]);
});

test('an admin can delete a document', function () {
    loginAdmin();

    $folder = DocumentFolder::factory()->create();

    $this->withoutExceptionHandling();
    $this->delete("/admin/document-folders/{$folder->id}")->assertRedirect();

    $this->assertCount(0, DocumentFolder::all());
});
