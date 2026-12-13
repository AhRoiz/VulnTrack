<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $logs = AuditLog::visibleTo($request->user())
            ->with(['user', 'vulnerability'])
            ->orderByDesc('id')
            ->get();

        return view('audit_logs.index', compact('logs'));
    }
}
