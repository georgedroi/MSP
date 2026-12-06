<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The built-in tags that pick the homepage collection pages, in menu order.
     */
    protected const SYSTEM_TAGS = [
        'new_arrivals' => 'New arrivals',
        'featured' => 'Featured picks',
        'on_sale' => 'On sale',
        'hot' => 'Hot products',
    ];

    /**
     * Create the tag tables, add the built-in tags and give them the products each collection page lists today.
     */
    public function up(): void
    {
        Schema::create('product_tags', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->nullable()->unique();
            $table->string('name', 60)->unique();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('product_tag_products', function (Blueprint $table) {
            $table->unsignedInteger('product_id');
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
            $table->foreignId('product_tag_id')->constrained('product_tags')->cascadeOnDelete();
            $table->primary(['product_id', 'product_tag_id']);
            $table->index('product_tag_id');
        });

        $now = now();

        $sort = 0;

        foreach (self::SYSTEM_TAGS as $code => $name) {
            DB::table('product_tags')->insert(['code' => $code, 'name' => $name, 'sort_order' => ++$sort, 'created_at' => $now, 'updated_at' => $now]);
        }

        $this->tag('new_arrivals', $this->productsWithAttribute('new', 'boolean_value', 1));
        $this->tag('featured', $this->productsWithAttribute('featured', 'boolean_value', 1));
        $this->tag('on_sale', $this->productsWithAttribute('special_price', 'float_value'));
        $this->tag('hot', $this->bestSellers());
    }

    /**
     * Drop the tag tables.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_tag_products');
        Schema::dropIfExists('product_tags');
    }

    /**
     * Give the products the tag with the given code.
     */
    protected function tag(string $code, array $productIds): void
    {
        $tagId = DB::table('product_tags')->where('code', $code)->value('id');

        $rows = array_map(fn (int $productId) => ['product_id' => $productId, 'product_tag_id' => $tagId], $productIds);

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('product_tag_products')->insertOrIgnore($chunk);
        }
    }

    /**
     * Products with a value for the attribute, or with the given value; a variant counts for its parent product.
     */
    protected function productsWithAttribute(string $attribute, string $column, mixed $value = null): array
    {
        $prefix = DB::getTablePrefix();

        return DB::table('product_attribute_values')
            ->join('attributes', 'attributes.id', '=', 'product_attribute_values.attribute_id')
            ->join('products', 'products.id', '=', 'product_attribute_values.product_id')
            ->where('attributes.code', $attribute)
            ->when($value === null, fn ($query) => $query->whereNotNull('product_attribute_values.'.$column))
            ->when($value !== null, fn ($query) => $query->where('product_attribute_values.'.$column, $value))
            ->selectRaw('DISTINCT COALESCE('.$prefix.'products.parent_id, '.$prefix.'products.id) AS tagged_id')
            ->pluck('tagged_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * The ten products with the most items invoiced and not refunded, the list Hot products showed before tags.
     */
    protected function bestSellers(): array
    {
        $sold = 'SUM('.DB::getTablePrefix().'order_items.qty_invoiced - '.DB::getTablePrefix().'order_items.qty_refunded)';

        return DB::table('order_items')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->whereNull('order_items.parent_id')
            ->groupBy('order_items.product_id')
            ->havingRaw($sold.' > 0')
            ->orderByRaw($sold.' DESC')
            ->orderBy('order_items.product_id')
            ->limit(10)
            ->pluck('order_items.product_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
};
