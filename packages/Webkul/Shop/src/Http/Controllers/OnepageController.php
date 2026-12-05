<?php

namespace Webkul\Shop\Http\Controllers;

use App\Services\CheckoutAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\View\View;
use Webkul\Checkout\Facades\Cart;
use Webkul\MagicAI\Facades\MagicAI;
use Webkul\Sales\Repositories\OrderRepository;

class OnepageController extends Controller
{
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
        if (! $order = $orderRepository->find(session('order_id'))) {
            return redirect()->route('shop.checkout.cart.index');
        }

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
        session()->put('shop.url.intended', route('shop.checkout.onepage.index'));

        return redirect()->route('shop.customer.session.index');
    }
}
