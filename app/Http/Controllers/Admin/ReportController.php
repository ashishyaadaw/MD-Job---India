<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Report;
use App\Services\Audit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), ['open', 'resolved', 'dismissed'], true) ? $request->query('status') : 'open';

        return view('admin.reports.index', [
            'status' => $status,
            'reports' => Report::with(['reporter:id,name', 'reportable', 'resolver:id,name'])
                ->where('status', $status)->latest('id')->paginate(25)->withQueryString(),
        ]);
    }

    public function resolve(Request $request, Report $report): RedirectResponse
    {
        abort_unless($report->status === 'open', 422);
        $data = $request->validate([
            'status' => ['required', Rule::in(['resolved', 'dismissed'])],
            'resolution_note' => ['nullable', 'string', 'max:1000'],
        ]);
        $report->forceFill([
            'status' => $data['status'],
            'resolution_note' => $data['resolution_note'] ?? null,
            'resolved_by' => $request->user()->id,
            'resolved_at' => now(),
        ])->save();
        Audit::log('report.'.$data['status'], $report, ['target' => $report->reportable_type.'#'.$report->reportable_id]);

        return back()->with('status', 'Report '.$data['status'].'.');
    }
}
