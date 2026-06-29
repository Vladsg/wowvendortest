<?php

namespace Tests\Feature\Tasks;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_task(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)
                         ->postJson('/api/tasks', [
                             'title' => 'Test Task',
                             'status' => 'todo',
                             'priority' => 'high',
                         ]);

        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                     'message' => 'Task created successfully',
                     'data' => [
                         'title' => 'Test Task',
                         'status' => 'todo',
                         'priority' => 'high',
                     ],
                 ]);
    }

    public function test_user_can_view_only_own_tasks(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $task1 = Task::factory()->create(['user_id' => $user1->id]);
        $task2 = Task::factory()->create(['user_id' => $user2->id]);

        $token = $user1->createToken('test')->plainTextToken;

        $response = $this->withToken($token)
                         ->getJson('/api/tasks');

        $response->assertStatus(200)
                 ->assertJsonCount(1, 'data')
                 ->assertJsonPath('data.0.id', $task1->id);
    }

    public function test_user_can_update_own_task(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id]);
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)
                         ->putJson("/api/tasks/{$task->id}", [
                             'title' => 'Updated Task',
                             'status' => 'in_progress',
                             'priority' => 'medium',
                         ]);

        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                     'data' => [
                         'title' => 'Updated Task',
                         'status' => 'in_progress',
                     ],
                 ]);
    }

    public function test_user_cannot_update_another_users_task(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user2->id]);
        $token = $user1->createToken('test')->plainTextToken;

        $response = $this->withToken($token)
                         ->putJson("/api/tasks/{$task->id}", [
                             'title' => 'Updated Task',
                             'status' => 'in_progress',
                             'priority' => 'medium',
                         ]);

        $response->assertStatus(403);
    }

    public function test_user_can_delete_own_task(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id]);
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)
                         ->deleteJson("/api/tasks/{$task->id}");

        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                     'message' => 'Task deleted successfully',
                 ]);

        $this->assertDeleted('tasks', ['id' => $task->id]);
    }

    public function test_task_list_filters_by_status(): void
    {
        $user = User::factory()->create();

        Task::factory()->create(['user_id' => $user->id, 'status' => 'todo']);
        Task::factory()->create(['user_id' => $user->id, 'status' => 'in_progress']);
        Task::factory()->create(['user_id' => $user->id, 'status' => 'done']);

        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)
                         ->getJson('/api/tasks?status=todo');

        $response->assertStatus(200)
                 ->assertJsonCount(1, 'data')
                 ->assertJsonPath('data.0.status', 'todo');
    }

    public function test_task_list_filters_by_priority(): void
    {
        $user = User::factory()->create();

        Task::factory()->create(['user_id' => $user->id, 'priority' => 'low']);
        Task::factory()->create(['user_id' => $user->id, 'priority' => 'medium']);
        Task::factory()->create(['user_id' => $user->id, 'priority' => 'high']);

        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)
                         ->getJson('/api/tasks?priority=high');

        $response->assertStatus(200)
                 ->assertJsonCount(1, 'data')
                 ->assertJsonPath('data.0.priority', 'high');
    }

    public function test_user_can_change_task_status(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create([
            'user_id' => $user->id,
            'status' => 'todo',
        ]);
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)
                         ->patchJson("/api/tasks/{$task->id}/status", [
                             'status' => 'done',
                         ]);

        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                     'message' => 'Task status updated successfully',
                     'data' => [
                         'status' => 'done',
                     ],
                 ]);
    }
}
