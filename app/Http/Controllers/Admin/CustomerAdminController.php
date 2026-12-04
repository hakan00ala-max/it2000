<?php

namespace App\Http\Controllers\Admin;

use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerAdminController extends AdminBase
{
    protected string $perm = 'customers.view';

    public function index(Request $r)
    {
        $term = trim((string) $r->query('q'));
        $rows = Customer::withCount('orders')->when($term, fn ($q) => $q->where(fn ($w) => $w->where('mobile', 'like', "%$term%")->orWhere('first_name', 'like', "%$term%")->orWhere('last_name', 'like', "%$term%")))
            ->latest('id')->paginate(25)->withQueryString();

        return view('admin.lists.customers', ['rows' => $rows, 'q' => $term]);
    }

    public function show(int $id)
    {
        $c = Customer::with(['addresses', 'orders' => fn ($q) => $q->latest()->limit(20)])->findOrFail($id);

        return view('admin.lists.customer', ['c' => $c]);
    }

    public function toggle(int $id)
    {
        abort_unless(staff_can('customers.edit'), 403);
        $c = Customer::findOrFail($id);
        $c->update(['status' => $c->status === 'active' ? 'suspended' : 'active']);

        return back()->with('status', 'وضعیت مشتری تغییر کرد.');
    }
}
