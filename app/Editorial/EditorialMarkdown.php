<?php

namespace App\Editorial;

use Illuminate\Support\HtmlString;
use League\CommonMark\CommonMarkConverter;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Node\Inline\Text;

class EditorialMarkdown
{
    private CommonMarkConverter $converter;

    public function __construct()
    {
        $this->converter = new CommonMarkConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 12,
            'max_delimiters_per_line' => 100,
        ]);

        $this->converter->getEnvironment()->addEventListener(DocumentParsedEvent::class, function (DocumentParsedEvent $event): void {
            foreach (iterator_to_array($event->getDocument()->iterator()) as $node) {
                if ($node instanceof Image) {
                    $node->replaceWith(new Text(__('Imagem indisponível')));
                } elseif ($node instanceof Link && parse_url($node->getUrl(), PHP_URL_SCHEME) !== 'https') {
                    foreach ($node->children() as $child) {
                        $node->insertBefore($child);
                    }

                    $node->detach();
                }
            }
        });
    }

    public function render(string $markdown): HtmlString
    {
        return new HtmlString($this->converter->convert($markdown)->getContent());
    }
}
