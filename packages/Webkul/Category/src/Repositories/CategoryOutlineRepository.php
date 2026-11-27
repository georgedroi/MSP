<?php

namespace Webkul\Category\Repositories;

use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Webkul\Category\Contracts\Category;
use Webkul\Core\Eloquent\Repository;

/**
 * Edit one store's category tree as plain text: one category per line, two spaces per level, the
 * category number (#id) at the end of existing lines and "(hidden)" for categories kept off the store.
 * Lines without a number are new categories. A category left out of the text is hidden, never deleted.
 */
class CategoryOutlineRepository extends Repository
{
    /**
     * Marker that keeps a category off the storefront.
     */
    public const HIDDEN = '(hidden)';

    /**
     * Longest accepted category name.
     */
    public const MAX_NAME = 100;

    /**
     * Resolve the native category model.
     */
    public function model(): string
    {
        return Category::class;
    }

    /**
     * Render the saved tree under a root as text, with the revision that apply() must match.
     */
    public function snapshot(int $rootId, string $locale): array
    {
        $categories = $this->categories();

        return [
            'outline' => $this->render($categories, $rootId, $locale),
            'revision' => $this->revision($categories),
        ];
    }

    /**
     * Compare edited text with the saved tree without changing anything.
     */
    public function review(int $rootId, string $text, string $locale): array
    {
        $categories = $this->categories();

        return $this->plan($categories, $rootId, $text, $locale) + ['revision' => $this->revision($categories)];
    }

    /**
     * Apply reviewed text in one transaction and return the created and updated categories.
     */
    public function apply(int $rootId, string $text, string $revision, string $locale, array $locales, CategoryRepository $categoryRepository): array
    {
        return DB::transaction(function () use ($rootId, $text, $revision, $locale, $locales, $categoryRepository) {
            $categories = $this->categories(true);

            if (! hash_equals($this->revision($categories), $revision)) {
                throw new DomainException('stale');
            }

            $plan = $this->plan($categories, $rootId, $text, $locale);

            if ($plan['errors']) {
                throw new DomainException('invalid');
            }

            $ids = ['id:'.$rootId => $rootId];

            foreach ($categories as $category) {
                $ids['id:'.$category->id] = (int) $category->id;
            }

            $created = [];
            $updated = [];

            foreach ($plan['nodes'] as $key => $node) {
                $parentId = $ids[$node['parent']];
                $position = $plan['positions'][$key];
                $status = $node['hidden'] ? 0 : 1;

                if ($node['id'] === null) {
                    $data = ['parent_id' => $parentId, 'position' => $position, 'status' => $status, 'display_mode' => 'products_only'];

                    foreach ($locales as $code) {
                        $data[$code] = ['name' => $node['name'], 'slug' => $node['slug']];
                    }

                    $category = $categoryRepository->create($data);
                    $ids[$key] = (int) $category->id;
                    $created[] = $category;

                    continue;
                }

                $category = $this->model->newQuery()->findOrFail($node['id']);
                $changed = false;

                if ((int) $category->parent_id !== $parentId) {
                    $category->appendToNode($this->model->newQuery()->findOrFail($parentId));
                    $changed = true;
                }

                foreach ($category->translations as $translation) {
                    if ($translation->name !== $node['name']) {
                        $translation->name = $node['name'];
                        $changed = true;
                    }
                }

                if ((int) $category->position !== $position || (int) $category->status !== $status) {
                    $category->position = $position;
                    $category->status = $status;
                    $changed = true;
                }

                if ($changed) {
                    $category->saveOrFail();
                    $updated[] = $category;
                }
            }

            foreach ($plan['omitted'] as $id) {
                $category = $this->model->newQuery()->findOrFail($id);
                $position = $plan['positions']['id:'.$id];

                if ((int) $category->status !== 0 || (int) $category->position !== $position) {
                    $category->status = 0;
                    $category->position = $position;
                    $category->saveOrFail();
                    $updated[] = $category;
                }
            }

            return ['created' => $created, 'updated' => $updated];
        }, 3);
    }

    /**
     * Load every category in a stable order, locked when applying.
     */
    protected function categories(bool $lock = false): Collection
    {
        $query = $this->model->newQuery()->orderBy('position')->orderBy('id');

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->get();
    }

