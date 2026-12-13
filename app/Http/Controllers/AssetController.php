<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssetController extends Controller
{
    public function index(): View
    {
        $assetList = Asset::withCount([
            'vulnerabilities as total_findings_count',
            'vulnerabilities as open_findings_count' => fn ($q) => $q->where('status', '!=', 'Closed'),
        ])->orderBy('id')->get();

        return view('assets.index', compact('assetList'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'asset_name' => ['required', 'string', 'min:3', 'max:100'],
            'environment' => ['required', Rule::in(Asset::ENVIRONMENTS)],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'asset_name.required' => 'Nama aset wajib diisi (3 sampai 100 karakter).',
            'asset_name.min' => 'Nama aset wajib diisi (3 sampai 100 karakter).',
            'asset_name.max' => 'Nama aset wajib diisi (3 sampai 100 karakter).',
            'environment.required' => 'Environment tidak valid.',
            'environment.in' => 'Environment tidak valid.',
            'description.max' => 'Deskripsi maksimal 500 karakter.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('assets.index')
                ->withErrors($validator)
                ->withInput()
                ->with('toast', ['type' => 'danger', 'message' => 'Periksa kembali isian aset.']);
        }

        $validated = $validator->validated();

        Asset::create([
            'asset_name' => trim($validated['asset_name']),
            'environment' => $validated['environment'],
            'description' => trim((string) ($validated['description'] ?? '')),
        ]);

        return redirect()->route('assets.index')
            ->with('toast', ['type' => 'success', 'message' => 'Aset berhasil ditambahkan.']);
    }
}
