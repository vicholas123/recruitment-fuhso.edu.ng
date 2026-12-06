<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DepartmentType;
use App\Http\Controllers\Controller;
use App\Models\Department;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function index(): View
    {
        return view('admin.departments.index', [
            'departments' => Department::withCount('vacancies')->orderBy('name')->paginate(25),
        ]);
    }

    public function create(): View
    {
        return view('admin.departments.form', ['department' => new Department]);
    }

    public function store(Request $request): RedirectResponse
    {
        Department::create($this->validated($request));

        return redirect()->route('admin.departments.index')->with('success', 'Department added.');
    }

    public function edit(Department $department): View
    {
        return view('admin.departments.form', ['department' => $department]);
    }

    public function update(Request $request, Department $department): RedirectResponse
    {
        $department->update($this->validated($request, $department));

        return redirect()->route('admin.departments.index')->with('success', 'Department updated.');
    }

    public function destroy(Department $department): RedirectResponse
    {
        if ($department->vacancies()->exists()) {
            return back()->with('error', 'This department has vacancies and cannot be deleted.');
        }

        $department->delete();

        return back()->with('success', 'Department deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Department $department = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('departments')->ignore($department)],
            'type' => ['required', Rule::enum(DepartmentType::class)],
        ]);
    }
}
