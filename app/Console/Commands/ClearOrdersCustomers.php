<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Webkul\Customer\Repositories\CustomerRepository;
use Webkul\Payment\Repositories\PaymentReceiptRepository;
use Webkul\Sales\Repositories\InvoiceRepository;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Sales\Repositories\RefundRepository;
use Webkul\Sales\Repositories\ShipmentRepository;

/**
 * Launch cleanup: delete every order and every customer, and keep products, categories, admin and staff
 * accounts, promotions and all configuration. Order items, addresses, payments, comments, invoices,
 * shipments, refunds and returns go with their order through the database's cascades; addresses, carts,
 * wishlists and notes go with their customer. Payment slip rows have no foreign key, so they are deleted
 * here, and the stored slip, AWB and profile picture files are removed after the rows. When the tables are
 * empty afterwards their id counters restart at 1, because order and invoice numbers follow the last id.
 * Without --force it only reports what would be deleted.
 */
class ClearOrdersCustomers extends Command
{
    /**
     * Tables whose id counter restarts at 1 once they are empty.
     */
    protected const RESTART_TABLES = ['orders', 'invoices', 'shipments', 'refunds', 'customers', 'payment_receipts'];

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'manpleasure:clear-orders-customers {--force : Delete instead of only reporting}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete all orders and customers, keeping products, staff and configuration';

    /**
     * Execute the console command.
     */
    public function handle(
        OrderRepository $orderRepository,
        CustomerRepository $customerRepository,
        PaymentReceiptRepository $paymentReceiptRepository,
        InvoiceRepository $invoiceRepository,
        ShipmentRepository $shipmentRepository,
        RefundRepository $refundRepository
    ): int {
        $orders = $orderRepository->skipCache()->all(['id', 'workflow_awb_path']);

        $customers = $customerRepository->skipCache()->all();

        $receipts = $paymentReceiptRepository->skipCache()->all(['id', 'receipt_path']);

        $this->table(['What', 'Rows'], [
            ['Orders', $orders->count()],
            ['Invoices', $invoiceRepository->skipCache()->count()],
            ['Shipments', $shipmentRepository->skipCache()->count()],
            ['Refunds', $refundRepository->skipCache()->count()],
            ['Payment slips', $receipts->count()],
            ['Customers', $customers->count()],
        ]);

        if (! $this->option('force')) {
            $this->warn('Nothing was deleted. Run again with --force to delete the rows above.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($orders, $customers, $receipts, $orderRepository, $customerRepository, $paymentReceiptRepository) {
            foreach ($receipts as $receipt) {
                $paymentReceiptRepository->delete($receipt->id);
            }

            foreach ($orders as $order) {
                if (! $orderRepository->delete($order->id)) {
                    throw new RuntimeException("Order {$order->id} could not be deleted.");
                }
            }

            foreach ($customers as $customer) {
                Event::dispatch('customer.delete.before', $customer);

                if (! $customerRepository->delete($customer->id)) {
                    throw new RuntimeException("Customer {$customer->id} could not be deleted.");
                }

                Event::dispatch('customer.delete.after', $customer);
            }
        });

        $files = $receipts->pluck('receipt_path')->merge($orders->pluck('workflow_awb_path'))->filter()->all();

        Storage::disk('local')->delete($files);

        foreach ($customers as $customer) {
            Storage::deleteDirectory('customer/'.$customer->id);
        }

        $this->restartCounters($orderRepository);

        $this->info('Deleted '.$orders->count().' orders, '.$customers->count().' customers and '.count($files).' stored files.');

        return self::SUCCESS;
    }

    /**
     * Restart the id counter of each emptied table, so the next order and invoice are number 1. MySQL
     * commits any open transaction on ALTER TABLE, so this is skipped while one is open.
     */
    protected function restartCounters(OrderRepository $orderRepository): void
    {
        $connection = $orderRepository->getModel()->getConnection();

        if ($connection->transactionLevel() > 0) {
            return;
        }

        foreach (self::RESTART_TABLES as $table) {
            if (! $connection->table($table)->exists()) {
                $connection->statement('ALTER TABLE '.$connection->getTablePrefix().$table.' AUTO_INCREMENT = 1');
            }
        }
    }
}
