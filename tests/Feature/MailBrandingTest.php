<?php

use App\Mail\ApplicantNotice;
use App\Mail\ApplicationReceived;
use App\Models\Application;

it('brands applicant emails with the FUHSO crest and name', function () {
    $application = Application::factory()->create();

    foreach ([
        new ApplicationReceived($application),
        new ApplicantNotice($application, 'Invitation to Computer-Based Test', 'You have been shortlisted.', 'https://example.test/cbt/token'),
    ] as $mail) {
        $mail->assertSeeInHtml(asset('images/fuhso-crest.png'), false)
            ->assertSeeInHtml('Federal University of Health Sciences, Otukpo')
            ->assertSeeInHtml('Recruitment Portal')
            ->assertDontSeeInHtml('Laravel');
    }
});
