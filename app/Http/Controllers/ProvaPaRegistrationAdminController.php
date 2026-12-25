<?php

namespace App\Http\Controllers;

use App\Models\ProvaPaRegistration;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ProvaPaRegistrationAdminController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/ProvaPa', [
            'registrations' => ProvaPaRegistration::orderBy('created_at')->orderBy('id')->get(),
        ]);
    }

    /** Adds someone who registered another way, e.g. by email. No notification is sent. */
    public function store(Request $request)
    {
        return ProvaPaRegistration::create($this->validated($request));
    }

    public function update(Request $request, ProvaPaRegistration $registration)
    {
        $registration->update($this->validated($request));

        return $registration;
    }

    public function destroy(ProvaPaRegistration $registration)
    {
        $registration->delete();
    }

    private function validated(Request $request): array
    {
        return [
            ...ProvaPaRegistration::validator($request->all())->validate(),
            'member' => $request->boolean('member'),
        ];
    }
}
