<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompetitionEntry;
use App\Models\Event;
use App\Models\LegalDocument;
use App\Models\RegistrationOrder;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $warnings = [];
        foreach (['terms', 'privacy'] as $type) {
            if (! LegalDocument::current()->whereNull('event_id')->where('type', $type)->exists()) {
                $warnings[] = 'Opublikuj dokument: <a href="'.route('admin.legal-documents.create').'">'.e(LegalDocument::TYPES[$type]).'</a>.';
            }
        }
        if (! auth()->user()->hasTwoFactorEnabled()) {
            $warnings[] = 'Włącz <a href="'.route('profile.show').'">uwierzytelnianie dwuskładnikowe</a> na swoim koncie.';
        }
        $without2fa = User::where('is_active', true)->whereNull('two_factor_confirmed_at')->count();
        if ($without2fa > 1) {
            $warnings[] = "Konta bez 2FA: {$without2fa}.";
        }
        if (! config('zawodozapis.bank_account')) {
            $warnings[] = 'Uzupełnij dane rachunku (ZAWODOZAPIS_BANK_ACCOUNT) dla przelewów tradycyjnych.';
        }

        return view('admin.dashboard', [
            'eventsCount' => Event::count(),
            'registrationsCount' => CompetitionEntry::where('status', 'confirmed')->count(),
            'pendingCount' => RegistrationOrder::where('status', 'pending_payment')->count(),
            'interventionCount' => RegistrationOrder::where('status', 'requires_intervention')->count(),
            'paidMinor' => RegistrationOrder::where('status', 'paid')->sum('total_minor'),
            'refundMinor' => (int) CompetitionEntry::sum('refund_due_minor'),
            'setupWarnings' => $warnings,
            'events' => Event::withCount([
                'registrations' => fn ($q) => $q->whereIn('status', ['pending', 'confirmed']),
                'orders as pending_orders_count' => fn ($q) => $q->where('status', 'pending_payment'),
            ])->latest('starts_at')->limit(8)->get(),
        ]);
    }
}
