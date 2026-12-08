<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature tests for the admin moderation panel (MUST #3).
 *
 * Covers:
 * - Route protection: guests and non-admin members are rejected.
 * - State-changing actions require PATCH/DELETE and a valid CSRF token.
 * - hide / restore / mark-reviewed update the content's moderation_status.
 * - delete removes the content.
 * - hide() notifies the author through UserNotification.
 */
class ModerationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $author;

    protected function setUp(): void
    {
        parent::setUp();

        // The Blade layout pulls Vite assets; no build exists in testing.
        $this->withoutVite();

        $this->seedRoles();
        $this->admin  = $this->makeAdmin();
        $this->author = $this->makeMember();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $content = $this->makeContent($this->author);

        $this->get('/moderation')->assertRedirect('/login');
        $this->patch("/moderation/{$content->id}/hide")->assertRedirect('/login');
        $this->patch("/moderation/{$content->id}/restore")->assertRedirect('/login');
        $this->patch("/moderation/{$content->id}/reviewed")->assertRedirect('/login');
        $this->delete("/moderation/{$content->id}/delete")->assertRedirect('/login');

        $this->assertDatabaseHas('content', ['id' => $content->id]);
    }

    public function test_non_admin_member_is_rejected(): void
    {
        $member = $this->makeMember();
        $content = $this->makeContent($this->author);

        $this->actingAs($member);

        $this->get('/moderation')->assertStatus(403);
        $this->patch("/moderation/{$content->id}/hide")->assertStatus(403);
        $this->patch("/moderation/{$content->id}/restore")->assertStatus(403);
        $this->patch("/moderation/{$content->id}/reviewed")->assertStatus(403);
        $this->delete("/moderation/{$content->id}/delete")->assertStatus(403);

        $this->assertDatabaseHas('content', [
            'id' => $content->id,
            'moderation_status' => 'none',
        ]);
    }

    public function test_admin_can_open_moderation_dashboard(): void
    {
        $this->actingAs($this->admin);

        $this->get('/moderation')
            ->assertOk()
            ->assertViewIs('moderation.index');
    }

    public function test_legacy_get_routes_return_405_without_mutating_content(): void
    {
        $hidden = $this->makeContent($this->author, ['moderation_status' => 'hidden']);
        $reviewed = $this->makeContent($this->author, ['moderation_status' => 'reviewed']);
        $visible = $this->makeContent($this->author, ['moderation_status' => 'none']);
        $deleted = $this->makeContent($this->author, ['moderation_status' => 'none']);

        $this->actingAs($this->admin);

        $this->get("/moderation/{$hidden->id}/hide")->assertStatus(405);
        $this->get("/moderation/{$reviewed->id}/restore")->assertStatus(405);
        $this->get("/moderation/{$visible->id}/reviewed")->assertStatus(405);
        $this->get("/moderation/{$deleted->id}/delete")->assertStatus(405);

        $this->assertDatabaseHas('content', ['id' => $hidden->id, 'moderation_status' => 'hidden']);
        $this->assertDatabaseHas('content', ['id' => $reviewed->id, 'moderation_status' => 'reviewed']);
        $this->assertDatabaseHas('content', ['id' => $visible->id, 'moderation_status' => 'none']);
        $this->assertDatabaseHas('content', ['id' => $deleted->id, 'moderation_status' => 'none']);
    }

    public function test_moderation_action_without_csrf_token_is_rejected(): void
    {
        // Laravel skips CSRF checks while running unit tests. Force the real
        // middleware path so this test verifies protection instead of a bypass.
        $this->app['env'] = 'production';
        $content = $this->makeContent($this->author);

        $this->actingAs($this->admin)
            ->withSession(['_token' => 'session-token'])
            ->patch("/moderation/{$content->id}/hide")
            ->assertStatus(419);

        $this->assertDatabaseHas('content', [
            'id' => $content->id,
            'moderation_status' => 'none',
        ]);
    }

    public function test_moderation_action_with_valid_csrf_token_is_allowed(): void
    {
        $this->app['env'] = 'production';
        $content = $this->makeContent($this->author);

        $this->actingAs($this->admin)
            ->withSession(['_token' => 'valid-token'])
            ->patch("/moderation/{$content->id}/hide", ['_token' => 'valid-token'])
            ->assertRedirect(route('moderation.index'));

        $this->assertDatabaseHas('content', [
            'id' => $content->id,
            'moderation_status' => 'hidden',
        ]);
    }

    public function test_hide_updates_status_and_notifies_author(): void
    {
        $content = $this->makeContent($this->author);

        $this->actingAs($this->admin)
            ->patch("/moderation/{$content->id}/hide")
            ->assertRedirect();

        $this->assertDatabaseHas('content', [
            'id' => $content->id,
            'moderation_status' => 'hidden',
        ]);

        // The author must be informed that their content was hidden.
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $this->author->id,
            'type'    => 'moderation',
        ]);
        $this->assertNotNull(
            UserNotification::where('user_id', $this->author->id)
                ->where('type', 'moderation')
                ->first()
        );
    }

    public function test_restore_resets_status_to_none(): void
    {
        $content = $this->makeContent($this->author, ['moderation_status' => 'hidden']);

        $this->actingAs($this->admin)
            ->patch("/moderation/{$content->id}/restore")
            ->assertRedirect();

        $this->assertDatabaseHas('content', [
            'id' => $content->id,
            'moderation_status' => 'none',
        ]);
    }

    public function test_reviewed_marks_content_as_reviewed(): void
    {
        $content = $this->makeContent($this->author);

        $this->actingAs($this->admin)
            ->patch("/moderation/{$content->id}/reviewed")
            ->assertRedirect();

        $this->assertDatabaseHas('content', [
            'id' => $content->id,
            'moderation_status' => 'reviewed',
        ]);
    }

    public function test_delete_removes_content(): void
    {
        $content = $this->makeContent($this->author);

        $this->actingAs($this->admin)
            ->delete("/moderation/{$content->id}/delete")
            ->assertRedirect();

        $this->assertDatabaseMissing('content', ['id' => $content->id]);
    }

    public function test_hide_on_missing_content_returns_404(): void
    {
        // Route-model binding: a non-existent content simply 404s.
        $this->actingAs($this->admin)
            ->patch('/moderation/does-not-exist/hide')
            ->assertStatus(404);

        // No notification should be created for a non-existent content.
        $this->assertDatabaseCount('user_notifications', 0);
    }
}
