<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature tests: ?search= / ?tag= / ?sentiment= filters on feeds & forum.
 *
 * The listing endpoints support:
 * - ?search=  → LIKE match on title OR content
 * - ?tag=     → LIKE match on the NLP tags column
 * - ?sentiment= → exact (case-insensitive) positive|neutral|negative
 */
class SearchFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $viewer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->viewer = $this->makeMember();
    }

    public function test_feeds_search_matches_title_or_content(): void
    {
        $author = $this->makeMember();
        $match = $this->makeContent($author, ['title' => 'Tutorial React Native', 'tags' => 'a,b']);
        $this->makeContent($author, ['title' => 'Resep rendang', 'tags' => 'c,d']);

        $ids = $this->filteredIds('/api/feeds', ['search' => 'react']);

        $this->assertContains($match->id, $ids);
        $this->assertCount(1, $ids);
    }

    public function test_forum_search_matches_title_or_content(): void
    {
        $author = $this->makeMember();
        $match = $this->makeContent($author, [
            'content_type' => 'forum',
            'content'      => 'Bagaimana cara deploy ke production?',
            'tags'         => 'a,b',
        ]);
        $this->makeContent($author, ['content_type' => 'forum', 'title' => 'Lomba desain', 'tags' => 'c,d']);

        $ids = $this->filteredIds('/api/forum', ['search' => 'deploy']);

        $this->assertContains($match->id, $ids);
        $this->assertCount(1, $ids);
    }

    public function test_tag_filter_matches_partial_tag(): void
    {
        $author = $this->makeMember();
        $match = $this->makeContent($author, ['tags' => 'programming, laravel']);
        $this->makeContent($author, ['tags' => 'kuliner, wisata']);

        $ids = $this->filteredIds('/api/feeds', ['tag' => 'laravel']);

        $this->assertContains($match->id, $ids);
        $this->assertCount(1, $ids);
    }

    public function test_sentiment_filter_is_case_insensitive(): void
    {
        $author = $this->makeMember();
        $match = $this->makeContent($author, ['sentiment' => 'negative', 'tags' => 'a,b']);
        $this->makeContent($author, ['sentiment' => 'positive', 'tags' => 'c,d']);

        // Stored 'negative', requested in mixed case - must still match.
        $ids = $this->filteredIds('/api/feeds', ['sentiment' => 'NEGATIVE']);

        $this->assertContains($match->id, $ids);
        $this->assertCount(1, $ids);
    }

    public function test_invalid_sentiment_value_is_ignored(): void
    {
        $author = $this->makeMember();
        $this->makeContent($author, ['sentiment' => 'positive', 'tags' => 'a,b']);
        $this->makeContent($author, ['sentiment' => 'neutral', 'tags' => 'c,d']);

        // 'amazing' is not a valid label → no filter applied → all rows visible.
        $ids = $this->filteredIds('/api/feeds', ['sentiment' => 'amazing']);

        $this->assertCount(2, $ids);
    }

    public function test_filters_can_be_combined(): void
    {
        $author = $this->makeMember();
        $match = $this->makeContent($author, [
            'title'     => 'Pertanyaan PHP',
            'tags'      => 'backend, php',
            'sentiment' => 'neutral',
        ]);
        $this->makeContent($author, [
            'title'     => 'Pertanyaan PHP',
            'tags'      => 'frontend, js',
            'sentiment' => 'neutral',
        ]);

        $ids = $this->filteredIds('/api/feeds', ['search' => 'PHP', 'tag' => 'php']);

        $this->assertContains($match->id, $ids);
        $this->assertCount(1, $ids);
    }

    public function test_search_ignores_hidden_content(): void
    {
        $author = $this->makeMember();
        $hidden = $this->makeContent($author, [
            'title'              => 'Konten toxic PHP',
            'moderation_status'  => 'hidden',
        ]);
        $visible = $this->makeContent($author, ['title' => 'Konten baik PHP', 'tags' => 'a,b']);

        $ids = $this->filteredIds('/api/feeds', ['search' => 'PHP']);

        $this->assertNotContains($hidden->id, $ids);
        $this->assertContains($visible->id, $ids);
    }

    /**
     * GET $url with $query while authenticated, returning the row ids.
     */
    private function filteredIds(string $url, array $query): array
    {
        $response = $this->actingAs($this->viewer, 'sanctum')
            ->getJson($url . '?' . http_build_query($query))
            ->assertOk();

        return array_column($response->json('data'), 'id');
    }
}
