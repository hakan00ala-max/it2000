<?php

namespace App\Http\Controllers\Admin;

use App\Support\Audit;
use App\Support\Jalali;
use App\Support\Slug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Generic list / create / edit / delete screen driven by a config array.
 * Field types: text, textarea, number, select, checkbox, datetime, jdate (Jalali date, no time), image, password, readonly.
 */
abstract class CrudController extends AdminBase
{
    /** Raster images only: SVG/HTML can carry JavaScript that runs on our domain when the file is opened. */
    public const IMAGE_RULE = 'image|mimes:jpg,jpeg,png,webp,gif|max:3072';

    abstract protected function cfg(): array;

    // ---- hooks (override as needed) ----
    protected function query($q, Request $r) { return $q; }
    protected function prepare(array $data, ?Model $m, Request $r): array { return $data; }
    protected function saved(Model $m, Request $r, bool $isNew): void {}
    protected function deleting(Model $m): ?string { return null; }
    protected function extraData(?Model $m): array { return []; }

    protected function fields(?Model $m = null): array
    {
        return $this->cfg()['fields'];
    }

    public function index(Request $r)
    {
        $c = $this->cfg();
        $q = ($c['model'])::query()->with($c['with'] ?? []);
        if ($term = trim((string) $r->query('q'))) {
            $q->where(function ($w) use ($c, $term) {
                foreach ($c['search'] ?? [] as $col) {
                    $w->orWhere($col, 'like', '%'.$term.'%');
                }
            });
        }
        $q = $this->query($q, $r);
        [$col, $dir] = $c['order'] ?? ['id', 'desc'];
        $rows = $q->orderBy($col, $dir)->paginate($c['per_page'] ?? 25)->withQueryString();

        return view('admin.crud.index', ['c' => $c, 'rows' => $rows, 'q' => $term]);
    }

    public function create()
    {
        $c = $this->cfg();
        abort_if(($c['can_create'] ?? true) === false, 404);
        $m = new ($c['model'])();

        return view('admin.crud.form', ['c' => $c, 'm' => $m, 'fields' => $this->fields(null), 'isNew' => true] + $this->extraData(null));
    }

    public function edit(int $id)
    {
        $c = $this->cfg();
        $m = ($c['model'])::findOrFail($id);

        return view('admin.crud.form', ['c' => $c, 'm' => $m, 'fields' => $this->fields($m), 'isNew' => false] + $this->extraData($m));
    }

    public function store(Request $r)
    {
        abort_if(($this->cfg()['can_create'] ?? true) === false, 404);

        return $this->persist($r, null);
    }

    public function update(Request $r, int $id)
    {
        return $this->persist($r, ($this->cfg()['model'])::findOrFail($id));
    }

    public function destroy(int $id)
    {
        $c = $this->cfg();
        abort_if(($c['can_delete'] ?? true) === false, 404);
        $m = ($c['model'])::findOrFail($id);
        if ($msg = $this->deleting($m)) {
            return back()->with('error', $msg);
        }
        $m->delete();
        Audit::log($c['route'].'.delete', $this->staffId(), $c['model'], $id);

        return back()->with('status', 'حذف شد.');
    }

