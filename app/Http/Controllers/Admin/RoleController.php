<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::withCount('users')->orderBy('label')->get();

        return view('admin.roles.index', compact('roles'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:100', 'unique:roles,label'],
            'name' => ['nullable', 'string', 'max:50', 'alpha_dash', 'unique:roles,name'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $name = $validated['name'] ?? Str::slug($validated['label'], '_');

        Role::create([
            'name' => $name,
            'label' => $validated['label'],
            'description' => $validated['description'] ?? null,
            'is_system' => false,
        ]);

        return redirect()->route('admin.peran.index')
            ->with('success', 'Peran "' . $validated['label'] . '" ditambahkan.');
    }
}
