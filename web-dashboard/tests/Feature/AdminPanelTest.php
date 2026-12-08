<?php

namespace Tests\Feature;

use App\Models\AdminLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature tests for admin panel extras (G21 audit log, G22 CSV export,
 * web table search).
 *
 * Covers:
 * - Audit log page: admin can view, non-admin/guest rejected.
 * - Admin actions (moderation hide, user approve/suspend) are recorded
 *   in admin_logs with admin_id + ip.
 * - CSV exports: users/contents/stats stream a download with header row.
 * - Feeds/Forum web tables support ?search= (title/content/author).
 */
class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $author;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->seedRoles();
        $this->admin  = $this->makeAdmin();
        $this->author = $this->makeMember();
    }

    // ===== Audit log page (G21) =====

    public function test_guest_cannot_open_audit_log(): void
    {
        $this->get('/audit-logs')->assertRedirect('/login');
    }

    public function test_non_admin_cannot_open_audit_log(): void
    {
        $member = $this->makeMember();

        $this->actingAs($member)->get('/audit-logs')->assertStatus(403);
    }

    public function test_admin_can_open_audit_log_page(): void
    {
        AdminLog::record('user.approve', 'User', '1', 'Setujui akun user_test');

        $this->actingAs($this->admin)
            ->get('/audit-logs')
            ->assertOk()
            ->assertViewIs('audit.index')
            ->assertSee('user.approve')
            ->assertSee('Setujui akun user_test');
    }

    public function test_moderation_hide_is_recorded_in_audit_log(): void
    {
        $content = $this->makeContent($this->author, ['sentiment' => 'negative']);

        $this->actingAs($this->admin)
            ->patch("/moderation/{$content->id}/hide")
            ->assertRedirect();

        $this->assertDatabaseHas('admin_logs', [
            'admin_id'    => $this->admin->id,
            'action'      => 'moderation.hide',
            'target_type' => 'Content',
            'target_id'   => $content->id,
        ]);
        $this->assertNotNull(AdminLog::where('action', 'moderation.hide')->first()->ip);
    }

    public function test_user_approve_and_suspend_are_recorded_in_audit_log(): void
    {
        $target = $this->makeMember();

        $this->actingAs($this->admin)
            ->patch("/users/{$target->id}/approve")
            ->assertRedirect();

        $this->actingAs($this->admin)
            ->patch("/users/{$target->id}/suspend")
            ->assertRedirect();

        $this->assertDatabaseHas('admin_logs', [
            'admin_id' => $this->admin->id,
            'action'   => 'user.approve',
        ]);
        $this->assertDatabaseHas('admin_logs', [
            'admin_id' => $this->admin->id,
            'action'   => 'user.suspend',
        ]);
    }

    public function test_audit_log_can_be_filtered_by_action(): void
    {
        AdminLog::record('user.approve', 'User', '1', 'A');
        AdminLog::record('moderation.hide', 'Content', 'x1', 'B');

        $response = $this->actingAs($this->admin)->get('/audit-logs?action=moderation');

        $response->assertOk()->assertSee('moderation.hide');

        // Dropdown memuat semua aksi, jadi cek baris tabel via view data.
        $this->assertCount(1, $response->viewData('logs'));
        $this->assertEquals('moderation.hide', $response->viewData('logs')->first()->action);
    }

    // ===== CSV export (G22) =====

    public function test_non_admin_cannot_export_csv(): void
    {
        $member = $this->makeMember();

        $this->actingAs($member)->get('/reports/users')->assertStatus(403);
    }

    public function test_users_csv_streams_download_with_headers(): void
    {
        $response = $this->actingAs($this->admin)->get('/reports/users');

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Username', $csv);
        $this->assertStringContainsString($this->author->email, $csv);
    }

    public function test_contents_csv_includes_sentiment_and_moderation(): void
    {
        $content = $this->makeContent($this->author, [
            'sentiment'         => 'negative',
            'moderation_status' => 'hidden',
        ]);

        $response = $this->actingAs($this->admin)->get('/reports/contents');

        $response->assertOk();

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Sentiment', $csv);
        $this->assertStringContainsString($content->title, $csv);
        $this->assertStringContainsString('hidden', $csv);
    }

    public function test_stats_csv_streams_download(): void
    {
        $this->makeContent($this->author);

        $response = $this->actingAs($this->admin)->get('/reports/stats');

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $this->assertStringContainsString('Sentiment per tipe', $response->streamedContent());
    }

    // ===== Web table search (feeds/forum admin tables) =====

    public function test_feeds_table_search_filters_by_title(): void
    {
        $a = $this->makeContent($this->author, ['title' => 'Tutorial React Native', 'content_type' => 'feeds']);
        $b = $this->makeContent($this->author, ['title' => 'Resep rendang padang', 'content_type' => 'feeds']);

        $this->actingAs($this->admin)
            ->get('/feeds?search=react')
            ->assertOk()
            ->assertSee($a->title)
            ->assertDontSee($b->title);
    }

    public function test_forum_table_search_filters_by_title(): void
    {
        $a = $this->makeContent($this->author, ['title' => 'Cara deploy Laravel', 'content_type' => 'forum']);
        $b = $this->makeContent($this->author, ['title' => 'Tips belajar tidur', 'content_type' => 'forum']);

        $this->actingAs($this->admin)
            ->get('/forum?search=deploy')
            ->assertOk()
            ->assertSee($a->title)
            ->assertDontSee($b->title);
    }
}
