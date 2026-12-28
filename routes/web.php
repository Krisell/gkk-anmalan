<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AdminCleaningController;
use App\Http\Controllers\AdminCreateAccountsController;
use App\Http\Controllers\AdminNotificationController;
use App\Http\Controllers\AdminPaymentsController;
use App\Http\Controllers\AdminPaymentToolsController;
use App\Http\Controllers\AdminSlideshowController;
use App\Http\Controllers\AnnualMeetingController;
use App\Http\Controllers\AnnualMeetingDocumentController;
use App\Http\Controllers\AnnualMeetingNoticeController;
use App\Http\Controllers\Auth\StaySignedInController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BoardMemberController;
use App\Http\Controllers\CleaningController;
use App\Http\Controllers\CompetitionAdminTaskController;
use App\Http\Controllers\CompetitionController;
use App\Http\Controllers\CompetitionRegistrationController;
use App\Http\Controllers\DevController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DocumentFolderController;
use App\Http\Controllers\DocumentsAdministratorController;
use App\Http\Controllers\EmailReplyController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventRegistrationController;
use App\Http\Controllers\FirebaseTokenController;
use App\Http\Controllers\FortnoxIntegrationController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LagSMController;
use App\Http\Controllers\LicenseAdminController;
use App\Http\Controllers\LiveControlController;
use App\Http\Controllers\LiveOverlayController;
use App\Http\Controllers\MeetingMinutesController;
use App\Http\Controllers\MeetingMinutesReviewController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\NewsEmailController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProvaPaController;
use App\Http\Controllers\ProvaPaRegistrationAdminController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\RankingController;
use App\Http\Controllers\RecordsController;
use App\Http\Controllers\RegistrationEmailController;
use App\Http\Controllers\ResultsController;
use App\Http\Controllers\SignAgreementsController;
use App\Http\Controllers\SignatureController;
use App\Http\Controllers\SignatureRequestAdminController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SlideshowController;
use App\Http\Controllers\ViewAsMemberController;
use App\Http\Controllers\YearPlanController;
use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\EnsureAgreementsAreSignedMiddleware;
use App\Http\Middleware\GrantedUserMiddleware;
use App\Http\Middleware\SuperadminMiddleware;
use App\Models\CleaningPeriod;
use App\Support\PageHead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Auth::routes();

Route::get('/!', [HomeController::class, 'exclamation']);
Route::get('/', [HomeController::class, 'index']);
Route::get('/sitemap.xml', [SitemapController::class, 'index']);

Route::redirect('/musik', '/musikhjalpen');
Route::get('/dm2025', [HomeController::class, 'dm2025']);
Route::get('/dm2026', [HomeController::class, 'dm2026']);
Route::get('/dm2026/inbjudan.pdf', [HomeController::class, 'dmInvitation']);
Route::get('/gm2024', [HomeController::class, 'gm2024']);

Route::get('/styrkelyft', [HomeController::class, 'powerlifting']);
Route::get('/gkk', [HomeController::class, 'about']);
Route::get('/medlem', [HomeController::class, 'member']);
Route::redirect('/member', '/medlem');
Route::get('/dokument', [HomeController::class, 'documents']);
Route::get('/traning', [HomeController::class, 'training']);
Route::redirect('/traningsprogram', '/traning');
// The annual meeting's documents and notice, open to everyone with the link once it is published.
Route::get('/arsmote/{year}', [AnnualMeetingDocumentController::class, 'index'])->where('year', '20\d\d');
Route::get('/arsmote/{year}/kallelse', [AnnualMeetingNoticeController::class, 'show'])->where('year', '20\d\d');
Route::get('/prova-pa', [ProvaPaController::class, 'show']);
Route::post('/prova-pa', [ProvaPaController::class, 'register'])->middleware('throttle:10,1');
// Links and printable signs for the competition secretaries.
Route::get('/sek', fn () => Inertia::render('Screens/Secretariat', ['head' => PageHead::make(noindex: true)]));
Route::get('/app', fn (Request $request) => Inertia::render('Site/InstallApp', [
    'firstName' => $request->user()?->first_name,
    'head' => PageHead::make('Installera appen', 'Så lägger du GKK på mobilens hemskärm, på iPhone och Android'),
]));
// Signs in and comes back to the page.
Route::redirect('/app/login', '/app')->middleware('auth');

