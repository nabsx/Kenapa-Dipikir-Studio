<?php

namespace App\Http\Requests;

use App\Enums\BrandCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class StoreBrandAssetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('manage-brand');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', Rule::enum(BrandCategory::class)],
            'description' => ['nullable', 'string', 'max:2000'],
            'file' => ['required', File::types(BrandCategory::extensions())->max(BrandCategory::maxKb())],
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
