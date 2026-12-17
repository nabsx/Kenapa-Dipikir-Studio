<?php

namespace App\Http\Controllers;

use App\Enums\AssetCategory;
use App\Http\Requests\StoreAssetRequest;
use App\Models\Content;
use App\Services\AssetStorageService;
use DomainException;
use Illuminate\Http\RedirectResponse;

class AssetUploadController extends Controller
{
    public function store(StoreAssetRequest $request, AssetStorageService $assets): RedirectResponse
    {
        $content = Content::where('content_code', $request->validated('content_code'))->firstOrFail();
        $sceneId = $request->validated('storyboard_id');

        try {
            $assets->storeForContent(
                $content,
                $request->file('file'),
                AssetCategory::from($request->validated('category')),
                $request->validated('name'),
                $sceneId ? (int) $sceneId : null,
            );
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['file' => $e->getMessage()]);
        }

        return back()->with('status', 'Aset diunggah.');
    }
}
