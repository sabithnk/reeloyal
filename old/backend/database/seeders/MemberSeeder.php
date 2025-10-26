<?php

namespace Database\Seeders;

use App\Models\Chapter;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MemberSeeder extends Seeder
{
    public function run()
    {
        // Get all chapters
        $chapters = Chapter::all();

        foreach ($chapters as $chapter) {
            // Create regular members
            Member::factory()
                ->count(10)
                ->active()
                ->regular()
                ->forChapter($chapter)
                ->create();

            // Create premium members
            Member::factory()
                ->count(5)
                ->active()
                ->premium()
                ->withProfilePhoto()
                ->withBio()
                ->forChapter($chapter)
                ->create();

            // Create lifetime members
            Member::factory()
                ->count(3)
                ->active()
                ->lifetime()
                ->withProfilePhoto()
                ->withBio()
                ->forChapter($chapter)
                ->create();

            // Create inactive members
            Member::factory()
                ->count(5)
                ->inactive()
                ->forChapter($chapter)
                ->create();

            // Create pending members
            Member::factory()
                ->count(3)
                ->pending()
                ->forChapter($chapter)
                ->create();

            // Create members with specific characteristics
            $this->createMembersWithSpecificCharacteristics($chapter);
        }
    }

    protected function createMembersWithSpecificCharacteristics(Chapter $chapter)
    {
        // Create members of different age groups
        Member::factory()
            ->count(2)
            ->active()
            ->age(25)
            ->forChapter($chapter)
            ->create();

        Member::factory()
            ->count(2)
            ->active()
            ->age(45)
            ->forChapter($chapter)
            ->create();

        Member::factory()
            ->count(2)
            ->active()
            ->age(65)
            ->forChapter($chapter)
            ->create();

        // Create members with specific locations
        Member::factory()
            ->count(2)
            ->active()
            ->location('New York', 'NY', 'USA')
            ->forChapter($chapter)
            ->create();

        Member::factory()
            ->count(2)
            ->active()
            ->location('Los Angeles', 'CA', 'USA')
            ->forChapter($chapter)
            ->create();

        // Create members with specific occupations
        Member::factory()
            ->count(2)
            ->active()
            ->occupation('Software Engineer', 'Tech Corp', 'Senior Developer')
            ->forChapter($chapter)
            ->create();

        Member::factory()
            ->count(2)
            ->active()
            ->occupation('Marketing Manager', 'Marketing Inc', 'Director')
            ->forChapter($chapter)
            ->create();

        // Create members with different genders
        Member::factory()
            ->count(2)
            ->active()
            ->gender('male')
            ->forChapter($chapter)
            ->create();

        Member::factory()
            ->count(2)
            ->active()
            ->gender('female')
            ->forChapter($chapter)
            ->create();

        Member::factory()
            ->count(1)
            ->active()
            ->gender('other')
            ->forChapter($chapter)
            ->create();
    }
} 