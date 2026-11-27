<?php

namespace App\Support;

use App\Repositories\NavigationMenuRepository;
use DomainException;
use Webkul\Category\Repositories\CategoryRepository;
use Webkul\Core\Models\Channel;

/**
 * The storefront's main menu written as plain text, one item per line: "Label | /link" for a link,
 * "Label #12" for a category (which brings its sub-categories with it) and "(hidden)" to keep an item
 * without showing it. An empty text means the automatic menu: Home, the top categories, then Blog.
 */
class NavigationMenu
{
    public const MAX_ITEMS = 20;

    public const MAX_LABEL = 40;

    public const MAX_URL = 255;

    public const HIDDEN = '(hidden)';

    /**
     * Create a new navigation menu instance.
     */
    public function __construct(
        protected NavigationMenuRepository $navigationMenuRepository,
        protected CategoryRepository $categoryRepository
    ) {}

    /**
     * The visible items of the current channel's saved menu, or null when the automatic menu is used.
     *
     * @return array<int, array{type: string, name: string, url?: string, id?: int}>|null
     */
    public function storefrontItems(): ?array
    {
        $text = $this->navigationMenuRepository->getMenuText(core()->getCurrentChannelCode());

        if (trim($text) === '') {
            return null;
        }

        return collect($this->parse($text)['items'])
            ->reject(fn (array $item) => $item['hidden'])
            ->map(fn (array $item) => $item['type'] === 'link'
                ? ['type' => 'link', 'name' => $item['label'], 'url' => $item['url']]
                : ['type' => 'category', 'name' => $item['label'], 'id' => $item['id']])
            ->values()
            ->all();
    }

