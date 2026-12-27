<?php

namespace App\Editorial;

use Closure;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\InlinesOnly\InlinesOnlyExtension;
use League\CommonMark\Node\Block\AbstractBlock;
use League\CommonMark\Node\Inline\Newline;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Node\RawMarkupContainerInterface;
use League\CommonMark\Node\StringContainerInterface;
use League\CommonMark\Parser\MarkdownParser;
use League\CommonMark\Renderer\HtmlRenderer;

final class EditorialMarkdown
{
    private Environment $blocks;

    private Environment $inlines;

    public function __construct()
    {
        $this->blocks = $this->environment()->addExtension(new CommonMarkCoreExtension);
        $this->inlines = $this->environment()->addExtension(new InlinesOnlyExtension);
    }

    /** @param (Closure(string): ?string)|null $imageUrl
     * @param  array<string, array{width: int, height: int}>  $images
     */
    public function render(string $markdown, ?Closure $imageUrl = null, bool $inline = false, array $images = [], bool $lazy = false): HtmlString
    {
        $environment = $inline ? $this->inlines : $this->blocks;
        $document = (new MarkdownParser($environment))->parse($markdown);
        foreach (iterator_to_array($document->iterator()) as $node) {
            if ($node instanceof Image) {
                $id = $this->assetId($node);
                $url = $id !== null && $imageUrl !== null ? $imageUrl($id) : null;
                if ($url === null) {
                    $node->replaceWith(new Text(__('Imagem indisponível')));
                } else {
                    $node->setUrl($url);
                    $node->setTitle(null);
                    if (isset($images[$id])) {
                        // O Chromium busca o src até no HTML temporário usado pelo Livewire para comparar o DOM.
                        if (request()->hasHeader('X-Livewire')) {
                            $node->setUrl('');
                        }
                        $node->data->set('attributes', [
                            'width' => (string) $images[$id]['width'], 'height' => (string) $images[$id]['height'],
                            'loading' => $lazy ? 'lazy' : 'eager',
                            'data-study-src' => $url,
                            'wire:ignore' => '',
                        ]);
                    }
                }
            } elseif ($node instanceof Link && ($inline || parse_url($node->getUrl(), PHP_URL_SCHEME) !== 'https')) {
                foreach ($node->children() as $child) {
                    $node->insertBefore($child);
                }
                $node->detach();
            }
        }

        return new HtmlString((new HtmlRenderer($environment))->renderDocument($document)->getContent());
    }

    public function promptText(string $markdown): string
    {
        $document = (new MarkdownParser($this->blocks))->parse($markdown);
        $text = '';
        foreach ($document->iterator() as $node) {
            if ($node instanceof AbstractBlock || $node instanceof Newline) {
                $text .= ' ';
            }
            if ($node instanceof StringContainerInterface && ! $node instanceof RawMarkupContainerInterface) {
                $text .= $node->getLiteral();
            }
        }

        return Str::squish($text);
    }

    /** @return list<array{id: string, alt: string}> */
    public function assetReferences(string $markdown): array
    {
        if (! str_contains($markdown, 'asset:')) {
            return [];
        }

        $document = (new MarkdownParser($this->blocks))->parse($markdown);
        $references = [];
        foreach ($document->iterator() as $node) {
            if (! $node instanceof Image || ! str_starts_with($node->getUrl(), 'asset:')) {
                continue;
            }

            $alt = '';
            foreach ($node->iterator() as $part) {
                if ($part instanceof StringContainerInterface) {
                    $alt .= $part->getLiteral();
                }
            }
            $references[] = ['id' => $this->assetId($node) ?? '', 'alt' => trim($alt)];
        }

        return $references;
    }

    private function assetId(Image $node): ?string
    {
        $url = $node->getUrl();
        $id = substr($url, 6);

        return str_starts_with($url, 'asset:') && Str::isUuid($id) ? strtolower($id) : null;
    }

    private function environment(): Environment
    {
        $math = new MarkdownMath;

        return (new Environment([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 12,
            'max_delimiters_per_line' => 100,
        ]))->addInlineParser($math)->addRenderer(MathExpression::class, $math);
    }
}
