<?php

namespace App\Http\Controllers\Admin;

use App\Models\ContactMessage;

class ContactAdminController extends AdminBase
{
    protected string $perm = 'content.manage';

    public function index()
    {
        return view('admin.lists.contacts', ['rows' => ContactMessage::orderBy('is_read')->orderByDesc('id')->paginate(25)]);
    }

    public function read(int $id)
    {
        $m = ContactMessage::findOrFail($id);
        $m->update(['is_read' => ! $m->is_read]);

        return back();
    }
}
