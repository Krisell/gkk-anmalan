<?php

namespace App\Http\Controllers;

use App\Models\MeetingMinutes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * The adjuster (protokolljusteraren) reviews the minutes through a signed link, shared by an admin e.g. on Discord.
 * Like signing links, the link itself is the permission: no login is needed.
 */
class MeetingMinutesReviewController extends Controller
{
    public function show(Request $request, MeetingMinutes $minutes)
    {
        $adjuster = $this->adjuster($request, $minutes);
        $postUrl = fn (string $route) => $minutes->signedReviewUrl($route, $adjuster, now()->addHours(12));

        return view('minutes-review', [
            'minutes' => $minutes,
            'adjusterName' => $minutes->adjusters()[$adjuster] ?? null,
            'hasApproved' => filled($minutes->approvals[$adjuster] ?? null),
            'approveUrl' => $postUrl('minutes.review.approve'),
            'changesUrl' => $postUrl('minutes.review.changes'),
        ]);
    }

    public function approve(Request $request, MeetingMinutes $minutes)
    {
        $adjuster = $this->adjuster($request, $minutes);

        DB::transaction(function () use ($minutes, $adjuster) {
            // Locked, so that two adjusters approving at the same time both count.
            $minutes = MeetingMinutes::lockForUpdate()->findOrFail($minutes->id);
            $this->abortUnlessInReview($minutes);
            $minutes->approve($adjuster);
        });

        return redirect()->to($minutes->reviewUrl($adjuster));
    }

    public function requestChanges(Request $request, MeetingMinutes $minutes)
    {
        $this->abortUnlessInReview($minutes);
        $adjuster = $this->adjuster($request, $minutes);

        $data = $request->validate(['comment' => 'required|string|max:5000']);

        $minutes->update(['review_comment' => $data['comment']]);

        return redirect()->to($minutes->reviewUrl($adjuster));
    }

    /** Published minutes, for members, linked from Dokument. */
    public function published(MeetingMinutes $minutes)
    {
        abort_if($minutes->published_at === null, 404);

        $adminOnly = (bool) $minutes->document?->document_folder?->only_administrators;
        abort_if($adminOnly && ! \in_array(auth()->user()->role, ['admin', 'superadmin']), 404);

        return view('minutes-published', ['minutes' => $minutes]);
    }

    /** Which of the adjusters the link is for. It is part of what is signed, so it can't be changed. */
    private function adjuster(Request $request, MeetingMinutes $minutes): int
    {
        $adjuster = $request->integer('adjuster', 1);
        abort_unless(\array_key_exists($adjuster, $minutes->adjusters()) || $adjuster === 1, 404);

        return $adjuster;
    }

    private function abortUnlessInReview(MeetingMinutes $minutes): void
    {
        abort_unless(\in_array($minutes->status(), ['review', 'changes_requested']), 409, 'Protokollet väntar inte på justering.');
    }
}
