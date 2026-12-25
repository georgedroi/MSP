<?php

namespace Webkul\Admin\Http\Controllers\Sales\RMA;

use App\Support\ReturnDecision;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\Mime\MimeTypes;
use Webkul\Admin\DataGrids\Sales\RMA\OrderRMADataGrid;
use Webkul\Admin\DataGrids\Sales\RMA\RMADataGrid;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\RMA\Contracts\RMAReasonResolution;
use Webkul\RMA\Enums\DefaultRMAResolution;
use Webkul\RMA\Enums\DefaultRMAStatusEnum;
use Webkul\RMA\Helpers\Helper as RMAHelper;
use Webkul\RMA\Repositories\RMAAdditionalFieldRepository;
use Webkul\RMA\Repositories\RMAImageRepository;
use Webkul\RMA\Repositories\RMAItemRepository;
use Webkul\RMA\Repositories\RMAMessageRepository;
use Webkul\RMA\Repositories\RMAReasonRepository;
use Webkul\RMA\Repositories\RMAReasonResolutionRepository;
use Webkul\RMA\Repositories\RMARepository;
use Webkul\RMA\Repositories\RMAStatusRepository;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Repositories\OrderItemRepository;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Shop\Mail\Customer\RMA\AdminToCustomerConversationNotification;
use Webkul\Shop\Mail\Customer\RMA\CustomerRMARequestNotification;
use Webkul\Shop\Mail\Customer\RMA\CustomerRMAStatusNotification;

