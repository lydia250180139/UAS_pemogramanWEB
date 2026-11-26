<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = AuditLog::query()->with('user')->latest();

        if ($action = $request->query('action')) {
            $query->where('action', $action);
        }
        if ($entityType = $request->query('entity_type')) {
            $query->where('entity_type', $entityType);
        }
        if ($search = trim((string) $request->query('search', ''))) {
            $query->where('description', 'like', "%{$search}%");
        }

        return view('admin.audit-logs.index', [
            'logs' => $query->paginate(20)->withQueryString(),
            'actions' => AuditLog::query()->distinct()->pluck('action'),
            'entityTypes' => AuditLog::query()->distinct()->pluck('entity_type'),
        ]);
    }
}
