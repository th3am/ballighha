<?php

namespace Tests\Feature;

use DOMDocument;
use DOMXPath;
use Tests\TestCase;

class SidebarLayoutTest extends TestCase
{
    public function test_rtl_sidebar_links_put_icons_before_labels_and_show_scrollbar(): void
    {
        $html = $this->get('/scheduled-statuses')->assertOk()->getContent();
        $document = new DOMDocument();
        @$document->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        $xpath = new DOMXPath($document);
        $nav = $xpath->query('//nav[contains(concat(" ", normalize-space(@class), " "), " sidebar-nav ")]')->item(0);

        $this->assertNotNull($nav);
        $this->assertStringNotContainsString('no-scrollbar', $nav->getAttribute('class'));

        $links = $xpath->query('.//a[contains(concat(" ", normalize-space(@class), " "), " nav-link ")]', $nav);
        $this->assertGreaterThan(0, $links->length);

        foreach ($links as $link) {
            $elements = array_values(array_filter(iterator_to_array($link->childNodes), fn ($node) => $node->nodeType === XML_ELEMENT_NODE));
            $this->assertSame('svg', $elements[0]->nodeName);
            $this->assertSame('span', $elements[1]->nodeName);
        }
    }
}
