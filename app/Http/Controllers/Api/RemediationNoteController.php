<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreRemediationNoteRequest;
use App\Http\Resources\RemediationNoteResource;
use App\Models\Vulnerability;
use App\Services\VulnerabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class RemediationNoteController extends Controller
{
    public function __construct(private VulnerabilityService $vulnerabilityService)
    {
    }

    public function index(Vulnerability $vulnerability): AnonymousResourceCollection
    {
        Gate::authorize('view', $vulnerability);

        $notes = $vulnerability->remediationNotes()
            ->with('user')
            ->orderByDesc('id')
            ->get();

        return RemediationNoteResource::collection($notes);
    }

    public function store(StoreRemediationNoteRequest $request, Vulnerability $vulnerability): JsonResponse
    {
        $validated = $request->validated();

        $note = $this->vulnerabilityService->addRemediationNote(
            $vulnerability,
            $request->user(),
            $validated['patch_summary'],
            $validated['commit_url']
        );

        return (new RemediationNoteResource($note))
            ->additional(['message' => 'Catatan remediasi berhasil ditambahkan.'])
            ->response()
            ->setStatusCode(201);
    }
}
