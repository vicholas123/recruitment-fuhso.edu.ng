@extends('layouts.admin', ['title' => 'Departments & Units'])

@section('actions')
    @can('departments.create')
    <a href="{{ route('admin.departments.create') }}" class="btn btn-primary"><i class="ti ti-plus me-1"></i> Add department</a>
    @endcan
@endsection

@section('content')
    <div class="card">
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead><tr><th>Name</th><th>Type</th><th class="text-end">Vacancies</th><th class="w-1"></th></tr></thead>
                <tbody>
                    @forelse ($departments as $department)
                        <tr>
                            <td>{{ $department->name }}</td>
                            <td>{{ $department->type->label() }}</td>
                            <td class="text-end">{{ $department->vacancies_count }}</td>
                            <td class="text-nowrap">
                                @can('departments.edit')
                                <a href="{{ route('admin.departments.edit', $department) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                                @endcan
                                @if ($department->vacancies_count === 0 && auth()->user()->can('departments.delete'))
                                    <form method="POST" action="{{ route('admin.departments.destroy', $department) }}" class="d-inline" data-confirm="Delete {{ $department->name }}?">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-secondary">No departments yet. Add the departments and units that will advertise vacancies.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($departments->hasPages())
            <div class="card-footer">{{ $departments->links() }}</div>
        @endif
    </div>
@endsection
