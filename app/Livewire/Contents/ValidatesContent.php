<?php

namespace App\Livewire\Contents;

use App\Enums\Platform;
use App\Enums\Priority;
use App\Models\Content;
use Illuminate\Validation\Rule;

trait ValidatesContent
{
    /** Deadline ditampilkan dalam WIB dan disimpan dalam UTC. */
    protected function contentForm(?Content $content = null): array
    {
        return [
            'title' => $content?->title ?? '',
            'category_id' => (string) ($content?->category_id ?? ''),
            'hook' => $content?->hook ?? '',
            'description' => $content?->description ?? '',
            'target_platform' => $content?->target_platform->value ?? 'both',
            'target_duration' => (string) ($content?->target_duration ?? ''),
            'priority' => (string) ($content?->priority->value ?? 2),
            'deadline_at' => $content?->deadline_at?->timezone('Asia/Jakarta')->format('Y-m-d\TH:i') ?? '',
            'notes' => $content?->notes ?? '',
        ];
    }

    protected function validatedContent(): array
    {
        $data = $this->validate([
            'form.title' => ['required', 'string', 'max:200'],
            'form.category_id' => ['required', 'exists:categories,id'],
            'form.hook' => ['nullable', 'string', 'max:5000'],
            'form.description' => ['nullable', 'string', 'max:5000'],
            'form.target_platform' => ['required', Rule::enum(Platform::class)],
            'form.target_duration' => ['nullable', 'integer', 'min:1', 'max:600'],
            'form.priority' => ['required', Rule::enum(Priority::class)],
            'form.deadline_at' => ['nullable', 'date'],
            'form.notes' => ['nullable', 'string', 'max:5000'],
        ])['form'];

        $data = array_map(fn ($value) => $value === '' ? null : $value, $data);

        if ($data['deadline_at'] ?? null) {
            $data['deadline_at'] = \Illuminate\Support\Carbon::parse($data['deadline_at'], 'Asia/Jakarta')->utc();
        }

        return $data;
    }
}
