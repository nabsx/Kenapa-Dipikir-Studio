<?php

namespace App\Services;

use App\Enums\TaskStatus;
use App\Models\Content;
use App\Models\ProductionTask;
use Illuminate\Support\Facades\DB;

class ProductionTaskService
{
    public function __construct(private ActivityLogger $logger) {}

    public function create(Content $content, array $data): ProductionTask
    {
        return DB::transaction(function () use ($content, $data) {
            $task = $content->tasks()->create($data + [
                'status' => TaskStatus::Todo,
                'position' => (int) $content->tasks()->max('position') + 1,
            ]);
            $this->logger->log('task.created', "Menambah tugas \"{$task->title}\"", $task, $content);

            return $task;
        });
    }

    public function update(ProductionTask $task, array $data): void
    {
        DB::transaction(function () use ($task, $data) {
            $task->update($data);
            $this->logger->log('task.updated', "Mengubah tugas \"{$task->title}\"", $task, $task->content);
        });
    }

    public function setStatus(ProductionTask $task, TaskStatus $status): void
    {
        DB::transaction(function () use ($task, $status) {
            $old = $task->status;

            if ($old === $status) {
                return;
            }

            $task->update([
                'status' => $status,
                'completed_at' => $status === TaskStatus::Done ? now() : null,
            ]);
            $this->logger->log('task.status_changed', "Tugas \"{$task->title}\": {$old->label()} ke {$status->label()}",
                $task, $task->content, ['status' => $old->value], ['status' => $status->value]);
        });
    }

    public function delete(ProductionTask $task): void
    {
        DB::transaction(function () use ($task) {
            $this->logger->log('task.deleted', "Menghapus tugas \"{$task->title}\"", $task, $task->content);
            $task->delete();
        });
    }
}
