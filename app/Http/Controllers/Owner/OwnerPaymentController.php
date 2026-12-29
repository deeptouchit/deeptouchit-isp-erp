<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\PaymentTransaction;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Http\Request;

class OwnerPaymentController extends Controller
{
    /**
     * Display a listing of completed payments and settlement records.
     */
    public function index(Request $request)
    {
        $today = Carbon::today();
        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();

        // 1. Payment Financial Stats
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'tenant_id' => ['nullable', 'integer', 'exists:tenants,id'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'date_preset' => ['nullable', 'in:today,this_month,last_month'],
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from_date'],
            'per_page' => ['nullable', 'integer', 'in:15,20,30,50,100,250,500'],
        ]);

        $baseQuery = PaymentTransaction::withoutWalletCheckouts()->successful();
        $totalPaidAmount = (float) (clone $baseQuery)->sum('amount');
        $thisMonthPaidAmount = (float) (clone $baseQuery)->whereBetween('completed_at', [$startOfMonth, $endOfMonth])->sum('amount');
        $todayPaidAmount = (float) (clone $baseQuery)->whereDate('completed_at', $today)->sum('amount');
        $totalPaidCount = (clone $baseQuery)->count();
        $thisMonthPaidCount = (clone $baseQuery)->whereBetween('completed_at', [$startOfMonth, $endOfMonth])->count();
        $averagePaidAmount = $totalPaidCount > 0 ? $totalPaidAmount / $totalPaidCount : 0;

        // 2. Query Builder
        $query = PaymentTransaction::withoutWalletCheckouts()
            ->with(['tenant', 'invoice.plan'])
            ->successful();

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('transaction_reference', 'like', "%{$search}%")
                  ->orWhere('gateway', 'like', "%{$search}%")
                  ->orWhere('payment_method', 'like', "%{$search}%")
                  ->orWhereHas('tenant', function ($t) use ($search) {
                      $t->where('name', 'like', "%{$search}%")
                        ->orWhere('company_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                  })
                  ->orWhereHas('invoice', fn ($i) => $i->where('invoice_no', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('tenant_id')) {
            $query->where('tenant_id', $request->tenant_id);
        }

        if ($request->filled('payment_method')) {
            $pm = strtolower(trim((string) $request->payment_method));
            $query->where(function ($q) use ($pm) {
                $q->whereRaw('LOWER(COALESCE(payment_method, "")) LIKE ?', ["%{$pm}%"])
                  ->orWhereRaw('LOWER(COALESCE(gateway, "")) LIKE ?', ["%{$pm}%"]);
            });
        }

        if ($request->filled('date_preset')) {
            switch ($request->date_preset) {
                case 'today':
                    $query->whereDate('completed_at', Carbon::today());
                    break;
                case 'this_month':
                    $query->whereBetween('completed_at', [$startOfMonth, $endOfMonth]);
                    break;
                case 'last_month':
                    $query->whereBetween('completed_at', [Carbon::now()->subMonth()->startOfMonth(), Carbon::now()->subMonth()->endOfMonth()]);
                    break;
            }
        } else {
            if ($request->filled('from_date')) {
                $query->where('completed_at', '>=', Carbon::parse($request->from_date)->startOfDay());
            }
            if ($request->filled('to_date')) {
                $query->where('completed_at', '<=', Carbon::parse($request->to_date)->endOfDay());
            }
        }

        $allowedPerPage = [15, 20, 30, 50, 100, 250, 500];
        $requestedPerPage = (int) $request->input('per_page', 15);
        $perPage = in_array($requestedPerPage, $allowedPerPage, true) ? $requestedPerPage : 15;
        $payments = $query->latest('completed_at')->paginate($perPage)->withQueryString();
        $tenants = Tenant::orderBy('name')->get();

        return view('owner.payments.index', compact(
            'payments',
            'tenants',
            'totalPaidAmount',
            'thisMonthPaidAmount',
            'todayPaidAmount',
            'totalPaidCount',
            'thisMonthPaidCount',
            'averagePaidAmount'
        ));
    }
}
