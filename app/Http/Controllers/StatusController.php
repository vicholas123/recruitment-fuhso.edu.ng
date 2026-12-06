<?php

namespace App\Http\Controllers;

use App\Models\Application;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StatusController extends Controller
{
    public function show(Request $request): View
    {
        $application = Application::with(['vacancy', 'messages', 'attempts.exam'])->find($request->session()->get('status_application_id'));

        return view('public.status', ['application' => $application]);
    }

    public function lookup(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'application_number' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:150'],
        ]);

        $application = Application::where('application_number', strtoupper(trim($data['application_number'])))
            ->where('email', strtolower(trim($data['email'])))
            ->first();

        if (! $application) {
            return back()->withInput()->withErrors(['application_number' => 'No application matches that application number and email address.']);
        }

        $request->session()->regenerate();
        $request->session()->put('status_application_id', $application->id);

        return redirect()->route('status.show');
    }

    public function clear(Request $request): RedirectResponse
    {
        $request->session()->forget('status_application_id');

        return redirect()->route('status.show');
    }
}
