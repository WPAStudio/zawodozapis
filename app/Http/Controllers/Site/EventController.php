<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\View\View;
use App\Services\LegalDocumentService;
use App\Services\RegistrationFormService;
use App\Models\PaymentSetting;

class EventController extends Controller
{
    public function index(): View
    {
        return view('site.home', [
            'events' => Event::where('status', 'published')->orderBy('starts_at')->get(),
        ]);
    }

    public function show(Event $event, RegistrationFormService $forms, LegalDocumentService $legal): View
    {
        abort_unless($event->status === 'published', 404);
        $event->load(['competitions' => fn ($q) => $q->where('is_active', true)->with(['slots' => fn ($s) => $s->where('is_active', true)->orderBy('starts_at')])]);
        $formFields = ['payer' => $forms->fields($event, 'payer'), 'participant' => $forms->fields($event, 'participant'), 'entry' => $forms->fields($event, 'entry')];
        $legalDocuments = $legal->currentFor($event);
        $onlineProviders = PaymentSetting::where('enabled', true)->pluck('provider')->all();
        return view('site.event', compact('event', 'formFields', 'legalDocuments', 'onlineProviders'));
    }
}
