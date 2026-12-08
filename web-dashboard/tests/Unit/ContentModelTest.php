<?php

namespace Tests\Unit;

use App\Models\CommentVote;
use App\Models\Comments;
use App\Models\Content;
use App\Models\Likes;
use App\Models\User;
use App\Models\Votes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Unit tests for the Content model scopes and lifecycle methods
 * introduced with the moderation & rating enhancements.
 */
class ContentModelTest extends TestCase
{
    use RefreshDatabase;

    private User $author;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->author = $this->makeMember();
    }

    // ---------------------------------------------------------------
    // scopeNotHidden
    // ---------------------------------------------------------------

    public function test_not_hidden_scope_excludes_hidden_content(): void
    {
        $visible = $this->makeContent($this->author);
        $hidden  = $this->makeContent($this->author, ['moderation_status' => 'hidden']);

        $ids = Content::notHidden()->pluck('id');

        $this->assertContains($visible->id, $ids);
        $this->assertNotContains($hidden->id, $ids);
    }

    public function test_not_hidden_scope_includes_null_none_and_reviewed(): void
    {
        // No moderation_status passed -> the DB default ('none') applies,
        // which must also count as "not hidden".
        $null     = $this->makeContent($this->author);
        $none     = $this->makeContent($this->author, ['moderation_status' => 'none']);
        $reviewed = $this->makeContent($this->author, ['moderation_status' => 'reviewed']);

        $ids = Content::notHidden()->pluck('id');

        $this->assertContains($null->id, $ids);
        $this->assertContains($none->id, $ids);
        $this->assertContains($reviewed->id, $ids);
    }

    // ---------------------------------------------------------------
    // scopeNegativeSentiment
    // ---------------------------------------------------------------

    public function test_negative_sentiment_scope_is_case_insensitive(): void
    {
        $lower  = $this->makeContent($this->author, ['sentiment' => 'negative']);
        $upper  = $this->makeContent($this->author, ['sentiment' => 'Negative']);
        $upper2 = $this->makeContent($this->author, ['sentiment' => 'NEGATIVE']);
        $pos    = $this->makeContent($this->author, ['sentiment' => 'positive']);
        $neutral = $this->makeContent($this->author, ['sentiment' => 'neutral']);

        $ids = Content::negativeSentiment()->pluck('id');

        $this->assertContains($lower->id, $ids);
        $this->assertContains($upper->id, $ids);
        $this->assertContains($upper2->id, $ids);
        $this->assertNotContains($pos->id, $ids);
        $this->assertNotContains($neutral->id, $ids);
    }

    // ---------------------------------------------------------------
    // deleteWithDependents
    // ---------------------------------------------------------------

    public function test_delete_with_dependents_removes_everything(): void
    {
        $content = $this->makeContent($this->author);
        $other   = $this->makeContent($this->author);
        $viewer  = $this->makeMember();

        // Dependent rows for the content under test...
        $comment = Comments::create([
            'content_id' => $content->id,
            'user_id'    => $viewer->id,
            'comment'    => 'Komentar uji',
            'sentiment'  => 'neutral',
        ]);
        $commentVote = CommentVote::create([
            'comment_id' => $comment->id,
            'user_id'    => $this->author->id,
            'vote'       => 1,
        ]);
        $like = Likes::create([
            'content_id' => $content->id,
            'user_id'    => $viewer->id,
        ]);
        $vote = Votes::create([
            'content_id' => $other->id, // belongs to the OTHER content
            'user_id'    => $viewer->id,
            'vote'       => 1,
        ]);

        $this->assertTrue($content->deleteWithDependents());

        $this->assertDatabaseMissing('content',    ['id' => $content->id]);
        $this->assertDatabaseMissing('comments',   ['id' => $comment->id]);
        $this->assertDatabaseMissing('comment_votes', ['id' => $commentVote->id]);
        $this->assertDatabaseMissing('likes',      ['id' => $like->id]);

        // Dependent rows of OTHER content must survive.
        $this->assertDatabaseHas('votes', ['id' => $vote->id]);
        $this->assertDatabaseHas('content', ['id' => $other->id]);
    }
}
