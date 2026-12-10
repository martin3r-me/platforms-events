<div class="space-y-4 max-w-[960px]">
    @php
        $statusMeta = [
            'draft'    => ['bg' => 'rgba(232,89,12,.12)', 'color' => 'var(--nx-warning)', 'label' => 'Entwurf'],
            'sent'     => ['bg' => 'rgba(25,113,194,.12)', 'color' => 'var(--nx-info)', 'label' => 'Versendet'],
            'signed'   => ['bg' => 'rgba(47,158,68,.12)', 'color' => 'var(--nx-success)', 'label' => 'Unterschrieben'],
            'rejected' => ['bg' => 'rgba(224,49,49,.12)', 'color' => 'var(--nx-danger)', 'label' => 'Abgelehnt'],
        ];
        // Typ-Labels stammen aus den aktiven Dokumentvorlagen.
        $typeLabels = [];
        foreach ($templates as $tpl) {
            if ($tpl->slug) $typeLabels[$tpl->slug] = $tpl->label;
        }
        // Fallbacks fuer bereits existierende Dokumente ohne (waehlbare) Vorlage
        $legacyLabels = [
            'nutzungsvertrag'     => 'Nutzungsvertrag',
            'optionsbestaetigung' => 'Optionsbestätigung',
            'bestellschein'       => 'Bestellschein (Dienstleister)',
        ];

        // Versionen eines Dokuments haengen am Wurzel-Dokument
        $versionGroups = [];
        foreach ($contracts as $c) {
            $rootId = $c->parent_id ?? $c->id;
            $versionGroups[$rootId][] = $c;
        }
        $currentByGroup = [];
        foreach ($versionGroups as $rootId => $list) {
            usort($list, fn($a, $b) => ($b->version ?? 1) <=> ($a->version ?? 1));
            $currentByGroup[$rootId] = $list[0] ?? null;
        }
        $anzahl = count($currentByGroup);
    @endphp

    @if(session('contractMailOk'))
        <div class="px-3 py-2 rounded-md bg-[rgba(47,158,68,.12)] border border-[rgba(47,158,68,.3)] text-sm text-[color:var(--nx-success)] flex items-center gap-1.5">
            @svg('heroicon-o-check-circle', 'w-4 h-4') {{ session('contractMailOk') }}
        </div>
    @endif
    @if(session('contractMailError'))
        <div class="px-3 py-2 rounded-md bg-[rgba(224,49,49,.12)] border border-[rgba(224,49,49,.3)] text-sm text-[color:var(--nx-danger)] flex items-center gap-1.5">
            @svg('heroicon-o-exclamation-triangle', 'w-4 h-4') {{ session('contractMailError') }}
        </div>
    @endif

    {{-- Eine Kachel wie Rechnungen, Feedback und Packliste: Kopfzeile mit
         Akzentbalken, darunter je Dokument eine Zeile mit Hairline. --}}
    <x-events::kachel title="Verträge"
        :subtitle="($anzahl === 0 ? 'Noch kein Dokument' : $anzahl . ' ' . ($anzahl === 1 ? 'Dokument' : 'Dokumente')) . ' · Nutzungsvertrag, Optionsbestätigung und weitere Vorlagen'">
        <x-slot name="action">
            <div class="relative" x-data="{ dropOpen: false }">
                <x-nx-button variant="primary" type="button" x-on:click="dropOpen = !dropOpen">
                    @svg('heroicon-o-plus', 'w-3.5 h-3.5')
                    <span>Neues Dokument</span>
                    @svg('heroicon-o-chevron-down', 'w-3 h-3')
                </x-nx-button>
                <div x-show="dropOpen" x-on:click.outside="dropOpen = false" x-cloak style="display: none"
                     class="absolute right-0 top-[calc(100%+4px)] z-[100] min-w-[280px] rounded-lg border border-[color:var(--nx-line)] bg-[color:var(--nx-surface)] p-1 shadow-[var(--nx-shadow-pop)]">
                    @forelse($templates as $tpl)
                        <button type="button" wire:click="createContract('{{ $tpl->slug }}')" x-on:click="dropOpen = false"
                                class="flex w-full cursor-pointer items-center gap-2 rounded border-0 bg-transparent px-2.5 py-2 text-left text-xs text-[color:var(--nx-text)] transition hover:bg-[color:var(--nx-hover)]">
                            <span class="h-2 w-2 shrink-0 rounded-full" style="background: {{ $tpl->color ?: 'var(--nx-tone-violet)' }};"></span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate font-semibold">{{ $tpl->label }}</span>
                                @if($tpl->description)
                                    <span class="block truncate text-[color:var(--nx-faint)]">{{ $tpl->description }}</span>
                                @endif
                            </span>
                        </button>
                    @empty
                        <div class="px-3 py-3 text-center text-xs text-[color:var(--nx-faint)]">
                            Noch keine Vertragsvorlagen angelegt.<br>
                            <a href="{{ route('events.settings') }}?tab=templates" class="font-semibold text-[color:var(--nx-accent)] no-underline hover:underline">In den Einstellungen anlegen</a>
                        </div>
                    @endforelse
                </div>
            </div>
        </x-slot>

        @if($contracts->isEmpty())
            <div class="px-4 py-10 text-center">
                @svg('heroicon-o-document-text', 'w-8 h-8 text-[color:var(--nx-faint)] mx-auto mb-2')
                <p class="m-0 text-xs text-[color:var(--nx-muted)]">Noch kein Vertrag erstellt. Über „Neues Dokument" entsteht er aus einer Vorlage.</p>
            </div>
        @else
            @foreach($currentByGroup as $rootId => $ct)
                @php
                    $s = $statusMeta[$ct->status] ?? $statusMeta['draft'];
                    $versionHistory = collect($versionGroups[$rootId])->reject(fn($x) => $x->id === $ct->id)->sortByDesc('version')->values();
                    $pdfUrl = route('events.contract.pdf', ['event' => $event->slug, 'contractId' => $ct->id]);
                    $titel = $typeLabels[$ct->type] ?? ($legacyLabels[$ct->type] ?? $ct->type);
                    $versandOffen = ($versandId ?? null) === $ct->id;
                @endphp
                <div wire:key="contract-{{ $ct->id }}" class="border-b border-[color:var(--nx-line)] px-4 py-3 last:border-0"
                     x-data="{ pdfOffen: false, kopiert: false, historyOpen: false, link: @js(route('events.public.contract', ['token' => $ct->token])),
                               linkKopieren() { navigator.clipboard.writeText(this.link); this.kopiert = true; setTimeout(() => this.kopiert = false, 2500); } }">
                    <div class="flex items-start gap-3">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-semibold text-[color:var(--nx-text)]">{{ $titel }}</span>
                                <span class="whitespace-nowrap rounded-full px-2 py-0.5 text-[10px] font-bold"
                                      style="background: {{ $s['bg'] }}; color: {{ $s['color'] }};">{{ $s['label'] }}</span>
                                <span class="rounded-full bg-[color:var(--nx-bg)] px-1.5 py-0.5 text-[10px] font-bold tabular-nums text-[color:var(--nx-muted)]">v{{ $ct->version ?? 1 }}</span>
                            </div>
                            <div class="mt-0.5 text-xs text-[color:var(--nx-faint)]">
                                Nr. {{ $event->event_number }}
                                · erstellt <span class="tabular-nums">{{ $ct->created_at->format('d.m.Y') }}</span>
                                @if($ct->sent_at) · versendet <span class="tabular-nums">{{ $ct->sent_at->format('d.m.Y') }}</span> @endif
                            </div>
                        </div>
                    </div>

                    {{-- Reihenfolge wie bei Rechnungen: bearbeiten, ansehen, weitergeben, rechts loeschen --}}
                    <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                        @if($ct->status === 'draft')
                            <x-nx-button type="button" wire:click="selectContract({{ $ct->id }}); $wire.openEdit()">
                                @svg('heroicon-o-pencil-square', 'w-3.5 h-3.5')
                                <span>Bearbeiten</span>
                            </x-nx-button>
                        @endif
                        <x-nx-button type="button" x-on:click="pdfOffen = !pdfOffen">
                            @svg('heroicon-o-eye', 'w-3.5 h-3.5')
                            <span x-text="pdfOffen ? 'PDF schließen' : 'PDF ansehen'">PDF ansehen</span>
                        </x-nx-button>
                        <x-nx-button type="button" x-on:click="linkKopieren()" title="Öffentlichen Link für den Kunden kopieren">
                            @svg('heroicon-o-link', 'w-3.5 h-3.5')
                            <span>Link</span>
                        </x-nx-button>
                        <x-nx-button variant="primary" type="button" wire:click="openVersand({{ $ct->id }})">
                            @svg('heroicon-o-paper-airplane', 'w-3.5 h-3.5')
                            <span>{{ $versandOffen ? 'Versand schließen' : ($ct->sent_at ? 'Erneut senden' : 'Per Mail senden') }}</span>
                        </x-nx-button>
                        @if(in_array($ct->status, ['sent', 'signed', 'rejected']) && $ct->is_current)
                            <x-nx-button type="button"
                                x-on:click="await $confirm(`Neue Version anlegen?`) && ($wire.selectContract({{ $ct->id }}), $wire.newVersion())">
                                @svg('heroicon-o-document-duplicate', 'w-3.5 h-3.5')
                                <span>Neue Version</span>
                            </x-nx-button>
                        @endif
                        <x-nx-button variant="danger" class="ml-auto" type="button"
                            x-on:click="await $confirm(`„{{ $titel }}“ (v{{ $ct->version ?? 1 }}) wirklich löschen?`) && $wire.deleteContract({{ $ct->id }})">Löschen</x-nx-button>
                    </div>

                    @if($versandOffen)
                        {{-- Versand wie bei den Bestellscheinen: PDF im Anhang, dazu der Link
                             zur Kundenansicht. Die Adresse kommt als Vorschlag aus dem Event. --}}
                        <div class="mt-3 rounded-[6px] border border-[color:var(--nx-line)] bg-[color:var(--nx-bg)] p-3">
                            <div class="mb-2 text-[10px] font-semibold uppercase tracking-wider text-[color:var(--nx-faint)]">Per Mail senden · PDF im Anhang, Link zur Kundenansicht im Text</div>
                            <label class="mb-1 block text-xs font-semibold text-[color:var(--nx-muted)]">Empfänger</label>
                            <div>
                                <input type="email" wire:model="versandAn" wire:keydown.enter.prevent placeholder="name@firma.de"
                                       class="h-9 w-full rounded-[6px] border border-[color:var(--nx-line-strong)] bg-[color:var(--nx-surface)] px-3 text-sm">
                            </div>
                            @if(!empty($versandVorschlaege))
                                <div class="mt-2 flex flex-wrap items-center gap-1.5 text-xs text-[color:var(--nx-muted)]">
                                    <span>Aus dem Event:</span>
                                    @foreach($versandVorschlaege as $vs)
                                        <button type="button" wire:click="$set('versandAn', '{{ $vs['email'] }}')" title="{{ $vs['email'] }}"
                                                class="cursor-pointer rounded-full border px-2 py-0.5 text-xs transition {{ strcasecmp($versandAn, $vs['email']) === 0 ? 'border-[color:var(--nx-accent)] bg-[color:var(--nx-surface)] font-semibold text-[color:var(--nx-text)]' : 'border-[color:var(--nx-line)] bg-[color:var(--nx-surface)] text-[color:var(--nx-muted)] hover:bg-[color:var(--nx-hover)]' }}">
                                            {{ $vs['label'] }}
                                        </button>
                                    @endforeach
                                </div>
                            @else
                                <div class="mt-2 text-xs text-[color:var(--nx-warning)]">Am Event ist keine E-Mail-Adresse hinterlegt (Besteller, Veranstalter oder Firma im CRM) – bitte von Hand eintragen.</div>
                            @endif
                            <label class="mb-1 mt-3 block text-xs font-semibold text-[color:var(--nx-muted)]">Betreff</label>
                            <input type="text" wire:model="versandBetreff" wire:keydown.enter.prevent
                                   class="h-9 w-full rounded-[6px] border border-[color:var(--nx-line-strong)] bg-[color:var(--nx-surface)] px-3 text-sm">
                            <label class="mb-1 mt-3 block text-xs font-semibold text-[color:var(--nx-muted)]">Text</label>
                            <textarea wire:model="versandText" rows="7"
                                      class="block w-full rounded-[6px] border border-[color:var(--nx-line-strong)] bg-[color:var(--nx-surface)] px-3 py-2 text-sm leading-relaxed"></textarea>
                            <div class="mt-1.5 text-xs text-[color:var(--nx-faint)]"><code>{LINK}</code> wird beim Senden zum Link auf die Kundenansicht (fehlt er im Text, hängt der Link darunter). Der Vertrag hängt als PDF an.</div>
                            <div class="mt-3 flex justify-end">
                                <x-nx-button variant="primary" type="button" wire:loading.attr="disabled" wire:target="sendMail"
                                    x-on:click="await $confirm(`„{{ $titel }}“ (v{{ $ct->version ?? 1 }}) als PDF per E-Mail an ${$wire.versandAn || '—'} senden?{{ $ct->status === 'draft' ? '\n\nDer Vertrag gilt danach als versendet und ist hier nicht mehr änderbar.' : '' }}{{ $ct->sent_at ? '\n\nEr wurde am ' . $ct->sent_at->format('d.m.Y') . ' schon einmal versendet.' : '' }}`) && $wire.sendMail()">
                                    @svg('heroicon-o-paper-airplane', 'w-3.5 h-3.5')
                                    <span>Senden</span>
                                </x-nx-button>
                            </div>
                        </div>
                    @endif

                    {{-- Link erscheint erst nach dem Klick und liegt dann schon in der Zwischenablage --}}
                    <div x-show="kopiert" x-cloak style="display: none"
                         class="mt-2 flex flex-wrap items-center gap-2 rounded-[6px] bg-[color:var(--nx-bg)] px-3 py-1.5 text-xs">
                        @svg('heroicon-o-check', 'w-3.5 h-3.5 text-[color:var(--nx-success)]')
                        <span class="font-semibold text-[color:var(--nx-success)]">In die Zwischenablage kopiert</span>
                        <span class="min-w-0 flex-1 truncate text-[color:var(--nx-muted)]" x-text="link"></span>
                    </div>

                    {{-- Vorschau wie bei Rechnungen und Bestellscheinen: A4-Verhaeltnis,
                         der Rahmen entsteht erst beim Aufklappen. --}}
                    <template x-if="pdfOffen">
                        <div class="mt-3 overflow-hidden rounded-[6px] border border-[color:var(--nx-line)] bg-[color:var(--nx-surface)]">
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[color:var(--nx-line)] bg-[color:var(--nx-bg)] px-3 py-1.5 text-xs text-[color:var(--nx-muted)]">
                                <span>{{ $titel }} · v{{ $ct->version ?? 1 }}</span>
                                <span class="flex items-center gap-3">
                                    <button type="button" x-on:click="$refs.pdf.src = $refs.pdf.src"
                                            class="inline-flex cursor-pointer items-center gap-1 border-0 bg-transparent p-0 font-semibold text-[color:var(--nx-accent)]">
                                        @svg('heroicon-o-arrow-path', 'w-3 h-3')
                                        Neu laden
                                    </button>
                                    <a href="{{ $pdfUrl }}?preview=1" target="_blank" rel="noopener" class="inline-flex items-center gap-1 font-semibold text-[color:var(--nx-accent)] no-underline">
                                        @svg('heroicon-o-arrow-top-right-on-square', 'w-3 h-3')
                                        In neuem Tab
                                    </a>
                                    <a href="{{ $pdfUrl }}" class="inline-flex items-center gap-1 font-semibold text-[color:var(--nx-accent)] no-underline">
                                        @svg('heroicon-o-document-arrow-down', 'w-3 h-3')
                                        Herunterladen
                                    </a>
                                </span>
                            </div>
                            <iframe x-ref="pdf" src="{{ $pdfUrl }}?preview=1#view=FitH"
                                    class="block w-full border-0 bg-[color:var(--nx-bg)]"
                                    style="aspect-ratio: 210 / 312; min-height: 640px;"></iframe>
                        </div>
                    </template>

                    @if($versionHistory->isNotEmpty())
                        <div class="mt-2">
                            <button type="button" x-on:click="historyOpen = !historyOpen"
                                    class="flex cursor-pointer items-center gap-1 border-0 bg-transparent p-0 text-xs font-semibold text-[color:var(--nx-muted)] hover:text-[color:var(--nx-text)]">
                                <svg class="h-2.5 w-2.5 transition-transform" :class="historyOpen ? 'rotate-90' : ''"
                                     fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                </svg>
                                <span>{{ $versionHistory->count() }} {{ $versionHistory->count() > 1 ? 'frühere Versionen' : 'frühere Version' }}</span>
                            </button>
                            <div x-show="historyOpen" x-cloak style="display: none" class="mt-1.5 ml-1 border-l-2 border-[color:var(--nx-line)] pl-3">
                                @foreach($versionHistory as $hct)
                                    @php $hs = $statusMeta[$hct->status] ?? $statusMeta['draft']; @endphp
                                    <div class="flex flex-wrap items-center gap-2 py-1 text-xs text-[color:var(--nx-muted)]">
                                        <span class="rounded-full bg-[color:var(--nx-bg)] px-1.5 py-0.5 text-[10px] font-bold tabular-nums">v{{ $hct->version ?? 1 }}</span>
                                        <span class="whitespace-nowrap rounded-full px-2 py-0.5 text-[10px] font-bold"
                                              style="background: {{ $hs['bg'] }}; color: {{ $hs['color'] }};">{{ $hs['label'] }}</span>
                                        <span class="tabular-nums">{{ $hct->created_at->format('d.m.Y') }}</span>
                                        <a href="{{ route('events.contract.pdf', ['event' => $event->slug, 'contractId' => $hct->id]) }}?preview=1" target="_blank" rel="noopener"
                                           class="font-semibold text-[color:var(--nx-accent)] no-underline">PDF</a>
                                        <a href="{{ route('events.public.contract', ['token' => $hct->token]) }}" target="_blank" rel="noopener"
                                           class="font-semibold text-[color:var(--nx-accent)] no-underline">Kundenansicht</a>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @endforeach
        @endif
    </x-events::kachel>

    {{-- Editor Modal (kept as Livewire-modal fallback) --}}
    <x-nx-modal wire:model="showEditModal" size="xl" :hideFooter="true">
        <x-slot name="header">Vertrag bearbeiten</x-slot>
        <form wire:submit.prevent="saveContent" class="space-y-4">
            <div>
                <label class="text-xs font-semibold text-[color:var(--nx-muted)] block mb-1">Typ</label>
                <select wire:model="contractType" class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm">
                    @foreach($typeLabels as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                    @php $currentKey = $contractType; @endphp
                    @if($currentKey && !isset($typeLabels[$currentKey]))
                        <option value="{{ $currentKey }}">{{ $currentKey }}</option>
                    @endif
                </select>
            </div>
            <div>
                <div class="flex items-end justify-between mb-1 gap-3 flex-wrap">
                    <label class="text-xs font-semibold text-[color:var(--nx-muted)]">Inhalt</label>
                    {{-- Toggle: Bearbeiten / Vorschau --}}
                    <div class="inline-flex items-center bg-[color:var(--nx-bg)] border border-[color:var(--nx-line)] rounded-md p-0.5 gap-0.5">
                        <button type="button"
                                wire:click="$set('contractPreviewMode', false)"
                                class="flex items-center gap-1 px-2.5 py-1 rounded text-xs font-semibold transition
                                       {{ ! $contractPreviewMode
                                           ? 'bg-[color:var(--nx-surface)] text-[color:var(--nx-text)] shadow-sm'
                                           : 'text-[color:var(--nx-muted)] hover:text-[color:var(--nx-text)]' }}">
                            @svg('heroicon-o-pencil-square', 'w-3 h-3')
                            Bearbeiten
                        </button>
                        <button type="button"
                                wire:click="toggleContractPreview"
                                class="flex items-center gap-1 px-2.5 py-1 rounded text-xs font-semibold transition
                                       {{ $contractPreviewMode
                                           ? 'bg-[color:var(--nx-surface)] text-[color:var(--nx-text)] shadow-sm'
                                           : 'text-[color:var(--nx-muted)] hover:text-[color:var(--nx-text)]' }}"
                                title="Aktuellen Inhalt mit aufgelösten Platzhaltern ansehen">
                            @svg('heroicon-o-eye', 'w-3 h-3')
                            Vorschau
                        </button>
                    </div>
                </div>

                {{-- Editor — bleibt im DOM (wire:ignore in TinyMCE), wird per
                     CSS versteckt, damit Instanz und Cursor-Position erhalten bleiben. --}}
                <div class="{{ $contractPreviewMode ? 'hidden' : '' }}">
                    @include('events::partials.tinymce-editor', [
                        'wireProperty' => 'contractText',
                        'initial'      => $contractText,
                        'height'       => 600,
                        'uniqueId'     => 'tiny-contract',
                    ])
                    <p class="text-xs text-[color:var(--nx-muted)] mt-2">
                        Formatierung (fett, zentriert, Bilder, Tabellen) über die Toolbar. Platzhalter wie
                        <code class="text-[color:var(--nx-accent)]">{EVENT_NUMBER}</code>,
                        <code class="text-[color:var(--nx-accent)]">{CUSTOMER_COMPANY}</code> etc. werden beim Rendern ersetzt.
                    </p>
                </div>

                {{-- Vorschau — Styles spiegeln das spaetere PDF (pdf/contract.blade.php), damit
                     Zeilenabstand, Abstaende von Absaetzen, Tabellen-Rahmen und Listen-Einzuege
                     dem finalen Output entsprechen. --}}
                @if($contractPreviewMode)
                    <div class="border border-[color:var(--nx-line)] rounded-md bg-[color:var(--nx-surface)] overflow-hidden">
                        <div class="px-3 py-1.5 bg-[rgba(47,158,68,.12)] border-b border-[rgba(47,158,68,.3)] text-xs font-bold uppercase tracking-wider text-[color:var(--nx-success)] flex items-center gap-1.5">
                            @svg('heroicon-o-eye', 'w-3 h-3')
                            Vorschau — Platzhalter sind mit den aktuellen Event-Daten ersetzt
                        </div>
                        <div class="contract-preview-body" style="min-height: 600px; max-height: 600px; overflow-y: auto;">
                            {!! $contractPreviewHtml !!}
                        </div>
                    </div>

                    <style>
                        /* Reproduziert die PDF-Typografie (resources/views/pdf/contract.blade.php),
                           gescopt auf die Preview, damit das App-CSS aussenrum unveraendert bleibt. */
                        .contract-preview-body {
                            font-family: 'DejaVu Sans', Arial, sans-serif;
                            font-size: 10pt;
                            line-height: 1.5;
                            color: var(--nx-text);
                            padding: 24px 32px;
                            background: #fff;
                        }
                        .contract-preview-body h1 { font-size: 18pt; margin: 0 0 6px 0; line-height: 1.2; }
                        .contract-preview-body h2 { font-size: 13pt; margin: 14px 0 6px 0; line-height: 1.3; }
                        .contract-preview-body h3 { font-size: 11pt; margin: 10px 0 4px 0; line-height: 1.3; }
                        .contract-preview-body p  { margin: 6px 0; }
                        .contract-preview-body ul,
                        .contract-preview-body ol { margin: 6px 0 6px 18px; padding: 0; }
                        .contract-preview-body li { margin: 2px 0; }
                        .contract-preview-body table {
                            border-collapse: collapse;
                            width: 100%;
                            margin: 8px 0;
                        }
                        .contract-preview-body th,
                        .contract-preview-body td {
                            border: 1px solid var(--nx-line);
                            padding: 4px 6px;
                            text-align: left;
                        }
                        .contract-preview-body img { max-width: 100%; }
                        .contract-preview-body figure { margin: 8px 0; }
                        .contract-preview-body code {
                            background: var(--nx-bg);
                            padding: 1px 4px;
                            border-radius: 3px;
                        }
                        .contract-preview-body hr {
                            border: 0;
                            border-top: 1px solid var(--nx-line);
                            margin: 10px 0;
                        }
                        /* TinyMCE-Alignment 1:1 wie im PDF */
                        .contract-preview-body p[style*="text-align: center"],
                        .contract-preview-body p[style*="text-align:center"],
                        .contract-preview-body div[style*="text-align: center"],
                        .contract-preview-body div[style*="text-align:center"] { text-align: center; }
                        .contract-preview-body p[style*="text-align: right"],
                        .contract-preview-body p[style*="text-align:right"],
                        .contract-preview-body div[style*="text-align: right"],
                        .contract-preview-body div[style*="text-align:right"] { text-align: right; }
                        .contract-preview-body p[style*="text-align: justify"],
                        .contract-preview-body div[style*="text-align: justify"] { text-align: justify; }
                        .contract-preview-body img[style*="float: left"],
                        .contract-preview-body img[style*="float:left"]   { float: left;  margin: 0 10px 6px 0; }
                        .contract-preview-body img[style*="float: right"],
                        .contract-preview-body img[style*="float:right"]  { float: right; margin: 0 0 6px 10px; }
                    </style>
                @endif

                <div class="mt-2" x-data="{ open: false }">
                    <button type="button" @click="open = !open"
                            class="flex items-center gap-1 text-xs font-semibold text-[color:var(--nx-accent)] hover:text-[var(--nx-accent)] border-0 bg-transparent p-0 cursor-pointer">
                        <svg class="w-2.5 h-2.5 transition-transform" :class="open ? 'rotate-90' : ''"
                             fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                        </svg>
                        Verfügbare Platzhalter
                    </button>
                    <div x-show="open" x-cloak class="grid grid-cols-2 gap-1 mt-2 p-2 bg-[color:var(--nx-bg)] rounded border border-[color:var(--nx-line)]">
                        @foreach(\Platform\Events\Services\ContractRenderer::availablePlaceholders() as $key => $desc)
                            <div class="flex items-center gap-1.5 text-xs">
                                <code class="px-1 py-0.5 bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded text-[color:var(--nx-accent)] font-mono">{{ $key }}</code>
                                <span class="text-[color:var(--nx-muted)] truncate">{{ $desc }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-4 border-t border-[color:var(--nx-line)]">
                <x-nx-button type="button" variant="secondary" wire:click="$set('showEditModal', false)">Abbrechen</x-nx-button>
                <x-nx-button type="submit" variant="primary">Speichern</x-nx-button>
            </div>
        </form>
    </x-nx-modal>
</div>
