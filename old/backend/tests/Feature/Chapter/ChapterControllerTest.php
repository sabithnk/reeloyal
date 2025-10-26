<?php

namespace Tests\Feature\Chapter;

use Tests\TestCase;
use App\Models\User;
use App\Models\Chapter;
use App\Models\ChapterMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;

class ChapterControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    public function test_user_can_list_chapters()
    {
        $this->createChapter(['name' => 'Alpha']);
        $this->createChapter(['name' => 'Beta']);
        $response = $this->actingAsUser()->getJson('/api/chapters');
        $this->assertOk($response);
        $this->assertJsonStructure($response, [
            'message',
            'data' => [
                '*' => [
                    'id', 'name', 'description', 'location', 'meeting_schedule', 'status', 'settings', 'created_at', 'updated_at'
                ]
            ]
        ]);
    }

    public function test_user_can_create_chapter()
    {
        $data = [
            'name' => 'Gamma',
            'description' => 'Gamma chapter',
            'location' => 'City Center',
            'meeting_schedule' => 'Every Monday',
        ];
        $response = $this->actingAsUser()->postJson('/api/chapters', $data);
        $this->assertCreated($response);
        $this->assertDatabaseHas('chapters', [
            'name' => 'Gamma',
            'location' => 'City Center',
        ]);
    }

    public function test_user_can_view_chapter()
    {
        $response = $this->actingAsUser()->getJson('/api/chapters/' . $this->chapter->id);
        $this->assertOk($response);
        $this->assertJsonStructure($response, [
            'message',
            'data' => [
                'id', 'name', 'description', 'location', 'meeting_schedule', 'status', 'settings', 'created_at', 'updated_at'
            ]
        ]);
    }

    public function test_user_can_update_chapter()
    {
        $chapter = $this->createChapter(['name' => 'Delta']);
        $data = [
            'name' => 'Delta Updated',
            'description' => 'Updated desc',
            'location' => 'New Location',
            'meeting_schedule' => 'Fridays',
        ];
        $response = $this->actingAsUser()->putJson('/api/chapters/' . $chapter->id, $data);
        $this->assertOk($response);
        $this->assertDatabaseHas('chapters', [
            'id' => $chapter->id,
            'name' => 'Delta Updated',
        ]);
    }

    public function test_user_can_delete_chapter()
    {
        $chapter = $this->createChapter(['name' => 'Epsilon']);
        $response = $this->actingAsUser()->deleteJson('/api/chapters/' . $chapter->id);
        $this->assertOk($response);
        $this->assertDatabaseMissing('chapters', [
            'id' => $chapter->id,
        ]);
    }

    public function test_user_can_add_member_to_chapter()
    {
        $user = $this->createUser();
        $data = [
            'user_id' => $user->id,
            'role' => 'member',
        ];
        $response = $this->actingAsUser()->postJson('/api/chapters/' . $this->chapter->id . '/members', $data);
        $this->assertCreated($response);
        $this->assertDatabaseHas('chapter_members', [
            'chapter_id' => $this->chapter->id,
            'user_id' => $user->id,
            'role' => 'member',
        ]);
    }

    public function test_user_can_remove_member_from_chapter()
    {
        $user = $this->createUser();
        $member = $this->createChapterMember([
            'chapter_id' => $this->chapter->id,
            'user_id' => $user->id,
        ]);
        $response = $this->actingAsUser()->deleteJson('/api/chapters/' . $this->chapter->id . '/members/' . $member->id);
        $this->assertOk($response);
        $this->assertDatabaseMissing('chapter_members', [
            'id' => $member->id,
        ]);
    }

    public function test_user_can_update_member_role()
    {
        $user = $this->createUser();
        $member = $this->createChapterMember([
            'chapter_id' => $this->chapter->id,
            'user_id' => $user->id,
            'role' => 'member',
        ]);
        $data = [
            'role' => 'admin',
        ];
        $response = $this->actingAsUser()->putJson('/api/chapters/' . $this->chapter->id . '/members/' . $member->id . '/role', $data);
        $this->assertOk($response);
        $this->assertDatabaseHas('chapter_members', [
            'id' => $member->id,
            'role' => 'admin',
        ]);
    }

    public function test_user_can_update_member_status()
    {
        $user = $this->createUser();
        $member = $this->createChapterMember([
            'chapter_id' => $this->chapter->id,
            'user_id' => $user->id,
            'status' => 'active',
        ]);
        $data = [
            'status' => 'inactive',
        ];
        $response = $this->actingAsUser()->putJson('/api/chapters/' . $this->chapter->id . '/members/' . $member->id . '/status', $data);
        $this->assertOk($response);
        $this->assertDatabaseHas('chapter_members', [
            'id' => $member->id,
            'status' => 'inactive',
        ]);
    }

    public function test_user_cannot_access_other_chapter()
    {
        $otherChapter = $this->createChapter(['name' => 'Zeta']);
        $otherUser = $this->createUser();
        $response = $this->actingAsUser($otherUser)->getJson('/api/chapters/' . $otherChapter->id);
        $this->assertForbidden($response);
    }

    public function test_user_can_activate_chapter()
    {
        $chapter = Chapter::factory()->create([
            'status' => 'inactive',
        ]);

        $response = $this->actingAsUser()
            ->postJson('/api/chapters/' . $chapter->id . '/activate');

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Chapter activated successfully',
            ]);

        $this->assertDatabaseHas('chapters', [
            'id' => $chapter->id,
            'status' => 'active',
        ]);
    }

    public function test_user_can_deactivate_chapter()
    {
        $chapter = Chapter::factory()->create([
            'status' => 'active',
        ]);

        $response = $this->actingAsUser()
            ->postJson('/api/chapters/' . $chapter->id . '/deactivate');

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Chapter deactivated successfully',
            ]);

        $this->assertDatabaseHas('chapters', [
            'id' => $chapter->id,
            'status' => 'inactive',
        ]);
    }

    public function test_user_can_get_chapter_members()
    {
        $chapter = Chapter::factory()->create();
        
        // Add some members
        ChapterMember::factory()->count(3)->create([
            'chapter_id' => $chapter->id,
        ]);

        $response = $this->actingAsUser()
            ->getJson('/api/chapters/' . $chapter->id . '/members');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'data' => [
                    '*' => [
                        'id',
                        'chapter_id',
                        'user_id',
                        'role',
                        'status',
                        'joined_at',
                        'settings',
                        'created_at',
                        'updated_at',
                        'user' => [
                            'id',
                            'name',
                            'email',
                        ],
                    ],
                ],
            ]);
    }

    public function test_user_can_get_chapter_leaders()
    {
        $chapter = Chapter::factory()->create();
        
        // Add some leaders
        ChapterMember::factory()->count(2)->create([
            'chapter_id' => $chapter->id,
            'role' => 'leader',
        ]);

        $response = $this->actingAsUser()
            ->getJson('/api/chapters/' . $chapter->id . '/leaders');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'data' => [
                    '*' => [
                        'id',
                        'chapter_id',
                        'user_id',
                        'role',
                        'status',
                        'joined_at',
                        'settings',
                        'created_at',
                        'updated_at',
                        'user' => [
                            'id',
                            'name',
                            'email',
                        ],
                    ],
                ],
            ]);
    }

    public function test_user_can_get_chapter_admins()
    {
        $chapter = Chapter::factory()->create();
        
        // Add some admins
        ChapterMember::factory()->count(2)->create([
            'chapter_id' => $chapter->id,
            'role' => 'admin',
        ]);

        $response = $this->actingAsUser()
            ->getJson('/api/chapters/' . $chapter->id . '/admins');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'data' => [
                    '*' => [
                        'id',
                        'chapter_id',
                        'user_id',
                        'role',
                        'status',
                        'joined_at',
                        'settings',
                        'created_at',
                        'updated_at',
                        'user' => [
                            'id',
                            'name',
                            'email',
                        ],
                    ],
                ],
            ]);
    }

    public function test_user_can_get_member_count()
    {
        $chapter = Chapter::factory()->create();
        
        // Add some members
        ChapterMember::factory()->count(5)->create([
            'chapter_id' => $chapter->id,
        ]);

        $response = $this->actingAsUser()
            ->getJson('/api/chapters/' . $chapter->id . '/member-count');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'total_members',
                    'active_members',
                    'inactive_members',
                ],
            ]);
    }

    public function test_user_can_get_active_member_count()
    {
        $chapter = Chapter::factory()->create();
        
        // Add some active members
        ChapterMember::factory()->count(3)->create([
            'chapter_id' => $chapter->id,
            'status' => 'active',
        ]);

        // Add some inactive members
        ChapterMember::factory()->count(2)->create([
            'chapter_id' => $chapter->id,
            'status' => 'inactive',
        ]);

        $response = $this->actingAsUser()
            ->getJson('/api/chapters/' . $chapter->id . '/active-member-count');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'active_members',
                ],
            ]);
    }
} 