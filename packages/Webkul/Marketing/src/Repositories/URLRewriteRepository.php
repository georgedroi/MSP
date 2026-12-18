<?php

namespace Webkul\Marketing\Repositories;

use Webkul\Core\Eloquent\Repository;
use Webkul\Marketing\Contracts\URLRewrite;

class URLRewriteRepository extends Repository
{
    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return 'Webkul\Marketing\Contracts\URLRewrite';
    }

    /**
     * Find the rewrite to follow for a requested path. A rewrite whose target is the
     * requested path itself (letter case ignored, as the database compares) would
     * redirect forever, so it is not followed.
     */
    public function findRedirect(array $conditions, string $path): ?URLRewrite
    {
        $urlRewrite = $this->findOneWhere($conditions);

        if (! $urlRewrite) {
            return null;
        }

        if (strcasecmp(trim((string) $urlRewrite->target_path, '/'), trim($path, '/')) === 0) {
            return null;
        }

        return $urlRewrite;
    }
}
