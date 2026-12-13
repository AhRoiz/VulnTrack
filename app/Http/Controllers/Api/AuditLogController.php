<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AuditLogResource;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AuditLogController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = AuditLog::visibleTo($request->user())
            ->with(['user', 'vulnerability'])
            ->orderByDesc('id');

        $vulnId = $request->query('vulnerability_id');
        if (is_string($vulnId) && ctype_digit($vulnId)) {
            $query->where('vulnerability_id', (int) $vulnId);
        }

        return AuditLogResource::collection($query->get());
    }
}
