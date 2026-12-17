<?php

namespace App\Http\Controllers;

use App\Models\DonationClaim;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VendorTransactionController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);
        $transactions = $this->transactionsForVendor($request->user()->id, $filters);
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

        return view('vendor.transactions.index', [
            'transactions' => $paginator,
            'selectedType' => $filters['type'],
            'selectedStatus' => $filters['status'],
            'typeLabels' => [
                'all' => 'Semua transaksi',
                'order' => 'Special Discount',
                'donation' => 'Donasi',
            ],
            'statusOptions' => $this->statusOptions($filters['type']),
        ]);
    }

    public function show(Request $request, string $type, int $transaction): View
    {
        abort_unless(in_array($type, ['order', 'donation'], true), 404);

        if ($type === 'order') {
            $order = Order::query()
                ->whereKey($transaction)
                ->with(['customer', 'vendor', 'items.foodListing'])
                ->firstOrFail();
            abort_unless($order->vendor_id === $request->user()->id, 403);

            return view('vendor.transactions.show', [
                'type' => $type,
                'order' => $order,
                'claim' => null,
            ]);
        }

        $claim = DonationClaim::query()
            ->whereKey($transaction)
            ->with(['user', 'foodListing.user'])
            ->firstOrFail();
        abort_unless($claim->foodListing?->user_id === $request->user()->id, 403);

        return view('vendor.transactions.show', [
            'type' => $type,
            'order' => null,
            'claim' => $claim,
        ]);
    }

    private function validatedFilters(Request $request): array
    {
        $type = $request->query('type', 'all');
        $status = $request->query('status');
        $validTypes = ['all', 'order', 'donation'];
        $validStatuses = $this->statusOptions($type);

        $errors = [];
        if (! in_array($type, $validTypes, true)) {
            $errors['type'] = 'Jenis transaksi tidak valid.';
        }
        if ($status !== null && ! in_array($status, $validStatuses, true)) {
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

    private function transactionsForVendor(int $vendorId, array $filters): Collection
    {
        $transactions = collect();

        $includeOrders = in_array($filters['type'], ['all', 'order'], true)
            && ($filters['status'] === null || in_array($filters['status'], Order::ORDER_STATUSES, true));
        $includeClaims = in_array($filters['type'], ['all', 'donation'], true)
            && ($filters['status'] === null || in_array($filters['status'], DonationClaim::STATUSES, true));

        if ($includeOrders) {
            $orders = Order::query()
                ->where('vendor_id', $vendorId)
                ->when($filters['status'] && in_array($filters['status'], Order::ORDER_STATUSES, true), fn ($query) => $query->where('order_status', $filters['status']))
                ->with(['items.foodListing', 'vendor'])
                ->latest()
                ->get();

            $transactions = $transactions->concat($orders->map(fn (Order $order): array => [
                'type' => 'order',
                'id' => $order->id,
                'reference' => $order->order_code,
                'title' => $order->items->first()?->food_name_snapshot
                    ?: ($order->items->first()?->foodListing?->name ?? 'Order Special Discount'),
                'status' => $order->order_status,
                'status_label' => $this->orderStatusLabel($order->order_status),
                'payment_label' => $this->paymentStatusLabel($order->payment_status),
                'amount' => (float) $order->total_price,
                'item_count' => $order->items->count(),
                'created_at' => $order->created_at,
            ]));
        }

        if ($includeClaims) {
            $claims = DonationClaim::query()
                ->when($filters['status'] && in_array($filters['status'], DonationClaim::STATUSES, true), fn ($query) => $query->where('status', $filters['status']))
                ->whereHas('foodListing', fn ($listing) => $listing->where('user_id', $vendorId))
                ->with(['foodListing', 'user'])
                ->latest('claimed_at')
                ->get();

            $transactions = $transactions->concat($claims->map(fn (DonationClaim $claim): array => [
                'type' => 'donation',
                'id' => $claim->id,
                'reference' => '#CLAIM-' . str_pad((string) $claim->id, 5, '0', STR_PAD_LEFT),
                'title' => $claim->food_name_snapshot ?: ($claim->foodListing?->name ?? 'Klaim Donasi'),
                'status' => $claim->status,
                'status_label' => $this->claimStatusLabel($claim->status),
                'payment_label' => null,
                'amount' => null,
                'item_count' => $claim->quantity,
                'created_at' => $claim->claimed_at,
            ]));
        }

        return $transactions
            ->sortByDesc(fn (array $transaction) => $transaction['created_at']?->getTimestamp() ?? 0)
            ->values();
    }

    private function orderStatusLabel(string $status): string
    {
        return [
            'pending' => 'Menunggu Konfirmasi',
            'confirmed' => 'Dikonfirmasi',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ][$status] ?? ucfirst($status);
    }

    private function claimStatusLabel(string $status): string
    {
        return [
            'claimed' => 'Diklaim',
            'picked_up' => 'Sudah Diambil',
            'distributed' => 'Sudah Disalurkan',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ][$status] ?? ucfirst($status);
    }

    private function paymentStatusLabel(string $status): string
    {
        return [
            'unpaid' => 'Belum Dibayar',
            'paid' => 'Sudah Dibayar',
        ][$status] ?? ucfirst($status);
    }
}