    /**
     * The menu as nested links for a vertical list, with categories matched against the given visible tree.
     * Categories missing from the tree are left out; the automatic menu is Home, the top categories, then Blog.
     *
     * @return array<int, array{name: string, url: string, children: array}>
     */
    public function nestedItems(array $tree): array
    {
        $tree = json_decode(json_encode($tree), true) ?: [];

        $node = fn (array $category, ?string $name = null) => [
            'name' => $name !== null && $name !== '' ? $name : $category['name'],
            'url' => $category['url'],
            'children' => collect($category['children'] ?? [])
                ->map(fn (array $child) => [
                    'name' => $child['name'],
                    'url' => $child['url'],
                    'children' => collect($child['children'] ?? [])
                        ->map(fn (array $grandchild) => ['name' => $grandchild['name'], 'url' => $grandchild['url'], 'children' => []])
                        ->values()
                        ->all(),
                ])
                ->values()
                ->all(),
        ];

        $items = $this->storefrontItems();

        if ($items === null) {
            return collect([['name' => trans('manpleasure.home'), 'url' => route('shop.home.index'), 'children' => []]])
                ->merge(collect($tree)->map(fn (array $category) => $node($category)))
                ->push(['name' => trans('manpleasure.blog'), 'url' => route('manpleasure.blog.index'), 'children' => []])
                ->values()
                ->all();
        }

        $find = function (array $nodes, int $id) use (&$find): ?array {
            foreach ($nodes as $category) {
                if ((int) $category['id'] === $id) {
                    return $category;
                }

                if ($found = $find($category['children'] ?? [], $id)) {
                    return $found;
                }
            }

            return null;
        };

        return collect($items)
            ->map(function (array $item) use ($tree, $find, $node) {
                if ($item['type'] === 'link') {
                    return ['name' => $item['name'], 'url' => $item['url'], 'children' => []];
                }

                $category = $find($tree, $item['id']);

                return $category ? $node($category, $item['name']) : null;
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * The text to edit: the saved menu, or the automatic menu written out when nothing is saved.
     *
     * @return array{menu: string, custom: bool, revision: string}
     */
    public function snapshot(Channel $channel, string $locale): array
    {
        $text = $this->navigationMenuRepository->getMenuText($channel->code);

        return [
            'menu' => trim($text) === '' ? $this->automaticText($channel, $locale) : $text,
            'custom' => trim($text) !== '',
            'revision' => $this->navigationMenuRepository->getRevision($channel->code),
        ];
    }

    /**
     * What the given text would show, or the lines that must be fixed first. Nothing is saved.
     *
     * @return array{rows: array, errors: array, automatic: bool, revision: string}
     */
    public function review(Channel $channel, string $text, string $locale): array
    {
        $parsed = $this->parse($text);

        $errors = $parsed['errors'];

        $ids = collect($parsed['items'])->where('type', 'category')->pluck('id')->unique()->values();

        $categories = $ids->isEmpty()
            ? collect()
            : $this->categoryRepository->findWhereIn('id', $ids->all())->keyBy('id');

        $root = $this->categoryRepository->find($channel->root_category_id);

        $rows = [];

        foreach ($parsed['items'] as $item) {
            if ($item['type'] === 'category') {
                $category = $categories->get($item['id']);

                if (! $category || ! $category->isDescendantOf($root)) {
                    $errors[] = ['unknown', ['line' => $item['line'], 'id' => $item['id']]];

                    continue;
                }

                $item['category'] = $category->translate($locale)?->name ?? $category->name;
                $item['off'] = ! $category->status;
            }

            $rows[] = $item;
        }

        usort($errors, fn (array $a, array $b) => ($a[1]['line'] ?? PHP_INT_MAX) <=> ($b[1]['line'] ?? PHP_INT_MAX));

        return [
            'rows' => $errors ? [] : $rows,
            'errors' => $errors,
            'automatic' => trim($text) === '',
            'revision' => $this->navigationMenuRepository->getRevision($channel->code),
        ];
    }

    /**
     * Save reviewed text as the channel's menu, refusing it when the menu changed since the review.
     *
     * @throws DomainException
     */
    public function apply(Channel $channel, string $text, string $revision, string $locale): void
    {
        if (! hash_equals($this->navigationMenuRepository->getRevision($channel->code), $revision)) {
            throw new DomainException('stale');
        }

        $review = $this->review($channel, $text, $locale);

        if ($review['errors']) {
            throw new DomainException('invalid');
        }

        $this->navigationMenuRepository->saveMenuText(
            $channel->code,
            $locale,
            $review['automatic'] ? '' : $this->render($review['rows'])
        );
    }

    /**
     * Read menu text into items and the problems found on its lines.
     *
     * @return array{items: array, errors: array}
     */
    public function parse(string $text): array
    {
        $items = [];
        $errors = [];
        $seen = [];

        foreach (preg_split('/\R/u', $text) as $index => $raw) {
            $number = $index + 1;

            if (trim($raw) === '') {
                continue;
            }

            if (preg_match('/^\s/u', $raw)) {
                $errors[] = ['indent', ['line' => $number]];

                continue;
            }

            $line = trim($raw);
            $hidden = stripos($line, self::HIDDEN) !== false;

            if ($hidden) {
                $line = trim(preg_replace('/\s+/u', ' ', str_ireplace(self::HIDDEN, ' ', $line)));
            }

            if (str_contains($line, '|')) {
                [$label, $url] = array_map('trim', explode('|', $line, 2));

                $item = ['type' => 'link', 'label' => $label, 'url' => $url];

                if ($label === '') {
                    $errors[] = ['label', ['line' => $number]];

                    continue;
                }

                if (! $this->isSafeUrl($url)) {
                    $errors[] = ['url', ['line' => $number, 'url' => mb_strimwidth($url, 0, 60, '...')]];

                    continue;
                }
            } elseif (preg_match('/^(.*?)\s*#(\d+)$/u', $line, $matches)) {
                $item = ['type' => 'category', 'label' => trim($matches[1]), 'id' => (int) $matches[2]];

                if (isset($seen[$item['id']])) {
                    $errors[] = ['twice', ['line' => $number, 'id' => $item['id']]];

                    continue;
                }

                $seen[$item['id']] = true;
            } else {
                $errors[] = ['format', ['line' => $number]];

                continue;
            }

            if (mb_strlen($item['label']) > self::MAX_LABEL) {
                $errors[] = ['length', ['line' => $number, 'max' => self::MAX_LABEL]];

                continue;
            }

            $items[] = $item + ['line' => $number, 'hidden' => $hidden];
        }

        if (count($items) > self::MAX_ITEMS) {
            $errors[] = ['many', ['max' => self::MAX_ITEMS]];
        }

        return ['items' => $items, 'errors' => $errors];
    }

    /**
     * Write items back as tidy menu text, one per line.
     */
    public function render(array $items): string
    {
        return collect($items)
            ->map(function (array $item) {
                $label = trim($item['label'].($item['hidden'] ? ' '.self::HIDDEN : ''));

                return $item['type'] === 'link'
                    ? $label.' | '.$item['url']
                    : trim($label.' #'.$item['id']);
            })
            ->implode("\n");
    }

    /**
     * Whether a menu link stays on this site ("/path") or is a plain web address.
     */
    public function isSafeUrl(string $url): bool
    {
        if ($url === '' || mb_strlen($url) > self::MAX_URL || preg_match('/[\s\\\\<>"\'`]/u', $url)) {
            return false;
        }

        if (preg_match('#^/(?!/)#', $url)) {
            return true;
        }

        return (bool) preg_match('#^https?://#i', $url) && filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * The automatic menu written as text: Home, the visible top categories, then Blog.
     */
    protected function automaticText(Channel $channel, string $locale): string
    {
        $categories = $this->categoryRepository->getVisibleCategoryTree($channel->root_category_id);

        return collect([trans('manpleasure.home').' | /'])
            ->merge($categories->map(fn ($category) => ($category->translate($locale)?->name ?? $category->name).' #'.$category->id))
            ->push(trans('manpleasure.blog').' | '.(parse_url(route('manpleasure.blog.index'), PHP_URL_PATH) ?: '/blog'))
            ->implode("\n");
    }
}
