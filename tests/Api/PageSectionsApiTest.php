<?php

namespace Tests\Api;

use BookStack\Entities\Models\Page;
use Tests\TestCase;

class PageSectionsApiTest extends TestCase
{
    use TestsApi;

    protected string $baseEndpoint = '/api/pages';

    public function test_list_sections_returns_headings()
    {
        $this->actingAsApiEditor();
        $page = $this->entities->page();
        $page->html = '<h2 id="bkmrk-intro">Introduction</h2><p>Content</p>'
            . '<h2 id="bkmrk-arch">Architecture</h2><p>More</p>';
        $page->save();

        $resp = $this->getJson("{$this->baseEndpoint}/{$page->id}/sections");

        $resp->assertStatus(200);
        $resp->assertJsonCount(2);
        $resp->assertJson([
            ['id' => 'bkmrk-intro', 'level' => 2, 'title' => 'Introduction'],
            ['id' => 'bkmrk-arch', 'level' => 2, 'title' => 'Architecture'],
        ]);
    }

    public function test_list_sections_returns_empty_for_page_without_headings()
    {
        $this->actingAsApiEditor();
        $page = $this->entities->page();
        $page->html = '<p>No headings here</p>';
        $page->save();

        $resp = $this->getJson("{$this->baseEndpoint}/{$page->id}/sections");

        $resp->assertStatus(200);
        $resp->assertJsonCount(0);
    }

    public function test_list_sections_returns_404_for_nonexistent_page()
    {
        $this->actingAsApiEditor();
        $id = Page::query()->orderBy('id', 'desc')->first()->id + 1;

        $resp = $this->getJson("{$this->baseEndpoint}/{$id}/sections");

        $resp->assertNotFound();
    }

    public function test_read_section_returns_content()
    {
        $this->actingAsApiEditor();
        $page = $this->entities->page();
        $page->html = '<h2 id="bkmrk-intro">Introduction</h2><p>Intro content</p>'
            . '<h2 id="bkmrk-arch">Architecture</h2><p>Arch content</p>';
        $page->save();

        $resp = $this->getJson("{$this->baseEndpoint}/{$page->id}/sections/bkmrk-intro");

        $resp->assertStatus(200);
        $resp->assertJson([
            'id'    => 'bkmrk-intro',
            'level' => 2,
            'title' => 'Introduction',
        ]);
        $this->assertStringContainsString('Intro content', $resp->json('html'));
        $this->assertStringNotContainsString('Arch content', $resp->json('html'));
        $this->assertStringContainsString('Intro content', $resp->json('text'));
    }

    public function test_read_section_returns_404_for_nonexistent_section()
    {
        $this->actingAsApiEditor();
        $page = $this->entities->page();
        $page->html = '<h2 id="bkmrk-intro">Introduction</h2><p>Content</p>';
        $page->save();

        $resp = $this->getJson("{$this->baseEndpoint}/{$page->id}/sections/bkmrk-nonexistent");

        $resp->assertNotFound();
    }

    public function test_read_section_returns_404_for_nonexistent_page()
    {
        $this->actingAsApiEditor();
        $id = Page::query()->orderBy('id', 'desc')->first()->id + 1;

        $resp = $this->getJson("{$this->baseEndpoint}/{$id}/sections/bkmrk-intro");

        $resp->assertNotFound();
    }

    public function test_update_section_with_html()
    {
        $this->actingAsApiEditor();
        $page = $this->entities->page();
        $page->html = '<h2 id="bkmrk-intro">Introduction</h2><p>Old content</p>'
            . '<h2 id="bkmrk-arch">Architecture</h2><p>Arch content</p>';
        $page->save();

        $resp = $this->putJson(
            "{$this->baseEndpoint}/{$page->id}/sections/bkmrk-intro",
            ['html' => '<h2 id="bkmrk-intro">Introduction</h2><p>New content</p>']
        );

        $resp->assertStatus(200);
        $resp->assertJson(['id' => 'bkmrk-intro', 'level' => 2, 'title' => 'Introduction']);
        $this->assertStringContainsString('New content', $resp->json('html'));

        $page->refresh();
        $this->assertStringContainsString('New content', $page->html);
        $this->assertStringContainsString('Arch content', $page->html);
        $this->assertStringNotContainsString('Old content', $page->html);
    }

    public function test_update_section_with_markdown()
    {
        $this->actingAsApiEditor();
        $page = $this->entities->page();
        $page->html = '<h2 id="bkmrk-intro">Introduction</h2><p>Old content</p>'
            . '<h2 id="bkmrk-arch">Architecture</h2><p>Arch content</p>';
        $page->save();

        $resp = $this->putJson(
            "{$this->baseEndpoint}/{$page->id}/sections/bkmrk-intro",
            ['markdown' => "## Introduction\nNew markdown content"]
        );

        $resp->assertStatus(200);

        $page->refresh();
        $this->assertStringContainsString('New markdown content', $page->html);
        $this->assertStringNotContainsString('Old content', $page->html);
        $this->assertStringContainsString('Arch content', $page->html);
    }

