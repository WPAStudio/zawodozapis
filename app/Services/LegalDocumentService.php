<?php

namespace App\Services;

use App\Models\Event;
use App\Models\LegalDocument;
use App\Models\OrderConsent;
use App\Models\RegistrationOrder;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LegalDocumentService
{
    /** Current published documents shown in the registration form: global ones first, then event ones. */
    public function currentFor(Event $event): Collection
    {
        $order = array_keys(LegalDocument::TYPES);

        return LegalDocument::current()
            ->where(fn ($q) => $q->whereNull('event_id')->orWhere('event_id', $event->id))
            ->get()
            ->sortBy(fn ($d) => [($d->event_id ? 1 : 0), array_search($d->type, $order, true)])
            ->values();
    }

    /**
     * @param  array<int|string, mixed>  $accepted  document id => '1'
     */
    public function validateAcceptance(Event $event, array $accepted): void
    {
        $current = $this->currentFor($event);
        $acceptedIds = $this->acceptedIds($accepted);
        $errors = [];
        foreach ($current as $document) {
            if (! $document->is_required || in_array($document->id, $acceptedIds, true)) {
                continue;
            }
            $acceptedOlder = LegalDocument::whereIn('id', $acceptedIds)->where('type', $document->type)
                ->where('event_id', $document->event_id)->where('version', '<', $document->version)->exists();
            $errors["consents.{$document->id}"] = $acceptedOlder
                ? "Dokument „{$document->title}” został zaktualizowany. Zapoznaj się z nową wersją i zaakceptuj ją ponownie."
                : "Wymagana jest akceptacja: {$document->title}.";
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    /** Stores an immutable snapshot of every current document's decision. Call inside the order transaction. */
    public function storeConsents(RegistrationOrder $order, Event $event, array $accepted, ?string $ip, ?string $userAgent): void
    {
        $acceptedIds = $this->acceptedIds($accepted);
        foreach ($this->currentFor($event) as $document) {
            OrderConsent::create([
                'order_id' => $order->id, 'legal_document_id' => $document->id,
                'document_type' => $document->type, 'document_version' => $document->version,
                'document_title' => $document->title, 'content_hash' => $document->contentHash(),
                'accepted' => in_array($document->id, $acceptedIds, true),
                'decided_at' => now(), 'ip_address' => $ip, 'user_agent' => $userAgent !== null ? mb_substr($userAgent, 0, 500) : null,
            ]);
        }
    }

    public function createDraft(array $data, User $author): LegalDocument
    {
        return DB::transaction(function () use ($data, $author) {
            $eventId = $data['event_id'] ?? null;
            $latest = LegalDocument::where('type', $data['type'])->where('event_id', $eventId)->lockForUpdate()->max('version');

            return LegalDocument::create([
                'type' => $data['type'], 'event_id' => $eventId, 'version' => ((int) $latest) + 1,
                'title' => $data['title'], 'body' => $data['body'], 'is_required' => (bool) ($data['is_required'] ?? false),
                'created_by' => $author->id,
            ]);
        });
    }

    public function publish(LegalDocument $document): void
    {
        DB::transaction(function () use ($document) {
            $document = LegalDocument::whereKey($document->id)->lockForUpdate()->firstOrFail();
            if ($document->isPublished()) {
                throw ValidationException::withMessages(['document' => 'Ta wersja jest już opublikowana.']);
            }
            $newer = LegalDocument::where('type', $document->type)->where('event_id', $document->event_id)
                ->whereNotNull('published_at')->where('version', '>', $document->version)->exists();
            if ($newer) {
                throw ValidationException::withMessages(['document' => 'Istnieje nowsza opublikowana wersja tego dokumentu.']);
            }
            LegalDocument::where('type', $document->type)->where('event_id', $document->event_id)
                ->current()->update(['superseded_at' => now()]);
            $document->update(['published_at' => now()]);
        });
    }

    /** @return list<int> */
    private function acceptedIds(array $accepted): array
    {
        $ids = [];
        foreach ($accepted as $id => $value) {
            if (in_array((string) $value, ['1', 'on', 'true'], true) && ctype_digit((string) $id)) {
                $ids[] = (int) $id;
            }
        }

        return $ids;
    }
}
