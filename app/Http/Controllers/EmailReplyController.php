<?php

namespace App\Http\Controllers;

use App\Exceptions\NoEmailReply;
use App\Models\ActivityLog;
use App\Models\EmailReplyText;
use App\Services\EmailReplies;
use App\Support\MoreTime;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Drafts of replies to the emails that the club gets, and the texts that they are based on. */
class EmailReplyController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/EmailReplies', [
            'configured' => EmailReplies::isConfigured(),
            'initialTexts' => $this->texts(),
        ]);
    }

    public function draft(Request $request)
    {
        abort_unless(EmailReplies::isConfigured(), 503);

        $data = $request->validate([
            // Not "email", which LowercaseEmails makes lowercase.
            'message' => 'required|string|max:50000',
            'draft' => 'nullable|required_with:change|string|max:20000',
            'change' => 'nullable|required_with:draft|string|max:2000',
        ]);

        try {
            return MoreTime::run(fn () => EmailReplies::draft(
                $data['message'],
                $request->user()->first_name,
                $data['draft'] ?? null,
                $data['change'] ?? null,
            ));
        } catch (NoEmailReply $exception) {
            report($exception);
            abort(503);
        }
    }

    public function store(Request $request)
    {
        $text = EmailReplyText::create($this->validated($request));

        return $this->logged('email-reply-text-created', $text);
    }

    public function update(Request $request, EmailReplyText $text)
    {
        $text->update($this->validated($request));

        return $this->logged('email-reply-text-updated', $text);
    }

    public function destroy(EmailReplyText $text)
    {
        $text->delete();

        return $this->logged('email-reply-text-deleted', $text);
    }

    private function logged(string $action, EmailReplyText $text)
    {
        ActivityLog::create(['performed_by' => auth()->id(), 'action' => $action, 'data' => $text->title]);

        return $this->texts();
    }

    private function texts()
    {
        return EmailReplyText::orderBy('title')->get(['id', 'title', 'body']);
    }

    /** @return array{title: string, body: string} */
    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => 'required|string|max:255',
            'body' => 'required|string|max:20000',
        ]);
    }
}
