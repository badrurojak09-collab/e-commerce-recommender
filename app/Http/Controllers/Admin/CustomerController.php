<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->query('q');

        $customers = User::withCount(['orders', 'ratings'])
            ->where('role', 'customer')
            ->when($q, function ($query, $q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%");
                });
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.customers.index', compact('customers', 'q'));
    }

    public function toggle(User $user)
    {
        abort_if($user->isAdmin(), 403);

        $user->update(['is_active' => !$user->is_active]);

        return back()->with('success', 'Status pelanggan "' . $user->name . '" diperbarui.');
    }
}
