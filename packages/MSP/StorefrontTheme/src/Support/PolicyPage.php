<?php

namespace MSP\StorefrontTheme\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use Webkul\CMS\Repositories\PageRepository;

/**
 * Lays out the store's CMS pages for the MSP theme: which pages form the help centre and which
 * the legal pages, and how an admin-written page splits into its title, date, intro and sections.
 */
class PolicyPage
{
    /**
     * URL keys of the help pages, shown as tabs in this order.
     */
    public const HELP_PAGES = [
        'customer-service',
        'shipping-policy',
        'return-policy',
        'refund-policy',
        'payment-policy',
    ];

    /**
     * URL keys of the legal pages, listed in the side menu in this order.
     */
    public const LEGAL_PAGES = [
        'discreet-shopping',
        'privacy-policy',
        'terms-conditions',
        'terms-of-use',
        'about-us',
    ];

    /**
     * Create a new instance.
     */
    public function __construct(protected PageRepository $pageRepository) {}

    /**
     * Whether the page belongs to the help centre.
     */
    public function isHelp(?string $urlKey): bool
    {
        return in_array($urlKey, self::HELP_PAGES, true);
    }

    /**
     * The pages of a group that exist, with the current one marked.
     *
     * @param  array<int, string>  $urlKeys
     * @return array<int, array{title: string, url: string, current: bool}>
     */
    public function links(array $urlKeys, ?string $currentUrlKey): array
    {
        return collect($urlKeys)
            ->map(fn ($urlKey) => $this->pageRepository->findByUrlKey($urlKey))
            ->filter()
            ->map(fn ($page) => [
                'title' => (string) $page->page_title,
                'url' => route('shop.cms.page', $page->url_key),
                'current' => $page->url_key === $currentUrlKey,
            ])
            ->values()
            ->all();
    }

    /**
     * Splits already-cleaned page HTML into the "Last updated" line, the intro before the first
     * sub-heading, and one section per sub-heading. A leading top heading is dropped because the
     * page title is shown separately.
     *
     * @return array{updated: ?string, intro: string, sections: array<int, array{title: string, body: string}>}
     */
    public function split(string $html): array
    {
        $result = ['updated' => null, 'intro' => '', 'sections' => []];

        if (trim($html) === '') {
            return $result;
        }

        $document = new DOMDocument;

        $previous = libxml_use_internal_errors(true);

        $document->loadHTML('<?xml encoding="utf-8"?><div id="msp-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        libxml_clear_errors();

        libxml_use_internal_errors($previous);

        $root = $document->getElementById('msp-root');

        if (! $root) {
            return ['updated' => null, 'intro' => $html, 'sections' => []];
        }

        $seenContent = false;

        $current = null;

        foreach (iterator_to_array($root->childNodes) as $node) {
            if ($node->nodeType === XML_TEXT_NODE && trim($node->textContent) === '') {
                continue;
            }

            if (! $seenContent && $this->isTag($node, ['h1', 'h2'])) {
                $seenContent = true;

                continue;
            }

            $seenContent = true;

            if ($result['updated'] === null && $current === null && $this->isTag($node, ['p']) && preg_match('/^\s*last updated:?\s*(.+?)\s*$/i', $node->textContent, $match)) {
                $result['updated'] = $match[1];

                continue;
            }

            if ($this->isTag($node, ['h2', 'h3'])) {
                if ($current !== null) {
                    $result['sections'][] = $current;
                }

                $current = ['title' => trim($node->textContent), 'body' => ''];

                continue;
            }

            $markup = $document->saveHTML($node);

            if ($current === null) {
                $result['intro'] .= $markup;
            } else {
                $current['body'] .= $markup;
            }
        }

        if ($current !== null) {
            $result['sections'][] = $current;
        }

        return $result;
    }

    /**
     * Whether a node is an element with one of the given tag names.
     *
     * @param  array<int, string>  $tags
     */
    protected function isTag(DOMNode $node, array $tags): bool
    {
        return $node instanceof DOMElement && in_array(strtolower($node->tagName), $tags, true);
    }
}
