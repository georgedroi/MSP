<?php

namespace App\Support;

use App\Exceptions\ShipmentRefusedException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Webkul\Sales\Contracts\Order;

/**
 * J&T Express Malaysia order creation, used by the To ship page when the api driver is on.
 *
 * J&T gives the API document, endpoint and credentials to account holders through their key account manager. The
 * request follows J&T's usual open-API pattern: apiAccount, digest and timestamp headers and a JSON bizContent form
 * field signed with base64(md5(bizContent + private key)). It has been tested against a fake J&T only: check
 * payload(), digest() and awbFrom() against the document J&T gives, and try their sandbox, before going live.
 */
class JntClient
{
    /**
     * Settings that must be filled before J&T is called.
     */
    protected const REQUIRED = ['base_url', 'create_order_path', 'api_account', 'private_key', 'customer_code'];

    /**
     * The J&T settings in use.
     */
    protected array $config;

    /**
     * Create a client with the given settings, or the ones in config/manpleasure-jnt.php.
     */
    public function __construct(?array $config = null)
    {
        $this->config = $config ?? (array) config('manpleasure-jnt');
    }

    /**
     * Whether AWBs are generated through the J&T API rather than typed by hand.
     */
    public function enabled(): bool
    {
        return ($this->config['driver'] ?? 'manual') === 'api';
    }

    /**
     * Create the J&T consignment for an order and give back its AWB number.
     */
    public function createOrder(Order $order): string
    {
        foreach (self::REQUIRED as $key) {
            if (empty($this->config[$key])) {
                throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.jnt-config', ['key' => $key]));
            }
        }

        $bizContent = json_encode($this->payload($order), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $response = Http::timeout($this->config['timeout'] ?? 20)
            ->asForm()
            ->withHeaders([
                'apiAccount' => $this->config['api_account'],
                'digest' => $this->digest($bizContent),
                'timestamp' => (string) (int) round(microtime(true) * 1000),
            ])
            ->post(rtrim($this->config['base_url'], '/').'/'.ltrim($this->config['create_order_path'], '/'), ['bizContent' => $bizContent]);

        $json = $response->json() ?? [];

        $awb = $this->awbFrom(is_array($json) ? $json : []);

        if (! $response->successful() || ! $awb) {
            Log::warning('J&T order creation failed', [
                'order' => $order->increment_id,
                'status' => $response->status(),
                'body' => mb_substr($response->body(), 0, 2000),
            ]);

            throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.jnt', [
                'order' => $order->increment_id,
                'message' => mb_substr((string) ($json['msg'] ?? $json['message'] ?? 'HTTP '.$response->status()), 0, 200),
            ]));
        }

        return strtoupper($awb);
    }

    /**
     * The consignment J&T is asked to create, with the neutral parcel description instead of product names.
     */
    protected function payload(Order $order): array
    {
        $address = $order->shipping_address;

        $sender = $this->config['sender'] ?? [];

        $weight = 0;

        $quantity = 0;

        foreach ($order->items as $item) {
            $weight += (float) $item->weight * (int) $item->qty_to_ship;

            $quantity += (int) $item->qty_to_ship;
        }

        return [
            'customerCode' => $this->config['customer_code'],
            'password' => $this->config['customer_password'] ?? null,
            'txlogisticId' => ParcelReference::for($order),
            'serviceType' => $this->config['service_type'] ?? 'EZ',
            'sender' => [
                'name' => $sender['name'] ?? null,
                'mobile' => $sender['phone'] ?? null,
                'address' => $sender['address'] ?? null,
                'postCode' => $sender['postcode'] ?? null,
                'city' => $sender['city'] ?? null,
                'prov' => $sender['state'] ?? null,
                'countryCode' => 'MYS',
            ],
            'receiver' => [
                'name' => trim($address?->first_name.' '.$address?->last_name),
                'mobile' => $address?->phone,
                'address' => trim(str_replace(["\r\n", "\r", "\n"], ', ', (string) $address?->address)),
                'postCode' => $address?->postcode,
                'city' => $address?->city,
                'prov' => $address?->state,
                'countryCode' => 'MYS',
            ],
            'goodsName' => $this->config['parcel_description'] ?? 'Personal care items',
            'totalQuantity' => max(1, $quantity),
            'weight' => max(0.1, round($weight, 2)),
            'itemsValue' => round((float) $order->base_grand_total, 2),
            'remark' => '',
        ];
    }

    /**
     * J&T's request signature.
     */
    protected function digest(string $bizContent): string
    {
        return base64_encode(md5($bizContent.$this->config['private_key'], true));
    }

    /**
     * The AWB number in J&T's answer.
     */
    protected function awbFrom(array $json): ?string
    {
        $awb = data_get($json, 'data.billCode') ?? data_get($json, 'data.awb_no') ?? data_get($json, 'data.0.billCode');

        return is_string($awb) && preg_match('/^[A-Za-z0-9-]{1,40}$/', $awb) ? $awb : null;
    }
}
