<?php

namespace App\Http\Controllers\Admin;

use App\Models\FeaturedSlide;
use App\Models\JobListing;
use App\Support\Tone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SlideController extends ResourceController
{
    protected function model(): string
    {
        return FeaturedSlide::class;
    }

    protected function routePrefix(): string
    {
        return 'admin.slides';
    }

    protected function title(): string
    {
        return 'Featured slides';
    }

    protected function query(): Builder
    {
        return FeaturedSlide::query()->orderBy('sort_order')->orderBy('id');
    }

    protected function fields(?Model $record): array
    {
        return [
            'title' => ['type' => 'loc', 'label' => 'Title', 'required' => true, 'max' => 120],
            'subtitle' => ['type' => 'loc', 'label' => 'Subtitle', 'max' => 200],
            'cta' => ['type' => 'loc', 'label' => 'Button label', 'required' => true, 'max' => 40],
            'tone' => ['type' => 'select', 'label' => 'Colour', 'required' => true, 'options' => array_combine(Tone::KEYS, Tone::KEYS)],
            'action_type' => ['type' => 'select', 'label' => 'Action', 'required' => true, 'options' => ['jobs' => 'Jobs list (value = scope)', 'service' => 'Service (value = cv/verifier/licence/centres/govt)', 'compose' => 'Create post', 'url' => 'Internal path (value starts with /)']],
            'action_value' => ['type' => 'text', 'label' => 'Action value', 'max' => 255, 'rules' => [function ($attr, $value, $fail) {
                $type = request('action_type');
                $ok = match ($type) {
                    'jobs' => in_array($value, JobListing::SCOPES, true),
                    'service' => in_array($value, ['cv', 'verifier', 'licence', 'centres', 'govt'], true),
                    'compose' => true,
                    // Only same-site relative paths: no open redirects or javascript: URLs.
                    'url' => is_string($value) && preg_match('#^/(?!/)[A-Za-z0-9/_\-?=&.%]*$#', $value) === 1,
                    default => false,
                };
                if (! $ok) {
                    $fail('The action value does not match the selected action.');
                }
            }]],
            'sort_order' => ['type' => 'number', 'label' => 'Sort order', 'maxValue' => 65535],
            'is_active' => ['type' => 'bool', 'label' => 'Active'],
        ];
    }

    protected function columns(): array
    {
        return [
            'Title' => fn ($r) => e($r->title->get('en')),
            'Action' => fn ($r) => e($r->action_type.' '.$r->action_value),
            'Order' => fn ($r) => (string) $r->sort_order,
            'Active' => fn ($r) => $r->is_active ? 'Yes' : 'No',
        ];
    }
}
