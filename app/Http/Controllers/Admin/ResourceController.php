<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Audit;
use App\Support\Loc;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

/**
 * Schema-driven CRUD for staff-maintained reference data (verifier records,
 * agencies, centres, government notices, categories, slides). Every write is
 * validated against the field schema and audited with a safe field diff.
 *
 * Field types: text, textarea, email, url, number, decimal, date, bool,
 * select (options), loc (bilingual), loclist (bilingual list, one per line).
 */
abstract class ResourceController extends Controller
{
    /** @return class-string<Model> */
    abstract protected function model(): string;

    /** Route name prefix, e.g. "admin.agencies". */
    abstract protected function routePrefix(): string;

    abstract protected function title(): string;

    /** @return array<string, array<string,mixed>> */
    abstract protected function fields(?Model $record): array;

    /** @return array<string, callable(Model): string> column label => renderer */
    abstract protected function columns(): array;

    /** Columns searched by the index "q" box. */
    protected function searchable(): array
    {
        return [];
    }

    protected function auditKey(): string
    {
        return class_basename($this->model());
    }

    protected function query(): Builder
    {
        return $this->model()::query()->latest('id');
    }

    /** Hook for derived attributes (e.g. created_by). */
    protected function beforeSave(Model $record, Request $request, bool $creating): void {}

