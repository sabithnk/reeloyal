<?php

namespace Tests\Feature\Gamification;

use Tests\TestCase;
use App\Models\User;
use App\Models\Task;
use App\Models\UserTask;
use Illuminate\Foundation\Testing\RefreshDatabase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $task;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        $this->task = Task::create([
            'name' => 'Test Task',
            'description' => 'Test Description',
            'points' => 100,
            'type' => 'visit',
            'target_value' => 5,
            'start_date' => now(),
            'end_date' => now()->addDays(30),
            'is_active' => true
        ]);
    }

    public function test_user_can_view_tasks()
    {
        $response = $this->actingAs($this->user)
            ->get(route('gamification.tasks'));

        $response->assertStatus(200)
            ->assertViewIs('gamification.tasks')
            ->assertViewHas('tasks');
    }

    public function test_user_can_update_task_progress()
    {
        $response = $this->actingAs($this->user)
            ->post(route('gamification.tasks.progress', $this->task), [
                'progress' => 3
            ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('user_tasks', [
            'user_id' => $this->user->id,
            'task_id' => $this->task->id,
            'progress' => 3,
            'is_completed' => false
        ]);
    }

    public function test_user_can_complete_task()
    {
        $response = $this->actingAs($this->user)
            ->post(route('gamification.tasks.progress', $this->task), [
                'progress' => 5
            ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('user_tasks', [
            'user_id' => $this->user->id,
            'task_id' => $this->task->id,
            'progress' => 5,
            'is_completed' => true
        ]);

        $this->assertDatabaseHas('user_points', [
            'user_id' => $this->user->id,
            'points' => 100,
            'source_type' => 'task',
            'source_id' => $this->task->id
        ]);
    }

    public function test_user_cannot_update_inactive_task()
    {
        $this->task->update(['is_active' => false]);

        $response = $this->actingAs($this->user)
            ->post(route('gamification.tasks.progress', $this->task), [
                'progress' => 3
            ]);

        $response->assertStatus(403);
    }

    public function test_user_cannot_update_expired_task()
    {
        $this->task->update(['end_date' => now()->subDay()]);

        $response = $this->actingAs($this->user)
            ->post(route('gamification.tasks.progress', $this->task), [
                'progress' => 3
            ]);

        $response->assertStatus(403);
    }
} 