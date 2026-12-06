<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Repositories\OrderQueueRepository;
use App\Repositories\ProductTagRepository;
use App\Support\AdminMenu;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The Seller Workspace Product tags page, where the owner adds, renames and deletes the internal product tags.
 */
class ProductTagController extends Controller
{
    /**
     * Create a controller instance.
     */
    public function __construct(
        protected ProductTagRepository $productTagRepository,
        protected AdminMenu $adminMenu,
        protected OrderQueueRepository $orderQueueRepository
    ) {}

    /**
     * List the tags with the number of products carrying each.
     */
    public function index(): View
    {
        return view('manpleasure-admin::seller-workspace.page', [
            'page' => 'tags',
            'tags' => $this->productTagRepository->listed(),
            'overviewUrl' => $this->adminMenu->overviewUrl(),
            'queues' => $this->orderQueueRepository->queueCounts(),
            'admin' => auth()->guard('admin')->user(),
        ]);
    }

    /**
     * Add a tag.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('tagCreate', ['name' => $this->nameRules()]);

        $this->productTagRepository->create(['name' => $data['name']]);

        return redirect()->route('admin.seller_workspace.tags')->with('tag-status', trans('admin::seller-workspace.tags.created'));
    }

    /**
     * Rename a tag; a built-in tag keeps the collection page it picks.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $this->productTagRepository->findOrFail($id);

        $data = $request->validateWithBag('tagUpdate'.$id, ['name' => $this->nameRules($id)]);

        $this->productTagRepository->update(['name' => $data['name']], $id);

        return redirect()->route('admin.seller_workspace.tags')->with('tag-status', trans('admin::seller-workspace.tags.renamed'));
    }

    /**
     * Delete a tag the owner added and take it off its products; built-in tags cannot be deleted.
     */
    public function destroy(int $id): RedirectResponse
    {
        if (! $this->productTagRepository->remove($id)) {
            return redirect()->route('admin.seller_workspace.tags')->with('tag-error', trans('admin::seller-workspace.tags.built-in-delete'));
        }

        return redirect()->route('admin.seller_workspace.tags')->with('tag-status', trans('admin::seller-workspace.tags.deleted'));
    }

    /**
     * Rules for a tag name: required, short and not used by another tag.
     */
    protected function nameRules(?int $ignoreId = null): array
    {
        return ['required', 'string', 'max:60', Rule::unique('product_tags', 'name')->ignore($ignoreId)];
    }
}
