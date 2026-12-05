<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Mail\OrderLinksMail;
use App\Models\RegistrationOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class OrderLinkController extends Controller
{
    public function create(): View
    {
        return view('site.order-links');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $ids = RegistrationOrder::where('payer_email', $data['email'])->whereNull('anonymized_at')
            ->where('created_at', '>=', now()->subMonths(12))->latest()->limit(20)->pluck('id')->all();
        if ($ids) {
            Mail::to($data['email'])->queue(new OrderLinksMail($ids));
        }

        // Same answer whether or not any order exists (no e-mail enumeration).
        return back()->with('success', 'Jeżeli pod tym adresem są zgłoszenia z ostatnich 12 miesięcy, wysłaliśmy do nich linki. Sprawdź skrzynkę (także SPAM).');
    }
}
