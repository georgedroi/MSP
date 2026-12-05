<?php

namespace Webkul\Payment\Payment;

use Illuminate\Support\Facades\Storage;

/**
 * Touch 'n Go eWallet, paid by hand for now: the customer scans the store's TnG QR in the TnG app, pays, and
 * uploads the receipt, which the owner verifies, as with manual DuitNow QR. An online gateway replaces this later.
 */
class TnGeWallet extends Payment
{
    /**
     * Payment method code.
     *
     * @var string
     */
    protected $code = 'tngewallet';

    /**
     * Offer the method only when it is switched on and a TnG QR image is saved.
     */
    public function isAvailable(): bool
    {
        return (bool) $this->getConfigData('active')
            && trim((string) $this->getConfigData('qr_image')) !== '';
    }

    /**
     * No redirect: the customer pays in the TnG app.
     *
     * @return string|null
     */
    public function getRedirectUrl() {}

    /**
     * Returns the TnG account details and instructions as a single title and value pair.
     *
     * @return array
     */
    public function getAdditionalDetails()
    {
        $lines = [];

        $fields = [
            'payment::app.account-name' => $this->getConfigData('account_name'),
            'payment::app.tng-number' => $this->getConfigData('account_number'),
        ];

        foreach ($fields as $label => $value) {
            if ($value = trim((string) $value)) {
                $lines[] = trans($label).': '.$value;
            }
        }

        if ($instructions = $this->getConfigData('instructions')) {
            $lines[] = $instructions;
        }

        if (empty($lines)) {
            return [];
        }

        return [
            'title' => trans('payment::app.tngewallet-details'),
            'value' => implode("\n", $lines),
        ];
    }

    /**
     * Get the TnG QR image.
     */
    public function getQrImage(): ?string
    {
        $url = $this->getConfigData('qr_image');

        return $url ? Storage::url($url) : null;
    }

    /**
     * Get payment method image.
     *
     * @return string
     */
    public function getImage()
    {
        $url = $this->getConfigData('image');

        return $url ? Storage::url($url) : bagisto_asset('images/money-transfer.png', 'shop');
    }
}
