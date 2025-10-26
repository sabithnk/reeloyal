<?php

namespace Database\Seeders;

use App\Models\Chapter;
use App\Models\Member;
use App\Models\Contribution;
use Illuminate\Database\Seeder;

class ContributionSeeder extends Seeder
{
    public function run()
    {
        // Get all chapters
        $chapters = Chapter::all();

        foreach ($chapters as $chapter) {
            // Get members for this chapter
            $members = Member::where('chapter_id', $chapter->id)->get();

            if ($members->isEmpty()) {
                // Create some members if none exist
                $members = Member::factory()
                    ->count(5)
                    ->forChapter($chapter)
                    ->create();
            }

            // Create various types of contributions for each member
            foreach ($members as $member) {
                // Membership fees
                Contribution::factory()
                    ->count(2)
                    ->membership()
                    ->completed()
                    ->forChapter($chapter)
                    ->forMember($member)
                    ->create();

                // Event fees
                Contribution::factory()
                    ->count(3)
                    ->event()
                    ->completed()
                    ->forChapter($chapter)
                    ->forMember($member)
                    ->create();

                // Donations
                Contribution::factory()
                    ->count(2)
                    ->donation()
                    ->completed()
                    ->forChapter($chapter)
                    ->forMember($member)
                    ->create();

                // Sponsorships
                Contribution::factory()
                    ->count(1)
                    ->sponsorship()
                    ->completed()
                    ->forChapter($chapter)
                    ->forMember($member)
                    ->create();

                // Pending contributions
                Contribution::factory()
                    ->count(2)
                    ->pending()
                    ->forChapter($chapter)
                    ->forMember($member)
                    ->create();

                // Failed contributions
                Contribution::factory()
                    ->count(1)
                    ->failed()
                    ->forChapter($chapter)
                    ->forMember($member)
                    ->create();

                // Refunded contributions
                Contribution::factory()
                    ->count(1)
                    ->refunded()
                    ->forChapter($chapter)
                    ->forMember($member)
                    ->create();
            }
        }
    }
} 