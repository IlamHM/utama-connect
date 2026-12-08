<?php

namespace Tests\Feature;

use App\Services\SentimentAnalyzer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ForumCommentPermissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    public function test_mahasiswa_with_seeded_permission_can_comment_on_forum(): void
    {
        $this->mock(SentimentAnalyzer::class, function (MockInterface $mock) {
            $mock->shouldReceive('analyze')->once()->andReturn(['sentiment' => 'neutral']);
        });

        $author = $this->makeMember(['account_status' => 'active']);
        $student = $this->makeMember(['account_status' => 'active']);
        $student->givePermissionTo(Permission::create(['name' => 'create-comment-forum']));
        $forum = $this->makeContent($author, ['content_type' => 'forum']);

        $this->actingAs($student, 'sanctum')
            ->postJson("/api/forum/{$forum->id}/comment", ['comment' => 'Komentar mahasiswa'])
            ->assertCreated();

        $this->assertDatabaseHas('comments', [
            'user_id' => $student->id,
            'content_id' => $forum->id,
            'comment' => 'Komentar mahasiswa',
        ]);
    }
}
