<?php

namespace Tests\Feature;

use App\Models\Comments;
use App\Services\SentimentAnalyzer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use Tests\TestCase;

class CommentUpdateTest extends TestCase
{
    use RefreshDatabase;

    private $author;
    private $otherUser;
    private $forum;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->author = $this->makeMember();
        $this->otherUser = $this->makeMember();
        $this->forum = $this->makeContent($this->otherUser, ['content_type' => 'forum']);

        $this->mock(SentimentAnalyzer::class, function (MockInterface $mock) {
            $mock->shouldReceive('analyze')->andReturn([
                'sentiment' => 'positive',
                'tags' => null,
            ]);
        });
    }

    private function makeComment(array $attributes = []): Comments
    {
        return Comments::create(array_merge([
            'content_id' => $this->forum->id,
            'user_id' => $this->author->id,
            'comment' => 'Balasan lama',
            'sentiment' => 'neutral',
        ], $attributes));
    }

    public function test_author_can_update_reply_and_recalculate_sentiment(): void
    {
        $comment = $this->makeComment();

        $this->actingAs($this->author, 'sanctum')
            ->putJson("/api/forum/{$this->forum->id}/comment/{$comment->id}", [
                'comment' => 'Balasan yang diperbarui',
            ])
            ->assertOk()
            ->assertJsonPath('data.id', $comment->id)
            ->assertJsonPath('data.user_id', $this->author->id)
            ->assertJsonPath('data.text', 'Balasan yang diperbarui')
            ->assertJsonPath('data.sentiment', 'positive');

        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
            'comment' => 'Balasan yang diperbarui',
            'sentiment' => 'positive',
        ]);
    }

    public function test_admin_can_update_another_users_reply(): void
    {
        $comment = $this->makeComment();
        $admin = $this->makeAdmin();

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/forum/{$this->forum->id}/comment/{$comment->id}", [
                'comment' => 'Diedit oleh admin',
            ])
            ->assertOk()
            ->assertJsonPath('data.text', 'Diedit oleh admin');
    }

    public function test_non_author_cannot_update_reply(): void
    {
        $comment = $this->makeComment();

        $this->actingAs($this->otherUser, 'sanctum')
            ->putJson("/api/forum/{$this->forum->id}/comment/{$comment->id}", [
                'comment' => 'Perubahan tidak sah',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
            'comment' => 'Balasan lama',
        ]);
    }

    public function test_guest_cannot_update_reply(): void
    {
        $comment = $this->makeComment();

        $this->putJson("/api/forum/{$this->forum->id}/comment/{$comment->id}", [
            'comment' => 'Perubahan tamu',
        ])->assertUnauthorized();
    }

    public function test_reply_requires_non_empty_text_within_limit(): void
    {
        $comment = $this->makeComment();

        $this->actingAs($this->author, 'sanctum')
            ->putJson("/api/forum/{$this->forum->id}/comment/{$comment->id}", ['comment' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('comment');

        $this->actingAs($this->author, 'sanctum')
            ->putJson("/api/forum/{$this->forum->id}/comment/{$comment->id}", [
                'comment' => str_repeat('a', 501),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('comment');
    }

    public function test_reply_cannot_be_updated_through_another_forum_route(): void
    {
        $comment = $this->makeComment();
        $otherForum = $this->makeContent($this->otherUser, ['content_type' => 'forum']);

        $this->actingAs($this->author, 'sanctum')
            ->putJson("/api/forum/{$otherForum->id}/comment/{$comment->id}", [
                'comment' => 'Forum yang salah',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
            'comment' => 'Balasan lama',
        ]);
    }

    public function test_updating_missing_reply_returns_not_found(): void
    {
        $this->actingAs($this->author, 'sanctum')
            ->putJson("/api/forum/{$this->forum->id}/comment/999999", [
                'comment' => 'Tidak ada',
            ])
            ->assertNotFound();
    }
}
