<?php

namespace App\Support;

use App\Exceptions\ShipmentRefusedException;
use App\Models\EasyParcelConnection;
use App\Repositories\EasyParcelConnectionRepository;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;
use Webkul\Sales\Contracts\Order;

/**
 * EasyParcel's Open API (OAuth 2.0, version 2026-09): the sign-in, shipment quotation, wallet balance, order
 * submission, shipment details, the Manage Parcel calls (shipment list, tracking and cancellation) and on-demand
 * deliveries. Submitting an order charges the connected account's wallet straight away and gives back its shipment number, and usually its AWB,
 * label and tracking links; cancelling a shipment the courier has not collected refunds it to the wallet at once.
 */
class EasyParcelClient
{
    /**
     * The two kinds of EasyParcel account an admin can connect.
     */
    public const ENVIRONMENTS = ['sandbox', 'live'];

    /**
     * ISO 3166-2 state codes by the store's Malaysian state code.
     */
    public const SUBDIVISIONS = [
        'JHR' => 'MY-01', 'KDH' => 'MY-02', 'KTN' => 'MY-03', 'MLK' => 'MY-04', 'NSN' => 'MY-05', 'PHG' => 'MY-06',
        'PNG' => 'MY-07', 'PRK' => 'MY-08', 'PLS' => 'MY-09', 'SGR' => 'MY-10', 'TRG' => 'MY-11', 'SBH' => 'MY-12',
        'SWK' => 'MY-13', 'KUL' => 'MY-14', 'LBN' => 'MY-15', 'PJY' => 'MY-16',
    ];

    /**
     * State names a sender address may use instead of a code.
     */
    protected const STATE_NAMES = [
        'johor' => 'MY-01', 'kedah' => 'MY-02', 'kelantan' => 'MY-03', 'melaka' => 'MY-04', 'malacca' => 'MY-04',
        'negeri sembilan' => 'MY-05', 'pahang' => 'MY-06', 'pulau pinang' => 'MY-07', 'penang' => 'MY-07',
        'perak' => 'MY-08', 'perlis' => 'MY-09', 'selangor' => 'MY-10', 'terengganu' => 'MY-11', 'sabah' => 'MY-12',
        'sarawak' => 'MY-13', 'kuala lumpur' => 'MY-14', 'w.p. kuala lumpur' => 'MY-14', 'labuan' => 'MY-15',
        'w.p. labuan' => 'MY-15', 'putrajaya' => 'MY-16', 'w.p. putrajaya' => 'MY-16',
    ];

    /**
     * EasyParcel's shipment status codes, as its Manage Parcel lists them, with their translation keys.
     */
    public const STATUSES = [7 => 'arranging', 2 => 'to-collect', 3 => 'collected', 4 => 'in-transit', 5 => 'delivered', 6 => 'returned', 0 => 'cancelled'];

    /**
     * The status codes of a shipment the courier has not collected, which EasyParcel can still cancel.
     */
    public const CANCELLABLE = [2, 7];

    /**
     * The status codes of a shipment the courier has collected: collected, in transit and delivered.
     */
    public const COLLECTED = [3, 4, 5];

    /**
     * The on-demand status codes, in transit and fulfilled, of a delivery the driver has collected.
     */
    public const ON_DEMAND_COLLECTED = [3, 6];

    /**
     * The on-demand status codes, pending and accepted, at which EasyParcel can still cancel a delivery.
     */
    public const ON_DEMAND_CANCELLABLE = [1, 2];

    /**
     * The paper sizes EasyParcel prints a label in; the first is the one offered on the button.
     */
    public const LABEL_FORMATS = ['A6', 'A5', 'A4'];

    /**
     * The most AWB numbers EasyParcel tracks in one request.
     */
    public const TRACK_LIMIT = 50;

    /**
     * Sender settings that must be filled before EasyParcel is called.
     */
    protected const SENDER_REQUIRED = ['name', 'phone', 'address', 'postcode', 'city', 'state'];

    /**
     * Seconds before expiry at which the access token is renewed.
     */
    protected const RENEW_MARGIN = 120;

    /**
     * The EasyParcel settings in use.
     */
    protected array $config;

    /**
     * The sender address in use.
     */
    protected array $sender;

    /**
     * Create a client with the given settings, or the ones in config/manpleasure-easyparcel.php and the sender in
     * config/manpleasure-jnt.php.
     */
    public function __construct(
        protected EasyParcelConnectionRepository $easyParcelConnectionRepository,
        ?array $config = null,
        ?array $sender = null,
        protected ?string $parcelDescription = null
    ) {
        $this->config = $config ?? (array) config('manpleasure-easyparcel');

        $this->sender = $sender ?? (array) config('manpleasure-jnt.sender');

        $this->parcelDescription ??= (string) config('manpleasure-jnt.parcel_description', 'Personal care items');
    }

    /**
     * Whether Generate AWB books through EasyParcel.
     */
    public function enabled(): bool
    {
        return (bool) ($this->config['enabled'] ?? false);
    }

    /**
     * The connected EasyParcel account, if any.
     */
    public function connection(): ?EasyParcelConnection
    {
        return $this->easyParcelConnectionRepository->current();
    }

