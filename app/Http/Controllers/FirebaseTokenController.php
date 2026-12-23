<?php

namespace App\Http\Controllers;

use App\Firebase;

class FirebaseTokenController extends Controller
{
    /**
     * The admin's sign-in to Firebase, for uploading files and controlling the slideshow. It is only valid for an hour,
     * so the pages fetch it when they need it.
     */
    public function show()
    {
        return response()->json(['token' => Firebase::makeAdminJwt()]);
    }
}
