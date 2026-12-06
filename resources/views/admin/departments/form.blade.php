@extends('layouts.admin', ['title' => $department->exists ? 'Edit Department' : 'Add Department'])

@section('content')
    <div class="row">
        <div class="col-lg-6">
            <form method="POST" action="{{ $department->exists ? route('admin.departments.update', $department) : route('admin.departments.store') }}" class="card">
                @csrf
                @if ($department->exists)
                    @method('PUT')
                @endif
                <div class="card-body">
                    <x-form.input name="name" label="Name" :value="$department->name" required placeholder="e.g. Department of Nursing Science" />
                    <x-form.select name="type" label="Type" :options="collect(\App\Enums\DepartmentType::cases())->mapWithKeys(fn ($type) => [$type->value => $type->label()])" :value="$department->type" required />
                </div>
                <div class="card-footer d-flex justify-content-between">
                    <a href="{{ route('admin.departments.index') }}" class="btn btn-link">Cancel</a>
                    <button class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>
@endsection
