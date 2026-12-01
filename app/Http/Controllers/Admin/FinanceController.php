<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bank;
use App\Models\CashTransaction;
use Carbon\Carbon;
use Illuminate\Http\Request;

class FinanceController extends Controller
{
    public function index(Request $request)
    {
        $channel = $request->query('channel');
        $type = $request->query('type');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        $query = CashTransaction::with('order')->latest('transaction_date');

        if ($channel && $channel !== 'semua') {
            if ($channel === 'transfer_bank' || $channel === 'bank' || $channel === 'bca') {
                $query->whereIn('payment_channel', ['transfer_bank', 'bca']);
            } else {
                $query->where('payment_channel', $channel);
            }
        }

        if ($type && $type !== 'semua') {
            $query->where('type', $type);
        }

        if ($startDate) {
            $query->whereDate('transaction_date', '>=', $startDate);
        }
        if ($endDate) {
            $query->whereDate('transaction_date', '<=', $endDate);
        }

        $transactions = $query->paginate(20);

        // Overall calculations
        $totalIn = CashTransaction::where('type', 'in')->sum('amount');
        $totalOut = CashTransaction::where('type', 'out')->sum('amount');
        $netProfit = $totalIn - $totalOut;
        $profitMargin = $totalIn > 0 ? round(($netProfit / $totalIn) * 100, 1) : 0;

        // Channel breakdown (QRIS, Bank, Kas Tunai strictly isolated by payment_channel)
        $bankIn = CashTransaction::whereIn('payment_channel', ['transfer_bank', 'bca'])->where('type', 'in')->sum('amount');
        $bankOut = CashTransaction::whereIn('payment_channel', ['transfer_bank', 'bca'])->where('type', 'out')->sum('amount');
        $bankBalance = $bankIn - $bankOut;
        $bcaBalance = $bankBalance; // alias

        $qrisIn = CashTransaction::where('payment_channel', 'qris')->where('type', 'in')->sum('amount');
        $qrisOut = CashTransaction::where('payment_channel', 'qris')->where('type', 'out')->sum('amount');
        $qrisBalance = $qrisIn - $qrisOut;

        $cashIn = CashTransaction::where('payment_channel', 'cash')->where('type', 'in')->sum('amount');
        $cashOut = CashTransaction::where('payment_channel', 'cash')->where('type', 'out')->sum('amount');
        $cashBalance = $cashIn - $cashOut;

        // Bank Breakdown (strictly Transfer Bank channel only)
        $banks = Bank::orderBy('id')->get();
        $bankBreakdown = [];
        foreach ($banks as $b) {
            $bankBreakdown[$b->name] = $this->sumBankChannel($b, 'in') - $this->sumBankChannel($b, 'out');
        }

        return view('admin.finance.index', compact(
            'transactions',
            'totalIn',
            'totalOut',
            'netProfit',
            'profitMargin',
            'bankBalance',
            'bcaBalance',
            'qrisBalance',
            'cashBalance',
            'banks',
            'bankBreakdown',
            'channel',
            'type',
            'startDate',
            'endDate'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'transaction_date' => 'required|date',
            'type' => 'required|in:in,out',
            'category' => 'required|string|max:100',
            'amount' => 'required|numeric|min:0',
            'payment_channel' => 'required|in:transfer_bank,bca,qris,cash',
            'bank_name' => 'nullable|string|max:50',
            'transfer_proof' => 'nullable|image|max:4096',
            'description' => 'required|string|max:255',
            'reference_number' => 'nullable|string|max:100',
        ]);

        if (!in_array($validated['payment_channel'], ['transfer_bank', 'bca'])) {
            $validated['bank_name'] = null;
        }

        if ($request->hasFile('transfer_proof')) {
            $uploaded = $request->file('transfer_proof')->store('finance', 'public');
            $validated['transfer_proof'] = '/storage/' . $uploaded;
        }

        CashTransaction::create($validated);

        return back()->with('success', 'Transaksi kas berhasil dicatat!');
    }

    private function sumBankChannel(Bank $bank, string $type): int
    {
        return (int) CashTransaction::whereIn('payment_channel', ['transfer_bank', 'bca'])
            ->where('type', $type)
            ->where(function ($q) use ($bank) {
                $q->where('bank_name', $bank->name)
                  ->orWhere('bank_name', $bank->code)
                  ->orWhere(function ($sub) use ($bank) {
                      if ($bank->code === 'BCA') {
                          $sub->whereNull('bank_name');
                      }
                  });
            })
            ->sum('amount');
    }

    public function destroy($id)
    {
        $transaction = CashTransaction::findOrFail($id);
        $transaction->delete();

        return back()->with('success', 'Catatan transaksi kas berhasil dihapus.');
    }

    public function storeBank(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'account_number' => 'nullable|string|max:50',
            'account_holder' => 'nullable|string|max:100',
        ]);

        $code = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $validated['name']));

        Bank::create([
            'name' => $validated['name'],
            'code' => $code,
            'account_number' => $validated['account_number'] ?? null,
            'account_holder' => $validated['account_holder'] ?? 'AYE Bouquet & Gift Pati',
            'is_active' => true,
        ]);

        return back()->with('success', 'Bank ' . $validated['name'] . ' berhasil ditambahkan untuk opsi transfer!');
    }

    public function destroyBank($id)
    {
        $bank = Bank::findOrFail($id);
        $bankName = $bank->name;
        $bank->delete();

        return back()->with('success', 'Bank ' . $bankName . ' berhasil dihapus.');
    }
}
