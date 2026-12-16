<?php

namespace App\Http\Controllers\Admin;

use App\Models\ProductComment;
use Illuminate\Http\Request;

class CommentAdminController extends AdminBase
{
    protected string $perm = 'comments.moderate';

    public function index(Request $r)
    {
        $st = $r->query('status', 'pending');
        $rows = ProductComment::with('product')->when($st !== 'all', fn ($q) => $q->where('status', $st))->latest('id')->paginate(20)->withQueryString();

        return view('admin.lists.comments', ['rows' => $rows, 'st' => $st]);
    }

    public function update(Request $r, int $id)
    {
        $d = $r->validate(['action' => 'required|in:approve,reject,delete', 'store_reply' => 'nullable|string|max:1000']);
        $c = ProductComment::findOrFail($id);
        if ($d['action'] === 'delete') {
            $c->delete();

            return back()->with('status', 'نظر حذف شد.');
        }
        $staff = auth('staff')->user();
        $d['action'] === 'approve' ? $c->approve($staff, $d['store_reply'] ?? null) : $c->reject($staff, $d['store_reply'] ?? null);

        return back()->with('status', $d['action'] === 'approve' ? 'نظر تایید شد و در سایت نمایش داده می‌شود.' : 'نظر رد شد.');
    }
}
