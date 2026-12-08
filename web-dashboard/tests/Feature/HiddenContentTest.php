<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature tests: hidden content must disappear from the API.
 *
 * Moderation hides a content row via moderation_status='hidden'. The API
 * (Feeds/Forum index + show, Profile posts) must exclude it everywhere,
 * while 'none' / 'reviewed' content stays visible.
 */
class HiddenContentTest extends TestCase
{
    use RefreshDatabase;

    private User $viewer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->viewer = $this->makeMember();
    }

    public function test_feeds_index_excludes_hidden_content(): void
    {
        $author = $this->makeMember();
        $this->makeContent($author, ['sentiment' => 'positive', 'tags' => 'a,b']);
        $hidden = $this->makeContent($author, ['moderation_status' => 'hidden']);

        $response = $this->actingAs($this->viewer, 'sanctum')
            ->getJson('/api/feeds')
            ->assertOk();

        $ids = array_column($response->json('data'), 'id');
        $this->assertNotContains($hidden->id, $ids);
        $this->assertCount(1, $ids);
    }

    public function test_forum_index_excludes_hidden_content(): void
    {
        $author = $this->makeMember();
        $this->makeContent($author, ['content_type' => 'forum', 'tags' => 'a,b']);
        $hidden = $this->makeContent($author, [
            'content_type'      => 'forum',
            'moderation_status' => 'hidden',
        ]);

        $response = $this->actingAs($this->viewer, 'sanctum')
            ->getJson('/api/forum')
            ->assertOk();

        $ids = array_column($response->json('data'), 'id');
        $this->assertNotContains($hidden->id, $ids);
        $this->assertCount(1, $ids);
    }

    public function test_feeds_show_returns_404_for_hidden_content(): void
    {
        $author = $this->makeMember();
        $hidden = $this->makeContent($author, ['moderation_status' => 'hidden']);

        $this->actingAs($this->viewer, 'sanctum')
            ->getJson("/api/feeds/{$hidden->id}")
            ->assertStatus(404);
    }

    public function test_forum_show_returns_404_for_hidden_content(): void
    {
        $author = $this->makeMember();
        $hidden = $this->makeContent($author, [
            'content_type'      => 'forum',
            'moderation_status' => 'hidden',
        ]);

        $this->actingAs($this->viewer, 'sanctum')
            ->getJson("/api/forum/{$hidden->id}")
            ->assertStatus(404);
    }

    public function test_reviewed_content_stays_visible(): void
    {
        $author = $this->makeMember();
        $reviewed = $this->makeContent($author, [
            'moderation_status' => 'reviewed',
            'sentiment'         => 'positive',
            'tags'              => 'a,b',
        ]);

        $response = $this->actingAs($this->viewer, 'sanctum')
            ->getJson('/api/feeds')
            ->assertOk();

        $ids = array_column($response->json('data'), 'id');
        $this->assertContains($reviewed->id, $ids);
    }

    public function test_profile_posts_excludes_hidden_content(): void
    {
        $author = $this->makeMember();
        $this->makeContent($author, ['sentiment' => 'positive', 'tags' => 'a,b']);
        $hidden = $this->makeContent($author, ['moderation_status' => 'hidden']);

        $response = $this->actingAs($this->viewer, 'sanctum')
            ->getJson("/api/user/{$author->id}")
            ->assertOk();

        // The user payload must not include the hidden post (works for both
        // 'posts' and 'contents' key shapes).
        $payload = $response->json();
        $posts = $payload['posts'] ?? $payload['contents'] ?? $payload['data']['posts'] ?? [];
        $ids = array_map(fn ($p) => $p['id'] ?? null, $posts);
        $this->assertNotContains($hidden->id, $ids);
        $this->assertNotContains(null, $ids);
    }
}