Route::controller(LagSMController::class)->group(function () {
    Route::get('/lag-sm', 'index');
    Route::get('/lagsm', 'index');
});

Route::prefix('insidan')->middleware(EnsureAgreementsAreSignedMiddleware::class)->group(function () {
    Route::get('/', [HomeController::class, 'inside']);
});

Route::prefix('api')->middleware(['auth', EnsureAgreementsAreSignedMiddleware::class])->group(function () {
    Route::get('/ranking/points', [RankingController::class, 'getPointsRanking']);
});

Route::get('/sign-agreements', [SignAgreementsController::class, 'index'])->middleware('auth');
Route::post('/sign-agreements/postpone', [SignAgreementsController::class, 'postpone'])->middleware('auth');
Route::post('/sign-agreements/{agreement}', [SignAgreementsController::class, 'store'])->middleware('auth');
Route::inertia('/inactivated', 'Member/Inactivated')->name('inactivated');

Route::prefix('klubbrekord')->group(function () {
    Route::get('/', [RecordsController::class, 'index']);
});

Route::prefix('auth/google')->controller(AuthController::class)->group(function () {
    Route::get('/', 'redirectToGoogle');
    Route::view('/callback', 'auth.google-callback')->name('google.callback');
    Route::post('/', 'google');
});

Route::middleware('auth')->group(function () {
    Route::post('/app/stay-signed-in', StaySignedInController::class);
    Route::delete('/impersonate', [ImpersonationController::class, 'delete']);
    Route::delete('/view-as-member', [ViewAsMemberController::class, 'delete']);

    Route::prefix('admin')->middleware(SuperadminMiddleware::class)->group(function () {
        Route::post('/accounts/promote/{user}', [AccountController::class, 'promote']);
        Route::post('/accounts/demote/{user}', [AccountController::class, 'demote']);

        Route::prefix('dev')->group(function () {
            Route::get('/phpinfo', [DevController::class, 'phpinfo']);
            Route::get('/opcache', [DevController::class, 'opcache']);
        });
    });

    Route::middleware(GrantedUserMiddleware::class)->group(function () {
        Route::get('/points', [RankingController::class, 'index']);
        Route::get('/news/older', [NewsController::class, 'older']);

        Route::prefix('cleaning')->controller(CleaningController::class)->group(function () {
            Route::get('/', 'index')->middleware(EnsureAgreementsAreSignedMiddleware::class);
            Route::post('/periods/{period}/pick', 'pick');
            Route::delete('/pick', 'removePick');
            Route::post('/periods/{period}/tasks/{task}', 'tickOff')->whereIn('task', \array_keys(CleaningPeriod::TASKS));
            Route::delete('/periods/{period}/tasks/{task}', 'untick')->whereIn('task', \array_keys(CleaningPeriod::TASKS));
        });

        Route::prefix('notifications')->controller(NotificationController::class)->group(function () {
            Route::get('/', 'index')->middleware(EnsureAgreementsAreSignedMiddleware::class);
            Route::get('/unread', 'unread');
            Route::post('/page-shown', 'pageShown');
            Route::get('/{id}', 'open')->whereUuid('id');
        });

        Route::prefix('push-subscriptions')->controller(PushSubscriptionController::class)->group(function () {
            Route::post('/', 'store');
            Route::delete('/', 'destroy');
            Route::get('/messages', 'messages');
            Route::post('/test', 'test')->middleware('throttle:10,1');
        });

        Route::prefix('member-documents')->group(function () {
            Route::get('/', [DocumentController::class, 'index'])->middleware(EnsureAgreementsAreSignedMiddleware::class);
            Route::get('/minutes/{minutes}', [MeetingMinutesReviewController::class, 'published']);
        });

        Route::prefix('events')->group(function () {
            Route::get('/', [EventController::class, 'index'])->middleware(EnsureAgreementsAreSignedMiddleware::class);
            Route::get('{event}', [EventController::class, 'show']);
            Route::post('{event}/registrations', [EventRegistrationController::class, 'store']);
            Route::post('{event}/registrations/{registration}', [EventRegistrationController::class, 'update']);
        });

        Route::prefix('competitions')->group(function () {
            Route::get('/', [CompetitionController::class, 'index'])->middleware(EnsureAgreementsAreSignedMiddleware::class);
            Route::get('{competition}', [CompetitionController::class, 'show']);
            Route::post('{competition}/registrations', [CompetitionRegistrationController::class, 'store']);
            Route::post('{competition}/registrations/{registration}', [CompetitionRegistrationController::class, 'update']);
        });
    });

    Route::prefix('profile')->middleware(EnsureAgreementsAreSignedMiddleware::class)->group(function () {
        Route::get('/', [ProfileController::class, 'index']);
        Route::post('/name', [ProfileController::class, 'updateName']);
        Route::post('/email', [ProfileController::class, 'updateEmail']);
        Route::post('/password', [ProfileController::class, 'updatePassword']);
    });

    Route::patch('/payments/{payment}', [PaymentController::class, 'update']);
});

