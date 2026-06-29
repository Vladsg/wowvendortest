<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use App\Repositories\TaskRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class TaskService
{
    public function __construct(
        private readonly TaskRepository $taskRepository
    ) {}

    public function getUserTasks(User $user, array $filters): LengthAwarePaginator
    {
        return $this->taskRepository->paginateForUser($user, $filters);
    }

    public function getTask(User $user, int $id): ?Task
    {
        return $this->taskRepository->findForUser($user, $id);
    }

    public function createTask(User $user, array $data): Task
    {
        return $this->taskRepository->create($user, $data);
    }

    public function updateTask(Task $task, array $data): Task
    {
        return $this->taskRepository->update($task, $data);
    }

    public function changeStatus(Task $task, string $status): Task
    {
        return $this->taskRepository->update($task, ['status' => $status]);
    }

    public function deleteTask(Task $task): bool
    {
        return $this->taskRepository->delete($task);
    }
}
