<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DonationClaim;
use App\Models\Order;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TransactionMonitoringController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);
        $transactions = $this->transactions($filters);
        $page = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 10;
        $paginator = new LengthAwarePaginator(
            $transactions->forPage($page, $perPage)->values(),
            $transactions->count(),
            $perPage,
            $page,
            [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'query' => $request->query(),
            ],
        );

        return view('admin.transactions.index', [
            'transactions' => $paginator,
            'selectedType' => $filters['type'],
            'selectedStatus' => $filters['status'],
            'typeLabels' => [
                'all' => 'Semua transaksi',
                'order' => 'Special Discount',
                'donation' => 'Donasi',
            ],
            'statusOptions' => $this->statusOptions($filters['type']),
            'orderStatusLabels' => Order::ORDER_STATUS_LABELS,
            'claimStatusLabels' => array_map(
                static fn (array $meta): string => $meta['label'],
                DonationClaim::STATUS_META,
            ),
        ]);
    }

    public function show(string $type, int $transaction): View
    {
        abort_unless(in_array($type, ['order', 'donation'], true), 404);

        if ($type === 'order') {
            return view('admin.transactions.show', [
                'type' => $type,
                'order' => Order::query()
                    ->with(['customer', 'vendor', 'items.foodListing'])
                    ->findOrFail($transaction),
                'claim' => null,
            ]);
        }

        return view('admin.transactions.show', [
            'type' => $type,
            'order' => null,
            'claim' => DonationClaim::query()
                ->with(['user', 'foodListing.user'])
                ->findOrFail($transaction),
        ]);
    }

    private function validatedFilters(Request $request): array
    {
        $type = $request->query('type', 'all');
        $status = $request->query('status');
        $errors = [];

        if (! in_array($type, ['all', 'order', 'donation'], true)) {
            $errors['type'] = 'Jenis transaksi tidak valid.';
        }
        if ($status !== null && ! in_array($status, $this->statusOptions($type), true)) {
            $errors['status'] = 'Status transaksi tidak valid untuk jenis yang dipilih.';
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return compact('type', 'status');
    }

    private function statusOptions(string $type): array
    {
        return match ($type) {
            'order' => Order::ORDER_STATUSES,
            'donation' => DonationClaim::STATUSES,
            default => array_values(array_unique([...Order::ORDER_STATUSES, ...DonationClaim::STATUSES])),
        };
    }

    private function transactions(array $filters): Collection
    {
        $transactions = collect();
        $includeOrders = in_array($filters['type'], ['all', 'order'], true)
            && ($filters['status'] === null || in_array($filters['status'], Order::ORDER_STATUSES, true));
        $includeClaims = in_array($filters['type'], ['all', 'donation'], true)
            && ($filters['status'] === null || in_array($filters['status'], DonationClaim::STATUSES, true));

        if ($includeOrders) {
            $orders = Order::query()
                ->when($filters['status'] && in_array($filters['status'], Order::ORDER_STATUSES, true), fn ($query) => $query->where('order_status', $filters['status']))
                ->with(['items.foodListing', 'vendor', 'customer'])
                ->latest()
                ->get();

            $transactions = $transactions->concat($orders->map(fn (Order $order): array => [
                'type' => 'order',
                'id' => $order->id,
                'reference' => $order->order_code,
                'title' => $order->items->first()?->food_name_snapshot
                    ?: ($order->items->first()?->foodListing?->name ?? 'Order Special Discount'),
                'owner' => $order->vendor_name_snapshot ?: ($order->vendor?->name ?? 'Vendor tidak tersedia'),
                'counterparty' => $order->customer?->name ?? 'Customer tidak tersedia',
                'status' => $order->order_status,
                'status_label' => Order::ORDER_STATUS_LABELS[$order->order_status] ?? ucfirst($order->order_status),
                'payment' => Order::PAYMENT_STATUS_LABELS[$order->payment_status] ?? ucfirst($order->payment_status),
                'amount' => (float) $order->total_price,
                'quantity' => $order->items->sum('quantity'),
                'created_at' => $order->created_at,
            ]));
        }

        if ($includeClaims) {
            $claims = DonationClaim::query()
                ->when($filters['status'] && in_array($filters['status'], DonationClaim::STATUSES, true), fn ($query) => $query->where('status', $filters['status']))
                ->with(['foodListing.user', 'user'])
                ->latest('claimed_at')
                ->get();

            $transactions = $transactions->concat($claims->map(fn (DonationClaim $claim): array => [
                'type' => 'donation',
                'id' => $claim->id,
                'reference' => $claim->referenceCode(),
                'title' => $claim->food_name_snapshot ?: ($claim->foodListing?->name ?? 'Klaim Donasi'),
                'owner' => $claim->vendor_name_snapshot ?: ($claim->foodListing?->user?->name ?? 'Vendor tidak tersedia'),
                'counterparty' => $claim->user?->name ?? 'Relawan tidak tersedia',
                'status' => $claim->status,
                'status_label' => DonationClaim::statusMeta($claim->status)['label'],
                'payment' => null,
                'amount' => null,
                'quantity' => $claim->quantity,
                'created_at' => $claim->claimed_at,
            ]));
        }

        return $transactions
            ->sortByDesc(fn (array $transaction) => $transaction['created_at']?->getTimestamp() ?? 0)
            ->values();
    }
}
