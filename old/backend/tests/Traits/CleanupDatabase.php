<?php

namespace Tests\Traits;

use App\Models\Chapter;
use App\Models\Member;
use App\Models\Contribution;
use App\Models\Committee;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

trait CleanupDatabase
{
    /**
     * Clean up all test data from the database
     */
    protected function cleanupDatabase()
    {
        // Delete all contributions
        Contribution::query()->delete();
        
        // Delete all members
        Member::query()->delete();
        
        // Delete all committees
        Committee::query()->delete();
        
        // Delete all events
        Event::query()->delete();
        
        // Delete all chapters
        Chapter::query()->delete();
        
        // Delete all users except the first one (usually the admin)
        User::where('id', '>', 1)->delete();
        
        // Clean up storage
        $this->cleanupStorage();
    }

    /**
     * Clean up storage files
     */
    protected function cleanupStorage()
    {
        // Clean up profile photos
        Storage::disk('public')->deleteDirectory('profile-photos');
        
        // Clean up event images
        Storage::disk('public')->deleteDirectory('event-images');
        
        // Clean up committee images
        Storage::disk('public')->deleteDirectory('committee-images');
        
        // Clean up contribution receipts
        Storage::disk('public')->deleteDirectory('contribution-receipts');
    }

    /**
     * Clean up specific chapter data
     */
    protected function cleanupChapterData(Chapter $chapter)
    {
        // Delete chapter's contributions
        Contribution::where('chapter_id', $chapter->id)->delete();
        
        // Delete chapter's members
        Member::where('chapter_id', $chapter->id)->delete();
        
        // Delete chapter's committees
        Committee::where('chapter_id', $chapter->id)->delete();
        
        // Delete chapter's events
        Event::where('chapter_id', $chapter->id)->delete();
    }

    /**
     * Clean up specific member data
     */
    protected function cleanupMemberData(Member $member)
    {
        // Delete member's contributions
        Contribution::where('member_id', $member->id)->delete();
        
        // Delete member's profile photo
        if ($member->profile_photo) {
            Storage::disk('public')->delete($member->profile_photo);
        }
    }

    /**
     * Clean up specific contribution data
     */
    protected function cleanupContributionData(Contribution $contribution)
    {
        // Delete contribution's receipt if exists
        if ($contribution->receipt_path) {
            Storage::disk('public')->delete($contribution->receipt_path);
        }
    }

    /**
     * Clean up specific event data
     */
    protected function cleanupEventData(Event $event)
    {
        // Delete event's image if exists
        if ($event->image_path) {
            Storage::disk('public')->delete($event->image_path);
        }
    }

    /**
     * Clean up specific committee data
     */
    protected function cleanupCommitteeData(Committee $committee)
    {
        // Delete committee's image if exists
        if ($committee->image_path) {
            Storage::disk('public')->delete($committee->image_path);
        }
    }

    /**
     * Clean up test data after each test
     */
    protected function tearDown(): void
    {
        parent::tearDown();
        
        // Clean up the database after each test
        $this->cleanupDatabase();
    }
} 