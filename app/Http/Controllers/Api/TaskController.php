<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\TaskIndexRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Requests\UpdateTaskStatusRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use App\Services\TaskService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;

class TaskController extends Controller
{
    public function __construct(
        private readonly TaskService $taskService
    ) {}

    /**
     * @OA\Get(
     *     path="/api/tasks",
     *     tags={"Tasks"},
     *     summary="Get list of tasks",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="status", in="query", @OA\Schema(type="string", enum={"todo","in_progress","done"})),
     *     @OA\Parameter(name="priority", in="query", @OA\Schema(type="string", enum={"low","medium","high"})),
     *     @OA\Parameter(name="due_from", in="query", @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="due_to", in="query", @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="search", in="query", @OA\Schema(type="string")),
     *     @OA\Parameter(name="sort", in="query", @OA\Schema(type="string", enum={"created_at", "due_date", "priority"})),
     *     @OA\Parameter(name="direction", in="query", @OA\Schema(type="string", enum={"asc", "desc"})),
     *     @OA\Parameter(name="page", in="query", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="per_page", in="query", @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Tasks fetched successfully")
     * )
     */
    public function index(TaskIndexRequest $request): JsonResponse
    {
        if (!auth()->check()) {
            return $this->unauthorized();
        }
        $tasks = $this->taskService->getUserTasks(auth()->user(), $request->validated());

        return $this->success('Tasks fetched successfully', TaskResource::collection($tasks), [
            'current_page' => $tasks->currentPage(),
            'per_page' => $tasks->perPage(),
            'total' => $tasks->total(),
            'last_page' => $tasks->lastPage(),
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/tasks",
     *     tags={"Tasks"},
     *     summary="Create a new task",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"title","status","priority"},
     *             @OA\Property(property="title", type="string", example="Fix payment webhook"),
     *             @OA\Property(property="description", type="string", example="Handle failed webhook retry"),
     *             @OA\Property(property="status", type="string", enum={"todo", "in_progress", "done"}, example="todo"),
     *             @OA\Property(property="priority", type="string", enum={"low", "medium", "high"}, example="high"),
     *             @OA\Property(property="due_date", type="string", format="date-time", example="2026-07-01 12:00:00")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Task created successfully"),
     *     @OA\Response(response=422, description="Validation failed")
     * )
     */
    public function store(StoreTaskRequest $request): JsonResponse
    {
        $task = $this->taskService->createTask(auth()->user(), $request->validated());

        return $this->success('Task created successfully', new TaskResource($task));
    }

    /**
     * @OA\Get(
     *     path="/api/tasks/{task}",
     *     tags={"Tasks"},
     *     summary="Get a single task",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="task", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Task fetched successfully"),
     *     @OA\Response(response=404, description="Resource not found"),
     *     @OA\Response(response=403, description="Forbidden")
     * )
     */
    public function show(Task $task): JsonResponse
    {
        try {
            $this->authorize('view', $task);
        } catch (AuthorizationException $e) {
            return $this->forbidden();
        }

        return $this->success('Task fetched successfully', new TaskResource($task));
    }

    /**
     * @OA\Put(
     *     path="/api/tasks/{task}",
     *     tags={"Tasks"},
     *     summary="Update a task",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="task", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"title","status","priority"},
     *             @OA\Property(property="title", type="string", example="Fix payment webhook"),
     *             @OA\Property(property="description", type="string", example="Updated description"),
     *             @OA\Property(property="status", type="string", enum={"todo", "in_progress", "done"}, example="in_progress"),
     *             @OA\Property(property="priority", type="string", enum={"low", "medium", "high"}, example="medium"),
     *             @OA\Property(property="due_date", type="string", format="date-time", example="2026-07-02 12:00:00")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Task updated successfully"),
     *     @OA\Response(response=404, description="Resource not found"),
     *     @OA\Response(response=403, description="Forbidden")
     * )
     */
    public function update(UpdateTaskRequest $request, Task $task): JsonResponse
    {
        $this->authorize('update', $task);

        $task = $this->taskService->updateTask($task, $request->validated());

        return $this->success('Task updated successfully', new TaskResource($task));
    }

    /**
     * @OA\Patch(
     *     path="/api/tasks/{task}/status",
     *     tags={"Tasks"},
     *     summary="Update task status",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="task", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"status"},
     *             @OA\Property(property="status", type="string", enum={"todo", "in_progress", "done"}, example="done")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Task status updated successfully"),
     *     @OA\Response(response=404, description="Resource not found"),
     *     @OA\Response(response=403, description="Forbidden")
     * )
     */
    public function updateStatus(UpdateTaskStatusRequest $request, Task $task): JsonResponse
    {
        $this->authorize('update', $task);

        $task = $this->taskService->changeStatus($task, $request->validated()['status']);

        return $this->success('Task status updated successfully', [
            'id' => $task->id,
            'title' => $task->title,
            'status' => $task->status,
        ]);
    }

    /**
     * @OA\Delete(
     *     path="/api/tasks/{task}",
     *     tags={"Tasks"},
     *     summary="Delete a task",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="task", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Task deleted successfully"),
     *     @OA\Response(response=404, description="Resource not found"),
     *     @OA\Response(response=403, description="Forbidden")
     * )
     */
    public function destroy(Task $task): JsonResponse
    {
        $this->authorize('delete', $task);

        $this->taskService->deleteTask($task);

        return $this->deleted('Task deleted successfully');
    }
}
