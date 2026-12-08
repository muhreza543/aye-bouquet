<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CashTransaction;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $search = $request->query('cari');

        $query = Order::with(['items.product', 'florist'])->latest('pickup_or_delivery_date');

        if ($status && $status !== 'semua') {
            $query->where('status', $status);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('customer_phone', 'like', "%{$search}%");
            });
        }

        $orders = $query->paginate(15);
        $products = Product::where('status', '!=', 'habis')->get();
        $florists = User::whereIn('role', ['owner', 'karyawan'])->where('is_active', true)->get();

        // Status counts for tab badges
        $counts = [
            'semua' => Order::count(),
            'menunggu_pembayaran' => Order::where('status', 'menunggu_pembayaran')->count(),
            'diproses' => Order::where('status', 'diproses')->count(),
            'siap_diambil' => Order::where('status', 'siap_diambil')->count(),
            'selesai' => Order::where('status', 'selesai')->count(),
            'dibatalkan' => Order::where('status', 'dibatalkan')->count(),
        ];

        return view('admin.orders.index', compact('orders', 'products', 'florists', 'status', 'search', 'counts'));
    }

    public function store(Request $request)
    {
        $nowWib = Carbon::now('Asia/Jakarta');
        $todayWib = $nowWib->toDateString();

        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|max:50',
            'customer_address' => 'nullable|string',
            'delivery_method' => 'required|in:pickup,delivery',
            'pickup_or_delivery_date' => 'required|date|after_or_equal:' . $todayWib,
            'pickup_time' => 'nullable|string|max:20',
            'greeting_card' => 'nullable|string',
            'notes' => 'nullable|string',
            'status' => 'required|in:menunggu_pembayaran,diproses,siap_diambil,selesai,dibatalkan',
            'payment_status' => 'required|in:belum_lunas,dp,lunas',
            'total_amount' => 'required|numeric|min:0',
            'dp_amount' => 'nullable|numeric|min:0',
            'payment_method' => 'required|string',
            'bank_name' => 'nullable|string',
            'transfer_proof' => 'nullable|image|max:4096',
            'assigned_florist_id' => 'nullable|exists:users,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.product_name' => 'required|string',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.variation_notes' => 'nullable|string',
        ]);

        // Normalize optional pickup_time: default to 'fleksibel' when left empty
        $pickupTime = trim((string) ($validated['pickup_time'] ?? ''));
        if ($pickupTime === '') {
            $pickupTime = 'fleksibel';
        }

        // Realtime pickup time guard: for today's orders, disallow past or current times (hour & minute)
        $pickupDate = Carbon::parse($validated['pickup_or_delivery_date'], 'Asia/Jakarta')->toDateString();
        if ($pickupTime !== 'fleksibel' && $pickupDate === $todayWib) {
            if (preg_match('/^(\d{1,2}):(\d{2})/', $pickupTime, $matches)) {
                $selectedTime = Carbon::createFromFormat(
                    'Y-m-d H:i',
                    sprintf('%s %02d:%02d', $pickupDate, (int) $matches[1], (int) $matches[2]),
                    'Asia/Jakarta'
                );
                if ($selectedTime->lte($nowWib)) {
                    return back()
                        ->withInput()
                        ->withErrors([
                            'pickup_time' => "Jam pengambilan untuk hari ini harus setelah pukul {$nowWib->format('H:i')} WIB.",
                        ]);
                }
            }
        }

        // Generate Order Number: AYE-YYYYMM-XXX
        $prefix = 'AYE-' . $nowWib->format('Ym') . '-';
        $latestOrder = Order::where('order_number', 'like', $prefix . '%')->latest('id')->first();
        $nextNumber = 1;
        if ($latestOrder) {
            $lastSeq = (int) str_replace($prefix, '', $latestOrder->order_number);
            $nextNumber = $lastSeq + 1;
        }
        $orderNumber = $prefix . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);

        $proofPath = null;
        if ($request->hasFile('transfer_proof')) {
            $uploaded = $request->file('transfer_proof')->store('transfers', 'public');
            $proofPath = '/storage/' . $uploaded;
        }

        $order = Order::create([
            'order_number' => $orderNumber,
            'customer_name' => $validated['customer_name'],
            'customer_phone' => $validated['customer_phone'],
            'customer_address' => $validated['customer_address'] ?? null,
            'delivery_method' => $validated['delivery_method'],
            'order_date' => $nowWib->toDateString(),
            'pickup_or_delivery_date' => $validated['pickup_or_delivery_date'],
            'pickup_time' => $pickupTime,
            'greeting_card' => $validated['greeting_card'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'status' => $validated['status'],
            'payment_status' => $validated['payment_status'],
            'total_amount' => $validated['total_amount'],
            'dp_amount' => $validated['dp_amount'] ?? 0,
            'payment_method' => $validated['payment_method'],
            'bank_name' => $validated['payment_method'] === 'transfer_bank' ? ($validated['bank_name'] ?? null) : null,
            'transfer_proof' => $proofPath,
            'assigned_florist_id' => $validated['assigned_florist_id'] ?? null,
        ]);

        foreach ($validated['items'] as $item) {
            $subtotal = $item['price'] * $item['quantity'];
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $item['product_id'] ?? null,
                'product_name' => $item['product_name'],
                'price' => $item['price'],
                'quantity' => $item['quantity'],
                'subtotal' => $subtotal,
                'variation_notes' => $item['variation_notes'] ?? null,
            ]);
        }

        // Auto record cash in if DP or Lunas
        $paidAmount = 0;
        if ($order->payment_status === 'lunas') {
            $paidAmount = $order->total_amount;
        } elseif ($order->payment_status === 'dp') {
            $paidAmount = $order->dp_amount;
        }

        if ($paidAmount > 0) {
            $channel = strtolower($order->payment_method);
            if (!in_array($channel, ['transfer_bank', 'bca', 'qris', 'cash'])) {
                $channel = 'transfer_bank';
            }
            CashTransaction::create([
                'transaction_date' => $nowWib->toDateString(),
                'type' => 'in',
                'category' => $order->payment_status === 'lunas' ? 'Pelunasan Pesanan' : 'DP Pesanan',
                'amount' => $paidAmount,
                'payment_channel' => $channel,
                'bank_name' => $order->bank_name,
                'transfer_proof' => $order->transfer_proof,
                'description' => 'Pembayaran ' . ($order->payment_status === 'lunas' ? 'Lunas' : 'DP') . ' - ' . $order->customer_name . ' (' . $order->order_number . ')' . ($order->bank_name ? " via Bank {$order->bank_name}" : ''),
                'reference_number' => strtoupper($channel) . '-' . time(),
                'order_id' => $order->id,
            ]);
        }

        return redirect()->route('admin.orders.index')->with('success', "Pesanan {$order->order_number} berhasil dicatat!");
    }

    public function update(Request $request, $id)
    {
        $order = Order::findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|in:menunggu_pembayaran,diproses,siap_diambil,selesai,dibatalkan',
            'payment_status' => 'required|in:belum_lunas,dp,lunas',
            'dp_amount' => 'nullable|numeric|min:0',
            'payment_method' => 'nullable|string',
            'bank_name' => 'nullable|string',
            'transfer_proof' => 'nullable|image|max:4096',
            'assigned_florist_id' => 'nullable|exists:users,id',
            'notes' => 'nullable|string',
            'pickup_or_delivery_date' => 'nullable|date',
            'pickup_time' => 'nullable|string',
        ]);

        if ($request->hasFile('transfer_proof')) {
            $uploaded = $request->file('transfer_proof')->store('transfers', 'public');
            $validated['transfer_proof'] = '/storage/' . $uploaded;
        }

        if (isset($validated['payment_method']) && !in_array($validated['payment_method'], ['transfer_bank', 'bca'])) {
            $validated['bank_name'] = null;
        }

        if (array_key_exists('pickup_time', $validated)) {
            $pickupTime = trim((string) ($validated['pickup_time'] ?? ''));
            $validated['pickup_time'] = $pickupTime !== '' ? $pickupTime : 'fleksibel';
        }

        $nowWib = Carbon::now('Asia/Jakarta');
        $todayWib = $nowWib->toDateString();

        $effectiveDate = !empty($validated['pickup_or_delivery_date'])
            ? Carbon::parse($validated['pickup_or_delivery_date'], 'Asia/Jakarta')->toDateString()
            : ($order->pickup_or_delivery_date ? $order->pickup_or_delivery_date->toDateString() : $todayWib);

        $originalDate = $order->pickup_or_delivery_date ? $order->pickup_or_delivery_date->toDateString() : null;
        if (!empty($validated['pickup_or_delivery_date']) && $effectiveDate !== $originalDate && $effectiveDate < $todayWib) {
            return back()
                ->withInput()
                ->withErrors([
                    'pickup_or_delivery_date' => 'Tanggal pengambilan tidak boleh memilih tanggal yang sudah lewat.',
                ]);
        }

        $effectiveTime = $validated['pickup_time'] ?? $order->pickup_time;
        if (
            array_key_exists('pickup_time', $validated)
            && $effectiveTime
            && strtolower(trim($effectiveTime)) !== 'fleksibel'
            && $effectiveDate === $todayWib
            && ($effectiveTime !== $order->pickup_time || $effectiveDate !== $originalDate)
        ) {
            if (preg_match('/^(\d{1,2}):(\d{2})/', trim($effectiveTime), $matches)) {
                $selectedTime = Carbon::createFromFormat(
                    'Y-m-d H:i',
                    sprintf('%s %02d:%02d', $effectiveDate, (int) $matches[1], (int) $matches[2]),
                    'Asia/Jakarta'
                );
                if ($selectedTime->lte($nowWib)) {
                    return back()
                        ->withInput()
                        ->withErrors([
                            'pickup_time' => "Jam pengambilan untuk hari ini harus setelah pukul {$nowWib->format('H:i')} WIB.",
                        ]);
                }
            }
        }

        $prevPaymentStatus = $order->payment_status;
        $order->update($validated);

        // If newly marked as lunas from DP or Belum Lunas, record the remaining cash in
        if ($prevPaymentStatus !== 'lunas' && $order->payment_status === 'lunas') {
            $remaining = $order->total_amount - ($prevPaymentStatus === 'dp' ? $order->dp_amount : 0);
            if ($remaining > 0) {
                $channel = strtolower($order->payment_method ?: 'transfer_bank');
                if (!in_array($channel, ['transfer_bank', 'bca', 'qris', 'cash'])) {
                    $channel = 'transfer_bank';
                }
                $bankName = in_array($channel, ['transfer_bank', 'bca']) ? $order->bank_name : null;
                CashTransaction::create([
                    'transaction_date' => Carbon::now('Asia/Jakarta')->toDateString(),
                    'type' => 'in',
                    'category' => 'Pelunasan Pesanan',
                    'amount' => $remaining,
                    'payment_channel' => $channel,
                    'bank_name' => $bankName,
                    'transfer_proof' => $order->transfer_proof,
                    'description' => 'Pelunasan sisa pesanan - ' . $order->customer_name . ' (' . $order->order_number . ')' . ($bankName ? " via Bank {$bankName}" : ''),
                    'reference_number' => strtoupper($channel) . '-LUNAS-' . time(),
                    'order_id' => $order->id,
                ]);
            }
        }

        return back()->with('success', "Status pesanan {$order->order_number} berhasil diperbarui.");
    }

    public function destroy($id)
    {
        $order = Order::findOrFail($id);
        CashTransaction::where('order_id', $order->id)->delete();
        $order->delete();

        return back()->with('success', "Pesanan {$order->order_number} berhasil dihapus.");
    }

    public function invoice($id)
    {
        $order = Order::with(['items.product', 'florist'])->findOrFail($id);
        return view('admin.orders.invoice', compact('order'));
    }
}
