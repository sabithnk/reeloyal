<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Task;
use App\Models\UserTask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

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
            'type' => 'purchase',
            'target_value' => 1000,
            'is_active' => true,
            'start_date' => now(),
            'end_date' => now()->addDays(30),
        ]);
    }

    /** @test */
    public function user_can_start_task()
    {
        $userTask = $this->task->startForUser($this->user);

        $this->assertInstanceOf(UserTask::class, $userTask);
        $this->assertEquals($this->user->id, $userTask->user_id);
        $this->assertEquals($this->task->id, $userTask->task_id);
        $this->assertEquals('in_progress', $userTask->status);
    }

    /** @test */
    public function user_can_update_task_progress()
    {
        $userTask = $this->task->startForUser($this->user);
        $progressData = ['current_value' => 500];

        $updatedTask = $this->task->updateUserProgress($this->user, $progressData);

        $this->assertInstanceOf(UserTask::class, $updatedTask);
        $this->assertEquals(500, $updatedTask->progress_data['current_value']);
    }

    /** @test */
    public function task_is_completed_when_target_reached()
    {
        $userTask = $this->task->startForUser($this->user);
        $progressData = ['current_value' => 1000];

        $updatedTask = $this->task->updateUserProgress($this->user, $progressData);

        $this->assertTrue($updatedTask->isCompleted());
        $this->assertEquals('completed', $updatedTask->status);
    }

    /** @test */
    public function user_gets_points_when_task_completed()
    {
        $initialPoints = $this->user->points;
        $userTask = $this->task->startForUser($this->user);
        $progressData = ['current_value' => 1000];

        $this->task->updateUserProgress($this->user, $progressData);
        $this->user->refresh();

        $this->assertEquals($initialPoints + $this->task->points, $this->user->points);
    }

    /** @test */
    public function task_progress_percentage_is_calculated_correctly()
    {
        $userTask = $this->task->startForUser($this->user);
        $progressData = ['current_value' => 500];

        $updatedTask = $this->task->updateUserProgress($this->user, $progressData);

        $this->assertEquals(50.0, $updatedTask->getProgressPercentage());
    }

    /** @test */
    public function task_cannot_be_started_if_already_completed()
    {
        $userTask = $this->task->startForUser($this->user);
        $progressData = ['current_value' => 1000];
        $this->task->updateUserProgress($this->user, $progressData);

        $newUserTask = $this->task->startForUser($this->user);

        $this->assertNull($newUserTask);
    }

    /** @test */
    public function task_progress_cannot_exceed_target_value()
    {
        $userTask = $this->task->startForUser($this->user);
        $progressData = ['current_value' => 1500];

        $updatedTask = $this->task->updateUserProgress($this->user, $progressData);

        $this->assertEquals(1000, $updatedTask->progress_data['current_value']);
    }
} 