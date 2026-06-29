<?php

namespace App\Repositories;

use App\Enums\TaskPriority;
use App\Models\Task;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

class TaskRepository
{
    public function paginateForUser(User $user, array $filters): LengthAwarePaginator
    {
        $cacheKey = $this->generateCacheKey($user->id, $filters);

        return Cache::tags(['user_tasks_' . $user->id])->remember($cacheKey, 60, function () use ($user, $filters) {
            $query = $user->tasks();

            if (!empty($filters['status'])) {
                $query->where('status', $filters['status']);
            }

            if (!empty($filters['priority'])) {
                $query->where('priority', $filters['priority']);
            }

            if (!empty($filters['due_from'])) {
                $query->where('due_date', '>=', $filters['due_from']);
            }

            if (!empty($filters['due_to'])) {
                $query->where('due_date', '<=', $filters['due_to']);
            }

            if (!empty($filters['search'])) {
                $query->where(function ($q) use ($filters) {
                    $q->where('title', 'like', '%' . $filters['search'] . '%')
                      ->orWhere('description', 'like', '%' . $filters['search'] . '%');
                });
            }

            $sort = $filters['sort'] ?? Task::DEFAULT_SORT;
            $direction = $filters['direction'] ?? Task::DEFAULT_DIRECTION;

            if ($sort === 'priority') {
                $query->orderByRaw("FIELD(priority, '". implode("', '",TaskPriority::sort($direction))."') ");
            } else {
                $query->orderBy($sort, $direction);
            }

            $perPage = $filters['per_page'] ?? 15;
            return $query->paginate($perPage);
        });
    }

    public function findForUser(User $user, int $id): Task|null
    {
        return $user->tasks()->find($id);
    }

    public function create(User $user, array $data): Task
    {
        $task = $user->tasks()->create($data);
        $this->invalidateUserCache($user->id);
        return $task;
    }

    public function update(Task $task, array $data): Task
    {
        $task->update($data);
        $this->invalidateUserCache($task->user_id);
        return $task->fresh();
    }

    public function delete(Task $task): bool
    {
        $result = $task->delete();
        $this->invalidateUserCache($task->user_id);
        return $result;
    }

    private function invalidateUserCache(int $userId): void
    {
        Cache::tags(['user_tasks_' . $userId])->flush();
    }

    private function generateCacheKey(int $userId, array $filters): string
    {
        return 'user_' . $userId . '_tasks_' . md5(serialize($filters));
    }
}