Route::prefix('admin')->middleware(['auth', AdminMiddleware::class])->group(function () {
    Route::post('/impersonate/{userOrId}', [ImpersonationController::class, 'store']);
    Route::post('/view-as-member', [ViewAsMemberController::class, 'store']);
    Route::get('/firebase-token', [FirebaseTokenController::class, 'show']);

    Route::patch('/competition-tasks/{task}', [CompetitionAdminTaskController::class, 'update']);
    Route::prefix('accounts')->group(function () {
        Route::post('/inactivate/{user}', [AccountController::class, 'inactivate']);
        Route::post('/reactivate/{user}', [AccountController::class, 'reactivate']);
        Route::post('/', [AdminCreateAccountsController::class, 'store']);
    });

    Route::prefix('licenses/{user}/{year}')->group(function () {
        Route::post('/', [LicenseAdminController::class, 'store']);
    });

    Route::prefix('events')->controller(EventController::class)->group(function () {
        Route::get('/{event}', 'admin');
        Route::get('/', 'adminIndex');
        Route::post('/', 'store');
        Route::patch('/{event}', 'update');
        Route::delete('/{event}', 'destroy');

        Route::post('/{event}/registrations/', 'add');
    });

    Route::prefix('competitions')->controller(CompetitionController::class)->group(function () {
        Route::get('/{competition}', 'admin');
        Route::get('/', 'adminIndex');
        Route::post('/', 'store');
        Route::patch('/{competition}', 'update');
        Route::delete('/{competition}', 'destroy');

        Route::post('/{competition}/registrations/', 'add');
    });

    // The email to members about an event or a competition. It is previewed and tested through /admin/news/email.
    Route::prefix('{type}/{id}/email')
        ->controller(RegistrationEmailController::class)
        ->whereIn('type', ['events', 'competitions'])
        ->whereNumber('id')
        ->group(function () {
            Route::get('/', 'show');
            Route::get('/recipients', 'recipients');
            Route::post('/send', 'send');
        });

    Route::prefix('cleaning')->controller(AdminCleaningController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/picks', 'openPicks');
        Route::post('/draft', 'randomize');
        Route::post('/draft/rest', 'randomizeRest');
        Route::delete('/draft', 'destroyDraft');
        Route::post('/activate', 'activate');
        Route::delete('/active', 'deactivate');
        Route::post('/periods/{period}/cleaners/{user}', 'addCleaner');
        Route::delete('/periods/{period}/cleaners/{user}', 'removeCleaner');
        Route::patch('/members/{user}', 'updateMember');
        Route::post('/test-reminder', 'testReminder');
    });

    Route::prefix('accounts')->group(function () {
        Route::get('', [AccountController::class, 'index']);
        Route::get('/{user}/logins', [AccountController::class, 'logins']);
        Route::post('/{user}/grant', [AccountController::class, 'grant']);
        Route::delete('/{user}/grant', [AccountController::class, 'destroyUngranted']);
        Route::patch('/{user}/competition-permission', [AccountController::class, 'updateCompetitionPermission']);
        Route::patch('/{user}/ren-vinnare-education', [AccountController::class, 'updateRenVinnareEducation']);
        Route::patch('/{user}/background-check', [AccountController::class, 'updateBackgroundCheck']);
    });

    Route::prefix('payments')->group(function () {
        Route::get('/', [AdminPaymentsController::class, 'index']);
    });

    Route::get('/activity-logs', [ActivityLogController::class, 'index']);
    Route::get('/notifications', [AdminNotificationController::class, 'index']);
    Route::post('/notifications', [AdminNotificationController::class, 'store']);
    Route::get('/notifications/{id}/members', [AdminNotificationController::class, 'members'])->whereUuid('id');

    Route::prefix('slideshow')->controller(AdminSlideshowController::class)->group(function () {
        Route::get('/', 'index');
        // The live control was a page of its own before it joined the slideshow's page.
        Route::redirect('live', '/admin/slideshow');
    });

    Route::prefix('news')->group(function () {
        Route::get('/', [NewsController::class, 'index']);
        Route::get('/{news}', [NewsController::class, 'edit']);
        Route::post('/', [NewsController::class, 'store']);
        Route::post('/{news}', [NewsController::class, 'update']);
        Route::delete('/{news}', [NewsController::class, 'destroy']);

        Route::prefix('email')->group(function () {
            Route::post('/preview', [NewsEmailController::class, 'preview']);
            Route::post('/test', [NewsEmailController::class, 'test']);
            Route::get('/{item}', [NewsEmailController::class, 'show']);
            Route::get('/{item}/recipients', [NewsEmailController::class, 'recipients']);
            Route::post('/{item}/send', [NewsEmailController::class, 'send']);
        });
    });

    Route::prefix('prova-pa')->controller(ProvaPaRegistrationAdminController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::put('/{registration}', 'update');
        Route::delete('/{registration}', 'destroy');
    });

    Route::prefix('board')->controller(BoardMemberController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::post('/order', 'order');
        Route::put('/{member}', 'update');
        Route::delete('/{member}', 'destroy');
    });

    Route::prefix('year-plan')->controller(YearPlanController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::put('/{item}', 'update');
        Route::delete('/{item}', 'destroy');
        Route::put('/{item}/dates/{year}', 'decide')->where('year', '20\d\d');
        Route::delete('/{item}/dates/{year}', 'undecide')->where('year', '20\d\d');
        Route::put('/{item}/done/{year}', 'complete')->where('year', '20\d\d');
        Route::delete('/{item}/done/{year}', 'uncomplete')->where('year', '20\d\d');
    });

    // Only for superadmins while it is tried out. Navigation.vue has the link.
    Route::prefix('email-replies')->middleware(SuperadminMiddleware::class)->controller(EmailReplyController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/draft', 'draft');
        Route::post('/texts', 'store');
        Route::put('/texts/{text}', 'update');
        Route::delete('/texts/{text}', 'destroy');
    });

    Route::prefix('annual-meeting')->controller(AnnualMeetingController::class)->group(function () {
        Route::get('/', 'index');
        Route::put('/{year}', 'update')->where('year', '20\d\d');
        Route::put('/{year}/tasks/{key}', 'updateTask')->where(['year' => '20\d\d', 'key' => '[a-z-]{1,64}']);
    });

    Route::prefix('annual-meeting/{year}/documents')->controller(AnnualMeetingDocumentController::class)->where(['year' => '20\d\d'])->group(function () {
        Route::post('/', 'store');
        Route::delete('/{document}', 'destroy');
    });

    Route::prefix('annual-meeting/{year}/notice')->controller(AnnualMeetingNoticeController::class)->where(['year' => '20\d\d'])->group(function () {
        Route::put('/', 'update');
        Route::post('/publish', 'publish');
        Route::delete('/publish', 'unpublish');
    });

    Route::prefix('minutes')->controller(MeetingMinutesController::class)->group(function () {
        Route::get('/', 'index');
        Route::get('/new', 'create');
        Route::post('/', 'store');
        Route::get('/{minutes}', 'edit');
        Route::get('/{minutes}/print', 'print');
        Route::put('/{minutes}', 'update');
        Route::delete('/{minutes}', 'destroy');
        Route::post('/{minutes}/review', 'requestReview');
        Route::post('/{minutes}/reopen', 'reopen');
        Route::post('/{minutes}/publish', 'publish');
        Route::delete('/{minutes}/publish', 'unpublish');
    });

    Route::prefix('documents')->group(function () {
        Route::get('/', [DocumentsAdministratorController::class, 'index']);
        Route::post('/', [DocumentsAdministratorController::class, 'store']);
        Route::post('/{document}', [DocumentsAdministratorController::class, 'update']);
        Route::delete('/{document}', [DocumentsAdministratorController::class, 'destroy']);
    });

    Route::prefix('document-folders')->group(function () {
        Route::post('/', [DocumentFolderController::class, 'store']);
        Route::post('/{folder}', [DocumentFolderController::class, 'update']);
        Route::delete('/{folder}', [DocumentFolderController::class, 'destroy']);
    });

    Route::prefix('signature-requests')->controller(SignatureRequestAdminController::class)->group(function () {
        Route::get('/', 'index');
        Route::get('/{signatureRequest}', 'show');
        Route::post('/', 'store');
        Route::post('/{signatureRequest}', 'update');
        Route::delete('/{signatureRequest}', 'destroy');
        Route::post('/{signatureRequest}/activate', 'activate');
        Route::post('/{signatureRequest}/complete', 'complete');
    });

    Route::prefix('results')->group(function () {
        Route::get('/', [ResultsController::class, 'index']);
        Route::post('/', [ResultsController::class, 'store']);
        Route::delete('/{result}', [ResultsController::class, 'destroy']);
    });

    Route::prefix('payment-tools')->controller(AdminPaymentToolsController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/generate-memberships/preview', 'previewGenerateMemberships');
        Route::post('/generate-memberships/execute', 'executeGenerateMemberships');
        Route::post('/generate-licenses/preview', 'previewGenerateLicenses');
        Route::post('/generate-licenses/execute', 'executeGenerateLicenses');
        Route::post('/competition-payments/preview', 'previewCreateCompetitionPayments');
        Route::post('/competition-payments/execute', 'executeCreateCompetitionPayments');
        Route::post('/sync-customers/preview', 'previewSyncCustomers');
        Route::post('/sync-customers/execute', 'executeSyncCustomers');
        Route::post('/create-invoices/preview', 'previewCreateInvoices');
        Route::post('/create-invoices/execute', 'executeCreateInvoices');
        Route::post('/email-invoices/preview', 'previewEmailInvoices');
        Route::post('/email-invoices/execute', 'executeEmailInvoices');
        Route::post('/verify-payments/preview', 'previewVerifyPayments');
        Route::post('/verify-payments/execute', 'executeVerifyPayments');
        Route::post('/remind-unpaid/preview', 'previewRemindUnpaidFees');
        Route::post('/remind-unpaid/execute', 'executeRemindUnpaidFees');
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/invoices/{payment}', [InvoiceController::class, 'show']);
});

