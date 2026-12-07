<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ShipmentRefusedException;
use App\Http\Controllers\Controller;
use App\Repositories\EasyParcelConnectionRepository;
use App\Support\EasyParcelClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Connects the store to an EasyParcel account through EasyParcel's sign-in page (OAuth 2.0), and disconnects it.
 */
class EasyParcelConnectionController extends Controller
{
    /**
     * The session key holding the sign-in attempt.
     */
    protected const SESSION_KEY = 'easyparcel_oauth';

    /**
     * Create a controller instance.
     */
    public function __construct(
        protected EasyParcelClient $easyParcelClient,
        protected EasyParcelConnectionRepository $easyParcelConnectionRepository
    ) {}

    /**
     * Send the admin to EasyParcel's sign-in page to pick the sandbox or live account to connect.
     */
    public function connect(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'environment' => ['required', 'string', Rule::in(EasyParcelClient::ENVIRONMENTS)],
        ]);

        if (! $this->easyParcelClient->enabled()) {
            return $this->back('to-ship-error', trans('admin::seller-workspace.to-ship.errors.ep-off'));
        }

        $state = Str::random(40);

        try {
            $url = $this->easyParcelClient->authorizeUrl($state, $this->redirectUri());
        } catch (ShipmentRefusedException $exception) {
            return $this->back('to-ship-error', $exception->getMessage());
        }

        $request->session()->put(self::SESSION_KEY, ['state' => $state, 'environment' => $data['environment']]);

        return redirect()->away($url);
    }

    /**
     * Finish the sign-in EasyParcel sent the admin back from, and keep the account's tokens.
     */
    public function callback(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:2000'],
            'state' => ['nullable', 'string', 'max:100'],
        ]);

        $pending = $request->session()->pull(self::SESSION_KEY);

        if (! is_array($pending) || ! is_string($data['state'] ?? null) || ! hash_equals((string) ($pending['state'] ?? ''), $data['state'])) {
            return $this->back('to-ship-error', trans('admin::seller-workspace.to-ship.errors.ep-state'));
        }

        if (empty($data['code'])) {
            return $this->back('to-ship-error', trans('admin::seller-workspace.to-ship.errors.ep-denied'));
        }

        try {
            $connection = $this->easyParcelClient->connect($data['code'], $this->redirectUri(), (string) $pending['environment'], auth()->guard('admin')->id());
        } catch (ShipmentRefusedException $exception) {
            return $this->back('to-ship-error', $exception->getMessage());
        }

        return $this->back('to-ship-status', trans('admin::seller-workspace.to-ship.ep-connected', [
            'account' => $connection->account_name ?: trans('admin::seller-workspace.to-ship.ep-account-unnamed'),
            'environment' => trans('admin::seller-workspace.to-ship.ep-environments.'.$connection->environment),
        ]));
    }

    /**
     * Forget the EasyParcel sign-in. Bookings already made are kept.
     */
    public function disconnect(): RedirectResponse
    {
        $this->easyParcelConnectionRepository->forget();

        return $this->back('to-ship-status', trans('admin::seller-workspace.to-ship.ep-disconnected'));
    }

    /**
     * The address EasyParcel sends the admin back to; it must be listed in the Developer Hub app.
     */
    protected function redirectUri(): string
    {
        return route('admin.seller_workspace.easyparcel.callback');
    }

    /**
     * Back to the To ship page with a message.
     */
    protected function back(string $key, string $message): RedirectResponse
    {
        return redirect()->route('admin.seller_workspace.to_ship')->with($key, $message);
    }
}
