<?php

use Illuminate\Database\Migrations\Migration;
use Webkul\Attribute\Repositories\AttributeRepository;

return new class extends Migration
{
    /**
     * The product attributes that become optional.
     */
    protected const CODES = ['short_description', 'description'];

    /**
     * Let a product be saved in the product editor without a description or short description.
     */
    public function up(): void
    {
        $this->setRequired(false);
    }

    /**
     * Make both descriptions required again.
     */
    public function down(): void
    {
        $this->setRequired(true);
    }

    /**
     * Set whether each description attribute is required.
     */
    protected function setRequired(bool $required): void
    {
        $repository = app(AttributeRepository::class);

        foreach ($repository->findWhereIn('code', self::CODES) as $attribute) {
            $repository->update(['type' => $attribute->type, 'is_required' => (int) $required], $attribute->id);
        }
    }
};
