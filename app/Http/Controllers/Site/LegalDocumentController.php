<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\LegalDocument;
use Illuminate\View\View;

class LegalDocumentController extends Controller
{
    public function show(string $type, ?int $version = null): View
    {
        abort_unless(array_key_exists($type, LegalDocument::TYPES), 404);

        return $this->render(null, $type, $version);
    }

    public function showForEvent(Event $event, string $type, ?int $version = null): View
    {
        abort_unless($event->status === 'published' && array_key_exists($type, LegalDocument::TYPES), 404);

        return $this->render($event, $type, $version);
    }

    private function render(?Event $event, string $type, ?int $version): View
    {
        $query = LegalDocument::whereNotNull('published_at')->where('type', $type)->where('event_id', $event?->id);
        $document = $version ? $query->where('version', $version)->firstOrFail() : $query->whereNull('superseded_at')->firstOrFail();
        $versions = LegalDocument::whereNotNull('published_at')->where('type', $type)->where('event_id', $event?->id)
            ->orderByDesc('version')->get(['id', 'version', 'published_at', 'superseded_at']);

        return view('site.legal-document', compact('document', 'versions', 'event'));
    }
}
