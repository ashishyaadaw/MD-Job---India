<?php

namespace App\Http\Controllers\Admin;

use App\Models\JobCentre;
use Illuminate\Database\Eloquent\Model;

class JobCentreController extends ResourceController
{
    protected function model(): string
    {
        return JobCentre::class;
    }

    protected function routePrefix(): string
    {
        return 'admin.centres';
    }

    protected function title(): string
    {
        return 'Job centres';
    }

    protected function searchable(): array
    {
        return ['name', 'code'];
    }

    protected function fields(?Model $record): array
    {
        return [
            'code' => ['type' => 'text', 'label' => 'Code (unique)', 'required' => true, 'max' => 40, 'unique' => true, 'rules' => ['alpha_dash']],
            'name' => ['type' => 'loc', 'label' => 'Name', 'required' => true, 'max' => 160],
            'city' => ['type' => 'loc', 'label' => 'City', 'required' => true, 'max' => 80],
            'state' => ['type' => 'loc', 'label' => 'State', 'required' => true, 'max' => 80],
            'address' => ['type' => 'loc', 'label' => 'Address', 'required' => true, 'max' => 255],
            'phone' => ['type' => 'text', 'label' => 'Phone', 'max' => 30],
            'timings' => ['type' => 'loc', 'label' => 'Timings', 'max' => 120],
            'services' => ['type' => 'loclist', 'label' => 'Services (one per line)'],
            'source_note' => ['type' => 'text', 'label' => 'Source note', 'max' => 500],
            'is_published' => ['type' => 'bool', 'label' => 'Published'],
        ];
    }

    protected function columns(): array
    {
        return [
            'Code' => fn ($r) => e($r->code).($r->is_demo ? ' <span class="text-violet-600">[sample]</span>' : ''),
            'Name' => fn ($r) => e($r->name->get('en')),
            'City' => fn ($r) => e($r->city->get('en')),
            'Published' => fn ($r) => $r->is_published ? 'Yes' : 'No',
        ];
    }

    protected function beforeDelete(Model $record): void
    {
        abort_if($record->jobListings()->exists(), 422, 'This centre is linked to job listings. Unpublish it instead.');
    }
}
