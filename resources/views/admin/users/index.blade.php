@extends('layouts.admin', ['title' => 'Staff Accounts'])

@section('actions')
    <a href="{{ route('admin.users.create') }}" class="btn btn-primary"><i class="ti ti-plus me-1"></i> Add staff</a>
@endsection

@section('content')
    <div class="card">
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Access</th><th>Status</th><th>Last sign-in</th><th class="w-1"></th></tr></thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr>
                            <td>{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td>{{ $user->role->label() }}</td>
                            <td class="small">
                                @if ($user->isSuperAdmin())
                                    Full access
                                @else
                                    @foreach (\App\Models\User::AREAS as $area => $areaLabel)
                                        @php($actions = collect(\App\Models\User::ACTIONS)->filter(fn ($label, $action) => $user->hasPermission("{$area}.{$action}")))
                                        @if ($actions->isNotEmpty())
                                            <div>{{ $areaLabel }}: <span class="text-secondary">{{ $actions->implode(', ') }}</span></div>
                                        @endif
                                    @endforeach
                                    @if (empty($user->permissions))<span class="text-secondary">No access</span>@endif
                                @endif
                            </td>
                            <td><span class="badge {{ $user->is_active ? 'bg-green-lt' : 'bg-red-lt' }}">{{ $user->is_active ? 'Active' : 'Deactivated' }}</span></td>
                            <td class="small">{{ $user->last_login_at?->format('j M Y, g:i a') ?? 'Never' }}</td>
                            <td><a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-outline-secondary">Edit</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($users->hasPages())
            <div class="card-footer">{{ $users->links() }}</div>
        @endif
    </div>
@endsection
