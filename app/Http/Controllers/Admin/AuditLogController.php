<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $action = trim((string) $request->query('action'));
        $actor = $request->query('actor');

        return view('admin.audit', [
            'action' => $action,
            'actor' => $actor,
            'logs' => AuditLog::with('actor:id,name,account_type')
                ->when($action !== '', fn ($q) => $q->where('action', 'like', addcslashes($action, '%_\\').'%'))
                ->when(is_numeric($actor), fn ($q) => $q->where('actor_id', (int) $actor))
                ->latest('id')->paginate(50)->withQueryString(),
        ]);
    }
}
