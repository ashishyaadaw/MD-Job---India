<?php

namespace App\Http\Controllers\Admin;

use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CategoryController extends ResourceController
{
    protected function model(): string
    {
        return Category::class;
    }

    protected function routePrefix(): string
    {
        return 'admin.categories';
    }

    protected function title(): string
    {
        return 'Categories';
    }

    protected function query(): Builder
    {
        return Category::query()->orderBy('sort_order')->orderBy('id');
    }

    protected function fields(?Model $record): array
    {
        return [
            'key' => ['type' => 'text', 'label' => 'Key (used in URLs)', 'required' => true, 'max' => 40, 'unique' => true, 'rules' => ['alpha_dash']],
            'name' => ['type' => 'loc', 'label' => 'Name', 'required' => true, 'max' => 80],
            'icon' => ['type' => 'text', 'label' => 'Icon (emoji)', 'max' => 16],
            'sort_order' => ['type' => 'number', 'label' => 'Sort order', 'maxValue' => 65535],
            'is_nearby' => ['type' => 'bool', 'label' => 'Show in "Nearby jobs" on the home page'],
            'is_active' => ['type' => 'bool', 'label' => 'Active'],
        ];
    }

    protected function columns(): array
    {
        return [
            'Icon' => fn ($r) => e($r->icon),
            'Key' => fn ($r) => e($r->key),
            'Name' => fn ($r) => e($r->name->get('en')).' / '.e($r->name->get('hi')),
            'Order' => fn ($r) => (string) $r->sort_order,
            'Active' => fn ($r) => $r->is_active ? 'Yes' : 'No',
        ];
    }
}
