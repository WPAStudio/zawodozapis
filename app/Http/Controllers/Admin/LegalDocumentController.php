<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\LegalDocument;
use App\Services\LegalDocumentService;
use App\Services\SecurityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LegalDocumentController extends Controller
{
    public function index(): View
    {
        return view('admin.legal-documents.index', [
            'documents' => LegalDocument::with('event')->orderBy('event_id')->orderBy('type')->orderByDesc('version')->get()
                ->groupBy(fn ($d) => $d->type.'|'.($d->event_id ?? 0)),
        ]);
    }

    public function create(Request $request): View
    {
        $base = $request->filled('from') ? LegalDocument::find($request->integer('from')) : null;

        return view('admin.legal-documents.form', [
            'document' => new LegalDocument($base ? $base->only(['type', 'event_id', 'title', 'body', 'is_required']) : ['type' => 'terms', 'is_required' => true]),
            'events' => Event::orderByDesc('starts_at')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request, LegalDocumentService $service): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(LegalDocument::TYPES))],
            'event_id' => ['nullable', 'integer', 'exists:events,id'],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:200000'],
            'is_required' => ['nullable', 'boolean'],
        ]);
        $document = $service->createDraft($data + ['is_required' => $request->boolean('is_required')], $request->user());

        return redirect()->route('admin.legal-documents.show', $document)->with('success', 'Zapisano szkic nowej wersji. Sprawdź treść i opublikuj.');
    }

    public function show(LegalDocument $document): View
    {
        return view('admin.legal-documents.show', ['document' => $document->load(['event', 'author'])]);
    }

    public function publish(LegalDocument $document, LegalDocumentService $service, SecurityLog $log): RedirectResponse
    {
        $service->publish($document);
        $log->record('legal_document_published', null, null, ['document_id' => $document->id, 'type' => $document->type, 'version' => $document->version]);

        return redirect()->route('admin.legal-documents.index')->with('success', 'Opublikowano dokument. Nowe zgłoszenia wymagają akceptacji tej wersji.');
    }

    public function destroy(LegalDocument $document): RedirectResponse
    {
        abort_if($document->isPublished(), 422, 'Opublikowanego dokumentu nie można usunąć.');
        $document->delete();

        return redirect()->route('admin.legal-documents.index')->with('success', 'Usunięto szkic.');
    }
}
