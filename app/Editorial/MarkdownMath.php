<?php

namespace App\Editorial;

use League\CommonMark\Node\Node;
use League\CommonMark\Parser\Inline\InlineParserInterface;
use League\CommonMark\Parser\Inline\InlineParserMatch;
use League\CommonMark\Parser\InlineParserContext;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;
use League\CommonMark\Util\HtmlElement;
use League\CommonMark\Util\Xml;

final class MarkdownMath implements InlineParserInterface, NodeRendererInterface
{
    public function getMatchDefinition(): InlineParserMatch
    {
        return InlineParserMatch::regex(<<<'REGEX'
            \$\$(?:\\[\s\S]|[^\\$]|\$(?!\$))++\$\$|\$(?:\\[^\r\n]|[^\\$\r\n])++\$
            REGEX);
    }

    public function parse(InlineParserContext $context): bool
    {
        $match = $context->getFullMatch();
        if (strlen($match) > 2004) {
            return false;
        }
        $display = str_starts_with($match, '$$');
        $delimiter = $display ? 2 : 1;
        $context->getCursor()->advanceBy($context->getFullMatchLength());
        $context->getContainer()->appendChild(new MathExpression(substr($match, $delimiter, -$delimiter), $display));

        return true;
    }

    public function render(Node $node, ChildNodeRendererInterface $childRenderer): HtmlElement
    {
        if (! $node instanceof MathExpression) {
            throw new \InvalidArgumentException('Expected a math expression.');
        }

        return new HtmlElement('span', ['data-study-math' => $node->display ? 'block' : 'inline'], Xml::escape($node->getLiteral()));
    }
}
