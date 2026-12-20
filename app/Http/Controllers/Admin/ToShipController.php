<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ShipmentRefusedException;
use App\Http\Controllers\Controller;
use App\Http\Middleware\RequireUpdateOwner;
use App\Repositories\OrderQueueRepository;
use App\Support\AdminMenu;
use App\Support\EasyParcelClient;
use App\Support\ParcelManager;
use App\Support\ToShipQueue;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * The Manage Parcel page: paid orders still to ship, shipped with the J&T AWB typed from the J&T VIP portal or with one
 * generated through EasyParcel or the J&T API, whichever is set up; and, with EasyParcel, the parcels in the EasyParcel
 * account by status, with their tracking and labels, cancelled here and at EasyParcel in one step, and the on-demand
 * deliveries booked here.
 */
class ToShipController extends Controller
{
    /**
     * Orders listed on one page, and the most shipped in one go.
     */
    protected const PER_PAGE = 50;

    /**
     * EasyParcel bookings listed with their labels.
     */
    protected const BOOKINGS = 20;

    /**
     * On-demand deliveries listed.
     */
    protected const ON_DEMAND = 20;

    /**
     * Create a controller instance.
     */
    public function __construct(
        protected ToShipQueue $toShipQueue,
        protected AdminMenu $adminMenu,
        protected OrderQueueRepository $orderQueueRepository,
        protected ParcelManager $parcelManager
    ) {}

