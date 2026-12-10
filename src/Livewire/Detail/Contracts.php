<?php

namespace Platform\Events\Livewire\Detail;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;
use Platform\Events\Livewire\Concerns\HasContractImageUpload;
use Platform\Events\Models\Contract;
use Platform\Events\Models\DocumentTemplate;
use Platform\Events\Models\Event;
use Platform\Events\Services\ActivityLogger;
use Platform\Events\Services\ContractMailer;
use Platform\Events\Services\OrderFormRenderer;

class Contracts extends Component
{
    use WithFileUploads;
    use HasContractImageUpload;

    public int $eventId;
    public ?int $activeContractId = null;

    public bool $showEditModal = false;
    public string $contractType = 'nutzungsvertrag';
    public string $contractText = '';

    /** Toggle im Edit-Modal: false = TinyMCE-Editor, true = Vorschau mit aufgelösten Platzhaltern. */
    public bool $contractPreviewMode = false;

    /** Zeile, in der gerade der Mail-Versand aufgeklappt ist, und die Adresse dafuer. */
    public ?int $versandId = null;
    public string $versandAn = '';
    public string $versandBetreff = '';
    public string $versandText = '';

    public function insertImageMarkdown(string $markdown): void
    {
        $this->contractText = ($this->contractText ?? '') . $markdown;
    }

    public function mount(int $eventId): void
    {
        $this->eventId = $eventId;
        $this->activeContractId = Contract::where('event_id', $eventId)
            ->where('is_current', true)
            ->latest('version')
            ->value('id');
    }

    protected function event(): Event
    {
        $event = Event::findOrFail($this->eventId);
        $team = Auth::user()->currentTeam;
        if ($event->team_id !== $team?->id) {
            abort(403);
        }
        return $event;
    }

    public function createContract(string $type = 'nutzungsvertrag'): void
    {
        // Bestellscheine entstehen unter Bestellungen, nicht als Vertrag.
        if ($type === OrderFormRenderer::SLUG) {
            return;
        }

        $event = $this->event();
        $text = '';
        $logNote = $type;

        $tpl = DocumentTemplate::where('team_id', $event->team_id)
            ->where('is_active', true)
            ->where(function ($q) use ($type) {
                $q->where('slug', $type)->orWhere('id', is_numeric($type) ? (int) $type : 0);
            })
            ->first();

        if ($tpl) {
            $text = (string) $tpl->html_content;
            $type = $tpl->slug ?: $tpl->label;
            $logNote = "{$tpl->label} (Vorlage)";
        }

        $contract = Contract::create([
            'team_id'    => $event->team_id,
            'user_id'    => Auth::id(),
            'event_id'   => $event->id,
            'type'       => $type,
            'token'      => Str::random(48),
            'status'     => 'draft',
            'content'    => ['text' => $text],
            'version'    => 1,
            'is_current' => true,
        ]);
        $this->activeContractId = $contract->id;
        ActivityLogger::log($event, 'contract', "Vertrag #{$contract->id} (v1, {$logNote}) angelegt");
    }

    public function selectContract(int $contractId): void
    {
        if (Contract::where('event_id', $this->eventId)->where('id', $contractId)->exists()) {
            $this->activeContractId = $contractId;
        }
    }

    public function newVersion(): void
    {
        if (!$this->activeContractId) return;
        $event = $this->event();
        $current = Contract::find($this->activeContractId);
        if (!$current || $current->event_id !== $event->id) return;

        $rootId = $current->getRootParentId();
        $maxVersion = (int) Contract::where('event_id', $event->id)
            ->where(function ($q) use ($rootId) {
                $q->where('id', $rootId)->orWhere('parent_id', $rootId);
            })
            ->max('version');

        Contract::where('event_id', $event->id)
            ->where(function ($q) use ($rootId) {
                $q->where('id', $rootId)->orWhere('parent_id', $rootId);
            })
            ->update(['is_current' => false]);

        $newC = Contract::create([
            'team_id'    => $event->team_id,
            'user_id'    => Auth::id(),
            'event_id'   => $event->id,
            'type'       => $current->type,
            'token'      => Str::random(48),
            'status'     => 'draft',
            'content'    => $current->content,
            'version'    => $maxVersion + 1,
            'parent_id'  => $rootId,
            'is_current' => true,
        ]);

        $this->activeContractId = $newC->id;
        ActivityLogger::log($event, 'contract', "Vertrag v{$newC->version} angelegt");
    }

    public function openEdit(): void
    {
        if (!$this->activeContractId) return;
        $c = Contract::find($this->activeContractId);
        if (!$c) return;

        $this->contractType = $c->type;
        $this->contractText = $this->ensureHtmlForEditor((string) ($c->content['text'] ?? ''));
        $this->contractPreviewMode = false;
        $this->showEditModal = true;

        $this->dispatch('tinymce-set-content',
            uid: 'tiny-contract',
            content: $this->contractText
        );
    }

