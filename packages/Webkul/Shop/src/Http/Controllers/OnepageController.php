<?php

namespace Webkul\Shop\Http\Controllers;

use App\Repositories\OrderEventRepository;
use App\Services\CheckoutAccount;
use App\Support\LoginReturn;
use App\Support\OrderWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\View\View;
use Webkul\Checkout\Facades\Cart;
use Webkul\MagicAI\Facades\MagicAI;
use Webkul\Sales\Repositories\OrderRepository;

/**
 * The checkout page, the order success page (which keeps showing the order just placed when it is reloaded, and tells
 * the open page when the order has moved on), and saving a guest's details as an account from it.
 */
class OnepageController extends Controller
{
    /**
     * Session key holding the order the success page shows after its one-time flash is used up.
     */
    public const SUCCESS_ORDER_KEY = 'msp_success_order_id';

    /**
     * Stages after which the success page stops checking for news.
     */
    public const FINAL_STAGES = ['delivered', 'cancelled', 'to-return-refund', 'void'];

    /**
     * Display a listing of the resource.
     *
     * @return View
     */
    public function index()
    {
        if (! core()->getConfigData('sales.checkout.shopping_cart.cart_page')) {
            abort(404);
        }

        Event::dispatch('checkout.load.index');

        if (
            ! auth()->guard('customer')->check()
            && ! core()->getConfigData('sales.checkout.shopping_cart.allow_guest_checkout')
        ) {
            return $this->redirectToSignIn();
        }

        if (auth()->guard('customer')->user()?->is_suspended) {
            session()->flash('warning', trans('shop::app.checkout.cart.suspended-account-message'));

            return redirect()->route('shop.checkout.cart.index');
        }

        if (Cart::hasError()) {
            return redirect()->route('shop.checkout.cart.index');
        }

        $cart = Cart::getCart();

        if (
            ! auth()->guard('customer')->check()
            && (
                $cart->hasDownloadableItems()
                || ! $cart->hasGuestCheckoutItems()
            )
        ) {
            return $this->redirectToSignIn();
        }

        return view('shop::checkout.onepage.index', compact('cart'));
    }

    /**
     * Order success page.
     *
     * @return View|RedirectResponse
     */
    public function success(OrderRepository $orderRepository)
    {
        if (! $order = $orderRepository->find(session('order_id') ?? session(self::SUCCESS_ORDER_KEY))) {
            return redirect()->route('shop.checkout.cart.index');
        }

        session()->put(self::SUCCESS_ORDER_KEY, $order->id);

        if (
            core()->getConfigData('magic_ai.general.settings.enabled')
            && core()->getConfigData('magic_ai.storefront_features.checkout_message.enabled')
        ) {
            try {
                $order->checkout_message = MagicAI::checkoutMessage($order);
            } catch (\Exception $e) {
            }
        }

        if ($order->is_guest) {
            session()->put(CheckoutAccount::ORDER_SESSION_KEY, $order->id);
        }

        return view('shop::checkout.success', compact('order'));
    }

    /**
     * Where the order on the success page stands: a version that changes whenever its stage changes or something new
     * happens to it, and whether the page can stop asking.
     */
    public function successStatus(OrderRepository $orderRepository, OrderEventRepository $orderEventRepository): JsonResponse
    {
        if (! $order = $orderRepository->with('payment')->find(session(self::SUCCESS_ORDER_KEY))) {
            abort(404);
        }

        $stage = OrderWorkflow::supports($order) ? OrderWorkflow::current($order) : (string) $order->status;

        return new JsonResponse([
            'version' => $stage.':'.$orderEventRepository->latestIdFor((int) $order->id),
            'final' => in_array($stage, self::FINAL_STAGES, true),
        ]);
    }

    /**
     * Save a guest's details as an account from the success page and file the order just placed under it.
     */
    public function createAccount(Request $request, OrderRepository $orderRepository, CheckoutAccount $checkoutAccount): JsonResponse
    {
        $request->validate([
            'password' => ['required', 'string', 'min:'.CheckoutAccount::MIN_PASSWORD, 'max:191'],
        ], [], [
            'password' => trans('manpleasure.checkout-account.password'),
        ]);

        if (! $order = $orderRepository->find(session(CheckoutAccount::ORDER_SESSION_KEY))) {
            abort(404);
        }

        $customer = $checkoutAccount->createForOrder($order, $request->input('password'));

        if (! $customer) {
            return new JsonResponse(['message' => trans('manpleasure.checkout-page.account-exists')], 422);
        }

        session()->forget(CheckoutAccount::ORDER_SESSION_KEY);

        return new JsonResponse([
            'message' => trans($customer->is_verified ? 'manpleasure.checkout-page.account-created' : 'manpleasure.checkout-account.created-verify'),
        ]);
    }

    /**
     * Send a guest to sign in, holding on to the checkout they were sent away from.
     *
     * A guest turned back from checkout has already chosen what to buy, so signing in or
     * registering returns them to it rather than to the page the account settings would
     * otherwise pick.
     *
     * @return RedirectResponse
     */
    protected function redirectToSignIn()
    {
        LoginReturn::pin(route('shop.checkout.onepage.index'));

        return redirect()->route('shop.customer.session.index');
    }
}
