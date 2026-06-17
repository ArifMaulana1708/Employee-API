<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Http\Request;

class EmployeeController extends Controller
{
    public function index()
    {
        return response()->json(Employee::with('department')->get());
    }

    public function store(Request $request)
    {
        $request->validate([
            'department_id' => 'required|exists:departments,id',
            'name'          => 'required|string|max:255',
            'email'         => 'required|email|unique:employees',
            'position'      => 'required|string|max:255',
            'salary'        => 'required|numeric|min:0',
            'status'        => 'in:active,inactive',
            'photo'         => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('employees', 'public');
        }

        $employee = Employee::create([
            'department_id' => $request->department_id,
            'name'          => $request->name,
            'email'         => $request->email,
            'position'      => $request->position,
            'salary'        => $request->salary,
            'status'        => $request->status ?? 'active',
            'photo'         => $photoPath,
        ]);

        return response()->json($employee->load('department'), 201);
    }

    public function show(Employee $employee)
    {
        return response()->json($employee->load('department'));
    }

    public function update(Request $request, Employee $employee)
    {
        $request->validate([
            'department_id' => 'exists:departments,id',
            'name'          => 'string|max:255',
            'email'         => 'email|unique:employees,email,' . $employee->id,
            'position'      => 'string|max:255',
            'salary'        => 'numeric|min:0',
            'status'        => 'in:active,inactive',
            'photo'         => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        if ($request->hasFile('photo')) {
            // Hapus foto lama kalau ada
            if ($employee->photo) {
                \Storage::disk('public')->delete($employee->photo);
            }
            $employee->photo = $request->file('photo')->store('employees', 'public');
        }

        $employee->update($request->except('photo'));
        $employee->save();

        return response()->json($employee->load('department'));
    }


    public function destroy(Employee $employee)
    {
        if ($employee->photo) {
            \Storage::disk('public')->delete($employee->photo);
        }

        $employee->delete();

        return response()->json(['message' => 'Employee deleted']);
    }
}
