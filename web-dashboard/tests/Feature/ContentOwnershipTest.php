<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature tests for the ownership checks (IDOR fix) on the content API.
 *
 * Threat model: an authenticated user must not be able to edit or delete
 * another user's content by guessing its id.
 *
 * Expected behaviour (by design):
 * - Non-author, non-admin  -> 404 (a 404 is used instead of a 403 so the
 *   existence of someone else's content is not leaked).
 * - Author                 -> 200 (edit/delete allowed).
 * - Admin                  -> 200 (allowed, moderation power).
 */
class ContentOwnershipTest extends TestCase
{
    use RefreshDatabase;

    private User $author;
    private User $otherUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->author    = $this->makeMember();
        $this->otherUser = $this->makeMember();

        // Grant the CRUD permissions to both users so the permission middleware
        // passes and the *ownership* logic is what's actually under test.
        $crud = ['edit-feeds', 'delete-feeds', 'edit-forum', 'delete-forum'];
        $this->author->givePermissionTo($crud);
        $this->otherUser->givePermissionTo($crud);
    }

    private function contentOfType(string $type)
    {
        return $this->makeContent($this->author, ['content_type' => $type]);
    }

    /**
     * Feeds only: forum has no update route (only store/show/destroy).
     */
    public function test_non_author_cannot_update_others_feeds(): void
    {
        $content = $this->contentOfType('feeds');

        // Feeds updates go through POST /api/feeds with an `id` in the body
        // (store() delegates to update() when an id is present). The store
        // validation requires content + media, so send a full payload.
        // A real 1x1 PNG (the local PHP has no GD extension, so
        // fake()->image() is unavailable - mimes validation needs a
        // genuine PNG signature).
        $png = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJ'
            . 'AAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        );
        // Pad past 1 KB - validation rule "min:1" means 1 kilobyte.
        $png .= str_repeat("\0", 1200);

        $this->actingAs($this->otherUser, 'sanctum')
            ->post('/api/feeds', [
                'id'      => $content->id,
                'title'   => 'Hacked',
                'content' => 'Isi konten upaya perubahan',
                'media'   => \Illuminate\Http\UploadedFile::fake()
                    ->createWithContent('hack.png', $png),
            ])
            ->assertStatus(404);

        $this->assertDatabaseHas('content', [
            'id'    => $content->id,
            'title' => $content->title,
        ]);
    }

    /**
     * @dataProvider provideTypes
     */
    public function test_non_author_cannot_destroy_others_content(string $type): void
    {
        $content = $this->contentOfType($type);

        $this->actingAs($this->otherUser, 'sanctum')
            ->deleteJson("/api/{$type}/{$content->id}")
            ->assertStatus(404);

        $this->assertDatabaseHas('content', ['id' => $content->id]);
    }

    /**
     * Feeds only: forum has no update route.
     */
    public function test_author_can_update_own_feeds(): void
    {
        $content = $this->contentOfType('feeds');

        $png = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJ'
            . 'AAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        );
        $png .= str_repeat("\0", 1200);

        $this->actingAs($this->author, 'sanctum')
            ->post('/api/feeds', [
                'id'      => $content->id,
                'title'   => 'Edited by author',
                'content' => 'Isi konten hasil edit',
                'media'   => \Illuminate\Http\UploadedFile::fake()
                    ->createWithContent('edit.png', $png),
            ])
            ->assertOk();

        $this->assertDatabaseHas('content', [
            'id'    => $content->id,
            'title' => 'Edited by author',
        ]);
    }

    /**
     * @dataProvider provideTypes
     */
    public function test_author_can_destroy_own_content(string $type): void
    {
        $content = $this->contentOfType($type);

        $this->actingAs($this->author, 'sanctum')
            ->deleteJson("/api/{$type}/{$content->id}")
            ->assertOk();

        $this->assertDatabaseMissing('content', ['id' => $content->id]);
    }

    /**
     * Feeds only: forum has no update route.
     */
    public function test_admin_can_update_others_feeds(): void
    {
        $admin = $this->makeAdmin();
        $content = $this->contentOfType('feeds');

        $png = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJ'
            . 'AAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        );
        $png .= str_repeat("\0", 1200);

        $this->actingAs($admin, 'sanctum')
            ->post('/api/feeds', [
                'id'      => $content->id,
                'title'   => 'Edited by admin',
                'content' => 'Isi konten hasil edit admin',
                'media'   => \Illuminate\Http\UploadedFile::fake()
                    ->createWithContent('edit.png', $png),
            ])
            ->assertOk();

        $this->assertDatabaseHas('content', [
            'id'    => $content->id,
            'title' => 'Edited by admin',
        ]);
    }

    /**
     * @dataProvider provideTypes
     */
    public function test_admin_can_destroy_others_content(string $type): void
    {
        $admin = $this->makeAdmin();
        $content = $this->contentOfType($type);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/{$type}/{$content->id}")
            ->assertOk();

        $this->assertDatabaseMissing('content', ['id' => $content->id]);
    }

    public function provideTypes(): array
    {
        return [
            'feeds' => ['feeds'],
            'forum' => ['forum'],
        ];
    }
}
