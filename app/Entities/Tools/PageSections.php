<?php

namespace BookStack\Entities\Tools;

use BookStack\Util\HtmlDocument;
use DOMElement;
use DOMNode;

class PageSections
{
    protected string $html;

    public function __construct(string $html)
    {
        $this->html = $html;
    }

    /**
     * List all sections found in the HTML content.
     * Returns an array of sections with id, level, and title.
     */
    public function list(): array
    {
        if (empty($this->html)) {
            return [];
        }

        $doc = new HtmlDocument($this->html);
        $headings = $doc->queryXPath('//h1|//h2|//h3|//h4|//h5|//h6');
        $sections = [];

        foreach ($headings as $heading) {
            if (!$heading instanceof DOMElement) {
                continue;
            }

            $id = $heading->getAttribute('id');
            if (empty($id)) {
                continue;
            }

            $title = trim($heading->textContent);
            if (empty($title)) {
                continue;
            }

            // Replace non-breaking spaces with regular spaces
            $title = str_replace("\xc2\xa0", ' ', $title);
            $title = mb_substr($title, 0, 100);

            $level = (int) substr($heading->nodeName, 1);

            $sections[] = [
                'id'    => $id,
                'level' => $level,
                'title' => $title,
            ];
        }

        return $sections;
    }

    /**
     * Read a single section by its heading ID.
     * Returns section data with html and text content, or null if not found.
     */
    public function read(string $sectionId): ?array
    {
        if (empty($this->html)) {
            return null;
        }

        $doc = new HtmlDocument($this->html);
        $heading = $doc->getElementById($sectionId);

        if (!$heading instanceof DOMElement || !$this->isHeading($heading)) {
            return null;
        }

        $level = (int) substr($heading->nodeName, 1);
        $title = trim(str_replace("\xc2\xa0", ' ', $heading->textContent));
        $sectionNodes = $this->collectSectionNodes($heading, $level);

        $html = '';
        $text = '';
        foreach ($sectionNodes as $node) {
            $html .= $doc->getNodeOuterHtml($node);
            $text .= $node->textContent;
        }

        return [
            'id'    => $sectionId,
            'level' => $level,
            'title' => mb_substr($title, 0, 100),
            'html'  => $html,
            'text'  => trim($text),
        ];
    }

    /**
     * Replace the content of a section with new HTML content.
     * Returns the full updated HTML string, or null if section not found.
     */
    public function replace(string $sectionId, string $newSectionHtml): ?string
    {
        if (empty($this->html)) {
            return null;
        }

        $doc = new HtmlDocument($this->html);
        $heading = $doc->getElementById($sectionId);

        if (!$heading instanceof DOMElement || !$this->isHeading($heading)) {
            return null;
        }

        $level = (int) substr($heading->nodeName, 1);
        $sectionNodes = $this->collectSectionNodes($heading, $level);

        // Parse the new HTML into a temporary document
        $newDoc = new HtmlDocument($newSectionHtml);
        $body = $doc->getBody();

        // Determine the insertion reference point (node after the section)
        $lastNode = end($sectionNodes);
        $referenceNode = $lastNode->nextSibling;

        // Import and insert new nodes before the reference point
        foreach ($newDoc->getBodyChildren() as $newChild) {
            $imported = $body->ownerDocument->importNode($newChild, true);
            $body->insertBefore($imported, $referenceNode);
        }

        // Remove old section nodes
        foreach ($sectionNodes as $node) {
            $body->removeChild($node);
        }

        return $doc->getBodyInnerHtml();
    }

    /**
     * Delete a section from the HTML content.
     * Returns the full updated HTML string, or null if section not found.
     */
    public function delete(string $sectionId): ?string
    {
        if (empty($this->html)) {
            return null;
        }

        $doc = new HtmlDocument($this->html);
        $heading = $doc->getElementById($sectionId);

        if (!$heading instanceof DOMElement || !$this->isHeading($heading)) {
            return null;
        }

        $level = (int) substr($heading->nodeName, 1);
        $sectionNodes = $this->collectSectionNodes($heading, $level);
        $body = $doc->getBody();

        foreach ($sectionNodes as $node) {
            $body->removeChild($node);
        }

        return $doc->getBodyInnerHtml();
    }

    /**
     * Check if a DOM element is a heading element (h1-h6).
     */
    protected function isHeading(DOMElement $element): bool
    {
        return (bool) preg_match('/^h[1-6]$/i', $element->nodeName);
    }

    /**
     * Collect the heading node and all sibling nodes that belong to its section.
     * A section ends when a heading of the same or higher level (lower number) is encountered.
     *
     * @return DOMNode[]
     */
    protected function collectSectionNodes(DOMElement $heading, int $level): array
    {
        $nodes = [$heading];
        $sibling = $heading->nextSibling;

        while ($sibling !== null) {
            if ($sibling instanceof DOMElement && $this->isHeading($sibling)) {
                $siblingLevel = (int) substr($sibling->nodeName, 1);
                if ($siblingLevel <= $level) {
                    break;
                }
            }
            $nodes[] = $sibling;
            $sibling = $sibling->nextSibling;
        }

        return $nodes;
    }
}