    public function test_update_section_creates_revision()
    {
        $this->actingAsApiEditor();
        $page = $this->entities->page();
        $page->html = '<h2 id="bkmrk-intro">Introduction</h2><p>Old</p>';
        $page->save();
        $oldRevisionCount = $page->revision_count;

        $this->putJson(
            "{$this->baseEndpoint}/{$page->id}/sections/bkmrk-intro",
            ['html' => '<h2 id="bkmrk-intro">Introduction</h2><p>New</p>']
        );

        $page->refresh();
        $this->assertEquals($oldRevisionCount + 1, $page->revision_count);
    }

    public function test_update_section_returns_404_for_nonexistent_section()
    {
        $this->actingAsApiEditor();
        $page = $this->entities->page();
        $page->html = '<h2 id="bkmrk-intro">Introduction</h2><p>Content</p>';
        $page->save();

        $resp = $this->putJson(
            "{$this->baseEndpoint}/{$page->id}/sections/bkmrk-nonexistent",
            ['html' => '<h2>New</h2><p>Content</p>']
        );

        $resp->assertNotFound();
    }

    public function test_update_section_returns_422_without_html_or_markdown()
    {
        $this->actingAsApiEditor();
        $page = $this->entities->page();
        $page->html = '<h2 id="bkmrk-intro">Introduction</h2><p>Content</p>';
        $page->save();

        $resp = $this->putJson(
            "{$this->baseEndpoint}/{$page->id}/sections/bkmrk-intro",
            []
        );

        $resp->assertStatus(422);
    }

    public function test_update_section_requires_edit_permission()
    {
        $this->actingAsApiEditor();
        $page = $this->entities->page();
        $page->html = '<h2 id="bkmrk-intro">Introduction</h2><p>Content</p>';
        $page->save();

        $this->permissions->setEntityPermissions($page, ['view'], [$this->users->editor()->roles()->first()]);

        $resp = $this->putJson(
            "{$this->baseEndpoint}/{$page->id}/sections/bkmrk-intro",
            ['html' => '<h2>New</h2><p>Content</p>']
        );

        $resp->assertStatus(403);
    }

    public function test_delete_section_removes_content()
    {
        $this->actingAsApiEditor();
        $page = $this->entities->page();
        $page->html = '<h2 id="bkmrk-intro">Introduction</h2><p>Intro content</p>'
            . '<h2 id="bkmrk-arch">Architecture</h2><p>Arch content</p>';
        $page->save();

        $resp = $this->deleteJson("{$this->baseEndpoint}/{$page->id}/sections/bkmrk-intro");

        $resp->assertStatus(204);

        $page->refresh();
        $this->assertStringNotContainsString('Introduction', $page->html);
        $this->assertStringNotContainsString('Intro content', $page->html);
        $this->assertStringContainsString('Arch content', $page->html);
    }

    public function test_delete_section_creates_revision()
    {
        $this->actingAsApiEditor();
        $page = $this->entities->page();
        $page->html = '<h2 id="bkmrk-intro">Introduction</h2><p>Content</p>'
            . '<h2 id="bkmrk-arch">Architecture</h2><p>More</p>';
        $page->save();
        $oldRevisionCount = $page->revision_count;

        $this->deleteJson("{$this->baseEndpoint}/{$page->id}/sections/bkmrk-intro");

        $page->refresh();
        $this->assertEquals($oldRevisionCount + 1, $page->revision_count);
    }

    public function test_delete_section_returns_404_for_nonexistent_section()
    {
        $this->actingAsApiEditor();
        $page = $this->entities->page();
        $page->html = '<h2 id="bkmrk-intro">Introduction</h2><p>Content</p>';
        $page->save();

        $resp = $this->deleteJson("{$this->baseEndpoint}/{$page->id}/sections/bkmrk-nonexistent");

        $resp->assertNotFound();
    }

    public function test_delete_section_requires_edit_permission()
    {
        $this->actingAsApiEditor();
        $page = $this->entities->page();
        $page->html = '<h2 id="bkmrk-intro">Introduction</h2><p>Content</p>';
        $page->save();

        $this->permissions->setEntityPermissions($page, ['view'], [$this->users->editor()->roles()->first()]);

        $resp = $this->deleteJson("{$this->baseEndpoint}/{$page->id}/sections/bkmrk-intro");

        $resp->assertStatus(403);
    }

    public function test_update_section_returns_422_with_both_html_and_markdown()
    {
        $this->actingAsApiEditor();
        $page = $this->entities->page();
        $page->html = '<h2 id="bkmrk-intro">Introduction</h2><p>Content</p>';
        $page->save();

        $resp = $this->putJson(
            "{$this->baseEndpoint}/{$page->id}/sections/bkmrk-intro",
            ['html' => '<h2>New</h2>', 'markdown' => '## New']
        );

        $resp->assertStatus(422);
    }

}
