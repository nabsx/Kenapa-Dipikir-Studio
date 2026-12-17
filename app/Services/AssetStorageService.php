<?php

namespace App\Services;

use App\Enums\AssetCategory;
use App\Enums\BrandCategory;
use App\Enums\ContentStatus;
use App\Models\BrandAsset;
use App\Models\Content;
use App\Models\ContentAsset;
use App\Models\Storyboard;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class AssetStorageService
{
    /** Setelah dipublikasikan video final dan thumbnail tidak boleh diganti. */
    private const LOCKED_STATUSES = [ContentStatus::Published];

    /** Mengganti video final pada tahap ini membatalkan QC/approval dan mengembalikan konten ke Ready for QC. */
    private const REOPEN_STATUSES = [ContentStatus::ReadyForQc, ContentStatus::ReadyForApproval, ContentStatus::Approved];

    public function __construct(
        private ActivityLogger $logger,
        private QcService $qc,
        private ApprovalService $approvals,
    ) {}

    public function disk(): string
    {
        return (string) config('kdp.storage_disk');
    }

    public function storeForContent(Content $content, UploadedFile $file, AssetCategory $category, ?string $name = null, ?int $sceneId = null): ContentAsset
    {
        if ($sceneId !== null && ! Storyboard::where('content_id', $content->id)->whereKey($sceneId)->exists()) {
            throw new DomainException('Scene tidak ditemukan pada konten ini.');
        }

        $meta = $this->put($file, "content-assets/{$content->id}", $category->extensions());

        try {
            return DB::transaction(function () use ($content, $category, $name, $sceneId, $meta) {
                $asset = ContentAsset::create([
                    'content_id' => $content->id,
                    'storyboard_id' => $sceneId,
                    'category' => $category,
                    'name' => $this->displayName($name, $meta['original']),
                    'original_name' => $meta['original'],
                    'disk' => $meta['disk'],
                    'file_path' => $meta['path'],
                    'mime_type' => $meta['mime'],
                    'extension' => $meta['ext'],
                    'size' => $meta['size'],
                    'checksum' => $meta['checksum'],
                    'uploaded_by' => auth()->id(),
                ]);
                $this->logger->log('asset.uploaded', "Mengunggah {$category->label()}: {$asset->name}", $asset, $content);

                return $asset;
            });
        } catch (Throwable $e) {
            Storage::disk($meta['disk'])->delete($meta['path']);

            throw $e;
        }
    }

    public function deleteAsset(ContentAsset $asset): void
    {
        DB::transaction(function () use ($asset) {
            $content = Content::whereKey($asset->content_id)->lockForUpdate()->first();

            if ($content && in_array($asset->id, [$content->final_asset_id, $content->thumbnail_asset_id], true)) {
                throw new DomainException('Aset ini dipakai sebagai video final atau thumbnail. Pilih aset lain terlebih dahulu.');
            }

            $asset->delete();
            $this->logger->log('asset.deleted', "Menghapus aset: {$asset->name}", $asset, $content);
        });

        Storage::disk($asset->disk)->delete($asset->file_path);
    }

    /** @param 'final'|'thumbnail' $slot */
    public function select(Content $content, ContentAsset $asset, string $slot): void
    {
        DB::transaction(function () use ($content, $asset, $slot) {
            $locked = Content::whereKey($content->id)->lockForUpdate()->firstOrFail();
            $expected = $slot === 'final' ? AssetCategory::FinalVideo : AssetCategory::Thumbnail;

            if ($asset->content_id !== $locked->id || $asset->category !== $expected) {
                throw new DomainException("Aset ini bukan {$expected->label()} milik konten ini.");
            }

            if (in_array($locked->status, self::LOCKED_STATUSES, true)) {
                throw new DomainException('Konten sudah dipublikasikan. Video final dan thumbnail tidak bisa diganti.');
            }

            $column = $slot === 'final' ? 'final_asset_id' : 'thumbnail_asset_id';

            if ($locked->{$column} === $asset->id) {
                return;
            }

            $locked->forceFill([$column => $asset->id])->save();
            $this->logger->log('asset.selected', "Memilih {$expected->label()}: {$asset->name}", $asset, $locked);

            if ($slot === 'final' && in_array($locked->status, self::REOPEN_STATUSES, true)) {
                $this->qc->invalidateForNewFinal($locked);
            } elseif ($slot === 'thumbnail') {
                $this->approvals->invalidateForNewThumbnail($locked);
            }
        });
    }

    public function storeBrand(UploadedFile $file, BrandCategory $category, string $name, ?string $description): BrandAsset
    {
        $meta = $this->put($file, 'brand-assets', BrandCategory::extensions());

        try {
            return DB::transaction(function () use ($category, $name, $description, $meta) {
                $asset = BrandAsset::create([
                    'name' => $name,
                    'category' => $category,
                    'description' => $description,
                    'disk' => $meta['disk'],
                    'file_path' => $meta['path'],
                    'mime_type' => $meta['mime'],
                    'extension' => $meta['ext'],
                    'size' => $meta['size'],
                    'checksum' => $meta['checksum'],
                    'uploaded_by' => auth()->id(),
                ]);
                $this->logger->log('brand.uploaded', "Mengunggah brand asset: {$asset->name}", $asset);

                return $asset;
            });
        } catch (Throwable $e) {
            Storage::disk($meta['disk'])->delete($meta['path']);

            throw $e;
        }
    }

    public function deleteBrand(BrandAsset $asset): void
    {
        DB::transaction(function () use ($asset) {
            $asset->delete();
            $this->logger->log('brand.deleted', "Menghapus brand asset: {$asset->name}", $asset);
        });

        Storage::disk($asset->disk)->delete($asset->file_path);
    }

    /** @return array{disk: string, path: string, mime: string, ext: string, size: int, checksum: string, original: string} */
    private function put(UploadedFile $file, string $directory, array $allowed): array
    {
        $ext = strtolower($file->getClientOriginalExtension());

        if (! in_array($ext, $allowed, true)) {
            throw new DomainException('Ekstensi file tidak diizinkan.');
        }

        $disk = $this->disk();
        $checksum = hash_file('sha256', $file->getRealPath());
        $path = $file->storeAs($directory, Str::uuid()->toString().'.'.$ext, ['disk' => $disk]);

        if ($path === false) {
            throw new DomainException('File gagal disimpan. Periksa izin folder storage.');
        }

        return [
            'disk' => $disk,
            'path' => $path,
            'mime' => $file->getMimeType() ?: 'application/octet-stream',
            'ext' => $ext,
            'size' => (int) $file->getSize(),
            'checksum' => $checksum,
            'original' => Str::limit($file->getClientOriginalName(), 250, ''),
        ];
    }

    private function displayName(?string $name, string $original): string
    {
        $name = trim((string) $name);

        return $name !== '' ? $name : Str::limit(pathinfo($original, PATHINFO_FILENAME), 150, '');
    }
}
