<?php

namespace App\Http\Controllers\Admin;

use App\Models\Agency;
use Illuminate\Database\Eloquent\Model;

class AgencyController extends ResourceController
{
    protected function model(): string
    {
        return Agency::class;
    }

    protected function routePrefix(): string
    {
        return 'admin.agencies';
    }

    protected function title(): string
    {
        return 'Licensed agencies';
    }

    protected function searchable(): array
    {
        return ['name', 'licence_number'];
    }

    protected function fields(?Model $record): array
    {
        return [
            'name' => ['type' => 'loc', 'label' => 'Agency name', 'required' => true, 'max' => 160],
            'licence_number' => ['type' => 'text', 'label' => 'Licence number (as on the official register)', 'required' => true, 'max' => 80, 'unique' => true],
            'city' => ['type' => 'loc', 'label' => 'City', 'required' => true, 'max' => 80],
            'state' => ['type' => 'loc', 'label' => 'State', 'required' => true, 'max' => 80],
            'status' => ['type' => 'select', 'label' => 'Licence status', 'required' => true, 'options' => ['active' => 'Active', 'renewal' => 'Under renewal', 'expired' => 'Expired', 'suspended' => 'Suspended']],
            'licensed_since' => ['type' => 'number', 'label' => 'Licensed since (year)', 'min' => 1950, 'maxValue' => (int) date('Y')],
            'rating' => ['type' => 'decimal', 'label' => 'Rating (0–5, staff-entered)', 'maxValue' => 5],
            'placements' => ['type' => 'number', 'label' => 'Placements (as reported)'],
            'services' => ['type' => 'loclist', 'label' => 'Services (one per line)'],
            'destinations' => ['type' => 'loclist', 'label' => 'Destinations (one per line)'],
            'phone' => ['type' => 'text', 'label' => 'Phone', 'max' => 30],
            'email' => ['type' => 'email', 'label' => 'Email'],
            'website' => ['type' => 'url', 'label' => 'Website', 'max' => 255],
            'source_note' => ['type' => 'text', 'label' => 'Source note', 'max' => 500],
            'is_published' => ['type' => 'bool', 'label' => 'Published'],
        ];
    }

    protected function columns(): array
    {
        return [
            'Name' => fn ($r) => e($r->name->get('en')).($r->is_demo ? ' <span class="text-violet-600">[sample]</span>' : ''),
            'Licence' => fn ($r) => e($r->licence_number),
            'City' => fn ($r) => e($r->city->get('en')),
            'Status' => fn ($r) => e($r->status),
            'Published' => fn ($r) => $r->is_published ? 'Yes' : 'No',
        ];
    }
}
