<?php

namespace Tests\Feature;

use App\Models\CommentVote;
use App\Models\Comments;
use App\Models\Votes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoteAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private $author;
    private $voter;
    private $attacker;
    private $forum;
    private $otherForum;
    private $feed;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->author = $this->makeMember();
        $this->voter = $this->makeMember();
        $this->attacker = $this->makeMember();
        $this->forum = $this->makeContent($this->author, ['content_type' => 'forum']);
        $this->otherForum = $this->makeContent($this->author, ['content_type' => 'forum']);
        $this->feed = $this->makeContent($this->author, ['content_type' => 'feeds']);
    }

    private function makeForumVote(array $attributes = []): Votes
    {
        return Votes::create(array_merge([
            'content_id' => $this->forum->id,
            'user_id' => $this->voter->id,
            'vote' => 1,
        ], $attributes));
    }

    private function makeComment($content = null): Comments
    {
        return Comments::create([
            'content_id' => ($content ?? $this->forum)->id,
            'user_id' => $this->author->id,
            'comment' => 'Balasan untuk pengujian vote',
            'sentiment' => 'neutral',
        ]);
    }

    public function test_vote_owner_can_update_and_delete_own_vote(): void
    {
        $vote = $this->makeForumVote();

        $this->actingAs($this->voter, 'sanctum')
            ->putJson("/api/forum/{$this->forum->id}/vote/{$vote->id}", ['vote' => -1])
            ->assertOk()
            ->assertJsonPath('data.vote', -1);

        $this->assertDatabaseHas('votes', ['id' => $vote->id, 'vote' => -1]);

        $this->actingAs($this->voter, 'sanctum')
            ->deleteJson("/api/forum/{$this->forum->id}/vote/{$vote->id}")
            ->assertOk();

        $this->assertDatabaseMissing('votes', ['id' => $vote->id]);
    }

    public function test_non_owner_cannot_update_another_users_vote(): void
    {
        $vote = $this->makeForumVote();

        $this->actingAs($this->attacker, 'sanctum')
            ->putJson("/api/forum/{$this->forum->id}/vote/{$vote->id}", ['vote' => -1])
            ->assertNotFound();

        $this->assertDatabaseHas('votes', [
            'id' => $vote->id,
            'user_id' => $this->voter->id,
            'vote' => 1,
        ]);
    }

    public function test_non_owner_cannot_delete_another_users_vote(): void
    {
        $vote = $this->makeForumVote();

        $this->actingAs($this->attacker, 'sanctum')
            ->deleteJson("/api/forum/{$this->forum->id}/vote/{$vote->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('votes', ['id' => $vote->id]);
    }

    public function test_vote_cannot_be_updated_through_another_forum_route(): void
    {
        $vote = $this->makeForumVote();

        $this->actingAs($this->voter, 'sanctum')
            ->putJson("/api/forum/{$this->otherForum->id}/vote/{$vote->id}", ['vote' => -1])
            ->assertNotFound();

        $this->assertDatabaseHas('votes', ['id' => $vote->id, 'vote' => 1]);
    }

    public function test_vote_cannot_be_deleted_through_another_forum_route(): void
    {
        $vote = $this->makeForumVote();

        $this->actingAs($this->voter, 'sanctum')
            ->deleteJson("/api/forum/{$this->otherForum->id}/vote/{$vote->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('votes', ['id' => $vote->id]);
    }

    public function test_vote_endpoints_reject_feed_content(): void
    {
        $vote = $this->makeForumVote(['content_id' => $this->feed->id]);

        $this->actingAs($this->voter, 'sanctum')
            ->postJson("/api/forum/{$this->feed->id}/vote", ['vote' => 1])
            ->assertNotFound();

        $this->actingAs($this->voter, 'sanctum')
            ->putJson("/api/forum/{$this->feed->id}/vote/{$vote->id}", ['vote' => -1])
            ->assertNotFound();

        $this->actingAs($this->voter, 'sanctum')
            ->deleteJson("/api/forum/{$this->feed->id}/vote/{$vote->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('votes', ['id' => $vote->id, 'vote' => 1]);
    }

    public function test_forum_vote_store_supports_create_switch_and_toggle_off(): void
    {
        $path = "/api/forum/{$this->forum->id}/vote";

        $this->actingAs($this->voter, 'sanctum')
            ->postJson($path, ['vote' => 1])
            ->assertCreated()
            ->assertJsonPath('vote_value', 1);

        $vote = Votes::where('content_id', $this->forum->id)
            ->where('user_id', $this->voter->id)
            ->firstOrFail();

        $this->actingAs($this->voter, 'sanctum')
            ->postJson($path, ['vote' => -1])
            ->assertOk()
            ->assertJsonPath('vote_value', -1);

        $this->assertSame(1, Votes::where('content_id', $this->forum->id)
            ->where('user_id', $this->voter->id)
            ->count());
        $this->assertDatabaseHas('votes', ['id' => $vote->id, 'vote' => -1]);

        $this->actingAs($this->voter, 'sanctum')
            ->postJson($path, ['vote' => -1])
            ->assertOk()
            ->assertJsonPath('vote_value', null);

        $this->assertDatabaseMissing('votes', ['id' => $vote->id]);
    }

    public function test_guest_cannot_access_any_forum_vote_endpoint(): void
    {
        $vote = $this->makeForumVote();

        $this->postJson("/api/forum/{$this->forum->id}/vote", ['vote' => 1])
            ->assertUnauthorized();
        $this->putJson("/api/forum/{$this->forum->id}/vote/{$vote->id}", ['vote' => -1])
            ->assertUnauthorized();
        $this->deleteJson("/api/forum/{$this->forum->id}/vote/{$vote->id}")
            ->assertUnauthorized();

        $this->assertDatabaseHas('votes', ['id' => $vote->id, 'vote' => 1]);
    }

    public function test_comment_vote_rejects_comment_from_another_forum(): void
    {
        $comment = $this->makeComment();

        $this->actingAs($this->voter, 'sanctum')
            ->postJson("/api/forum/{$this->otherForum->id}/comment/{$comment->id}/vote", ['vote' => 1])
            ->assertNotFound();

        $this->assertDatabaseCount('comment_votes', 0);
    }

    public function test_comment_vote_rejects_comment_on_feed_content(): void
    {
        $comment = $this->makeComment($this->feed);

        $this->actingAs($this->voter, 'sanctum')
            ->postJson("/api/forum/{$this->feed->id}/comment/{$comment->id}/vote", ['vote' => 1])
            ->assertNotFound();

        $this->assertDatabaseCount('comment_votes', 0);
    }

    public function test_comment_vote_transitions_only_affect_current_users_vote(): void
    {
        $comment = $this->makeComment();
        $otherVote = CommentVote::create([
            'comment_id' => $comment->id,
            'user_id' => $this->attacker->id,
            'vote' => -1,
        ]);
        $path = "/api/forum/{$this->forum->id}/comment/{$comment->id}/vote";

        $this->actingAs($this->voter, 'sanctum')
            ->postJson($path, ['vote' => 1])
            ->assertCreated()
            ->assertJsonPath('vote_up_count', 1)
            ->assertJsonPath('vote_down_count', 1);

        $this->actingAs($this->voter, 'sanctum')
            ->postJson($path, ['vote' => -1])
            ->assertOk()
            ->assertJsonPath('vote_up_count', 0)
            ->assertJsonPath('vote_down_count', 2);

        $this->actingAs($this->voter, 'sanctum')
            ->postJson($path, ['vote' => -1])
            ->assertOk()
            ->assertJsonPath('vote_value', null)
            ->assertJsonPath('vote_down_count', 1);

        $this->assertDatabaseHas('comment_votes', [
            'id' => $otherVote->id,
            'user_id' => $this->attacker->id,
            'vote' => -1,
        ]);
        $this->assertDatabaseCount('comment_votes', 1);
    }

    public function test_guest_cannot_vote_on_comment_and_invalid_vote_is_rejected(): void
    {
        $comment = $this->makeComment();
        $path = "/api/forum/{$this->forum->id}/comment/{$comment->id}/vote";

        $this->postJson($path, ['vote' => 1])->assertUnauthorized();

        $this->actingAs($this->voter, 'sanctum')
            ->postJson($path, ['vote' => 2])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('vote');

        $this->assertDatabaseCount('comment_votes', 0);
    }
}