    private function persist(Request $r, ?Model $m)
    {
        $c = $this->cfg();
        $isNew = ! $m;
        $fields = $this->fields($m);
        $rules = [];
        $names = [];
        foreach ($fields as $f) {
            $type = $f['type'] ?? 'text';
            if ($type === 'readonly') {
                continue;
            }
            $rule = $f['rules'] ?? 'nullable';
            if ($type === 'password' && ! $isNew) {
                $rule = 'nullable|min:12';
            }
            if ($type === 'image') {
                $rule = 'nullable|'.self::IMAGE_RULE;
            }
            if ($type === 'checkbox') {
                $rule = 'nullable|boolean';
            }
            if ($type === 'number' && ! str_contains($rule, 'numeric') && ! str_contains($rule, 'integer')) {
                $rule .= '|numeric';
            }
            if ($type === 'datetime') {
                $rule = 'nullable|string|max:25';
            }
            if ($type === 'jdate') {
                $rule = (str_contains($rule, 'required') ? 'required' : 'nullable').'|string|max:12';
            }
            $rules[$f['name']] = str_replace('{id}', (string) ($m->id ?? 'NULL'), $rule);
            $names[$f['name']] = $f['label'];
        }
        // product / used-item galleries (images[]) are handled in saved() hooks but validated here
        $rules['images'] = 'nullable|array|max:20';
        $rules['images.*'] = self::IMAGE_RULE;
        $names['images.*'] = 'تصویر';
        $in = $r->validate($rules, [], $names);

        $data = [];
        foreach ($fields as $f) {
            $n = $f['name'];
            $type = $f['type'] ?? 'text';
            if (($f['virtual'] ?? false) || $type === 'readonly') {
                continue;
            }
            if ($type === 'checkbox') {
                $data[$n] = $r->boolean($n);
            } elseif ($type === 'image') {
                if ($r->hasFile($n)) {
                    $data[$n] = $r->file($n)->store($f['dir'] ?? 'uploads', 'public');
                    if ($m && $m->{$n}) {
                        Storage::disk('public')->delete($m->{$n});
                    }
                } elseif ($r->boolean($n.'_remove') && $m) {
                    Storage::disk('public')->delete((string) $m->{$n});
                    $data[$n] = null;
                }
            } elseif ($type === 'password') {
                if (! empty($in[$n])) {
                    $data[$n] = $in[$n];
                }
            } elseif ($type === 'datetime') {
                $raw = trim((string) ($in[$n] ?? ''));
                if ($raw !== '' && ! ($d = Jalali::parse($raw))) {
                    return back()->withErrors([$n => 'تاریخ معتبر نیست؛ مثال: ۱۴۰۵/۰۹/۲۰ ۱۸:۳۰'])->withInput();
                }
                $data[$n] = $raw === '' ? null : $d;
            } elseif ($type === 'jdate') {
                $raw = trim((string) ($in[$n] ?? ''));
                if ($raw !== '' && ! ($d = Jalali::parseDate($raw))) {
                    return back()->withErrors([$n => 'تاریخ معتبر نیست؛ مثال: ۱۴۰۵/۱۰/۰۱'])->withInput();
                }
                $data[$n] = $raw === '' ? null : $d;
            } elseif ($type === 'number') {
                $data[$n] = ($in[$n] ?? '') === '' || $in[$n] === null ? ($f['null'] ?? false ? null : 0) : $in[$n];
            } else {
                $v = $in[$n] ?? null;
                $data[$n] = ($v === '' || $v === null) ? null : (is_string($v) && ($f['html'] ?? false) === false ? strip_tags($v) : $v);
            }
        }

        if (isset($c['slug_from']) && (! $m || empty($m->slug))) {
            $data['slug'] = Slug::unique($c['model'], (string) ($data[$c['slug_from']] ?? 'item'), $m->id ?? null);
        }

        $data = $this->prepare($data, $m, $r);
        $old = $m?->getAttributes();
        if ($m) {
            $m->update($data);
        } else {
            $m = ($c['model'])::create($data);
        }
        $this->saved($m, $r, $isNew);
        Audit::log($c['route'].($isNew ? '.create' : '.update'), $this->staffId(), $c['model'], $m->id, $old ? array_intersect_key($old, $data) : null, array_diff_key($data, array_flip(['password'])));

        if ($isNew && ($c['edit_after_create'] ?? false)) {
            return redirect()->route($c['route'].'.edit', $m->id)->with('status', 'ذخیره شد.');
        }

        return redirect()->route($c['route'].'.index')->with('status', 'ذخیره شد.');
    }
}