    /**
     * Identify the exact hierarchy, order, visibility and names that a review was made against.
     */
    protected function revision(Collection $categories): string
    {
        $rows = $categories->sortBy('id')->map(fn ($category) => [
            (int) $category->id,
            $category->parent_id === null ? null : (int) $category->parent_id,
            (int) $category->position,
            (int) $category->status,
            $category->translations->sortBy('locale')->pluck('name', 'locale')->all(),
        ])->values()->all();

        return hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR));
    }

    /**
     * Write the tree under a root as indented lines.
     */
    protected function render(Collection $categories, int $rootId, string $locale): string
    {
        $children = $this->childrenMap($categories);
        $lines = [];

        $walk = function (int $parentId, int $depth) use (&$walk, &$lines, $children, $locale) {
            foreach ($children[$parentId] ?? [] as $category) {
                $lines[] = str_repeat('  ', $depth).$this->nameOf($category, $locale).((int) $category->status ? '' : ' '.self::HIDDEN).' #'.$category->id;

                $walk((int) $category->id, $depth + 1);
            }
        };

        $walk($rootId, 0);

        return implode("\n", $lines);
    }

    /**
     * Parse the text, validate it against the saved tree and list the changes it makes.
     */
    protected function plan(Collection $categories, int $rootId, string $text, string $locale): array
    {
        $children = $this->childrenMap($categories);
        $byId = $categories->keyBy('id');
        $treeIds = $this->descendantIds($children, $rootId);
        $errors = [];
        $nodes = [];
        $stack = [];
        $seen = [];

        foreach (preg_split('/\R/u', $text) as $index => $raw) {
            $number = $index + 1;
            $raw = rtrim(str_replace("\t", '  ', $raw));

            if (trim($raw) === '') {
                continue;
            }

            $indent = strlen($raw) - strlen(ltrim($raw, ' '));

            if ($indent % 2) {
                $errors[] = ['indent', ['line' => $number]];

                continue;
            }

            $depth = intdiv($indent, 2);

            if ($depth > count($stack)) {
                $errors[] = ['level', ['line' => $number]];

                continue;
            }

            [$name, $id, $hidden] = $this->parseLine(trim($raw));

            if ($id !== null && ! in_array($id, $treeIds, true)) {
                $errors[] = ['unknown', ['line' => $number, 'id' => $id]];
                $id = null;
            } elseif ($id !== null && isset($seen[$id])) {
                $errors[] = ['twice', ['line' => $number, 'id' => $id, 'first' => $seen[$id]]];
                $id = null;
            }

            if ($name === '') {
                $errors[] = ['name', ['line' => $number]];
            } elseif (mb_strlen($name) > self::MAX_NAME) {
                $errors[] = ['length', ['line' => $number, 'max' => self::MAX_NAME]];
            }

            if ($id !== null) {
                $seen[$id] = $number;
            }

            $key = $id !== null ? 'id:'.$id : 'line:'.$number;
            $stack = array_slice($stack, 0, $depth);
            $stack[] = $key;

            $nodes[$key] = [
                'id' => $id,
                'line' => $number,
                'name' => $name,
                'hidden' => $hidden,
                'depth' => $depth,
                'parent' => $depth ? $stack[$depth - 1] : 'id:'.$rootId,
                'slug' => null,
            ];
        }

        if (! $nodes && ! $errors) {
            $errors[] = ['empty', []];
        }

        $finalNames = [];

        foreach ($treeIds as $id) {
            $finalNames[$id] = $nodes['id:'.$id]['name'] ?? $this->nameOf($byId[$id], $locale);
        }

        $slugs = $categories->flatMap(fn ($category) => $category->translations->pluck('slug'))->filter()->flip()->all();
        $newNames = [];

        foreach ($nodes as $key => $node) {
            if ($node['id'] !== null || $node['name'] === '') {
                continue;
            }

            $folded = mb_strtolower($node['name']);
            $existing = array_search($folded, array_map('mb_strtolower', $finalNames), true);

            if ($existing !== false) {
                $errors[] = ['exists', ['line' => $node['line'], 'name' => $node['name'], 'id' => $existing]];
            } elseif (isset($newNames[$folded])) {
                $errors[] = ['duplicate', ['line' => $node['line'], 'name' => $node['name'], 'first' => $newNames[$folded]]];
            }

            $newNames[$folded] ??= $node['line'];
            $base = Str::slug($node['name']);

            if ($base === '') {
                $errors[] = ['slug', ['line' => $node['line']]];

                continue;
            }

            $slug = $base;

            for ($suffix = 2; isset($slugs[$slug]); $suffix++) {
                $slug = $base.'-'.$suffix;
            }

            $slugs[$slug] = true;
            $nodes[$key]['slug'] = $slug;
        }

        $omitted = array_values(array_filter($treeIds, fn ($id) => ! isset($nodes['id:'.$id])));
        $finalChildren = [];

        foreach ($nodes as $key => $node) {
            $finalChildren[$node['parent']][] = $key;
        }

        foreach ($omitted as $id) {
            $finalChildren['id:'.(int) $byId[$id]->parent_id][] = 'id:'.$id;
        }

        $positions = [];

        foreach ($finalChildren as $list) {
            foreach (array_values($list) as $position => $key) {
                $positions[$key] = $position + 1;
            }
        }

        $parentName = function (string $key) use ($nodes, $finalNames, $rootId) {
            if ($key === 'id:'.$rootId) {
                return null;
            }

            return $nodes[$key]['name'] ?? $finalNames[(int) Str::after($key, 'id:')] ?? null;
        };

        $changes = [];

        foreach ($nodes as $key => $node) {
            if ($node['id'] === null) {
                $changes[] = ['type' => 'add', 'name' => $node['name'], 'parent' => $parentName($node['parent']), 'main' => $node['depth'] === 0];

                continue;
            }

            $category = $byId[$node['id']];
            $oldName = $this->nameOf($category, $locale);

            if ($oldName !== $node['name']) {
                $changes[] = ['type' => 'rename', 'name' => $node['name'], 'old' => $oldName];
            }

            if ($node['parent'] !== 'id:'.(int) $category->parent_id) {
                $changes[] = ['type' => 'move', 'name' => $node['name'], 'from' => $parentName('id:'.(int) $category->parent_id), 'to' => $parentName($node['parent'])];
            }

            if ($node['hidden'] === (bool) (int) $category->status) {
                $changes[] = ['type' => $node['hidden'] ? 'hide' : 'show', 'name' => $node['name']];
            }
        }

        foreach ($omitted as $id) {
            if ((int) $byId[$id]->status) {
                $changes[] = ['type' => 'hide', 'name' => $finalNames[$id]];
            }
        }

        foreach (array_merge([$rootId], $treeIds) as $parentId) {
            $before = array_values(array_filter(
                array_map(fn ($category) => 'id:'.$category->id, $children[$parentId] ?? []),
                fn ($key) => isset($finalChildren['id:'.$parentId]) && in_array($key, $finalChildren['id:'.$parentId], true)
            ));

            $after = array_values(array_filter(
                $finalChildren['id:'.$parentId] ?? [],
                fn ($key) => in_array($key, $before, true)
            ));

            if ($before !== $after) {
                $changes[] = ['type' => 'order', 'parent' => $parentName('id:'.$parentId)];
            }
        }

        return [
            'errors' => $errors,
            'changes' => $errors ? [] : $changes,
            'nodes' => $nodes,
            'omitted' => $omitted,
            'positions' => $positions,
        ];
    }

    /**
     * Split one trimmed line into its name, category number and hidden flag.
     */
    protected function parseLine(string $line): array
    {
        $id = null;
        $hidden = false;

        for ($pass = 0; $pass < 2; $pass++) {
            if (preg_match('/^(.*?)\s*#(\d+)$/u', $line, $match)) {
                $id = (int) $match[2];
                $line = $match[1];
            }

            if (preg_match('/^(.*?)\s*'.preg_quote(self::HIDDEN, '/').'$/iu', $line, $match)) {
                $hidden = true;
                $line = $match[1];
            }
        }

        return [trim($line), $id, $hidden];
    }

    /**
     * Group categories by parent, each list in saved order.
     */
    protected function childrenMap(Collection $categories): array
    {
        $children = [];

        foreach ($categories as $category) {
            if ($category->parent_id !== null) {
                $children[(int) $category->parent_id][] = $category;
            }
        }

        return $children;
    }

    /**
     * Every category id below a root, the root itself excluded.
     */
    protected function descendantIds(array $children, int $rootId): array
    {
        $ids = [];
        $frontier = [$rootId];

        while ($frontier) {
            $next = [];

            foreach ($frontier as $parentId) {
                foreach ($children[$parentId] ?? [] as $category) {
                    if (! in_array((int) $category->id, $ids, true)) {
                        $ids[] = (int) $category->id;
                        $next[] = (int) $category->id;
                    }
                }
            }

            $frontier = $next;
        }

        return $ids;
    }

    /**
     * The category name in a locale, falling back to any saved name.
     */
    protected function nameOf($category, string $locale): string
    {
        return (string) ($category->translations->firstWhere('locale', $locale)?->name ?? $category->translations->first()?->name ?? '');
    }
}