    /**
     * List the paid orders waiting to be shipped, oldest first, and one page of EasyParcel parcels with the status
     * chosen.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'parcel_status' => ['nullable', 'integer', Rule::in(array_keys(EasyParcelClient::STATUSES))],
            'parcel_before' => ['nullable', 'string', 'max:30', 'regex:/^[A-Z]{2}-\d{4}-[A-Z0-9]{3,10}$/'],
        ]);

        $generator = $this->toShipQueue->generator();

        $parcelStatus = isset($filters['parcel_status']) ? (int) $filters['parcel_status'] : null;

        $connection = $generator === 'easyparcel' ? $this->toShipQueue->easyParcelConnection() : null;

        $parcels = $connection ? $this->parcelManager->page($parcelStatus, $filters['parcel_before'] ?? null) : null;

        return view('manpleasure-admin::seller-workspace.page', [
            'page' => 'to_ship',
            'rows' => $this->toShipQueue->orders(self::PER_PAGE),
            'generator' => $generator,
            'bookings' => $generator === 'easyparcel' && (! $parcels || $parcels['error']) ? $this->toShipQueue->easyParcelBookings(self::BOOKINGS) : collect(),
            'easyParcelConnection' => $connection,
            'parcels' => $parcels,
            'onDemand' => $connection ? $this->parcelManager->onDemand(self::ON_DEMAND) : collect(),
            'parcelStatus' => $parcelStatus,
            'parcelBefore' => $filters['parcel_before'] ?? null,
            'overviewUrl' => $this->adminMenu->overviewUrl(),
            'queues' => $this->orderQueueRepository->queueCounts(),
            'admin' => auth()->guard('admin')->user(),
            'isOwner' => RequireUpdateOwner::allows(auth()->guard('admin')->user()),
        ]);
    }

    /**
     * Ship every order that has an AWB typed in its row.
     */
    public function storeAwb(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'awb' => ['required', 'array', 'max:'.self::PER_PAGE],
            'awb.*' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9-]+$/'],
            'return_order' => ['nullable', 'integer', 'min:1'],
        ]);

        $awbs = collect($data['awb'])
            ->mapWithKeys(fn ($awb, $orderId) => [(int) $orderId => strtoupper(trim((string) $awb))])
            ->filter(fn (string $awb, int $orderId) => $orderId > 0 && $awb !== '');

        if ($awbs->isEmpty()) {
            return $this->destination($data['return_order'] ?? null)->with('to-ship-warning', trans('admin::seller-workspace.to-ship.nothing-entered'));
        }

        return $this->run($awbs->keys()->all(), fn (int $orderId) => $this->toShipQueue->shipWithAwb($orderId, $awbs[$orderId]), $data['return_order'] ?? null);
    }

    /**
     * Get an AWB from EasyParcel or J&T for every ticked order and ship it.
     */
    public function generate(Request $request): RedirectResponse
    {
        if (! $this->toShipQueue->generator()) {
            return redirect()->route('admin.seller_workspace.to_ship')->with('to-ship-error', trans('admin::seller-workspace.to-ship.errors.api-off'));
        }

        $data = $request->validate([
            'order_ids' => ['required', 'array', 'max:'.self::PER_PAGE],
            'order_ids.*' => ['integer', 'min:1', 'distinct'],
            'return_order' => ['nullable', 'integer', 'min:1'],
        ]);

        return $this->run(array_map('intval', $data['order_ids']), fn (int $orderId) => $this->toShipQueue->generate($orderId), $data['return_order'] ?? null);
    }

    /**
     * Cancel the ticked parcels at EasyParcel, which refunds them to the EasyParcel credit, and put their orders back
     * to Packing.
     */
    public function cancelParcels(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'parcels' => ['required', 'array', 'max:'.ParcelManager::PER_PAGE],
            'parcels.*' => ['string', 'distinct', 'max:30', 'regex:/^[A-Z]{2}-\d{4}-[A-Z0-9]{3,10}$/'],
            'remark' => ['required', 'string', 'min:3', 'max:200'],
            'parcel_status' => ['nullable', 'integer', Rule::in(array_keys(EasyParcelClient::STATUSES))],
        ]);

        $back = redirect()->route('admin.seller_workspace.to_ship', array_filter(['parcel_status' => $data['parcel_status'] ?? null], fn ($value) => $value !== null));

        if ($this->toShipQueue->generator() !== 'easyparcel') {
            return $back->with('to-ship-error', trans('admin::seller-workspace.to-ship.errors.ep-not-connected'));
        }

        try {
            $result = $this->parcelManager->cancel($data['parcels'], trim($data['remark']));
        } catch (ShipmentRefusedException $exception) {
            return $back->with('to-ship-error', $exception->getMessage());
        }

        if ($result['cancelled']) {
            $back->with('to-ship-status', trans_choice('admin::seller-workspace.manage-parcel.cancelled', count($result['cancelled']), [
                'count' => count($result['cancelled']),
                'parcels' => implode(', ', $result['cancelled']),
            ]));
        }

        return $result['errors'] ? $back->with('to-ship-errors', $result['errors'])->with('to-ship-errors-title', trans('admin::seller-workspace.manage-parcel.not-cancelled')) : $back;
    }

    /**
     * Read the parcels, their tracking and the credit from EasyParcel again.
     */
    public function refreshParcels(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'parcel_status' => ['nullable', 'integer', Rule::in(array_keys(EasyParcelClient::STATUSES))],
        ]);

        $this->parcelManager->refresh();

        return redirect()->route('admin.seller_workspace.to_ship', array_filter(['parcel_status' => $data['parcel_status'] ?? null], fn ($value) => $value !== null));
    }

    /**
     * Ship the orders one by one, so one refused order does not stop the others, and report what happened, back on the
     * order page when the shipping was started there.
     */
    protected function run(array $orderIds, callable $ship, ?int $returnOrder = null): RedirectResponse
    {
        $shipped = 0;

        $errors = [];

        foreach ($orderIds as $orderId) {
            try {
                $ship($orderId);

                $shipped++;
            } catch (ShipmentRefusedException $exception) {
                $errors[] = $exception->getMessage();
            } catch (Throwable $exception) {
                Log::warning('To ship failed', ['order_id' => $orderId, 'error' => $exception->getMessage()]);

                $errors[] = trans('admin::seller-workspace.to-ship.errors.failed', ['id' => $orderId]);
            }
        }

        $redirect = $this->destination($returnOrder);

        if ($shipped) {
            $redirect->with('to-ship-status', trans_choice('admin::seller-workspace.to-ship.shipped', $shipped, ['count' => $shipped]));
        }

        return $errors ? $redirect->with('to-ship-errors', $errors) : $redirect;
    }

    /**
     * Where to go after shipping: the order page it was started from, or the To ship list.
     */
    protected function destination(?int $returnOrder): RedirectResponse
    {
        return $returnOrder
            ? redirect()->route('admin.sales.orders.view', $returnOrder)
            : redirect()->route('admin.seller_workspace.to_ship');
    }
}
