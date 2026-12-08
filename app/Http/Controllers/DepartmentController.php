<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * HQ-controlled "Department In Charge" list (HQ only — 'role:hq_admin' in routes).
 * Adding and editing happen in Bootstrap modals on the index page.
 */
class DepartmentController extends Controller
{
    /** GET /departments */
    public function index(): View
    {
        $departments = Department::withCount('assets')->with('creator')->orderBy('name')->get();

        return view('departments.index', compact('departments'));
    }

    /** POST /departments */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:departments,name'],
        ]);

        $department = Department::create($data + ['is_active' => true, 'created_by' => $request->user()->id]);

        AuditLogger::log('department.created', new: ['name' => $department->name],
            remarks: "Created department {$department->name}");

        return redirect()->route('departments.index')->with('success', "Department \"{$department->name}\" added.");
    }

    /** PUT /departments/{department} */
    public function update(Request $request, Department $department): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('departments', 'name')->ignore($department)],
        ]);

        $department->update($data);

        [$old, $new] = AuditLogger::changes($department);
        if ($new) {
            AuditLogger::log('department.updated', old: $old, new: $new,
                remarks: "Renamed department to {$department->name}");
        }

        return redirect()->route('departments.index')->with('success', 'Department updated.');
    }

    /** PATCH /departments/{department}/toggle-active — inactive ones disappear from the asset form dropdown. */
    public function toggleActive(Department $department): RedirectResponse
    {
        $department->update(['is_active' => ! $department->is_active]);

        AuditLogger::log($department->is_active ? 'department.activated' : 'department.deactivated',
            remarks: ($department->is_active ? 'Activated' : 'Deactivated')." department {$department->name}");

        return back()->with('success', "\"{$department->name}\" is now ".($department->is_active ? 'active.' : 'inactive.'));
    }
}
