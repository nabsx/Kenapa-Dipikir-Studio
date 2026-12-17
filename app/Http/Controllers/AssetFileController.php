<?php

namespace App\Http\Controllers;

use App\Models\BrandAsset;
use App\Models\ContentAsset;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** Semua file privat dilayani lewat sini; pengguna harus login dan aktif. */
class AssetFileController extends Controller
{
    public function show(ContentAsset $asset): Response
    {
        return $this->serve($asset->disk, $asset->file_path, $asset->name, $asset->extension, $asset->mime_type, true);
    }

    public function download(ContentAsset $asset): Response
    {
        return $this->serve($asset->disk, $asset->file_path, $asset->name, $asset->extension, $asset->mime_type, false);
    }

    public function showBrand(BrandAsset $brandAsset): Response
    {
        return $this->serve($brandAsset->disk, $brandAsset->file_path, $brandAsset->name, $brandAsset->extension, $brandAsset->mime_type, true);
    }

    public function downloadBrand(BrandAsset $brandAsset): Response
    {
        return $this->serve($brandAsset->disk, $brandAsset->file_path, $brandAsset->name, $brandAsset->extension, $brandAsset->mime_type, false);
    }

    private function serve(string $disk, string $path, string $name, string $extension, string $mime, bool $inline): Response
    {
        $storage = Storage::disk($disk);
        abort_unless($storage->exists($path), 404);

        $filename = (Str::slug($name) ?: 'file').'.'.$extension;
        $headers = ['Content-Type' => $mime, 'X-Content-Type-Options' => 'nosniff'];

        // File lokal dilayani dengan dukungan Range agar video bisa di-seek.
        if (config("filesystems.disks.{$disk}.driver") === 'local') {
            $absolute = $storage->path($path);

            return $inline
                ? response()->file($absolute, $headers)
                : response()->download($absolute, $filename, $headers);
        }

        return $inline
            ? $storage->response($path, $filename, $headers)
            : $storage->download($path, $filename, $headers);
    }
}