    /**
     * Schaltet zwischen Editor und Vorschau um. In den Vorschau-Modus werden
     * Platzhalter wie {EVENT_NUMBER}, {CUSTOMER_COMPANY}, {EVENT_DATE} live
     * mit den aktuellen Event-Daten ersetzt — Inhalt aus dem aktuellen
     * Editor-Stand, nichts wird gespeichert.
     */
    public function toggleContractPreview(): void
    {
        $this->contractPreviewMode = !$this->contractPreviewMode;

        if (!$this->contractPreviewMode) {
            // Beim Zurueckwechseln in den Editor den aktuellen Content
            // wieder ins TinyMCE pushen — falls Livewire-Morph dazwischen
            // ihn ueberschrieben hat.
            $this->dispatch('tinymce-set-content',
                uid: 'tiny-contract',
                content: $this->contractText
            );
        }
    }

    protected function ensureHtmlForEditor(string $content): string
    {
        if ($content === '') return '';
        $html = preg_match('/<\/?[a-z][a-z0-9]*\b[^>]*>/i', $content)
            ? $content
            : \Platform\Events\Services\ContractRenderer::markdownToHtml($content);
        return \Platform\Events\Services\ContractRenderer::resolveForEditor($html);
    }

    public function saveContent(): void
    {
        if (!$this->activeContractId) return;
        $c = Contract::find($this->activeContractId);
        if (!$c) return;

        // Signed-Asset-URLs zu events-asset://-Scheme normalisieren (24h-
        // Signatur laeuft sonst ab).
        $text = \Platform\Events\Services\ContractRenderer::normalizeAssetUrls(
            (string) $this->contractText
        );

        $c->update([
            'type'    => $this->contractType,
            'content' => ['text' => $text],
        ]);
        $this->showEditModal = false;
    }

    public function setStatus(string $status): void
    {
        if (!$this->activeContractId) return;
        $c = Contract::find($this->activeContractId);
        if ($c && $c->event_id === $this->eventId) {
            $old = $c->status;
            $payload = ['status' => $status];
            if ($status === 'sent') $payload['sent_at'] = now();
            $c->update($payload);
            ActivityLogger::log($this->event(), 'contract', "Vertrag-Status: „{$old}“ → „{$status}“");
        }
    }

    /** Klappt den Mail-Versand einer Zeile auf bzw. zu und schlaegt die Adresse aus dem Event vor. */
    public function openVersand(int $contractId): void
    {
        if ($this->versandId === $contractId) {
            $this->versandId = null;
            return;
        }
        if (!Contract::where('event_id', $this->eventId)->where('id', $contractId)->exists()) return;

        $event = $this->event();
        $c = Contract::find($contractId);
        $this->versandId = $contractId;
        $this->versandAn = ContractMailer::empfaengerVorschlaege($event)[0]['email'] ?? '';
        $this->versandBetreff = ContractMailer::betreff($c, $event);
        $this->versandText = ContractMailer::standardText($c, $event);
    }

    /** Verschickt den Vertrag als PDF mit Link zur Kundenansicht. Ein Entwurf gilt danach als versendet. */
    public function sendMail(): void
    {
        $event = $this->event();
        $c = $this->versandId ? Contract::where('event_id', $event->id)->find($this->versandId) : null;
        if (!$c) return;

        $result = ContractMailer::send($c, $event, $this->versandAn, $this->versandBetreff, $this->versandText);

        if ($result['ok']) {
            $payload = ['sent_at' => now()];
            if ($c->status === 'draft') $payload['status'] = 'sent';
            $c->update($payload);
            $this->versandId = null;
            session()->flash('contractMailOk', $result['message']);
        } else {
            session()->flash('contractMailError', $result['message']);
        }
    }

    public function deleteContract(int $contractId): void
    {
        $c = Contract::where('event_id', $this->eventId)->find($contractId);
        if ($c) {
            $c->delete();
            if ($this->versandId === $contractId) $this->versandId = null;
            if ($this->activeContractId === $contractId) {
                $this->activeContractId = Contract::where('event_id', $this->eventId)
                    ->where('is_current', true)->latest('version')->value('id');
            }
        }
    }

    public function render()
    {
        $event = Event::findOrFail($this->eventId);
        $contracts = Contract::where('event_id', $event->id)
            ->orderByDesc('version')
            ->get();
        $activeContract = $this->activeContractId ? Contract::find($this->activeContractId) : null;

        $templates = DocumentTemplate::where('team_id', $event->team_id)
            ->where('is_active', true)
            // Der Bestellschein ist die Vorlage der Seite „Bestellscheine" – hier
            // stehen nur Vertraege (Nutzungsvertrag, Optionsbestaetigung, …).
            ->where('slug', '!=', OrderFormRenderer::SLUG)
            ->orderBy('sort_order')
            ->orderBy('label')
            ->get();

        // Preview-HTML nur rendern, wenn das Modal offen und im Preview-Mode ist —
        // spart unnoetige Renders bei jedem Livewire-Roundtrip.
        $contractPreviewHtml = '';
        if ($this->showEditModal && $this->contractPreviewMode && $this->contractText !== '') {
            $contractPreviewHtml = \Platform\Events\Services\ContractRenderer::renderPlaceholders(
                $this->contractText,
                $event
            );
        }

        return view('events::livewire.detail.contracts', [
            'event'               => $event,
            'contracts'           => $contracts,
            'activeContract'      => $activeContract,
            'templates'           => $templates,
            'contractPreviewHtml' => $contractPreviewHtml,
            // CRM-Abfragen nur, wenn der Versand einer Zeile offen ist
            'versandVorschlaege'  => $this->versandId ? ContractMailer::empfaengerVorschlaege($event) : [],
        ]);
    }
}
