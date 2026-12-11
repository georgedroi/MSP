<?php

namespace App\Repositories;

use App\Models\ProductPriceHistory;
use Illuminate\Container\Container;
use Illuminate\Support\Carbon;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Core\Eloquent\Repository;
use Webkul\Product\Models\ProductAttributeValue;
use Webkul\Product\Repositories\ProductAttributeValueRepository;
use Webkul\Product\Repositories\ProductRepository;
use Webkul\Sales\Repositories\OrderItemRepository;

/**
 * Keeps each product's price points: reads the stored pricing fields, writes a price point whenever a save changes
 * them, and gives each point's dates and the units sold while it applied.
 */
class ProductPriceHistoryRepository extends Repository
{
    /**
     * Pricing fields a price point holds, by attribute code.
     */
    public const FIELDS = ['price', 'special_price', 'special_price_from', 'special_price_to'];

    /**
     * Source of the point recorded for the pricing a product had before its first recorded change.
     */
    public const BASELINE = 'baseline';

    /**
     * Create the repository.
     */
    public function __construct(
        protected AttributeRepository $attributeRepository,
        protected ProductAttributeValueRepository $productAttributeValueRepository,
        protected ProductRepository $productRepository,
        protected OrderItemRepository $orderItemRepository,
        Container $container
    ) {
        parent::__construct($container);
    }

    /**
     * Specify the model class name.
     */
    public function model(): string
    {
        return ProductPriceHistory::class;
    }

    /**
     * The stored pricing fields of each product, keyed by product id then field: prices with two decimals, dates as
     * Y-m-d and an empty field as null.
     *
     * @param  array<int, int>  $productIds
     * @return array<int, array<string, ?string>>
     */
    public function snapshot(array $productIds): array
    {
        $values = array_fill_keys($productIds, array_fill_keys(self::FIELDS, null));

        if (! $productIds) {
            return $values;
        }

        $attributes = $this->attributeRepository->findWhereIn('code', self::FIELDS)->keyBy('id');
        $channel = core()->getDefaultChannelCode();
        $locale = core()->getDefaultLocaleCodeFromDefaultChannel();

        $rows = $this->productAttributeValueRepository->getModel()->newQuery()
            ->whereIn('product_id', $productIds)
            ->whereIn('attribute_id', $attributes->keys()->all())
            ->where(fn ($query) => $query->whereNull('channel')->orWhere('channel', $channel))
            ->where(fn ($query) => $query->whereNull('locale')->orWhere('locale', $locale))
            ->get();

        foreach ($rows as $row) {
            $attribute = $attributes[$row->attribute_id];
            $column = ProductAttributeValue::$attributeTypeFields[$attribute->type] ?? 'text_value';

            $values[(int) $row->product_id][$attribute->code] = $this->normalize($attribute->type, $row->{$column});
        }

        return $values;
    }

    /**
     * Write a new price point for every product whose pricing differs between two snapshots. A product missing from
     * the first snapshot counts as having had no pricing. When a product gets its first recorded change, the pricing
     * it had before is kept too, dated from when the product was created, so its earlier sales are counted.
     *
     * @param  array<int, array<string, ?string>>  $before
     * @param  array<int, array<string, ?string>>  $after
     */
    public function record(array $before, array $after, ?int $adminId, ?string $source): int
    {
        $empty = array_fill_keys(self::FIELDS, null);
        $changed = [];

        foreach ($after as $productId => $fields) {
            $old = ($before[$productId] ?? []) + $empty;
            $new = $fields + $empty;

            if ($old !== $new) {
                $changed[(int) $productId] = [$old, $new];
            }
        }

        if (! $changed) {
            return 0;
        }

        $known = $this->model->newQuery()->whereIn('product_id', array_keys($changed))->distinct()->pluck('product_id')->map(fn ($id) => (int) $id)->all();
        $created = $this->productRepository->findWhereIn('id', array_keys($changed))->pluck('created_at', 'id');
        $now = Carbon::now();
        $rows = [];

        foreach ($changed as $productId => [$old, $new]) {
            if (! in_array($productId, $known, true) && $old !== $empty) {
                $rows[] = $this->row($productId, $old, null, self::BASELINE, $created[$productId] ?? $now);
            }

            $rows[] = $this->row($productId, $new, $adminId, $source, $now);
        }

        $this->model->newQuery()->insert($rows);

        return count($rows);
    }

    /**
     * A product's most recent price points, newest first, each with the moment the next point replaced it (null while
     * it still applies) and the units sold in between: ordered, less cancelled and refunded.
     *
     * @return array<int, array{point: ProductPriceHistory, until: ?Carbon, sold: int}>
     */
    public function latest(int $productId, int $limit = 20): array
    {
        $points = $this->model->newQuery()
            ->with('admin')
            ->where('product_id', $productId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        if ($points->isEmpty()) {
            return [];
        }

        $items = $this->orderItemRepository->getModel()->newQuery()
            ->where('product_id', $productId)
            ->where('created_at', '>=', $points->last()->created_at)
            ->get(['created_at', 'qty_ordered', 'qty_canceled', 'qty_refunded']);

        $list = [];
        $until = null;

        foreach ($points as $point) {
            $sold = $items
                ->filter(fn ($item) => $item->created_at >= $point->created_at && ($until === null || $item->created_at < $until))
                ->sum(fn ($item) => max(0, (int) $item->qty_ordered - (int) $item->qty_canceled - (int) $item->qty_refunded));

            $list[] = ['point' => $point, 'until' => $until, 'sold' => (int) $sold];

            $until = $point->created_at;
        }

        return $list;
    }

    /**
     * One price point row ready to insert.
     *
     * @param  array<string, ?string>  $fields
     */
    protected function row(int $productId, array $fields, ?int $adminId, ?string $source, mixed $at): array
    {
        return $fields + [
            'product_id' => $productId,
            'admin_id' => $adminId,
            'source' => $source !== null ? mb_substr($source, 0, 100) : null,
            'created_at' => $at,
        ];
    }

    /**
     * Put a stored value in the form the history compares and keeps.
     */
    protected function normalize(string $type, mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($type === 'date' || $type === 'datetime') {
            return Carbon::parse($value)->toDateString();
        }

        return number_format((float) $value, 2, '.', '');
    }
}
