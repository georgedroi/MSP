<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ShipmentRefusedException;
use App\Http\Controllers\Controller;
use App\Support\AdminMenu;
use App\Support\ParcelActions;
use App\Support\ParcelManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * The pages behind a parcel's menu on the Manage Parcel page: rebook, rebook as on-demand, book return shipment, report
 * and cancel. Each page shows what will happen and what it costs; nothing is booked until its form is sent.
 */
class ParcelActionController extends Controller
{
    /**
     * Create a controller instance.
     */
    public function __construct(
        protected ParcelActions $parcelActions,
        protected ParcelManager $parcelManager,
        protected AdminMenu $adminMenu
    ) {}

    /**
     * Show an action's page for a parcel.
     */
    public function show(string $parcel, string $action): View|RedirectResponse
    {
        return $this->page($parcel, $action);
    }

    /**
     * Book the parcel again with J&T.
     */
    public function rebook(Request $request, string $parcel): RedirectResponse
    {
        $data = $this->bookingData($request, ['date' => $this->dateRules(), 'replaces' => ['required', 'boolean']]);

        return $this->run($parcel, 'rebook', fn () => $this->parcelActions->rebook($parcel, $data));
    }

    /**
     * Book the parcel's return from the customer to the store with J&T.
     */
    public function bookReturn(Request $request, string $parcel): RedirectResponse
    {
        $data = $this->bookingData($request, ['date' => $this->dateRules()]);

        return $this->run($parcel, 'return', fn () => $this->parcelActions->bookReturn($parcel, $data));
    }

    /**
     * Show the on-demand vehicles and prices between the two points.
     */
    public function onDemandQuotes(Request $request, string $parcel): View|RedirectResponse
    {
        $data = $request->validate($this->pointRules());

        return $this->page($parcel, 'on-demand', $data);
    }

    /**
     * Book an on-demand delivery with the vehicle chosen.
     */
    public function bookOnDemand(Request $request, string $parcel): RedirectResponse
    {
        $request->merge(['price' => $request->input('prices.'.$request->input('service_id'))]);

        $data = $this->bookingData($request, $this->pointRules() + [
            'service_id' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9-]+$/'],
            'replaces' => ['required', 'boolean'],
        ]);

        return $this->run($parcel, 'on-demand', fn () => $this->parcelActions->bookOnDemand($parcel, $data));
    }

    /**
     * Cancel an on-demand delivery at EasyParcel.
     */
    public function cancelOnDemand(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate(['remark' => ['required', 'string', 'min:3', 'max:200']]);

        $back = redirect()->route('admin.seller_workspace.to_ship');

        try {
            $number = $this->parcelManager->cancelOnDemand($id, trim($data['remark']));
        } catch (ShipmentRefusedException $exception) {
            return $back->with('to-ship-error', $exception->getMessage());
        }

        return $back->with('to-ship-status', trans('admin::seller-workspace.manage-parcel.on-demand.cancelled', ['parcel' => $number]));
    }

    /**
     * Write a report of the parcel for EasyParcel's support, to be sent on WhatsApp by the admin.
     */
    public function report(Request $request, string $parcel): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(ParcelActions::REPORT_TYPES)],
            'details' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $back = redirect()->route('admin.seller_workspace.to_ship.parcels.action', [$parcel, 'report']);

        try {
            return $back->with('parcel-report', $this->parcelActions->report($parcel, $data['type'], trim($data['details'])));
        } catch (ShipmentRefusedException $exception) {
            return $back->withInput()->with('to-ship-error', $exception->getMessage());
        }
    }

    /**
     * An action's page: the parcel, its order and, for a booking, the price now and the credit left; or the reason the
     * action cannot be done.
     */
    protected function page(string $parcelNo, string $action, array $points = []): View|RedirectResponse
    {
        try {
            $context = $this->parcelActions->context($parcelNo);
        } catch (ShipmentRefusedException $exception) {
            return redirect()->route('admin.seller_workspace.to_ship')->with('to-ship-error', $exception->getMessage());
        }

        $refusal = $this->parcelActions->refusal($context, $action);

        $quote = null;

        $order = $context['order'];

        if (! $refusal) {
            try {
                $quote = match (true) {
                    in_array($action, ['rebook', 'return'], true) => $this->parcelActions->quote($order, $action === 'return'),
                    $action === 'on-demand' && $points !== [] => $this->parcelActions->onDemandQuotes($order, $points['pickup'], $points['dropoff']),
                    default => null,
                };
            } catch (ShipmentRefusedException $exception) {
                if ($action === 'on-demand') {
                    return redirect()->route('admin.seller_workspace.to_ship.parcels.action', [$parcelNo, $action])->withInput()->with('to-ship-error', $exception->getMessage());
                }

                $refusal = $exception->getMessage();
            }
        }

        return view('manpleasure-admin::seller-workspace.page', $context + [
            'page' => 'to_ship',
            'pageView' => 'parcel_action',
            'pulse' => false,
            'overviewUrl' => $this->adminMenu->overviewUrl(),
            'admin' => auth()->guard('admin')->user(),
            'action' => $action,
            'refusal' => $refusal,
            'quote' => $quote,
            'points' => $points,
            'lastPickup' => $action === 'on-demand' ? $this->parcelActions->lastPickup() : null,
            'toCheck' => $order && in_array($action, ['rebook', 'return', 'on-demand'], true) ? $this->parcelActions->toCheck($order, $action) : null,
            'submissionKey' => (string) Str::uuid(),
        ]);
    }

    /**
     * Book, then go back to the parcels with the outcome, or to the action's page with the reason it was refused.
     */
    protected function run(string $parcelNo, string $action, callable $book): RedirectResponse
    {
        try {
            $message = $book();
        } catch (ShipmentRefusedException $exception) {
            return redirect()->route('admin.seller_workspace.to_ship.parcels.action', [$parcelNo, $action])->withInput()->with('to-ship-error', $exception->getMessage());
        }

        return redirect()->route('admin.seller_workspace.to_ship')->with('to-ship-status', $message);
    }

    /**
     * The validated fields every booking form sends, with the given ones: its one-time key, the price shown, and whether
     * an unanswered earlier booking was checked at EasyParcel.
     */
    protected function bookingData(Request $request, array $rules): array
    {
        return $request->validate($rules + [
            'submission_key' => ['required', 'uuid'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999'],
            'checked' => ['nullable', 'boolean'],
        ]);
    }

    /**
     * The rules of a collection date.
     */
    protected function dateRules(): array
    {
        return ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.now()->addDays(ParcelActions::DATE_DAYS)->toDateString()];
    }

    /**
     * The rules of an on-demand delivery's points and driver note.
     */
    protected function pointRules(): array
    {
        return [
            'pickup' => ['required', 'string', 'max:2000'],
            'dropoff' => ['required', 'string', 'max:2000'],
            'remark' => ['nullable', 'string', 'max:200'],
        ];
    }
}
