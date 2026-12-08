<?php

namespace Tests\Feature;

use App\Models\CommunityMember;
use App\Models\Likes;
use App\Models\User;
use App\Models\Votes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ListQueryOptimizationTest extends TestCase
{
    use RefreshDatabase;

    private User $viewer;
    private User $author;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->viewer = $this->makeMember();
        $this->author = $this->makeMember();
    }

    public function test_forum_membership_is_eager_loaded_without_a_query_per_item(): void
    {
        $forums = collect(range(1, 5))->map(fn () => $this->makeContent($this->author, [
            'content_type' => 'forum',
            'tags' => 'a,b',
        ]));
        $this->actingAs($this->viewer, 'sanctum')->getJson('/api/forum')->assertOk();

        $forums->each(fn ($forum) => CommunityMember::create([
            'content_id' => $forum->id,
            'user_id' => $this->viewer->id,
        ]));
        Votes::create(['content_id' => $forums->first()->id, 'user_id' => $this->author->id, 'vote' => 1]);
        Votes::create(['content_id' => $forums->first()->id, 'user_id' => $this->viewer->id, 'vote' => -1]);

        $membershipQueries = 0;
        DB::listen(function ($query) use (&$membershipQueries) {
            if (str_contains($query->sql, 'community_members')) {
                $membershipQueries++;
            }
        });

        $response = $this->actingAs($this->viewer, 'sanctum')->getJson('/api/forum')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('data.0.joined_community', true);

        $this->assertSame(1, $membershipQueries);
        $this->assertFalse($response->json('data.0.vote_up_by_user'));
        $this->assertTrue($response->json('data.0.vote_down_by_user'));
        $this->assertSame(1, $response->json('data.0.vote_up_count'));
        $this->assertSame(1, $response->json('data.0.vote_down_count'));

        $this->actingAs($this->viewer, 'sanctum')
            ->getJson('/api/forum/' . $forums->first()->id)
            ->assertOk()
            ->assertJsonPath('data.joined_community', true);
    }

    public function test_feed_like_counts_include_everyone_but_liked_state_is_viewer_specific(): void
    {
        $feed = $this->makeContent($this->author);
        Likes::create(['content_id' => $feed->id, 'user_id' => $this->author->id]);
        Likes::create(['content_id' => $feed->id, 'user_id' => $this->viewer->id]);

        $this->actingAs($this->viewer, 'sanctum')->getJson('/api/feeds')
            ->assertOk()
            ->assertJsonPath('data.0.likes', 2)
            ->assertJsonPath('data.0.liked_by_user', true);
    }
}
