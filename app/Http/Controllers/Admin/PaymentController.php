<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Services\PaymentService;
class PaymentController extends Controller
{
    public function index(Request $request): View { $payments = Payment::with('order')->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))->when($request->filled('provider'), fn ($q) => $q->where('provider', $request->provider))->latest()->paginate(30)->withQueryString(); return view('admin.payments.index', compact('payments')); }
    public function show(Payment $payment): View { $payment->load(['order', 'events']); return view('admin.payments.show', compact('payment')); }
    public function retry(Payment $payment, PaymentService $service): \Illuminate\Http\RedirectResponse { try { $service->retry($payment); return back()->with('success', 'Ponowiono weryfikację płatności.'); } catch (\Throwable $e) { return back()->withErrors(['payment' => $e->getMessage()]); } }
}
