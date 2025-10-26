<?php

namespace App\Services;

use App\Models\LeadTask;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class TaskReminderService
{
    protected $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Process due task reminders
     */
    public function processDueTaskReminders(): void
    {
        try {
            $dueTasks = $this->getDueTasks();
            
            foreach ($dueTasks as $task) {
                $this->sendTaskReminder($task);
            }
        } catch (\Exception $e) {
            Log::error('Failed to process task reminders: ' . $e->getMessage());
        }
    }

    /**
     * Process overdue task reminders
     */
    public function processOverdueTaskReminders(): void
    {
        try {
            $overdueTasks = $this->getOverdueTasks();
            
            foreach ($overdueTasks as $task) {
                $this->sendOverdueTaskReminder($task);
            }
        } catch (\Exception $e) {
            Log::error('Failed to process overdue task reminders: ' . $e->getMessage());
        }
    }

    /**
     * Process upcoming task reminders
     */
    public function processUpcomingTaskReminders(): void
    {
        try {
            $upcomingTasks = $this->getUpcomingTasks();
            
            foreach ($upcomingTasks as $task) {
                $this->sendUpcomingTaskReminder($task);
            }
        } catch (\Exception $e) {
            Log::error('Failed to process upcoming task reminders: ' . $e->getMessage());
        }
    }

    /**
     * Get tasks due today
     */
    protected function getDueTasks(): Collection
    {
        return LeadTask::with(['lead', 'assignedTo'])
            ->where('is_completed', false)
            ->whereDate('due_date', Carbon::today())
            ->get();
    }

    /**
     * Get overdue tasks
     */
    protected function getOverdueTasks(): Collection
    {
        return LeadTask::with(['lead', 'assignedTo'])
            ->where('is_completed', false)
            ->whereDate('due_date', '<', Carbon::today())
            ->get();
    }

    /**
     * Get upcoming tasks
     */
    protected function getUpcomingTasks(): Collection
    {
        return LeadTask::with(['lead', 'assignedTo'])
            ->where('is_completed', false)
            ->whereDate('due_date', '>', Carbon::today())
            ->whereDate('due_date', '<=', Carbon::today()->addDays(7))
            ->get();
    }

    /**
     * Send task reminder
     */
    protected function sendTaskReminder(LeadTask $task): void
    {
        if (!$task->assignedTo) {
            return;
        }

        $this->notificationService->sendTaskReminderNotification(
            $task->assignedTo,
            $task,
            'Task Due Today',
            "The task '{$task->title}' for lead '{$task->lead->name}' is due today."
        );
    }

    /**
     * Send overdue task reminder
     */
    protected function sendOverdueTaskReminder(LeadTask $task): void
    {
        if (!$task->assignedTo) {
            return;
        }

        $daysOverdue = Carbon::parse($task->due_date)->diffInDays(Carbon::today());

        $this->notificationService->sendTaskReminderNotification(
            $task->assignedTo,
            $task,
            'Overdue Task',
            "The task '{$task->title}' for lead '{$task->lead->name}' is {$daysOverdue} days overdue."
        );

        // Notify lead's assigned user if different from task assignee
        if ($task->lead->assigned_to_user_id && 
            $task->lead->assigned_to_user_id !== $task->assigned_to_user_id) {
            $this->notificationService->sendTaskReminderNotification(
                $task->lead->assignedTo,
                $task,
                'Overdue Task in Your Lead',
                "A task '{$task->title}' for your lead '{$task->lead->name}' is {$daysOverdue} days overdue."
            );
        }
    }

    /**
     * Send upcoming task reminder
     */
    protected function sendUpcomingTaskReminder(LeadTask $task): void
    {
        if (!$task->assignedTo) {
            return;
        }

        $daysUntilDue = Carbon::parse($task->due_date)->diffInDays(Carbon::today());

        $this->notificationService->sendTaskReminderNotification(
            $task->assignedTo,
            $task,
            'Upcoming Task',
            "The task '{$task->title}' for lead '{$task->lead->name}' is due in {$daysUntilDue} days."
        );
    }

    /**
     * Send task completion notification
     */
    public function sendTaskCompletionNotification(LeadTask $task, User $completedBy): void
    {
        if (!$task->assignedTo) {
            return;
        }

        $this->notificationService->sendTaskReminderNotification(
            $task->assignedTo,
            $task,
            'Task Completed',
            "The task '{$task->title}' for lead '{$task->lead->name}' has been completed by {$completedBy->name}."
        );

        // Notify lead's assigned user if different from task assignee
        if ($task->lead->assigned_to_user_id && 
            $task->lead->assigned_to_user_id !== $task->assigned_to_user_id) {
            $this->notificationService->sendTaskReminderNotification(
                $task->lead->assignedTo,
                $task,
                'Task Completed in Your Lead',
                "A task '{$task->title}' for your lead '{$task->lead->name}' has been completed by {$completedBy->name}."
            );
        }
    }

    /**
     * Send task assignment notification
     */
    public function sendTaskAssignmentNotification(LeadTask $task, User $assignedTo): void
    {
        $this->notificationService->sendTaskReminderNotification(
            $assignedTo,
            $task,
            'New Task Assigned',
            "You have been assigned a new task '{$task->title}' for lead '{$task->lead->name}'."
        );
    }

    /**
     * Send task update notification
     */
    public function sendTaskUpdateNotification(LeadTask $task, User $updatedBy): void
    {
        if (!$task->assignedTo) {
            return;
        }

        $this->notificationService->sendTaskReminderNotification(
            $task->assignedTo,
            $task,
            'Task Updated',
            "The task '{$task->title}' for lead '{$task->lead->name}' has been updated by {$updatedBy->name}."
        );
    }
} 