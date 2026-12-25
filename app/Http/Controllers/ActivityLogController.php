<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Inertia\Inertia;

class ActivityLogController extends Controller
{
    public function index()
    {
        $logs = ActivityLog::with([
            'performer:id,first_name,last_name',
            'user:id,first_name,last_name',
        ])->latest()->get();

        return Inertia::render('Admin/ActivityLogs', [
            'initialLogs' => $logs,
            'user' => auth()->user(),
        ]);
    }
}
