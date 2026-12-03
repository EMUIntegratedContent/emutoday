<?php

use Emutoday\Http\Controllers\Today\InsideemuPostController;
use Emutoday\InsideemuPost;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\DataProvider;

class PublicPageErrorsTest extends TestCase
{
    use DatabaseTransactions;

    public static function badPagination(): array
    {
        return [
            'text page' => ['page=abc'],
            'page starting with a number' => ['page=2x'],
            'empty page' => ['page='],
            'negative page' => ['page=-5'],
            'list page' => ['page[]=1'],
            'huge page' => ['page=99999999999999999999'],
            'text perpage' => ['perpage=abc'],
            'zero perpage' => ['perpage=0'],
            'negative perpage' => ['perpage=-5'],
            'huge page and perpage' => ['page=99999999999999999999&perpage=99999999999999999999'],
        ];
    }

    #[DataProvider('badPagination')]
    public function testMediaHighlightsIgnoresBadPagination(string $query): void
    {
        $this->get('/mediahighlights?' . $query)->assertStatus(200);
    }

    public function testMediaHighlightsPaginationStillWorks(): void
    {
        $first = $this->get('/mediahighlights')->assertStatus(200)->getContent();
        $second = $this->get('/mediahighlights?page=2&perpage=5')->assertStatus(200)->getContent();

        $this->assertNotSame($first, $second);
    }

    public function testUnavailableInsideEmuPostShowsNotAvailablePage(): void
    {
        $post = InsideemuPost::all()->first(fn ($p) => !$p->postIsLive());
        if (!$post) {
            $this->markTestSkipped('No unpublished Inside EMU post in this database.');
        }

        $this->get('/insideemu/posts/' . $post->getRouteKey())
            ->assertStatus(404)
            ->assertSee('The resource you are looking for is not available.');
    }

    public function testLiveInsideEmuPostStillShows(): void
    {
        $post = InsideemuPost::all()->first(fn ($p) => $p->postIsLive());
        if (!$post) {
            $this->markTestSkipped('No live Inside EMU post in this database.');
        }

        $this->get('/insideemu/posts/' . $post->getRouteKey())
            ->assertStatus(200)
            ->assertSee('og:title', false);
    }

    public function testTagsForMissingStoryReturnsNotFound(): void
    {
        $this->getJson('/api/taglist/null')->assertStatus(404);
    }
}
