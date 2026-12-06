@php
    $templates = [
        'shortlisted' => ['Shortlisted for the Next Stage', "We are pleased to inform you that you have been shortlisted for the next stage of the recruitment exercise for the position below.\n\nFurther details will be communicated to you shortly.", 'shortlisted'],
        'cbt' => ['Invitation to Computer-Based Test', "Following a review of your application, you have been shortlisted to sit a Computer-Based Test (CBT) for the position below.\n\nThe date and time of the test, your personal link and instructions to help you prepare are set out below. Please read them carefully.", ''],
        'interview' => ['Invitation to Interview', "We are pleased to invite you for an interview for the position below.\n\nDate: \nTime: \nVenue: \n\nPlease come with the originals of your credentials and a valid means of identification.", 'interview'],
        'unsuccessful' => ['Outcome of Your Application', "Thank you for your interest in working with the University. After careful consideration, we regret to inform you that your application was not successful on this occasion.\n\nWe wish you success in your future endeavours.", 'unsuccessful'],
    ];
@endphp
<div class="modal fade" id="notify-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" action="{{ route('admin.applications.notify') }}" id="notify-form" class="modal-content">
            @csrf
            @isset($singleApplicationId)
                <input type="hidden" name="application_ids[]" value="{{ $singleApplicationId }}">
            @endisset
            <div class="modal-header">
                <h5 class="modal-title"><i class="ti ti-mail me-1"></i> Send notification</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                @unless (isset($singleApplicationId))
                    <p class="text-secondary mb-3">The notice will be emailed to the <strong data-selected-count>0</strong> selected applicant(s) and shown on their status page.</p>
                @endunless
                <div class="mb-3">
                    <label class="form-label">Use a template</label>
                    <select class="form-select" data-template-select>
                        <option value="">Write my own</option>
                        @foreach ($templates as $key => [$subject, $body, $status])
                            <option value="{{ $key }}" data-subject="{{ $subject }}" data-body="{{ $body }}" data-status="{{ $status }}" data-exam="{{ $key === 'cbt' ? '1' : '' }}">{{ $subject }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label required">Subject</label>
                    <input type="text" name="subject" class="form-control" required maxlength="200" data-template-subject>
                </div>
                <div class="mb-3">
                    <label class="form-label required">Message</label>
                    <textarea name="body" rows="7" class="form-control" required data-template-body></textarea>
                    <small class="form-hint">The applicant's name, position and application number are added to the email automatically.</small>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Move applicant(s) to stage</label>
                        <select name="status" class="form-select" data-template-status>
                            <option value="">Keep current stage</option>
                            @foreach (\App\Enums\ApplicationStatus::manual() as $status)
                                <option value="{{ $status->value }}">{{ $status->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Include CBT link for</label>
                        <select name="exam_id" class="form-select" data-template-exam>
                            <option value="">No CBT link</option>
                            @foreach ($exams as $exam)
                                <option value="{{ $exam->id }}">{{ $exam->title }}</option>
                            @endforeach
                        </select>
                        @if ($exams->isEmpty())
                            <small class="form-hint">{{ isset($singleApplicationId) ? 'No test exists for this vacancy yet.' : 'Filter by a vacancy to choose its CBT test.' }}</small>
                        @else
                            <small class="form-hint">Each applicant gets a personal link. The test's date, time, duration and preparation instructions are added to the email automatically. Their stage becomes "Invited for CBT".</small>
                        @endif
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-link" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="ti ti-send me-1"></i> Send</button>
            </div>
        </form>
    </div>
</div>
