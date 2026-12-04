<?php

namespace App\Http\Controllers\Admin;

use App\Models\Cart;
use Illuminate\Http\Request;

class CartAdminController extends AdminBase
{
    protected string $perm = 'carts.view';

    public function index(Request $r)
    {
        $carts = Cart::with(['customer', 'items.product'])->whereHas('items')->whereIn('status', ['abandoned', 'active'])
            ->where('last_activity_at', '<', now()->subHour())->whereNotNull('customer_id')
            ->when($r->query('f') === 'new', fn ($q) => $q->where('followup_status', 'none'))
            ->orderByDesc('last_activity_at')->paginate(25)->withQueryString();

        return view('admin.lists.carts', ['carts' => $carts]);
    }

    public function followup(Request $r, int $id)
    {
        $d = $r->validate(['followup_status' => 'required|in:none,followed_up,purchased']);
        Cart::findOrFail($id)->update($d);

        return back()->with('status', 'ذخیره شد.');
    }
}
