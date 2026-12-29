<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\PaymentTransaction;
use App\Models\Tenant;
use Illuminate\Http\Request;

class OwnerTransactionController extends Controller
{
    /**
     * Display gateway payment transactions and handshake audit ledger.
     */
    public function index(Request $request)
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'tenant_id' => ['nullable', 'integer', 'exists:tenants,id'],
            'gateway' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'in:initiated,pending,successful,failed,reversed'],
            'per_page' => ['nullable', 'integer', 'in:15,20,30,50,100,250,500'],
        ]);

        // 1. Transaction Stats (NULL-safe scope excludes reseller wallet checkouts)
        $baseQuery = PaymentTransaction::withoutWalletCheckouts();
        $totalTransactions = (clone $baseQuery)->count();
        $successfulCount = (clone $baseQuery)->where('status', 'successful')->count();
        $pendingCount = (clone $baseQuery)->where('status', 'pending')->count();
        $failedCount = (clone $baseQuery)->where('status', 'failed')->count();
        $successfulVolume = (float) (clone $baseQuery)->where('status', 'successful')->sum('amount');
        $totalVolume = (float) (clone $baseQuery)->sum('amount');

        // 2. Query Builder
        $query = PaymentTransaction::withoutWalletCheckouts()->with(['tenant', 'invoice']);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('transaction_reference', 'like', "%{$search}%")
                  ->orWhere('gateway', 'like', "%{$search}%")
                  ->orWhereHas('tenant', function ($t) use ($search) {
                      $t->where('name', 'like', "%{$search}%")
                        ->orWhere('company_name', 'like', "%{$search}%");
                  })
                  ->orWhereHas('invoice', fn ($i) => $i->where('invoice_no', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('tenant_id')) {
            $query->where('tenant_id', $request->tenant_id);
        }

        if ($request->filled('gateway')) {
            $gw = strtolower(trim((string) $request->gateway));
            $query->whereRaw('LOWER(COALESCE(gateway, "")) LIKE ?', ["%{$gw}%"]);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $allowedPerPage = [15, 20, 30, 50, 100, 250, 500];
        $requestedPerPage = (int) $request->input('per_page', 15);
        $perPage = in_array($requestedPerPage, $allowedPerPage, true) ? $requestedPerPage : 15;
        $transactions = $query->latest()->paginate($perPage)->withQueryString();
        $tenants = Tenant::orderBy('name')->get();

        return view('owner.transactions.index', compact(
            'transactions',
            'tenants',
            'totalTransactions',
            'successfulCount',
            'pendingCount',
            'failedCount',
            'successfulVolume',
            'totalVolume'
        ));
    }
}
