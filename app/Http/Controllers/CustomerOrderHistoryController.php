<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerOrderHistoryController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');

        if ($status !== null && ! in_array($status, Order::ORDER_STATUSES, true)) {
            throw ValidationException::withMessages([
                'status' => 'Status pesanan tidak valid.',
            ]);
        }

        $orders = Order::query()
            ->where('user_id', $request->user()->id)
            ->with(['vendor', 'items.foodListing'])
            ->when($status, fn ($query) => $query->where('order_status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('orders.index', [
            'orders' => $orders,
            'selectedStatus' => $status,
            'orderStatuses' => Order::ORDER_STATUSES,
            'orderStatusLabels' => [
                'pending' => 'Menunggu Konfirmasi',
                'confirmed' => 'Dikonfirmasi',
                'completed' => 'Selesai',
                'cancelled' => 'Dibatalkan',
            ],
            'paymentStatusLabels' => [
                'unpaid' => 'Belum Dibayar',
                'paid' => 'Sudah Dibayar',
            ],
        ]);
    }
}
