<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreAssetRequest;
use App\Http\Requests\Api\UpdateAssetRequest;
use App\Http\Resources\AssetResource;
use App\Models\Asset;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class AssetController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Asset::class);

        $query = Asset::withCount([
            'vulnerabilities as total_findings_count',
            'vulnerabilities as open_findings_count' => fn ($q) => $q->where('status', '!=', 'Closed'),
        ])->orderBy('id');

        $env = $request->query('environment');
        if (is_string($env) && in_array($env, Asset::ENVIRONMENTS, true)) {
            $query->where('environment', $env);
        }

        return AssetResource::collection($query->get());
    }

    public function store(StoreAssetRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $asset = Asset::create([
            'asset_name' => trim($validated['asset_name']),
            'environment' => $validated['environment'],
            'description' => trim((string) ($validated['description'] ?? '')),
        ]);

        return (new AssetResource($asset))
            ->additional(['message' => 'Aset berhasil ditambahkan.'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Asset $asset): AssetResource
    {
        Gate::authorize('view', $asset);

        $asset->loadCount([
            'vulnerabilities as total_findings_count',
            'vulnerabilities as open_findings_count' => fn ($q) => $q->where('status', '!=', 'Closed'),
        ]);

        return new AssetResource($asset);
    }

    public function update(UpdateAssetRequest $request, Asset $asset): JsonResponse
    {
        $validated = $request->validated();

        if (array_key_exists('asset_name', $validated)) {
            $asset->asset_name = trim($validated['asset_name']);
        }
        if (array_key_exists('environment', $validated)) {
            $asset->environment = $validated['environment'];
        }
        if (array_key_exists('description', $validated)) {
            $asset->description = trim((string) ($validated['description'] ?? ''));
        }

        $asset->save();

        return (new AssetResource($asset))
            ->additional(['message' => 'Aset berhasil diperbarui.'])
            ->response()
            ->setStatusCode(200);
    }

    public function destroy(Asset $asset): JsonResponse
    {
        Gate::authorize('delete', $asset);

        if ($asset->vulnerabilities()->exists()) {
            return response()->json([
                'message' => 'Aset tidak dapat dihapus karena masih memiliki tiket kerentanan terkait.',
            ], 409);
        }

        try {
            $asset->delete();
        } catch (QueryException) {
            return response()->json([
                'message' => 'Aset tidak dapat dihapus karena masih direferensikan data lain.',
            ], 409);
        }

        return response()->json([
            'message' => 'Aset berhasil dihapus.',
        ], 200);
    }
}