    /** Hook for delete-time checks; abort to refuse. */
    protected function beforeDelete(Model $record): void {}

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $query = $this->query();
        if ($q !== '' && $this->searchable()) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($q)).'%';
            $query->where(function (Builder $w) use ($like) {
                foreach ($this->searchable() as $col) {
                    $w->orWhereRaw('LOWER('.$col.') LIKE ?', [$like]);
                }
            });
        }

        return view('admin.resources.index', [
            'title' => $this->title(),
            'prefix' => $this->routePrefix(),
            'columns' => $this->columns(),
            'records' => $query->paginate(25)->withQueryString(),
            'q' => $q,
            'searchable' => (bool) $this->searchable(),
            'deletable' => Route::has($this->routePrefix().'.destroy'),
        ]);
    }

    public function create(): View
    {
        $model = $this->model();

        return $this->form(new $model);
    }

    public function store(Request $request): RedirectResponse
    {
        $model = $this->model();
        $record = new $model;
        $this->persist($request, $record, true);

        return redirect()->route($this->routePrefix().'.index')->with('status', $this->title().': created.');
    }

    public function edit(Request $request, $id): View
    {
        return $this->form($this->find($id));
    }

    public function update(Request $request, $id): RedirectResponse
    {
        $this->persist($request, $this->find($id), false);

        return redirect()->route($this->routePrefix().'.index')->with('status', $this->title().': saved.');
    }

    public function destroy(Request $request, $id): RedirectResponse
    {
        $record = $this->find($id);
        $this->beforeDelete($record);
        Audit::log($this->auditKey().'.deleted', $record, ['label' => $this->label($record)]);
        $record->delete();

        return redirect()->route($this->routePrefix().'.index')->with('status', $this->title().': deleted.');
    }

    // ------------------------------------------------------------------

    protected function find($id): Model
    {
        return $this->model()::query()->findOrFail((int) $id);
    }

    protected function label(Model $record): string
    {
        foreach (['name', 'title', 'reference', 'key', 'code'] as $attr) {
            $value = $record->getAttribute($attr);
            if ($value !== null && (string) $value !== '') {
                return mb_substr((string) ($value instanceof Loc ? $value->get('en') : $value), 0, 120);
            }
        }

        return '#'.$record->getKey();
    }

    private function form(Model $record): View
    {
        return view('admin.resources.form', [
            'title' => $this->title(),
            'prefix' => $this->routePrefix(),
            'record' => $record,
            'fields' => $this->fields($record),
        ]);
    }

    private function persist(Request $request, Model $record, bool $creating): void
    {
        $fields = $this->fields($record);
        $request->validate($this->rules($fields, $record));

        $before = $creating ? [] : $this->snapshot($record, $fields);
        foreach ($fields as $name => $field) {
            $record->setAttribute($name, $this->valueFor($request, $name, $field));
        }
        if ($request->boolean('_mark_checked') && $record->isFillable('last_checked_at')) {
            $record->setAttribute('last_checked_at', now());
        }
        $this->beforeSave($record, $request, $creating);
        $record->save();

        $after = $this->snapshot($record, $fields);
        Audit::log($this->auditKey().($creating ? '.created' : '.updated'), $record, [
            'label' => $this->label($record),
            'changes' => Audit::diff($before, $after, array_keys(array_filter($fields, fn ($f) => empty($f['private'])))),
        ]);
    }

    /** @return array<string,mixed> */
    private function rules(array $fields, Model $record): array
    {
        $rules = [];
        foreach ($fields as $name => $f) {
            $req = ! empty($f['required']) ? 'required' : 'nullable';
            $base = match ($f['type']) {
                'text' => [$req, 'string', 'max:'.($f['max'] ?? 255)],
                'textarea' => [$req, 'string', 'max:'.($f['max'] ?? 2000)],
                'email' => [$req, 'email:rfc', 'max:191'],
                'url' => [$req, 'url:https,http', 'max:'.($f['max'] ?? 500)],
                'number' => [$req, 'integer', 'min:'.($f['min'] ?? 0), 'max:'.($f['maxValue'] ?? 4294967295)],
                'decimal' => [$req, 'numeric', 'min:'.($f['min'] ?? 0), 'max:'.($f['maxValue'] ?? 999999)],
                'date' => [$req, 'date'],
                'bool' => ['nullable', 'boolean'],
                'select' => [$req, Rule::in(array_keys($f['options']))],
                'loc' => ['nullable', 'array:en,hi'],
                'loclist' => ['nullable', 'array:en,hi'],
            };
            if (! empty($f['unique'])) {
                $base[] = Rule::unique($record->getTable(), $f['unique'] === true ? $name : $f['unique'])->ignore($record->getKey());
            }
            $rules[$name] = array_merge($base, $f['rules'] ?? []);
            if ($f['type'] === 'loc') {
                $rules[$name.'.en'] = ['nullable', 'string', 'max:'.($f['max'] ?? 255)];
                $rules[$name.'.hi'] = ['nullable', 'string', 'max:'.($f['max'] ?? 255)];
                if (! empty($f['required'])) {
                    $rules[$name.'.en'][0] = 'required_without:'.$name.'.hi';
                }
            }
            if ($f['type'] === 'loclist') {
                $rules[$name.'.en'] = ['nullable', 'string', 'max:4000'];
                $rules[$name.'.hi'] = ['nullable', 'string', 'max:4000'];
            }
        }

        return $rules;
    }

    private function valueFor(Request $request, string $name, array $f): mixed
    {
        $raw = $request->input($name);

        return match ($f['type']) {
            'bool' => $request->boolean($name),
            'loc' => Loc::make((array) $raw),
            'loclist' => $this->pairLines((array) $raw),
            'date' => $raw ? Carbon::parse($raw)->toDateString() : null,
            'number' => $raw === null || $raw === '' ? null : (int) $raw,
            'decimal' => $raw === null || $raw === '' ? null : (float) $raw,
            default => $raw === '' ? null : $raw,
        };
    }

    /** Pairs the English and Hindi lines of a bilingual list by position. */
    private function pairLines(array $raw): array
    {
        $split = fn ($s) => array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $s)), fn ($l) => $l !== ''));
        $en = $split($raw['en'] ?? '');
        $hi = $split($raw['hi'] ?? '');
        $out = [];
        for ($i = 0, $n = max(count($en), count($hi)); $i < $n && $i < 30; $i++) {
            $out[] = array_filter(['en' => mb_substr($en[$i] ?? '', 0, 120), 'hi' => mb_substr($hi[$i] ?? '', 0, 120)]);
        }

        return $out;
    }

    /** @return array<string,mixed> */
    private function snapshot(Model $record, array $fields): array
    {
        $out = [];
        foreach ($fields as $name => $f) {
            $v = $record->getAttribute($name);
            $out[$name] = match (true) {
                $v instanceof Loc => $v->toArray(),
                $v instanceof \DateTimeInterface => $v->format('Y-m-d'),
                is_array($v) => array_map(fn ($i) => $i instanceof Loc ? $i->toArray() : $i, $v),
                default => $v,
            };
        }

        return $out;
    }
}
