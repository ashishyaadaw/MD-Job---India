<?php

namespace App\Http\Controllers\Admin;

use App\Models\GovtVacancy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class GovtVacancyController extends ResourceController
{
    protected function model(): string
    {
        return GovtVacancy::class;
    }

    protected function routePrefix(): string
    {
        return 'admin.govt-vacancies';
    }

    protected function title(): string
    {
        return 'Government vacancies';
    }

    protected function searchable(): array
    {
        return ['title', 'department', 'notification_number'];
    }

    protected function fields(?Model $record): array
    {
        return [
            'department' => ['type' => 'loc', 'label' => 'Department / board', 'required' => true, 'max' => 160],
            'title' => ['type' => 'loc', 'label' => 'Notice title', 'required' => true, 'max' => 200],
            'notification_number' => ['type' => 'text', 'label' => 'Notification number', 'max' => 120],
            'level' => ['type' => 'select', 'label' => 'Level', 'required' => true, 'options' => ['central' => 'Central', 'state' => 'State']],
            'state' => ['type' => 'loc', 'label' => 'State / region', 'required' => true, 'max' => 80],
            'posts_count' => ['type' => 'number', 'label' => 'Number of posts'],
            'qualification' => ['type' => 'loc', 'label' => 'Qualification', 'max' => 200],
            'age_limit' => ['type' => 'loc', 'label' => 'Age limit', 'max' => 120],
            'fee' => ['type' => 'loc', 'label' => 'Fee', 'max' => 120],
            'application_start' => ['type' => 'date', 'label' => 'Applications open'],
            'last_date' => ['type' => 'date', 'label' => 'Last date', 'required' => true],
            'exam_date' => ['type' => 'date', 'label' => 'Exam date'],
            'source_url' => ['type' => 'url', 'label' => 'Official notification URL (required to publish)', 'max' => 500],
            'status' => ['type' => 'select', 'label' => 'Status', 'required' => true, 'options' => ['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived'],
                'rules' => [function ($attr, $value, $fail) {
                    if ($value === 'published' && ! request('source_url')) {
                        $fail('A published notice needs its official source URL.');
                    }
                }]],
        ];
    }

    protected function columns(): array
    {
        return [
            'Title' => fn ($r) => e($r->title->get('en')).($r->is_demo ? ' <span class="text-violet-600">[sample]</span>' : ''),
            'Level' => fn ($r) => e($r->level),
            'Last date' => fn ($r) => e($r->last_date?->format('d M Y')),
            'Status' => fn ($r) => e($r->status),
        ];
    }

    protected function beforeSave(Model $record, Request $request, bool $creating): void
    {
        $record->last_checked_at ??= now();
    }
}
