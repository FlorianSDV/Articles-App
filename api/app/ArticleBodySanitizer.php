<?php

namespace App;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerAction;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class ArticleBodySanitizer
{
    private const int MAX_LENGTH = 65535;

    private HtmlSanitizer $sanitizer;

    public function __construct()
    {
        $config = (new HtmlSanitizerConfig)
            ->defaultAction(HtmlSanitizerAction::Block)
            ->withMaxInputLength(self::MAX_LENGTH)
            ->allowElement('p')
            ->allowElement('br')
            ->allowElement('strong')
            ->allowElement('em')
            ->allowElement('s')
            ->allowElement('h2')
            ->allowElement('h3')
            ->allowElement('ul')
            ->allowElement('ol')
            ->allowElement('li')
            ->allowElement('blockquote')
            ->allowElement('code')
            ->allowElement('pre')
            ->allowElement('hr')
            ->allowElement('a', ['href'])
            ->allowLinkSchemes(['http', 'https', 'mailto'])
            ->allowRelativeLinks(false)
            ->dropElement('script')
            ->dropElement('style')
            ->dropElement('iframe')
            ->dropElement('object')
            ->dropElement('embed')
            ->dropElement('noscript')
            ->dropElement('svg')
            ->dropElement('math')
            ->dropElement('form')
            ->dropElement('input')
            ->dropElement('button')
            ->dropElement('textarea')
            ->dropElement('select')
            ->dropElement('option')
            ->dropElement('meta')
            ->dropElement('link')
            ->dropElement('base');

        $this->sanitizer = new HtmlSanitizer($config);
    }

    public function clean(string $body): string
    {
        if (preg_match('/<\/?[a-z][^>]*>/i', $body) !== 1) {
            return $body;
        }

        return $this->sanitizer->sanitize($body);
    }
}
