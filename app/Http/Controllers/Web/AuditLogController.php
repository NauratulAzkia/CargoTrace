<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = AuditLog::with('actor')->orderByDesc('created_at')->orderByDesc('id');

        if ($action = $request->string('action')->trim()->toString()) {
            $query->where('action', $action);
        }

        if ($entityType = $request->string('entity_type')->trim()->toString()) {
            $query->where('entity_type', $entityType);
        }

        $logs = $query->paginate(20)->withQueryString();
        $actions = AuditLog::select('action')->distinct()->orderBy('action')->pluck('action');

        return view('audit-logs.index', compact('logs', 'actions'));
    }
}
