<?php

namespace App\Http\Controllers;

use App\Models\JobListing;
use App\Models\Post;
use App\Models\Report;
use App\Services\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['job', 'post'])],
            'id' => ['required', 'integer'],
            'reason' => ['required', Rule::in(Report::REASONS)],
            'details' => ['nullable', 'string', 'max:1000'],
        ]);

        $target = $data['type'] === 'job'
            ? JobListing::findOrFail($data['id'])
            : Post::findOrFail($data['id']);

        $this->authorize('view', $target);
        $this->authorize('report', $target);

        $report = Report::firstOrNew([
            'reporter_id' => $request->user()->id,
            'reportable_type' => $target->getMorphClass(),
            'reportable_id' => $target->getKey(),
        ]);
        $isNew = ! $report->exists;
        $report->fill(['reason' => $data['reason'], 'details' => $data['details'] ?? null]);
        $report->reporter_id = $request->user()->id;
        $report->reportable_type = $target->getMorphClass();
        $report->reportable_id = $target->getKey();
        $report->status = 'open';
        $report->save();

        if ($isNew) {
            Audit::log('report.created', $report, ['target' => $data['type'], 'target_id' => $target->getKey(), 'reason' => $data['reason']]);
        }

        return back()->with('status', __('ui.reportSent'));
    }
}
