<?php

use App\Models\Document;
use App\Models\DocumentFolder;
use Inertia\Testing\AssertableInertia;

test('test a not signed in user cant access documents', function () {
    $this->get('/member-documents')->assertRedirect();
});

test('a signed in user can see documents', function () {
    login();
    $document = Document::factory()->create();

    $this->get('/member-documents')->assertInertia(fn (AssertableInertia $page) => $page
        ->component('Member/Documents')
        ->has('folders', 1)
        ->where('folders.0.documents.0.id', $document->id));
});

test('a member cannot see administrators-only document folders', function () {
    login();

    $memberFolder = DocumentFolder::factory()->create(['only_administrators' => false]);
    $adminFolder = DocumentFolder::factory()->create(['only_administrators' => true]);

    expect(\array_column($this->get('/member-documents')->inertiaProps('folders'), 'id'))
        ->toContain($memberFolder->id)
        ->not->toContain($adminFolder->id);
});

test('an admin can see administrators-only document folders', function () {
    loginAdmin();

    $adminFolder = DocumentFolder::factory()->create(['only_administrators' => true]);

    expect(\array_column($this->get('/member-documents')->inertiaProps('folders'), 'id'))->toContain($adminFolder->id);
});

test('a non admin cant upload a document', function () {
    login();

    $this->post('/admin/documents', [
        'name' => 'MY DOCUMENT',
        'url' => 'https://my-url.com',
    ])->assertUnauthorized();

    $this->assertCount(0, Document::all());
});

test('an admin can upload a document', function () {
    loginAdmin();

    $folder = DocumentFolder::factory()->create();

    $this->post('/admin/documents', [
        'name' => 'MY DOCUMENT',
        'url' => 'https://my-url.com',
        'document_folder_id' => $folder->id,
    ])->assertRedirect();

    $this->assertCount(1, Document::all());
});

test('an admin can update a document', function () {
    loginAdmin();

    $document = Document::factory()->create();

    $this->post("/admin/documents/{$document->id}", [
        'name' => 'NEW NAME',
        'url' => 'https://new-url.com',
    ])->assertRedirect();

    $this->assertDatabaseHas('documents', [
        'name' => 'NEW NAME',
        'url' => 'https://new-url.com',
    ]);
});

test('an admin can delete a document', function () {
    loginAdmin();

    $document = Document::factory()->create();

    $this->delete("/admin/documents/{$document->id}")->assertRedirect();

    $this->assertCount(0, Document::all());
});