Route::middleware(['auth', SuperadminMiddleware::class])->prefix('fn')->group(function () {
    Route::get('/', [FortnoxIntegrationController::class, 'index'])->name('fortnox.index');
    Route::get('/invoices/pdf/{invoice}', [FortnoxIntegrationController::class, 'pdfInvoice']);
    Route::get('/invoices/email/{invoice?}', [FortnoxIntegrationController::class, 'emailInvoice']);
    Route::get('/invoices/{invoice?}', [FortnoxIntegrationController::class, 'invoices'])->name('fortnox.invoices');
    Route::get('/customers/{customer?}', [FortnoxIntegrationController::class, 'customers'])->name('fortnox.customers');
    Route::get('/articles/{article?}', [FortnoxIntegrationController::class, 'articles'])->name('fortnox.articles');
    Route::get('printtemplates', [FortnoxIntegrationController::class, 'printtemplates']);
    Route::get('activation', [FortnoxIntegrationController::class, 'activation'])->name('fortnox.activation');
    Route::get('disconnect', [FortnoxIntegrationController::class, 'disconnect'])->name('fortnox.disconnect');
});

// The adjuster's review of meeting minutes, through a signed link shared by an admin.
Route::prefix('minutes/{minutes}/review')->controller(MeetingMinutesReviewController::class)->middleware('signed')->group(function () {
    Route::get('/', 'show')->name('minutes.review');
    Route::post('/approve', 'approve')->name('minutes.review.approve');
    Route::post('/changes', 'requestChanges')->name('minutes.review.changes');
});

