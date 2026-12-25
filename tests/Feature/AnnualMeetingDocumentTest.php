<?php

use App\Models\AnnualMeeting;
use App\Models\Document;
use App\Models\DocumentFolder;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;

function publishedMeeting(array $attributes = []): AnnualMeeting
{
    return AnnualMeeting::create([
        'year' => today()->addMonth()->year,
        'date' => today()->addMonth()->format('Y-m-d'),
        'time' => '10:00',
        'location' => 'Konferensrummet',
        'documents_location' => 'På hemsidan.',
        'notice_published_at' => now(),
        ...$attributes,
    ]);
}

function addDocument(AnnualMeeting $meeting, array $attributes = [])
{
    return test()->postJson("/admin/annual-meeting/{$meeting->year}/documents", [
        'name' => 'Verksamhetsberättelse',
        'url' => 'https://example.com/berattelse.pdf',
        'document_folder_id' => DocumentFolder::factory()->create(['only_administrators' => false])->id,
        'task_key' => 'annual-report',
        ...$attributes,
    ]);
}

test('an uploaded document is listed under Dokument and on the meetings page, and checks off its task', function () {
    loginAdmin();
    $meeting = publishedMeeting();

    addDocument($meeting)
        ->assertOk()
        ->assertJsonPath('documents.0.name', 'Verksamhetsberättelse')
        ->assertJsonPath('documents.0.task_key', 'annual-report')
        ->assertJsonPath('tasks.0.key', 'annual-report');

    expect(Document::sole()->url)->toBe('https://example.com/berattelse.pdf');

    auth()->logout();
    $this->get("/arsmote/{$meeting->year}")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Site/AnnualMeeting')
            ->where('documents', [['name' => 'Verksamhetsberättelse', 'url' => 'https://example.com/berattelse.pdf']])
            ->where('noticeUrl', $meeting->noticeUrl()));
});

test('a document can be removed from the meeting, or from Dokument', function () {
    loginAdmin();
    $meeting = publishedMeeting();
    addDocument($meeting);
    $id = addDocument($meeting, ['name' => 'Rättelse'])->json('documents.1.id');

    $this->deleteJson("/admin/annual-meeting/{$meeting->year}/documents/{$id}")->assertOk()->assertJsonCount(1, 'documents');
    $this->delete('/admin/documents/'.Document::sole()->id)->assertRedirect();

    $this->get("/arsmote/{$meeting->year}")->assertInertia(fn (AssertableInertia $page) => $page->where('documents', []));
});

test('a document of another year cant be removed through a meeting', function () {
    loginAdmin();
    $meeting = publishedMeeting();
    AnnualMeeting::create(['year' => 2040]);
    $id = addDocument($meeting)->json('documents.0.id');

    $this->deleteJson("/admin/annual-meeting/2040/documents/{$id}")->assertNotFound();
    expect(Document::count())->toBe(1);
});

test('only web links and folders that members can see are accepted', function () {
    loginAdmin();
    $hidden = DocumentFolder::factory()->create(['only_administrators' => true]);

    addDocument(publishedMeeting(), ['url' => 'javascript:alert(1)', 'document_folder_id' => $hidden->id])
        ->assertJsonValidationErrors(['url', 'document_folder_id']);
});

test('the page is hidden from everyone but admins until the notice is published', function () {
    $meeting = publishedMeeting(['notice_published_at' => null]);

    $this->get("/arsmote/{$meeting->year}")->assertNotFound();
    login();
    $this->get("/arsmote/{$meeting->year}")->assertNotFound();
    loginAdmin();
    $this->get("/arsmote/{$meeting->year}")->assertOk();
});

test('a non admin cant add or remove documents', function () {
    $meeting = publishedMeeting();
    login();

    addDocument($meeting)->assertUnauthorized();
    $this->deleteJson("/admin/annual-meeting/{$meeting->year}/documents/1")->assertUnauthorized();
});

describe('the landing page', function () {
    test('shows the meeting from when the notice is published until the day it is held', function () {
        $meeting = publishedMeeting(['notice_published_at' => null]);
        $this->get('/')->assertOk()->assertDontSee('Läs kallelsen');

        $meeting->update(['notice_published_at' => now()]);
        $this->get('/')->assertSee("Årsmöte {$meeting->year}")->assertSee($meeting->when())->assertSee($meeting->noticeUrl());

        $this->travelTo($meeting->date->copy()->setTime(9, 0));
        $this->get('/')->assertSee('Läs kallelsen');

        $this->travelTo($meeting->date->copy()->addDay());
        $this->get('/')->assertDontSee('Läs kallelsen');
    });

    test('leaves the database alone once it has looked', function () {
        publishedMeeting();
        $this->get('/');

        DB::enableQueryLog();
        $this->get('/')->assertSee('Läs kallelsen');

        expect(DB::getQueryLog())->toBe([]);
    });
});
