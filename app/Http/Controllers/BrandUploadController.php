<?php

namespace App\Http\Controllers;

use App\Enums\BrandCategory;
use App\Http\Requests\StoreBrandAssetRequest;
use App\Services\AssetStorageService;
use DomainException;
use Illuminate\Http\RedirectResponse;

class BrandUploadController extends Controller
{
    public function store(StoreBrandAssetRequest $request, AssetStorageService $assets): RedirectResponse
    {
        try {
            $assets->storeBrand(
                $request->file('file'),
                BrandCategory::from($request->validated('category')),
                $request->validated('name'),
                $request->validated('description'),
            );
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['file' => $e->getMessage()]);
        }

        return back()->with('status', 'Brand asset diunggah.');
    }
}
