<?php

namespace App\Markdown;

use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;
use League\CommonMark\Util\HtmlElement;
use League\CommonMark\Util\RegexHelper;

/**
 * A link opens in a new tab and carries rel="noopener noreferrer", as the rest of the app's links do.
 */
final class LinkRenderer implements NodeRendererInterface
{
    /**
     * @param Link $node
     */
    public function render(Node $node, ChildNodeRendererInterface $childRenderer): \Stringable
    {
        Link::assertInstanceOf($node);

        $attributes = $node->data->get('attributes');
        $url = $node->getUrl();
        // The converter refuses an unsafe scheme, so the link is then shown without an address
        if (!RegexHelper::isLinkPotentiallyUnsafe($url)) {
            $attributes['href'] = $url;
        }
        if (($title = $node->getTitle()) !== null) {
            $attributes['title'] = $title;
        }
        if (preg_match('#^https?://#i', $url) === 1) {
            $attributes['target'] = '_blank';
            $attributes['rel'] = 'noopener noreferrer';
        }

        return new HtmlElement('a', $attributes, $childRenderer->renderNodes($node->children()));
    }
}