class RequestController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(
        protected OrderItemRepository $orderItemRepository,
        protected OrderRepository $orderRepository,
        protected ReturnDecision $returnDecision,
        protected RMAAdditionalFieldRepository $rmaAdditionalFieldRepository,
        protected RMAHelper $rmaHelper,
        protected RMAImageRepository $rmaImageRepository,
        protected RMAItemRepository $rmaItemRepository,
        protected RMAMessageRepository $rmaMessageRepository,
        protected RMAReasonRepository $rmaReasonRepository,
        protected RMAReasonResolutionRepository $rmaReasonResolutionRepository,
        protected RMARepository $rmaRepository,
        protected RMAStatusRepository $rmaStatusRepository,
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(): View|JsonResponse
    {
        if (request()->ajax()) {
            return datagrid(RMADataGrid::class)->process();
        }

        return view('admin::sales.rma.returns.index');
    }

    /**
     * Display the specified resource.
     */
    public function view(int $rmaId): View|RedirectResponse
    {
        $rma = $this->rmaRepository->with(['item', 'order'])->findOrFail($rmaId);

        $statusArray = $this->rmaStatusForRequest($rma);

        $canReopenRma = $this->rmaRepository->canReopenRma($rma);

        return view('admin::sales.rma.returns.view', compact('rma', 'statusArray', 'canReopenRma'));
    }

    /**
     * Re-open RMA request.
     */
    public function reOpenRequest(int $id): RedirectResponse
    {
        $data = request()->only(['close_rma']);

        $rma = $this->rmaRepository->findOrFail($id);

        if (! $this->rmaRepository->canReopenRma($rma)) {
            session()->flash('error', trans('admin::app.sales.rma.all-rma.view.reopen-not-allowed'));

            return back();
        }

        if (! empty($data['close_rma'])) {
            $rma->update(['rma_status_id' => DefaultRMAStatusEnum::PENDING->value]);

            $this->rmaMessageRepository->create([
                'message' => trans('admin::app.sales.rma.all-rma.view.conversation-process'),
                'rma_id' => $id,
                'is_admin' => 1,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);

            try {
                Mail::queue(new CustomerRMAStatusNotification($rma));
            } catch (\Exception $e) {
            }
        }

        session()->flash('success', trans('admin::app.sales.rma.all-rma.view.update-success'));

        return back();
    }

    /**
     * Get messages for RMA conversation.
     */
    public function getMessages(): JsonResponse
    {
        $messages = $this->rmaMessageRepository->where('rma_id', request()->get('id'))
            ->orderBy('id', 'desc')
            ->paginate(request()->get('limit') ?? 5);

        return new JsonResponse([
            'messages' => $messages,
        ]);
    }

    /**
     * Send message in RMA conversation.
     */
    public function sendMessage(): JsonResponse
    {
        $this->validate(request(), [
            'file' => 'nullable|file|mimetypes:'.core()->getConfigData('sales.rma.setting.allowed_file_extension'),
        ]);

        $requestData = request()->input();

        $storedMessage = $this->rmaMessageRepository->create($requestData);

        if (! empty($storedMessage)) {
            $removedKeys = explode(',', request()->input('removed_key'));

            array_shift($removedKeys);

            if (! empty(request()->file('file'))) {
                $file = request()->file('file');

                $extension = MimeTypes::getDefault()->getExtensions($file->getMimeType())[0] ?? null;

                $path = $file->storeAs(
                    'rma-conversation/'.$storedMessage->id,
                    Str::random(40).($extension ? '.'.$extension : '')
                );

                $this->rmaMessageRepository->update([
                    'attachment_path' => $path,
                    'attachment' => $file->getClientOriginalName(),
                ], $storedMessage->id);
            }

            try {
                Mail::queue(new AdminToCustomerConversationNotification($storedMessage));
            } catch (\Exception $e) {
            }

            return new JsonResponse([
                'message' => trans('admin::app.sales.rma.all-rma.view.send-message-success'),
            ]);
        }

        return new JsonResponse([
            'message' => trans('admin::app.sales.rma.all-rma.view.failed'),
        ]);
    }

    /**
     * Display the RMA creation form.
     */
    public function create(): View|JsonResponse
    {
        if (request()->ajax()) {
            return datagrid(OrderRMADataGrid::class)->process();
        }

        return view('admin::sales.rma.returns.create');
    }

    /**
     * Store RMA created by admin.
     */
    public function store(): RedirectResponse|JsonResponse
    {
        $this->validate(request(), [
            'order_id' => 'required|exists:orders,id',
            'order_item_id' => 'required',
            'rma_qty' => 'required|integer|min:1',
            'resolution_type' => 'required',
            'rma_reason_id' => 'required',
            'information' => 'nullable|string',
            'images' => 'nullable|array|min:1',
            'images.*' => 'nullable|file|mimetypes:'.core()->getConfigData('sales.rma.setting.allowed_file_extension'),
        ]);

        $data = request()->only([
            'order_id',
            'order_item_id',
            'variant',
            'rma_qty',
            'resolution_type',
            'rma_reason_id',
            'information',
            'images',
            'package_condition',
        ]);

        /**
         * Cap the requested quantity against the trusted order-item state so a crafted
         * request cannot store a quantity larger than what is actually returnable/cancelable.
         */
        $orderItem = $this->orderItemRepository->find($data['order_item_id']);

        if ($orderItem) {
            $maxQty = $data['resolution_type'] === DefaultRMAResolution::CANCEL_ITEMS->value
                ? (int) $orderItem->qty_ordered - (int) $orderItem->qty_invoiced - (int) $orderItem->qty_canceled
                : (int) $orderItem->qty_invoiced - (int) $orderItem->qty_refunded;

            $this->validate(request(), [
                'rma_qty' => 'integer|min:1|max:'.max($maxQty, 0),
            ]);
        }

        Event::dispatch('sales.rma.request.create.before', $data);

        /**
         * Creation of a new RMA record.
         */
        $rma = $this->rmaRepository->create([
            'order_id' => $data['order_id'],
            'rma_status_id' => DefaultRMAStatusEnum::PENDING->value,
            'information' => $data['information'] ?? null,
            'package_condition' => $data['package_condition'] ?? null,
        ]);

        /**
         * Creation of RMA item for the newly created RMA record.
         */
        $this->rmaItemRepository->create([
            'rma_id' => $rma->id,
            'rma_reason_id' => $data['rma_reason_id'],
            'order_item_id' => $data['order_item_id'],
            'variant_id' => ! empty($data['variant']) ? $data['variant'] : null,
            'quantity' => $data['rma_qty'],
            'resolution' => $data['resolution_type'],
        ]);

        /**
         * Initial message indicating the processing of the RMA request.
         */
        $this->rmaMessageRepository->create([
            'rma_id' => $rma->id,
            'message' => trans('shop::app.rma.mail.customer-conversation.process'),
            'is_admin' => 1,
        ]);

        /**
         * Creation of RMA images for the newly created RMA record.
         */
        if (
            ! empty($data['images'])
            && ! empty(implode(',', $data['images']))
        ) {
            $this->rmaImageRepository->manageImages($data['images'], $rma);
        }

        /**
         * Creation of additional fields for the newly created RMA record.
         */
        $customAttributes = request('customAttributes', []);

        if (! empty($customAttributes)) {
            $this->rmaAdditionalFieldRepository->createManyForRma($rma->id, $customAttributes);
        }

        Event::dispatch('sales.rma.request.create.after', $rma);

        /**
         * Sending RMA creation email to the customer.
         */
        if ($rma->item) {
            try {
                Mail::queue(new CustomerRMARequestNotification($rma));
            } catch (\Exception $e) {
            }

            return response()->json([
                'messages' => trans('admin::app.sales.rma.create-rma.create-success'),
                'redirect_url' => route('admin.sales.rma.requests.view', $rma->id),
            ]);
        }

        return response()->json([
            'messages' => trans('admin::app.sales.rma.create-rma.failed'),
            'redirect_url' => route('admin.sales.rma.requests.create'),
        ]);
    }

    /**
     * Get order items for RMA creation.
     */
    public function getOrderItems(int $orderId): Collection
    {
        return $this->rmaHelper->getOrderItems($orderId);
    }

    /**
     * Get RMA reason by resolution type.
     */
    public function getResolutionReasons(string $resolutionType): RMAReasonResolution|Collection
    {
        return $this->rmaReasonRepository->getRMAReasonsByResolutionType($resolutionType);
    }

    /**
     * Get RMA status for request.
     */
    public function rmaStatusForRequest($rma): array
    {
        $activeStatusIds = $this->rmaStatusRepository
            ->where('status', 1)
            ->pluck('id');

        if ($rma->rma_status_id === DefaultRMAStatusEnum::PENDING->value) {
            return $this->rmaStatusRepository
                ->whereIn('id', $activeStatusIds->intersect([
                    DefaultRMAStatusEnum::ACCEPT->value,
                    DefaultRMAStatusEnum::DECLINED->value,
                ]))
                ->pluck('title', 'id')
                ->toArray();
        }

        $hasCancel = $rma->item->resolution === DefaultRMAResolution::CANCEL_ITEMS->value;

        /**
         * The order-linked actions (Refunded / Item Canceled) are intentionally excluded here -
         * they are surfaced as contextual buttons on the item itself, not as neutral status steps.
         */
        $excludedStatuses = $hasCancel
            ? [
                DefaultRMAStatusEnum::ACCEPT->value,
                DefaultRMAStatusEnum::DECLINED->value,
                DefaultRMAStatusEnum::PENDING->value,
                DefaultRMAStatusEnum::DISPATCHED_PACKAGE->value,
                DefaultRMAStatusEnum::RECEIVED_PACKAGE->value,
                DefaultRMAStatusEnum::SOLVED->value,
                DefaultRMAStatusEnum::ITEM_CANCELED->value]
            : [
                DefaultRMAStatusEnum::ITEM_CANCELED->value,
                DefaultRMAStatusEnum::ACCEPT->value,
                DefaultRMAStatusEnum::DECLINED->value,
                DefaultRMAStatusEnum::PENDING->value,
                DefaultRMAStatusEnum::SOLVED->value,
                DefaultRMAStatusEnum::RECEIVED_PACKAGE->value,
            ];

        return $this->rmaStatusRepository
            ->whereIn('id', $activeStatusIds->diff($excludedStatuses))
            ->pluck('title', 'id')
            ->toArray();
    }

    /**
     * Update RMA status by admin.
     */
    public function updateStatus(int $id): JsonResponse
    {
        $data = request()->input();

        $rma = $this->rmaRepository->findOrFail($id);

        $totalCount = $this->rmaItemRepository
            ->where('rma_id', $id)
            ->sum('quantity');

        if (empty($totalCount)) {
            return $this->finalizeRmaUpdate($rma, $data);
        }

        $statusId = (int) $data['rma_status_id'];

        return match ($statusId) {
            DefaultRMAStatusEnum::RECEIVED_PACKAGE->value => $this->handleReceivedPackage($rma, $data),
            DefaultRMAStatusEnum::ITEM_CANCELED->value => $this->handleItemCancellation($rma, $data),
            default => $this->finalizeRmaUpdate($rma, $data),
        };
    }

    /**
     * Refund the returned item. The refund is only due: the return is closed as refunded, and the customer e-mailed,
     * once staff record the money as sent.
     */
    private function handleReceivedPackage($rma, array $data): JsonResponse
    {
        abort_unless(bouncer()->hasPermission('sales.refunds.create'), 403);

        try {
            $settled = $this->returnDecision->refund($rma->id, (float) ($data['shipping'] ?? 0));
        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => $e->getMessage(),
            ]);
        }

        if (! $settled) {
            return new JsonResponse([
                'error' => trans('admin::order-status.returns.handled'),
            ]);
        }

        session()->flash('success', trans('admin::order-status.returns.saved', ['id' => $rma->id]));

        return new JsonResponse([
            'messages' => trans('admin::order-status.returns.saved', ['id' => $rma->id]),
        ]);
    }

    /**
     * Handle item cancellation status.
     */
    private function handleItemCancellation($rma, array $data): JsonResponse
    {
        try {
            DB::beginTransaction();

            $this->cancelRmaItem($rma);

            $result = $this->finalizeRmaUpdate($rma, $data);

            DB::commit();

            return $result;
        } catch (\Exception $e) {
            DB::rollBack();

            return new JsonResponse([
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Cancel RMA items and update order.
     */
    private function cancelRmaItem($rma): void
    {
        if ($rma->item) {
            $orderItem = $rma->item->orderItem;

            if (! $orderItem) {
                return;
            }

            $this->cancelNonInvoicedItem($rma->item, $orderItem);
        }

        $this->orderRepository->updateOrderStatus($rma->order);

        Event::dispatch('sales.order.cancel.after', $rma->order);
    }

    /**
     * Cancel a Non-Invoiced item and restore inventory.
     */
    private function cancelNonInvoicedItem($rmaItem, $orderItem): void
    {
        $this->orderItemRepository->returnQtyToProductInventory($orderItem);

        $cancelableQty = max(
            0,
            (int) $orderItem->qty_ordered - (int) $orderItem->qty_invoiced - (int) $orderItem->qty_canceled
        );

        $quantity = min((int) $rmaItem->quantity, $cancelableQty);

        if ($orderItem->qty_ordered) {
            $orderItem->qty_canceled += $quantity;
            $orderItem->save();

            if (
                $orderItem->parent
                && $orderItem->parent->qty_ordered
            ) {
                $orderItem->parent->qty_canceled += $orderItem->parent->qty_to_cancel;
                $orderItem->parent->save();
            }
        } else {
            $orderItem->parent->qty_canceled += $orderItem->parent->qty_to_cancel;
            $orderItem->parent->save();
        }
    }

    /**
     * Finalize RMA update with message and notification.
     */
    private function finalizeRmaUpdate($rma, array $data): JsonResponse
    {
        $rma->update($data);

        $this->rmaMessageRepository->create([
            'message' => trans('admin::app.sales.rma.all-rma.view.status-message', [
                'id' => $rma->id,
                'status' => $rma->fresh()->status->title,
            ]),
            'rma_id' => $rma->id,
            'is_admin' => 1,
        ]);

        try {
            Mail::queue(new CustomerRMAStatusNotification($rma));
        } catch (\Exception $e) {
        }

        /**
         * Flashed to the session so the confirmation survives the page reload the
         * front-end performs after a successful status update.
         */
        session()->flash('success', trans('admin::app.sales.rma.all-rma.view.update-success'));

        return new JsonResponse([
            'messages' => trans('admin::app.sales.rma.all-rma.view.update-success'),
        ]);
    }
}
