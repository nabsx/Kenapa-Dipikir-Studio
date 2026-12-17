<?php

namespace App\Http\Requests;

use App\Enums\AssetCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class StoreAssetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('edit-content');
    }

    public function rules(): array
    {
        $category = AssetCategory::tryFrom((string) $this->input('category'));

        return [
            'content_code' => ['required', 'string', Rule::exists('contents', 'content_code')->whereNull('deleted_at')],
            'category' => ['required', Rule::enum(AssetCategory::class)],
            'name' => ['nullable', 'string', 'max:150'],
            'storyboard_id' => ['nullable', 'integer'],
            'file' => $category
                ? ['required', File::types($category->extensions())->max($category->maxKb())]
                : ['required', 'file'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.uploaded' => 'Upload gagal. File kemungkinan melebihi batas upload_max_filesize atau post_max_size di php.ini.',
            'file.required' => 'Pilih file yang akan diunggah.',
        ];
    }
}
