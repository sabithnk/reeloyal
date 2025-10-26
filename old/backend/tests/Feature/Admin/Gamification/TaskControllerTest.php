<?php

namespace Tests\Feature\Admin\Gamification;

use Tests\TestCase;
use App\Models\User;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;

class TaskControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $admin;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->admin = User::factory()->create(['is_admin' => true]);
    }

    public function test_admin_can_view_tasks()
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.gamification.tasks.index'));

        $response->assertStatus(200)
            ->assertViewIs('admin.gamification.tasks.index');
    }

    public function test_admin_can_create_task()
    {
        $taskData = [
            'name' => 'Test Task',
            'description' => 'Test Description',
            'points' => 100,
            'type' => 'visit',
            'target_value' => 5,
            'start_date' => now(),
            'end_date' => now()->addDays(30),
            'is_active' => true
        ];

        $response = $this->actingAs($this->admin)
            ->post(route('admin.gamification.tasks.store'), $taskData);

        $response->assertRedirect(route('admin.gamification.tasks.index'));
        $this->assertDatabaseHas('tasks', $taskData);
    }

    public function test_admin_can_update_task()
    {
        $task = Task::factory()->create();
        $updateData = [
            'name' => 'Updated Task',
            'description' => 'Updated Description',
            'points' => 200,
            'type' => 'purchase',
            'target_value' => 10,
            'start_date' => now(),
            'end_date' => now()->addDays(60),
            'is_active' => true
        ];

        $response = $this->actingAs($this->admin)
            ->put(route('admin.gamification.tasks.update', $task), $updateData);

        $response->assertRedirect(route('admin.gamification.tasks.index'));
        $this->assertDatabaseHas('tasks', $updateData);
    }

    public function test_admin_can_delete_task()
    {
        $task = Task::factory()->create();

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.gamification.tasks.destroy', $task));

        $response->assertRedirect(route('admin.gamification.tasks.index'));
        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_admin_can_reset_task()
    {
        $task = Task::factory()->create();
        $user = User::factory()->create();
        
        // Create a user task record
        $task->users()->attach($user->id, [
            'progress' => 5,
            'is_completed' => true,
            'completed_at' => now()
        ]);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.gamification.tasks.reset', $task));

        $response->assertRedirect(route('admin.gamification.tasks.index'));
        $this->assertDatabaseMissing('user_tasks', [
            'user_id' => $user->id,
            'task_id' => $task->id
        ]);
    }

    public function test_non_admin_cannot_access_tasks()
    {
        $user = User::factory()->create(['is_admin' => false]);

        $response = $this->actingAs($user)
            ->get(route('admin.gamification.tasks.index'));

        $response->assertStatus(403);
    }
} 