<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreApplicationRequest;
use App\Mail\ApplicationReceived;
use App\Models\Application;
use App\Models\CandidateInvitation;
use App\Models\Vacancy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class ApplicationController extends Controller
{
    public function create(Request $request, Vacancy $vacancy): View|RedirectResponse
    {
        if (! $vacancy->isOpen()) {
            return redirect()->route('vacancies.show', $vacancy)->with('error', 'Applications for this position are closed.');
        }

        $token = $request->query('invitation');
        $invitation = is_string($token) ? CandidateInvitation::findForVacancy($token, $vacancy) : null;

        return view('public.apply', [
            'vacancy' => $vacancy->load('department'),
            'invitation' => $invitation,
            'invitationToken' => $invitation ? $token : null,
        ]);
    }

    public function store(StoreApplicationRequest $request, Vacancy $vacancy): RedirectResponse
    {
        abort_unless($vacancy->isOpen(), 403, 'Applications for this position are closed.');

        $folder = 'applications/'.$vacancy->id;

        $application = $vacancy->applications()->create([
            ...$request->safe()->except(['cv', 'credentials', 'photo', 'declaration']),
            'email' => strtolower($request->string('email')),
            'cv_path' => $request->file('cv')->store($folder.'/cv'),
            'credentials_path' => $request->file('credentials')->store($folder.'/credentials'),
            'photo_path' => $request->file('photo')->store($folder.'/photos'),
        ]);

        $token = $request->input('invitation');
        $invitation = is_string($token) ? CandidateInvitation::findForVacancy($token, $vacancy) : null;
        $invitation?->update(['application_id' => $application->id]);

        Mail::to($application->email)->queue(new ApplicationReceived($application->refresh()));

        return redirect(URL::temporarySignedRoute('applications.confirmation', now()->addHours(2), $application));
    }

    public function confirmation(Application $application): View
    {
        return view('public.confirmation', ['application' => $application->load('vacancy')]);
    }
}
