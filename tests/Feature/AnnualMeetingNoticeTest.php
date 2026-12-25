<?php

use App\Models\AnnualMeeting;
use App\Models\Document;
use App\Models\DocumentFolder;

function meetingWithNotice(array $attributes = []): AnnualMeeting
{
    return AnnualMeeting::create([
        'year' => 2027,
        'date' => '2027-02-27',
        'time' => '10:00',
        'location' => 'Konferensrummet',
        'documents_location' => 'De publiceras på hemsidan.',
        ...$attributes,
    ]);
}

function publishNotice(array $attributes = [])
{
    $folder = DocumentFolder::factory()->create(['only_administrators' => false]);

    return test()->postJson('/admin/annual-meeting/2027/notice/publish', [
        'document_folder_id' => $folder->id,
        'name' => 'Kallelse till årsmöte 2027',
        ...$attributes,
    ]);
}

test('an admin can fill in the notice', function () {
    loginAdmin();
    AnnualMeeting::create(['year' => 2027, 'date' => '2027-02-27']);

    $this->putJson('/admin/annual-meeting/2027/notice', [
        'time' => '10:00',
        'location' => 'Konferensrummet',
        'documents_location' => 'på hemsidan',
        'matters' => [' Ändring av stadgarna ', '', null],
    ])
        ->assertOk()
        ->assertJsonPath('notice.complete', true)
        ->assertJsonPath('notice.published_at', null)
        ->assertJsonPath('notice.matters', ['Ändring av stadgarna']);
});

test('the notice has what the statutes require', function () {
    loginAdmin();
    meetingWithNotice(['matters' => ['Ändring av <b>stadgarna</b>']]);

    $this->get('/arsmote/2027/kallelse')
        ->assertOk()
        ->assertSee('lördag 27 februari 2027 kl. 10.00')
        ->assertSee('Konferensrummet')
        ->assertSee('Ändring av <b>stadgarna</b>')
        ->assertSee('Fråga om ansvarsfrihet för styrelsen')
        ->assertSeeInOrder(['tillgängliga senast den 20 februari 2027.', 'De publiceras på hemsidan.'])
        ->assertSee('styrelsen senast den 30 januari 2027')
        ->assertSee('27 december 2026')
        ->assertSee('Utkast.');
});

test('a published notice is listed under Dokument and open to everyone with the link', function () {
    loginAdmin();
    meetingWithNotice();

    publishNotice()->assertOk()->assertJsonPath('notice.published_at', now()->format('Y-m-d'));

    expect(Document::sole())
        ->name->toBe('Kallelse till årsmöte 2027')
        ->url->toBe('/arsmote/2027/kallelse');

    auth()->logout();
    $this->get('/arsmote/2027/kallelse')->assertOk()->assertDontSee('Utkast.')->assertDontSee('/admin/annual-meeting');
});

test('a draft is hidden from everyone but admins', function () {
    meetingWithNotice();

    $this->get('/arsmote/2027/kallelse')->assertNotFound();
    login();
    $this->get('/arsmote/2027/kallelse')->assertNotFound();
    $this->get('/arsmote/2028/kallelse')->assertNotFound();
});

test('a published notice and its date are locked until it is unpublished', function () {
    loginAdmin();
    meetingWithNotice();
    publishNotice()->assertOk();

    $notice = ['time' => '12:00', 'location' => 'Annanstans', 'documents_location' => 'på Discord', 'matters' => []];
    $this->putJson('/admin/annual-meeting/2027/notice', $notice)->assertConflict();
    $this->putJson('/admin/annual-meeting/2027', ['date' => '2027-02-20'])->assertConflict();
    publishNotice()->assertConflict();
    // Checking off tasks still works.
    $this->putJson('/admin/annual-meeting/2027/tasks/notice', ['completed' => true])->assertOk();

    $this->deleteJson('/admin/annual-meeting/2027/notice/publish')->assertOk()->assertJsonPath('notice.published_at', null);
    expect(Document::count())->toBe(0);
    $this->putJson('/admin/annual-meeting/2027/notice', $notice)->assertOk();
    $this->putJson('/admin/annual-meeting/2027', ['date' => '2027-02-20'])->assertOk();
});

test('the notice cant be published when incomplete or to a folder members cant see', function () {
    loginAdmin();
    $meeting = meetingWithNotice(['location' => null]);
    publishNotice()->assertUnprocessable();

    $meeting->update(['location' => 'Konferensrummet']);
    $hidden = DocumentFolder::factory()->create(['only_administrators' => true]);
    publishNotice(['document_folder_id' => $hidden->id])->assertJsonValidationErrors('document_folder_id');

    expect(Document::count())->toBe(0);
});

test('the link keeps working if the document is removed from Dokument', function () {
    loginAdmin();
    meetingWithNotice();
    publishNotice()->assertOk();

    $this->delete('/admin/documents/'.Document::sole()->id)->assertRedirect();

    auth()->logout();
    $this->get('/arsmote/2027/kallelse')->assertOk();
});

test('a non admin cant change or publish the notice', function () {
    meetingWithNotice();
    login();

    $this->putJson('/admin/annual-meeting/2027/notice', [])->assertUnauthorized();
    publishNotice()->assertUnauthorized();
    $this->deleteJson('/admin/annual-meeting/2027/notice/publish')->assertUnauthorized();
});
