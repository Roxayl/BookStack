<?php

namespace Tests\Unit;

use BookStack\Entities\Tools\PageSections;
use Tests\TestCase;

class PageSectionsTest extends TestCase
{
    protected function sampleHtml(): string
    {
        return '<h2 id="bkmrk-intro">Introduction</h2>'
            . '<p>Some intro text.</p>'
            . '<h2 id="bkmrk-details">Details</h2>'
            . '<p>Detail paragraph one.</p>'
            . '<p>Detail paragraph two.</p>'
            . '<h2 id="bkmrk-conclusion">Conclusion</h2>'
            . '<p>Final thoughts.</p>';
    }

    public function test_list_returns_sections_from_html()
    {
        $sections = new PageSections($this->sampleHtml());
        $list = $sections->list();

        $this->assertCount(3, $list);
        $this->assertEquals('bkmrk-intro', $list[0]['id']);
        $this->assertEquals(2, $list[0]['level']);
        $this->assertEquals('Introduction', $list[0]['title']);
        $this->assertEquals('bkmrk-details', $list[1]['id']);
        $this->assertEquals('bkmrk-conclusion', $list[2]['id']);
    }

    public function test_list_returns_empty_array_for_empty_html()
    {
        $sections = new PageSections('');
        $list = $sections->list();

        $this->assertIsArray($list);
        $this->assertEmpty($list);
    }

    public function test_list_skips_headings_without_id()
    {
        $html = '<h2 id="bkmrk-first">First</h2><p>Text</p>'
            . '<h2>No ID Heading</h2><p>More text</p>'
            . '<h3 id="bkmrk-third">Third</h3><p>End</p>';

        $sections = new PageSections($html);
        $list = $sections->list();

        $this->assertCount(2, $list);
        $this->assertEquals('bkmrk-first', $list[0]['id']);
        $this->assertEquals('bkmrk-third', $list[1]['id']);
    }

    public function test_read_returns_section_content_by_id()
    {
        $sections = new PageSections($this->sampleHtml());
        $section = $sections->read('bkmrk-intro');

        $this->assertNotNull($section);
        $this->assertEquals('bkmrk-intro', $section['id']);
        $this->assertEquals(2, $section['level']);
        $this->assertEquals('Introduction', $section['title']);
        $this->assertStringContainsString('<h2 id="bkmrk-intro">Introduction</h2>', $section['html']);
        $this->assertStringContainsString('<p>Some intro text.</p>', $section['html']);
        $this->assertStringContainsString('Some intro text.', $section['text']);
    }

    public function test_read_returns_null_for_unknown_section()
    {
        $sections = new PageSections($this->sampleHtml());
        $result = $sections->read('bkmrk-nonexistent');

        $this->assertNull($result);
    }

    public function test_read_captures_content_until_same_level_heading()
    {
        $sections = new PageSections($this->sampleHtml());
        $section = $sections->read('bkmrk-intro');

        $this->assertStringContainsString('Some intro text.', $section['html']);
        $this->assertStringNotContainsString('Detail paragraph', $section['html']);
    }

    public function test_read_captures_content_until_higher_level_heading()
    {
        $html = '<h2 id="bkmrk-parent">Parent</h2>'
            . '<p>Parent text.</p>'
            . '<h3 id="bkmrk-child">Child</h3>'
            . '<p>Child text.</p>'
            . '<h2 id="bkmrk-next">Next</h2>'
            . '<p>Next text.</p>';

        $sections = new PageSections($html);
        $section = $sections->read('bkmrk-child');

        $this->assertStringContainsString('Child text.', $section['html']);
        $this->assertStringNotContainsString('Next text.', $section['html']);
    }

    public function test_read_last_section_captures_remaining_content()
    {
        $sections = new PageSections($this->sampleHtml());
        $section = $sections->read('bkmrk-conclusion');

        $this->assertStringContainsString('Final thoughts.', $section['html']);
        $this->assertStringContainsString('<h2 id="bkmrk-conclusion">Conclusion</h2>', $section['html']);
    }

    public function test_replace_updates_section_content()
    {
        $sections = new PageSections($this->sampleHtml());
        $newContent = '<h2 id="bkmrk-intro">New Introduction</h2><p>Updated intro text.</p>';
        $result = $sections->replace('bkmrk-intro', $newContent);

        $this->assertNotNull($result);
        $this->assertStringContainsString('New Introduction', $result);
        $this->assertStringContainsString('Updated intro text.', $result);
        $this->assertStringNotContainsString('Some intro text.', $result);
    }

    public function test_replace_returns_null_for_unknown_section()
    {
        $sections = new PageSections($this->sampleHtml());
        $result = $sections->replace('bkmrk-nonexistent', '<h2>New</h2>');

        $this->assertNull($result);
    }

    public function test_replace_preserves_surrounding_sections()
    {
        $sections = new PageSections($this->sampleHtml());
        $newContent = '<h2 id="bkmrk-details">Updated Details</h2><p>New details.</p>';
        $result = $sections->replace('bkmrk-details', $newContent);

        $this->assertNotNull($result);
        // Surrounding sections should remain
        $this->assertStringContainsString('Introduction', $result);
        $this->assertStringContainsString('Some intro text.', $result);
        $this->assertStringContainsString('Conclusion', $result);
        $this->assertStringContainsString('Final thoughts.', $result);
        // Old content should be gone
        $this->assertStringNotContainsString('Detail paragraph one.', $result);
        $this->assertStringNotContainsString('Detail paragraph two.', $result);
        // New content should be present
        $this->assertStringContainsString('Updated Details', $result);
        $this->assertStringContainsString('New details.', $result);
    }

    public function test_delete_removes_section_from_html()
    {
        $sections = new PageSections($this->sampleHtml());
        $result = $sections->delete('bkmrk-intro');

        $this->assertNotNull($result);
        $this->assertStringNotContainsString('Introduction', $result);
        $this->assertStringNotContainsString('Some intro text.', $result);
    }

    public function test_delete_returns_null_for_unknown_section()
    {
        $sections = new PageSections($this->sampleHtml());
        $result = $sections->delete('bkmrk-nonexistent');

        $this->assertNull($result);
    }

    public function test_delete_preserves_surrounding_sections()
    {
        $sections = new PageSections($this->sampleHtml());
        $result = $sections->delete('bkmrk-details');

        $this->assertNotNull($result);
        $this->assertStringContainsString('Introduction', $result);
        $this->assertStringContainsString('Some intro text.', $result);
        $this->assertStringContainsString('Conclusion', $result);
        $this->assertStringContainsString('Final thoughts.', $result);
        $this->assertStringNotContainsString('Detail paragraph one.', $result);
        $this->assertStringNotContainsString('Detail paragraph two.', $result);
    }
}