Route::prefix('sign')->controller(SignatureController::class)->middleware('signed')->group(function () {
    Route::get('/{signer:token}', 'show')->name('sign.show');
    Route::post('/{signer:token}', 'store')->name('sign.store');
});

// The hall screen's slideshow. The live overlay shows it too (Bildspel on /live/control), in a frame. Laravel Cloud's
// edge adds "X-Frame-Options: deny" to every response; browsers ignore that header when frame-ancestors is set, so
// this lets our own pages (and only them) frame the slideshow.
$slideshow = fn (Request $request) => Inertia::render('Screens/Slideshow', [
    // The tag tells failedRequests.js that nobody is there to read an error message.
    'head' => PageHead::make(noindex: true, extra: ['<meta data-inertia="unattended-screen" name="unattended-screen">']),
])->toResponse($request)->withHeaders(['Content-Security-Policy' => "frame-ancestors 'self'"]);
Route::get('/slides-for-screen', $slideshow)->name('slides');
// A shorter address for the same screen, e.g. for typing it on the screen's own device.
Route::get('/slideshow', $slideshow);

Route::prefix('live')->controller(LiveOverlayController::class)->group(function () {
    Route::get('overlay', 'show')->name('live.overlay');
    // The warm-up hall screen (the overlay page's ?view=hall), with a list of competitions to pick from.
    Route::get('hall', 'show')->name('live.hall');
    // The speaker's results, e.g. for the prize ceremony: every group of a start time, not following the stream.
    Route::view('speaker', 'live-speaker')->name('live.speaker');
    Route::get('competitions', 'competitions')->middleware('throttle:live-competitions');
    Route::get('feed/{competition}', 'feed')->whereNumber('competition')->middleware('throttle:live-feed')->name('live.feed');
    Route::get('results/{competition}', 'results')->whereNumber('competition')->middleware('throttle:live-feed');
    Route::get('next-group/{competition}', 'nextGroup')->whereNumber('competition')->middleware('throttle:live-feed');
    Route::get('lifter-bests/{competition}/{lifter}', 'lifterBests')->whereNumber(['competition', 'lifter'])->middleware('throttle:live-lifter-bests');
    // With license numbers, for the start lists and competition cards on /sek.
    Route::get('start-lists/{competition}', 'startLists')->whereNumber('competition')->middleware(['auth', AdminMiddleware::class]);
});

Route::prefix('live/control')->controller(LiveControlController::class)->group(function () {
    Route::get('/', 'show')->name('live.control');
    Route::post('token', 'token')->middleware('throttle:live-control-pin');
});

Route::prefix('slideshow')->controller(SlideshowController::class)->group(function () {
    Route::get('slides', 'index');
    Route::get('snapshot', 'snapshot')->name('slideshow.snapshot');
    Route::post('order', 'updateOrder')->middleware(['auth', AdminMiddleware::class]);
    Route::patch('slides/{slide}', 'update')->middleware(['auth', AdminMiddleware::class]);
    Route::post('slides', 'store')->middleware(['auth', AdminMiddleware::class]);
    Route::put('slides/{slide}', 'updateSlide')->middleware(['auth', AdminMiddleware::class]);
    Route::delete('slides/{slide}', 'destroy')->middleware(['auth', AdminMiddleware::class]);
});
