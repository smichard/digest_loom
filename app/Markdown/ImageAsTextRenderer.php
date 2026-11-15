<?php

namespace App\Markdown;

use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;
use League\CommonMark\Util\HtmlElement;

/**
 * An image is shown as its alt text: a field can't load a remote picture in a mail or on a public page.
 */
final class ImageAsTextRenderer implements NodeRendererInterface
{
    /**
     * @param Image $node
     */
    public function render(Node $node, ChildNodeRendererInterface $childRenderer): \Stringable
    {
        Image::assertInstanceOf($node);

        // The alt text is the image's children, which may hold emphasis: only their text is kept
        $alt = html_entity_decode(strip_tags($childRenderer->renderNodes($node->children())), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return new HtmlElement('span', [], htmlspecialchars($alt, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
    }
}