    /**
     * Sandbox or live, as chosen when the account was connected; null when EasyParcel is not connected.
     */
    public function environment(): ?string
    {
        return $this->connection()?->environment;
    }

    /**
     * EasyParcel's sign-in page, where the admin picks the account to connect.
     */
    public function authorizeUrl(string $state, string $redirectUri): string
    {
        $this->ensureCredentials();

        return $this->config['authorize_url'].'?'.http_build_query([
            'client_id' => $this->config['client_id'],
            'redirect_uri' => $redirectUri,
            'state' => $state,
        ]);
    }

    /**
     * Swap the code EasyParcel sent back for tokens and keep them as the store's sign-in, replacing any earlier one.
     */
    public function connect(string $code, string $redirectUri, string $environment, ?int $adminId): EasyParcelConnection
    {
        $tokens = $this->token([
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $redirectUri,
        ]);

        return $this->easyParcelConnectionRepository->replace($tokens + [
            'environment' => in_array($environment, self::ENVIRONMENTS, true) ? $environment : 'sandbox',
            'account_name' => $this->accountName($tokens['access_token']),
            'redirect_uri' => $redirectUri,
            'connected_by' => $adminId,
        ]);
    }

    /**
     * The cheapest pickup service of the configured courier for the order's parcel; for an extra parcel every item
     * counts, shipped or not, and a return travels from the customer to the store.
     *
     * @return array{service_id: string, courier: string, price: float}
     */
    public function quote(Order $order, bool $extra = false, bool $return = false): array
    {
        $this->ensureSender();

        $address = $order->shipping_address;

        $store = [
            'postcode' => (string) $this->sender['postcode'],
            'subdivision_code' => $this->subdivision($this->sender['state']),
            'country' => 'MY',
        ];

        $customer = [
            'postcode' => (string) $address?->postcode,
            'subdivision_code' => $this->subdivision($address?->state),
            'country' => 'MY',
        ];

        $json = $this->request('shipment/quotations', ['shipment' => [[
            'sender' => $return ? $customer : $store,
            'receiver' => $return ? $store : $customer,
            'parcel_value' => $this->value($order),
            'parcel_value_currency_code' => 'MYR',
            'weight' => $this->weight($order, $extra),
            ...$this->dimensions(),
        ]]], $order);

        $result = $json['data'][0] ?? [];

        if (($result['status'] ?? '') !== 'success') {
            throw $this->refusal($order, $this->errors($result['errors'] ?? null) ?: (string) ($json['message'] ?? 'error'));
        }

        $courier = mb_strtolower((string) ($this->config['courier'] ?? 'J&T'));

        $quotation = collect($result['quotations'] ?? [])
            ->filter(fn ($quotation) => is_array($quotation)
                && str_contains(mb_strtolower((string) ($quotation['courier']['courier_name'] ?? '')), $courier)
                && ($quotation['courier']['is_pickup'] ?? false) === true
                && ! empty($quotation['courier']['service_id']))
            ->sortBy(fn ($quotation) => (float) ($quotation['pricing']['total_amount'] ?? PHP_INT_MAX))
            ->first();

        if (! $quotation) {
            throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.ep-no-service', [
                'order' => $order->increment_id,
                'courier' => $this->config['courier'] ?? 'J&T',
                'postcode' => $address?->postcode,
            ]));
        }

        return [
            'service_id' => mb_substr((string) $quotation['courier']['service_id'], 0, 40),
            'courier' => mb_substr((string) ($quotation['courier']['courier_name'] ?? ''), 0, 60),
            'price' => round((float) ($quotation['pricing']['total_amount'] ?? 0), 2),
        ];
    }

    /**
     * The wallet and free credit left in the connected account, in RM.
     */
    public function balance(?Order $order = null): float
    {
        $json = $this->request('wallet', [], $order, 'get');

        return round(collect([...($json['data']['wallet'] ?? []), ...($json['data']['free_credit_wallet'] ?? [])])
            ->filter(fn ($wallet) => is_array($wallet) && strtoupper((string) ($wallet['currency'] ?? 'MYR')) === 'MYR')
            ->sum(fn ($wallet) => (float) ($wallet['balance'] ?? 0)), 2);
    }

    /**
     * The submission body for the order's parcel with the quoted service: one parcel, described neutrally, collected
     * from the sender address today. An extra parcel counts every item and is given its own reference and collection
     * date; a return is collected from the customer and delivered to the store.
     */
    public function payload(Order $order, array $quote, bool $extra = false, bool $return = false, ?string $reference = null, ?string $date = null): array
    {
        $this->ensureSender();

        $address = $order->shipping_address;

        $weight = $this->weight($order, $extra);

        [$address1, $address2] = $this->addressLines((string) $address?->address);

        [$sender1, $sender2] = $this->addressLines((string) $this->sender['address']);

        $store = [
            'name' => (string) $this->sender['name'],
            'phone_number_country_code' => 'MY',
            'phone_number' => $this->phone($this->sender['phone']),
            'address_1' => $sender1,
            'address_2' => $sender2,
            'postcode' => (string) $this->sender['postcode'],
            'city' => (string) $this->sender['city'],
            'subdivision_code' => $this->subdivision($this->sender['state']),
            'country_code' => 'MY',
        ];

        $customer = [
            'name' => trim($address?->first_name.' '.$address?->last_name),
            'phone_number_country_code' => 'MY',
            'phone_number' => $this->phone($address?->phone),
            'address_1' => $address1,
            'address_2' => $address2,
            'postcode' => (string) $address?->postcode,
            'city' => (string) $address?->city,
            'subdivision_code' => $this->subdivision($address?->state),
            'country_code' => 'MY',
        ];

        return ['shipment' => [[
            'reference' => $reference ?? $this->reference($order),
            'service_id' => $quote['service_id'],
            'collection_date' => $date ?? now()->toDateString(),
            'weight' => $weight,
            ...$this->dimensions(),
            'item' => [[
                'content' => mb_substr($this->parcelDescription, 0, 35),
                'weight' => $weight,
                ...$this->dimensions(),
                'currency_code' => 'MYR',
                'value' => $this->value($order),
                'quantity' => 1,
            ]],
            'sender' => $return ? $customer : $store,
            'receiver' => $return ? $store : $customer,
            'feature' => [
                'sms_tracking' => false,
                'email_tracking' => false,
                'whatsapp_tracking' => false,
            ],
        ]]];
    }

    /**
     * Submit the parcel. Booked: EasyParcel took it and charged the wallet. Rejected: EasyParcel answered and created
     * nothing. Unknown: no clear answer, so the same body must be sent again with the same key.
     *
     * @return array{state: string, message: string, order_no: ?string, shipment_no: ?string, price: ?float, awb: ?string, label_url: ?string, tracking_url: ?string}
     */
    public function submit(Order $order, array $payload, string $idempotencyKey): array
    {
        $result = ['state' => 'unknown', 'message' => '', 'order_no' => null, 'shipment_no' => null, 'price' => null, 'awb' => null, 'label_url' => null, 'tracking_url' => null];

        try {
            $response = $this->call('shipment/submit_orders', $payload, $order, 'post', ['Idempotency-Key' => $idempotencyKey]);
        } catch (ConnectionException $exception) {
            Log::warning('EasyParcel submission got no answer', ['order' => $order->increment_id, 'error' => $exception->getMessage()]);

            return ['message' => trans('admin::seller-workspace.to-ship.errors.ep-no-answer')] + $result;
        }

        $json = $response->json();

        $code = is_array($json) ? (int) ($json['status_code'] ?? $response->status()) : $response->status();

        $message = is_array($json) ? $this->errors($json['data'] ?? null) ?: (string) ($json['message'] ?? '') : '';

        if (! is_array($json) || $response->serverError() || $code >= 500 || $code === 409) {
            $this->logFailure('shipment/submit_orders', $order, $response);

            return ['message' => mb_substr($message ?: 'HTTP '.$response->status(), 0, 255)] + $result;
        }

        if (! $response->successful() || $code !== 200) {
            $this->logFailure('shipment/submit_orders', $order, $response);

            return ['state' => 'rejected', 'message' => mb_substr($message ?: 'HTTP '.$response->status(), 0, 255)] + $result;
        }

        $data = $json['data'][0] ?? [];

        $shipment = $data['shipments'][0] ?? [];

        if (($shipment['status'] ?? '') !== 'success' || empty($shipment['shipment_number'])) {
            return ['state' => 'rejected', 'message' => mb_substr($this->errors($shipment['errors'] ?? null) ?: $message ?: 'error', 0, 255)] + $result;
        }

        return [
            'state' => 'booked',
            'message' => '',
            'order_no' => mb_substr((string) ($data['order_details']['order_number'] ?? ''), 0, 30) ?: null,
            'shipment_no' => mb_substr((string) $shipment['shipment_number'], 0, 30),
            'price' => round((float) ($shipment['pricing_breakdown']['total_paid_amount'] ?? $data['pricing_breakdown']['total_paid_amount'] ?? 0), 2),
            'awb' => $this->awb($shipment['awb_number'] ?? null),
            'label_url' => $this->link($shipment['awb_url'] ?? null),
            'tracking_url' => $this->link($shipment['tracking_url'] ?? null),
        ];
    }

    /**
     * The AWB, label and tracking links of a submitted shipment, once EasyParcel has them.
     *
     * @return array{awb: ?string, label_url: ?string, tracking_url: ?string}
     */
    public function details(Order $order, string $shipmentNo): array
    {
        $json = $this->request('shipment/details', ['shipment_number' => $shipmentNo], $order);

        $details = $json['data'][0]['shipment_details'] ?? [];

        return [
            'awb' => $this->awb($details['awb_number'] ?? null),
            'label_url' => $this->link($details['awb_url'] ?? null),
            'tracking_url' => $this->link($details['tracking_url'] ?? null),
        ];
    }

    /**
     * The reference an order's parcels carry at EasyParcel.
     */
    public function reference(Order $order): string
    {
        return ParcelReference::for($order);
    }

    /**
     * One shipment of the account as EasyParcel has it now, with the reference it was booked with.
     *
     * @return array{shipment_no: string, status_code: ?int, status: string, reference: ?string, awb: ?string, label_url: ?string, tracking_url: ?string, courier: string, receiver_postcode: string}
     */
    public function shipment(string $shipmentNo): array
    {
        $json = $this->request('shipment/details', ['shipment_number' => $shipmentNo], null);

        $data = $json['data'][0] ?? [];

        $details = $data['shipment_details'] ?? [];

        return [
            'shipment_no' => $shipmentNo,
            'status_code' => is_numeric($details['shipment_status_code'] ?? null) ? (int) $details['shipment_status_code'] : null,
            'status' => mb_substr((string) ($details['shipment_status'] ?? ''), 0, 120),
            'reference' => is_string($details['reference'] ?? null) ? mb_substr($details['reference'], 0, 60) : null,
            'awb' => $this->awb($details['awb_number'] ?? null),
            'label_url' => $this->link($details['awb_url'] ?? null),
            'tracking_url' => $this->link($details['tracking_url'] ?? null),
            'courier' => mb_substr((string) ($data['courier']['service_types'] ?? $data['courier']['courier_name'] ?? ''), 0, 80),
            'receiver_postcode' => mb_substr((string) ($data['receiver']['postal_code'] ?? ''), 0, 12),
        ];
    }

    /**
     * A label's link in each paper size EasyParcel prints, or none when the link is not one whose size can be chosen.
     *
     * @return array<string, string>
     */
    public function labelFormats(?string $url): array
    {
        if (! $url || ! preg_match('#^https://([a-z0-9-]+\.)*easyparcel\.com/[^?]*/label/#i', $url)) {
            return [];
        }

        $parts = explode('?', $url, 2);

        parse_str($parts[1] ?? '', $query);

        return collect(self::LABEL_FORMATS)
            ->mapWithKeys(fn (string $format) => [$format => $parts[0].'?'.http_build_query(['format' => $format] + $query)])
            ->all();
    }

    /**
     * The vehicles on-demand couriers offer now between the two points, cheapest first.
     *
     * @return array<int, array{service_id: string, courier: string, vehicle: string, weight_limit: string, price: float, quotation_id: ?string}>
     */
    public function onDemandQuotes(Order $order, array $pickup, array $dropoff): array
    {
        $json = $this->request('ondemand/quotation', ['waypoint' => [
            ['type' => 'pickup', 'coordinates' => $pickup],
            ['type' => 'dropoff', 'coordinates' => $dropoff],
        ]], $order);

        return collect($json['data'] ?? [])
            ->flatMap(fn ($result) => is_array($result) ? ($result['quotations'] ?? []) : [])
            ->filter(fn ($quotation) => is_array($quotation)
                && ! empty($quotation['courier']['service_id'])
                && is_numeric($quotation['pricing']['total_amount'] ?? null)
                && strtoupper((string) ($quotation['pricing']['currency'] ?? 'MYR')) === 'MYR')
            ->map(fn (array $quotation) => [
                'service_id' => mb_substr((string) $quotation['courier']['service_id'], 0, 40),
                'courier' => mb_substr((string) ($quotation['courier']['courier_name'] ?? ''), 0, 60),
                'vehicle' => mb_substr((string) ($quotation['transport']['transportation_type'] ?? ''), 0, 30),
                'weight_limit' => mb_substr((string) ($quotation['transport']['weight_limit'] ?? ''), 0, 20),
                'price' => round((float) $quotation['pricing']['total_amount'], 2),
                'quotation_id' => isset($quotation['metadata']['quotationId']) ? (string) $quotation['metadata']['quotationId'] : null,
            ])
            ->sortBy('price')
            ->values()
            ->all();
    }

    /**
     * The on-demand submission body: the order's parcel from the store to the customer, described neutrally, collected
     * as soon as a driver accepts it.
     */
    public function onDemandPayload(Order $order, array $quote, array $pickup, array $dropoff, ?string $remark): array
    {
        $this->ensureSender();

        $address = $order->shipping_address;

        $item = [[
            'quantity' => '1',
            'description' => mb_substr($this->parcelDescription, 0, 35),
            'dimensions' => [...array_map('strval', $this->dimensions()), 'weight' => (string) $this->weight($order, true)],
        ]];

        return [
            'origin_country' => 'MY',
            'ondemand_service_id' => $quote['service_id'],
            'metadata' => ['quotationId' => $quote['quotation_id']],
            'waypoint' => [
                [
                    'point' => 0,
                    'type' => 'pickup',
                    'remark' => $this->reference($order),
                    'coordinates' => $pickup,
                    'item' => $item,
                    'shipment_info' => [
                        'name' => (string) $this->sender['name'],
                        'phone_number_country_code' => 'MY',
                        'phone_number' => $this->phone($this->sender['phone']),
                        'address' => $this->fullAddress($this->sender['address'], $this->sender['postcode'], $this->sender['city'], $this->sender['state']),
                    ],
                ],
                [
                    'point' => 1,
                    'type' => 'dropoff',
                    'remark' => (string) $remark,
                    'coordinates' => $dropoff,
                    'item' => $item,
                    'shipment_info' => [
                        'name' => trim($address?->first_name.' '.$address?->last_name),
                        'phone_number_country_code' => 'MY',
                        'phone_number' => $this->phone($address?->phone),
                        'address' => $this->fullAddress($address?->address, $address?->postcode, $address?->city, $address?->state),
                    ],
                ],
            ],
        ];
    }

    /**
     * Submit an on-demand delivery. EasyParcel keeps no idempotency key for these, so an unknown outcome must be checked
     * in the EasyParcel account, never sent again blindly.
     *
     * @return array{state: string, message: string, shipment_no: ?string, courier: ?string, price: ?float, tracking_url: ?string}
     */
    public function submitOnDemand(Order $order, array $payload): array
    {
        $result = ['state' => 'unknown', 'message' => '', 'shipment_no' => null, 'courier' => null, 'price' => null, 'tracking_url' => null];

        try {
            $response = $this->call('ondemand/order', $payload, $order);
        } catch (ConnectionException $exception) {
            Log::warning('EasyParcel on-demand submission got no answer', ['order' => $order->increment_id, 'error' => $exception->getMessage()]);

            return ['message' => trans('admin::seller-workspace.to-ship.errors.ep-no-answer')] + $result;
        }

        $json = $response->json();

        $code = is_array($json) ? (int) ($json['status_code'] ?? $response->status()) : $response->status();

        $bookingId = is_array($json) && is_string($json['data']['booking_id'] ?? null) ? $json['data']['booking_id'] : '';

        if ($response->successful() && $code === 200 && $this->onDemandNumber($bookingId)) {
            $paid = $json['data']['pricing_breakdown']['total_paid_amount'] ?? null;

            return [
                'state' => 'booked',
                'message' => '',
                'shipment_no' => $bookingId,
                'courier' => mb_substr((string) ($json['data']['courier']['courier_name'] ?? ''), 0, 60) ?: null,
                'price' => is_numeric($paid) ? round((float) $paid, 2) : null,
                'tracking_url' => $this->link($json['data']['tracking_url'] ?? null, 2000),
            ];
        }

        $this->logFailure('ondemand/order', $order, $response);

        $message = is_array($json) ? $this->errors($json['data'] ?? null) ?: (string) ($json['message'] ?? '') : '';

        $refused = is_array($json) && $code >= 400 && $code < 500 && $code !== 409 && ! $response->serverError();

        return ['state' => $refused ? 'rejected' : 'unknown', 'message' => mb_substr($message ?: 'HTTP '.$response->status(), 0, 255)] + $result;
    }

    /**
     * The latest on-demand deliveries' statuses, by booking number.
     *
     * @return array<string, array{code: ?int, text: string}>
     */
    public function onDemandStatuses(): array
    {
        $json = $this->request('ondemand/list', ['limit' => 100], null);

        return collect($json['data'] ?? [])
            ->filter(fn ($delivery) => is_array($delivery) && is_string($delivery['booking_id'] ?? null))
            ->mapWithKeys(fn (array $delivery) => [$delivery['booking_id'] => [
                'code' => is_numeric($delivery['status'] ?? null) ? (int) $delivery['status'] : null,
                'text' => mb_substr((string) ($delivery['status_text'] ?? ''), 0, 60),
            ]])
            ->all();
    }

    /**
     * Cancel an on-demand delivery, or refuse with EasyParcel's reason.
     */
    public function cancelOnDemand(string $bookingId): void
    {
        $this->request('ondemand/cancel', ['booking_id' => $bookingId], null);
    }

    /**
     * One page of the account's shipments, newest first, with the status filter and the page cursor given: the shipment
     * number the page starts before.
     *
     * @return array{shipments: array<int, array>, next: ?string}
     */
    public function shipments(?int $status, ?string $before, int $limit): array
    {
        $json = $this->request('shipment/list', array_filter([
            'limit' => max(1, min(250, $limit)),
            'before_shipment_number' => $before,
            'shipment_status_code' => $status === null ? null : (string) $status,
        ], fn ($value) => $value !== null), null);

        $shipments = collect($json['data'] ?? [])
            ->filter(fn ($shipment) => is_array($shipment) && is_string($shipment['shipment_number'] ?? null))
            ->map(fn (array $shipment) => [
                'shipment_no' => mb_substr($shipment['shipment_number'], 0, 30),
                'awb' => $this->awb($shipment['awb_number'] ?? null),
                'label_url' => $this->link($shipment['awb_url'] ?? null),
                'tracking_url' => $this->link($shipment['tracking_url'] ?? null),
                'status_code' => is_numeric($shipment['shipment_status_code'] ?? null) ? (int) $shipment['shipment_status_code'] : null,
                'status' => mb_substr((string) ($shipment['shipment_status'] ?? ''), 0, 120),
                'collection_date' => $this->date($shipment['coll_date'] ?? null),
                'courier' => mb_substr((string) ($shipment['courier']['service_type'] ?? $shipment['courier']['courier_short_name'] ?? ''), 0, 80),
                'receiver' => mb_substr((string) ($shipment['receiver_details']['name'] ?? ''), 0, 120),
                'receiver_postcode' => mb_substr((string) ($shipment['receiver_details']['postal_code'] ?? ''), 0, 12),
                'price' => is_numeric($shipment['pricing']['price'] ?? null) ? round((float) $shipment['pricing']['price'], 2) : null,
            ])
            ->values()
            ->all();

        $hasMore = (bool) ($json['pagination']['has_more'] ?? false);

        $next = $json['pagination']['next_shipment_number'] ?? null;

        return [
            'shipments' => $shipments,
            'next' => $hasMore && is_string($next) && $this->shipmentNumber($next) ? $next : null,
        ];
    }

    /**
     * The courier's tracking of the given AWB numbers, by AWB: the latest status, whether the courier has collected the
     * parcel, the latest status code, and every event, newest first.
     *
     * @return array<string, array{status: string, code: ?int, collected: bool, date: ?string, events: array<int, array{date: ?string, status: string, location: ?string}>}>
     */
    public function tracking(array $awbs): array
    {
        $awbs = array_values(array_slice(array_unique(array_filter(array_map(fn ($awb) => $this->awb($awb), $awbs))), 0, self::TRACK_LIMIT));

        if (! $awbs) {
            return [];
        }

        $json = $this->request('shipment/tracking_status', ['awb_numbers' => $awbs], null);

        return collect($json['data']['results'] ?? [])
            ->filter(fn ($result) => is_array($result) && ($result['status'] ?? '') === 'success' && $this->awb($result['awb_number'] ?? null))
            ->mapWithKeys(fn (array $result) => [$this->awb($result['awb_number']) => [
                'status' => mb_substr((string) ($result['latest_tracking_status'] ?? ''), 0, 200),
                'code' => is_numeric($result['latest_shipment_status_code'] ?? null) ? (int) $result['latest_shipment_status_code'] : null,
                'collected' => collect($result['status_log'] ?? [])
                    ->pluck('shipment_status_code')
                    ->push($result['latest_shipment_status_code'] ?? null)
                    ->contains(fn ($code) => is_numeric($code) && in_array((int) $code, self::COLLECTED, true)),
                'date' => $this->date($result['latest_event_date'] ?? null),
                'events' => collect($result['status_log'] ?? [])
                    ->filter(fn ($event) => is_array($event))
                    ->map(fn (array $event) => [
                        'date' => $this->date($event['event_date'] ?? null),
                        'status' => mb_substr((string) ($event['tracking_status'] ?? ''), 0, 200),
                        'location' => is_string($event['location'] ?? null) && $event['location'] !== '' ? mb_substr($event['location'], 0, 150) : null,
                    ])
                    ->take(40)
                    ->values()
                    ->all(),
            ]])
            ->all();
    }

    /**
     * Cancel shipments with the given reason. EasyParcel answers for each one: cancelled, and refunded to the wallet at
     * once, or refused with its reason.
     *
     * @return array<string, array{cancelled: bool, message: string}>
     */
    public function cancel(array $shipmentNos, string $remark): array
    {
        $shipmentNos = array_values(array_unique(array_filter($shipmentNos, fn ($number) => is_string($number) && $this->shipmentNumber($number))));

        if (! $shipmentNos) {
            return [];
        }

        $json = $this->request('shipment/cancel', ['cancel_list' => array_map(fn (string $number) => [
            'shipment_number' => $number,
            'remark' => mb_substr($remark, 0, 200),
        ], $shipmentNos)], null);

        $answers = collect($json['data'] ?? [])
            ->filter(fn ($answer) => is_array($answer) && is_string($answer['shipment_number'] ?? null))
            ->keyBy('shipment_number');

        return collect($shipmentNos)->mapWithKeys(fn (string $number) => [$number => [
            'cancelled' => ($answers[$number]['status'] ?? '') === 'success',
            'message' => mb_substr((string) ($answers[$number]['message'] ?? trans('admin::seller-workspace.manage-parcel.errors.no-answer-for')), 0, 200),
        ]])->all();
    }

    /**
     * Whether the text is an EasyParcel shipment number.
     */
    public function shipmentNumber(string $number): bool
    {
        return (bool) preg_match('/^[A-Z]{2}-\d{4}-[A-Z0-9]{3,10}$/', $number);
    }

    /**
     * Whether the text is an EasyParcel on-demand booking number.
     */
    public function onDemandNumber(string $number): bool
    {
        return (bool) preg_match('/^EOD-[A-Z0-9-]{1,26}$/', $number);
    }

    /**
     * Call an endpoint and give back its answer, or refuse when EasyParcel cannot be reached or reports an error.
     */
    protected function request(string $path, array $payload, ?Order $order, string $method = 'post'): array
    {
        try {
            $response = $this->call($path, $payload, $order, $method);
        } catch (ConnectionException $exception) {
            Log::warning('EasyParcel request got no answer', ['path' => $path, 'order' => $order?->increment_id, 'error' => $exception->getMessage()]);

            throw $this->refusal($order, trans('admin::seller-workspace.to-ship.errors.ep-no-answer'));
        }

        $json = $response->json();

        $json = is_array($json) ? $json : [];

        if (! $response->successful() || (int) ($json['status_code'] ?? 0) !== 200) {
            $this->logFailure($path, $order, $response);

            throw $this->refusal($order, $this->errors($json['data'] ?? null) ?: (string) ($json['message'] ?? 'HTTP '.$response->status()));
        }

        return $json;
    }

    /**
     * Send one request with the access token, renewing the token once and sending again when EasyParcel refuses it.
     */
    protected function call(string $path, array $payload, ?Order $order, string $method = 'post', array $headers = []): Response
    {
        $connection = $this->activeConnection();

        $response = $this->send($path, $payload, $method, $headers, (string) $connection->access_token);

        if ($response->status() !== 401 && (int) ($response->json('status_code') ?? 0) !== 401) {
            return $response;
        }

        return $this->send($path, $payload, $method, $headers, (string) $this->renew($connection)->access_token);
    }

    /**
     * Send one request to the API.
     */
    protected function send(string $path, array $payload, string $method, array $headers, string $accessToken): Response
    {
        $request = Http::timeout($this->config['timeout'] ?? 45)
            ->acceptJson()
            ->withToken($accessToken)
            ->withHeaders($headers);

        $url = rtrim((string) $this->config['api_url'], '/').'/'.$path;

        return $method === 'get' ? $request->get($url) : $request->asJson()->post($url, $payload);
    }

    /**
     * The sign-in, renewed first when its access token is about to expire; refused when EasyParcel is not connected.
     */
    protected function activeConnection(): EasyParcelConnection
    {
        $this->ensureCredentials();

        $connection = $this->connection();

        if (! $connection) {
            throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.ep-not-connected'));
        }

        if ($connection->expires_at && $connection->expires_at->lte(now()->addSeconds(self::RENEW_MARGIN))) {
            return $this->renew($connection);
        }

        return $connection;
    }

    /**
     * Renew the access token with the refresh token, or refuse and ask for EasyParcel to be connected again.
     */
    protected function renew(EasyParcelConnection $connection): EasyParcelConnection
    {
        if (! $connection->refresh_token || ($connection->refresh_expires_at && $connection->refresh_expires_at->isPast())) {
            throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.ep-reconnect'));
        }

        try {
            $tokens = $this->token([
                'grant_type' => 'refresh_token',
                'refresh_token' => (string) $connection->refresh_token,
                'redirect_uri' => (string) $connection->redirect_uri,
            ]);
        } catch (ShipmentRefusedException) {
            throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.ep-reconnect'));
        }

        return $this->easyParcelConnectionRepository->update(array_filter($tokens, fn ($value) => $value !== null), $connection->id);
    }

    /**
     * Ask EasyParcel's token endpoint for tokens.
     *
     * @return array{access_token: string, refresh_token: ?string, expires_at: mixed, refresh_expires_at: mixed}
     */
    protected function token(array $params): array
    {
        $this->ensureCredentials();

        try {
            $response = Http::timeout($this->config['timeout'] ?? 45)
                ->acceptJson()
                ->asForm()
                ->withBasicAuth((string) $this->config['client_id'], (string) $this->config['client_secret'])
                ->post((string) $this->config['token_url'], $params);
        } catch (ConnectionException $exception) {
            Log::warning('EasyParcel sign-in got no answer', ['grant' => $params['grant_type'], 'error' => $exception->getMessage()]);

            throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.ep-sign-in', ['message' => trans('admin::seller-workspace.to-ship.errors.ep-no-answer')]));
        }

        $json = $response->json();

        if (! $response->successful() || ! is_array($json) || ! is_string($json['access_token'] ?? null) || $json['access_token'] === '') {
            Log::warning('EasyParcel sign-in failed', ['grant' => $params['grant_type'], 'status' => $response->status()]);

            $message = is_array($json) ? (string) ($json['error_description'] ?? $json['message'] ?? $json['error']['name'] ?? $json['error'] ?? '') : '';

            throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.ep-sign-in', ['message' => mb_substr($message ?: 'HTTP '.$response->status(), 0, 200)]));
        }

        return [
            'access_token' => $json['access_token'],
            'refresh_token' => is_string($json['refresh_token'] ?? null) && $json['refresh_token'] !== '' ? $json['refresh_token'] : null,
            'expires_at' => $this->expiry($json['expires_in'] ?? null, $json['expires_at'] ?? null),
            'refresh_expires_at' => $this->expiry($json['refresh_token_expires_in'] ?? null, $json['refresh_token_expires_at'] ?? null),
        ];
    }

    /**
     * The connected account's name, when EasyParcel gives it.
     */
    protected function accountName(string $accessToken): ?string
    {
        try {
            $response = $this->send('account/get_account_information', [], 'get', [], $accessToken);
        } catch (ConnectionException) {
            return null;
        }

        $name = $response->successful() ? $response->json('data.account.name') : null;

        return is_string($name) && $name !== '' ? mb_substr($name, 0, 150) : null;
    }

    /**
     * When a token expires, from its lifetime in seconds or its expiry time.
     */
    protected function expiry(mixed $seconds, mixed $at): mixed
    {
        if (is_numeric($seconds) && (int) $seconds > 0) {
            return now()->addSeconds((int) $seconds);
        }

        try {
            return is_string($at) && $at !== '' ? Carbon::parse($at) : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Log a failed request without its tokens.
     */
    protected function logFailure(string $path, ?Order $order, Response $response): void
    {
        Log::warning('EasyParcel request failed', [
            'path' => $path,
            'order' => $order?->increment_id,
            'status' => $response->status(),
            'body' => mb_substr($response->body(), 0, 2000),
        ]);
    }

    /**
     * A refusal naming EasyParcel's reason, and the order when there is one.
     */
    protected function refusal(?Order $order, string $message): ShipmentRefusedException
    {
        if (! $order) {
            return new ShipmentRefusedException(trans('admin::seller-workspace.manage-parcel.errors.easyparcel', [
                'message' => mb_substr($message, 0, 200),
            ]));
        }

        return new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.easyparcel', [
            'order' => $order->increment_id,
            'message' => mb_substr($message, 0, 200),
        ]));
    }

    /**
     * EasyParcel's error messages as one line.
     */
    protected function errors(mixed $errors): string
    {
        if (is_array($errors) && array_key_exists('errors', $errors)) {
            $errors = $errors['errors'];
        }

        if (is_string($errors)) {
            return $errors;
        }

        return is_array($errors) ? implode('; ', array_filter(array_map(fn ($error) => is_string($error) ? trim($error) : (is_array($error) ? (string) ($error['message'] ?? '') : ''), $errors))) : '';
    }

    /**
     * Refuse when the Developer Hub app's client ID or secret is missing.
     */
    protected function ensureCredentials(): void
    {
        foreach (['client_id' => 'MSP_EASYPARCEL_CLIENT_ID', 'client_secret' => 'MSP_EASYPARCEL_CLIENT_SECRET'] as $key => $name) {
            if (empty($this->config[$key])) {
                throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.ep-config', ['key' => $name]));
            }
        }
    }

    /**
     * Refuse when the sender address is missing or its state is not a Malaysian state.
     */
    protected function ensureSender(): void
    {
        foreach (self::SENDER_REQUIRED as $key) {
            if (empty($this->sender[$key])) {
                throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.ep-config', ['key' => 'MSP_SENDER_'.strtoupper($key)]));
            }
        }

        if (! $this->subdivision($this->sender['state'])) {
            throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.ep-config', ['key' => 'MSP_SENDER_STATE']));
        }
    }

    /**
     * The ISO 3166-2 code for a state given as the store's code, an ISO code or a name.
     */
    protected function subdivision(?string $state): ?string
    {
        $state = trim((string) $state);

        return self::SUBDIVISIONS[strtoupper($state)]
            ?? self::STATE_NAMES[mb_strtolower($state)]
            ?? (in_array(strtoupper($state), self::SUBDIVISIONS, true) ? strtoupper($state) : null);
    }

    /**
     * A Malaysian phone number without the country code or the leading zero, as EasyParcel expects it.
     */
    protected function phone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        if (str_starts_with($digits, '60') && strlen($digits) >= 11) {
            $digits = substr($digits, 2);
        }

        return ltrim($digits, '0');
    }

    /**
     * Parcel weight in kg: each item's weight, or the default item weight when a product has none. Counts the items
     * still to ship, or every item not cancelled for an extra parcel.
     */
    protected function weight(Order $order, bool $extra = false): float
    {
        $default = (float) ($this->config['default_item_weight'] ?? 0.5);

        $weight = 0.0;

        foreach ($order->items as $item) {
            $qty = max(0, $extra ? (int) $item->qty_ordered - (int) $item->qty_canceled : (int) $item->qty_to_ship);

            $weight += ((float) $item->weight > 0 ? (float) $item->weight : $default) * $qty;
        }

        return max(0.1, round($weight, 2));
    }

    /**
     * The parcel's size in cm.
     *
     * @return array{length: float, width: float, height: float}
     */
    protected function dimensions(): array
    {
        $parcel = (array) ($this->config['parcel'] ?? []);

        return [
            'length' => max(1.0, (float) ($parcel['length'] ?? 25)),
            'width' => max(1.0, (float) ($parcel['width'] ?? 20)),
            'height' => max(1.0, (float) ($parcel['height'] ?? 10)),
        ];
    }

    /**
     * Parcel value in RM.
     */
    protected function value(Order $order): float
    {
        return round((float) $order->base_sub_total, 2);
    }

    /**
     * An address as EasyParcel's two lines: the first line, then the rest.
     *
     * @return array{0: string, 1: string}
     */
    protected function addressLines(string $address): array
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $address) ?: []), fn ($line) => $line !== ''));

        return [mb_substr($lines[0] ?? '', 0, 255), mb_substr(implode(', ', array_slice($lines, 1)), 0, 255)];
    }

    /**
     * An address on one line, with its postcode, city and state.
     */
    protected function fullAddress(?string $address, ?string $postcode, ?string $city, ?string $state): string
    {
        $lines = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $address) ?: []), fn ($line) => $line !== '');

        return mb_substr(implode(', ', array_filter([...$lines, trim($postcode.' '.$city), trim((string) $state), 'Malaysia'])), 0, 500);
    }

    /**
     * An AWB number from EasyParcel, or null when it is missing or not one.
     */
    protected function awb(mixed $awb): ?string
    {
        return is_string($awb) && preg_match('/^[A-Za-z0-9-]{1,40}$/', $awb) ? strtoupper($awb) : null;
    }

    /**
     * A date and time from EasyParcel as it was sent, or null when it is not one.
     */
    protected function date(mixed $date): ?string
    {
        return is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}/', $date) ? mb_substr($date, 0, 30) : null;
    }

    /**
     * A web link from EasyParcel, or null when it is not one.
     */
    protected function link(mixed $url, int $limit = 300): ?string
    {
        return is_string($url) && preg_match('#^https://#i', $url) && strlen($url) <= $limit ? $url : null;
    }
}
