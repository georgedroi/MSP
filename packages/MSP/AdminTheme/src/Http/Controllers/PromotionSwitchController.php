<?php

namespace MSP\AdminTheme\Http\Controllers;

use App\Repositories\PromotionStatusRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

/**
 * Switches a cart promotion on or off from its card on the studio promotions page.
 */
class PromotionSwitchController extends Controller
{
    /**
     * Create the controller.
     */
    public function __construct(protected PromotionStatusRepository $promotionStatusRepository) {}

    /**
     * Save the new on or off state and go back to the list.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'boolean']]);

        DB::transaction(function () use ($id, $data): void {
            Event::dispatch('promotions.cart_rule.update.before', $id);

            $rule = $this->promotionStatusRepository->switchTo($id, (bool) $data['status']);

            Event::dispatch('promotions.cart_rule.update.after', $rule);
        });

        return back()->with('success', trans($data['status'] ? 'msp-admin-theme::app.promotions.switched-on' : 'msp-admin-theme::app.promotions.switched-off'));
    }
}
