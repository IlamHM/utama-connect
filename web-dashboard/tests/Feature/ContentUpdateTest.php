<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\Folder;
use App\Services\SentimentAnalyzer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Mockery\MockInterface;
use Tests\TestCase;

class ContentUpdateTest extends TestCase
{
    use RefreshDatabase;

    private $author;
    private $otherUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->author = $this->makeMember();
        $this->otherUser = $this->makeMember();
        $this->author->givePermissionTo(['edit-feeds', 'edit-forum']);
        $this->otherUser->givePermissionTo(['edit-feeds', 'edit-forum']);

        Folder::create(['user_id' => $this->author->id, 'dir' => 'author/', 'status' => 'active']);

        $this->mock(SentimentAnalyzer::class, function (MockInterface $mock) {
            $mock->shouldReceive('analyze')->andReturn([
                'sentiment' => 'positive',
                'tags' => 'kampus, update',
            ]);
        });
    }

    /**
     * @dataProvider contentTypes
     */
    public function test_author_can_update_content_without_replacing_media(string $type, string $route): void
    {
        $content = $this->makeContent($this->author, [
            'content_type' => $type,
            'title' => 'Judul lama',
            'content' => 'Isi lama',
            'media' => 'storage/old-image.jpg',
            'sentiment' => 'neutral',
        ]);

        $this->actingAs($this->author, 'sanctum')
            ->post("/api/{$route}/{$content->id}", [
                '_method' => 'PUT',
                'title' => 'Judul baru',
                'content' => 'Isi baru yang sudah diperbarui',
            ])
            ->assertOk()
            ->assertJsonPath($type === 'feeds' ? 'content.title' : 'data.title', 'Judul baru');

        $content->refresh();
        $this->assertSame('Judul baru', $content->title);
        $this->assertSame('Isi baru yang sudah diperbarui', $content->content);
        $this->assertSame('storage/old-image.jpg', $content->media);
        $this->assertSame('positive', $content->sentiment);
        $this->assertSame('kampus, update', $content->tags);
    }

    /**
     * @dataProvider contentTypes
     */
    public function test_non_author_cannot_update_content(string $type, string $route): void
    {
        $content = $this->makeContent($this->author, [
            'content_type' => $type,
            'title' => 'Judul asli',
        ]);

        $this->actingAs($this->otherUser, 'sanctum')
            ->putJson("/api/{$route}/{$content->id}", [
                'title' => 'Judul hasil perubahan ilegal',
                'content' => 'Konten hasil perubahan ilegal',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('content', [
            'id' => $content->id,
            'title' => 'Judul asli',
        ]);
    }

    /**
     * @dataProvider contentTypes
     */
    public function test_guest_cannot_update_content(string $type, string $route): void
    {
        $content = $this->makeContent($this->author, ['content_type' => $type]);

        $this->putJson("/api/{$route}/{$content->id}", [
            'title' => 'Judul baru',
            'content' => 'Isi baru',
        ])->assertUnauthorized();
    }

    /**
     * @dataProvider contentTypes
     */
    public function test_author_can_replace_media(string $type, string $route): void
    {
        Storage::fake('public');
        $content = $this->makeContent($this->author, ['content_type' => $type]);
        $extension = 'png';

        $this->actingAs($this->author, 'sanctum')
            ->post("/api/{$route}/{$content->id}", [
                '_method' => 'PUT',
                'media' => UploadedFile::fake()->create("replacement.{$extension}", 10, "image/{$extension}"),
            ])
            ->assertOk();

        $content->refresh();
        $this->assertNotNull($content->media);
        $this->assertStringEndsWith(".{$extension}", $content->media);
        Storage::disk('public')->assertExists(str_replace('storage/', '', $content->media));
    }

    public function test_show_feed_exposes_title_for_direct_edit_loading(): void
    {
        $content = $this->makeContent($this->author, [
            'title' => 'Judul dari detail',
            'content' => 'Isi dari detail',
        ]);

        $this->actingAs($this->author, 'sanctum')
            ->getJson("/api/feeds/{$content->id}")
            ->assertOk()
            ->assertJsonPath('data.title', 'Judul dari detail')
            ->assertJsonPath('data.text', 'Isi dari detail');
    }

    public function test_show_forum_exposes_raw_content_and_handles_empty_media(): void
    {
        $content = $this->makeContent($this->author, [
            'content_type' => 'forum',
            'title' => 'Judul forum',
            'content' => 'Isi forum mentah',
            'media' => null,
        ]);

        $this->actingAs($this->author, 'sanctum')
            ->getJson("/api/forum/{$content->id}")
            ->assertOk()
            ->assertJsonPath('data.content', 'Isi forum mentah')
            ->assertJsonPath('data.media', null);
    }

    public function test_updating_missing_content_returns_not_found(): void
    {
        $this->actingAs($this->author, 'sanctum')
            ->putJson('/api/feeds/999999', ['title' => 'Baru'])
            ->assertNotFound();
    }

    public function contentTypes(): array
    {
        return [
            'feeds' => ['feeds', 'feeds'],
            'forum' => ['forum', 'forum'],
        ];
    }
}
