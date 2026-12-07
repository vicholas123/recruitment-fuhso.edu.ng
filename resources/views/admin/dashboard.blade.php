@extends('layouts.admin', ['title' => 'Dashboard'])

@section('pretitle', 'Overview')

@section('actions')
    @can('vacancies.create')
    <a href="{{ route('admin.vacancies.create') }}" class="btn btn-primary"><i class="ti ti-plus me-1"></i> New vacancy</a>
    @endcan
@endsection

@section('content')
    <div class="row row-deck row-cards mb-3">
        @foreach ([
            ['label' => 'Open vacancies', 'value' => $openVacancies],
            ['label' => 'Draft vacancies', 'value' => $draftVacancies],
            ['label' => 'Total applications', 'value' => $totalApplications],
            ['label' => 'Applications in the last 7 days', 'value' => $newApplications],
        ] as $stat)
            <div class="col-sm-6 col-lg-3">
                <div class="card card-sm stat-tile">
                    <div class="card-body">
                        <div class="text-secondary small text-uppercase">{{ $stat['label'] }}</div>
                        <div class="h2 mb-0 mt-1">{{ number_format($stat['value']) }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row row-cards">
        <div class="col-lg-4">
            @can('applications.view')
            <div class="card">
                <div class="card-header"><h3 class="card-title">Applications by stage</h3></div>
                <div class="list-group list-group-flush">
                    @foreach (\App\Enums\ApplicationStatus::cases() as $status)
                        <a href="{{ route('admin.applications.index', ['status' => $status->value]) }}" class="list-group-item list-group-item-action d-flex justify-content-between">
                            <span>{{ $status->label() }}</span>
                            <strong>{{ $statusCounts[$status->value] }}</strong>
                        </a>
                    @endforeach
                </div>
            </div>
            @endcan
        </div>
        <div class="col-lg-8">
            @can('vacancies.view')
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title">Closing within 7 days</h3></div>
                <div class="table-responsive">
                    <table class="table card-table table-vcenter">
                        <thead><tr><th>Vacancy</th><th>Closes</th><th class="text-end">Applications</th></tr></thead>
                        <tbody>
                            @forelse ($closingSoon as $vacancy)
                                <tr>
                                    <td><a href="{{ route('admin.vacancies.show', $vacancy) }}">{{ $vacancy->title }}</a><div class="small text-secondary">{{ $vacancy->reference }}</div></td>
                                    <td>{{ $vacancy->closes_at->format('j M Y') }}</td>
                                    <td class="text-end">{{ $vacancy->applications_count }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-secondary">No vacancy closes in the next 7 days.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @endcan
            @can('applications.view')
            <div class="card">
                <div class="card-header"><h3 class="card-title">Latest applications</h3></div>
                <div class="table-responsive">
                    <table class="table card-table table-vcenter">
                        <thead><tr><th>Applicant</th><th>Vacancy</th><th>Status</th><th>Date</th></tr></thead>
                        <tbody>
                            @forelse ($recentApplications as $application)
                                <tr>
                                    <td><a href="{{ route('admin.applications.show', $application) }}">{{ $application->surname }} {{ $application->first_name }}</a><div class="small text-secondary">{{ $application->application_number }}</div></td>
                                    <td>{{ $application->vacancy->title }}</td>
                                    <td><span class="badge {{ $application->status->badge() }}">{{ $application->status->label() }}</span></td>
                                    <td class="text-nowrap">{{ $application->created_at->format('j M Y') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-secondary">No applications yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @endcan
        </div>
    </div>
@endsection
