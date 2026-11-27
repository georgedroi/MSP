<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\NavigationMenuRequest;
use App\Support\NavigationMenu;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Spatie\ResponseCache\Facades\ResponseCache;
use Webkul\Core\Models\Channel;

class NavigationMenuController
{
    /**
     * Create a new controller instance.
     */
    public function __construct(protected NavigationMenu $navigationMenu) {}

    /**
     * Show the storefront menu as editable text on the categories page.
     */
    public function index(): View
    {
        $snapshot = $this->navigationMenu->snapshot($this->channel(), $this->locale());

        return view('admin::catalog.categories.index', [
            'view' => 'menu',
            'menu' => $snapshot['menu'],
            'menuCustom' => $snapshot['custom'],
            'menuReview' => null,
        ]);
    }

    /**
     * Show what the edited menu text would display, without saving anything.
     */
    public function preview(NavigationMenuRequest $request): View
    {
        return $this->review((string) $request->validated('menu'));
    }

    /**
     * Save previewed menu text if the menu has not changed since the preview.
     */
    public function apply(NavigationMenuRequest $request): View|RedirectResponse
    {
        $text = (string) $request->validated('menu');

        try {
            $this->navigationMenu->apply($this->channel(), $text, $request->validated('revision'), $this->locale());
        } catch (DomainException $exception) {
            return $this->review($text, $exception->getMessage());
        }

        ResponseCache::clear();

        session()->flash('success', trans('manpleasure.menu-editor.applied'));

        return redirect()->route('admin.catalog.categories.menu.index');
    }

    /**
     * Render the editor with the review of the given text and, when an apply was refused, why.
     */
    protected function review(string $text, ?string $failure = null): View
    {
        $review = $this->navigationMenu->review($this->channel(), $text, $this->locale());

        if ($failure) {
            array_unshift($review['errors'], [$failure, []]);
            $review['rows'] = [];
        }

        return view('admin::catalog.categories.index', [
            'view' => 'menu',
            'menu' => $text,
            'menuCustom' => null,
            'menuReview' => $review,
        ]);
    }

    /**
     * The channel whose menu is edited: the default channel.
     */
    protected function channel(): Channel
    {
        return core()->getDefaultChannel();
    }

    /**
     * The locale category names are shown in: the default channel's default locale.
     */
    protected function locale(): string
    {
        return core()->getDefaultLocaleCodeFromDefaultChannel();
    }
}
