<div class="space-y-4 max-w-[960px]">
    @php
        $statusMeta = [
            'draft'    => ['bg' => 'rgba(232,89,12,.12)', 'color' => 'var(--nx-warning)', 'label' => 'Entwurf'],
            'sent'     => ['bg' => 'rgba(25,113,194,.12)', 'color' => 'var(--nx-info)', 'label' => 'Versendet'],
            'signed'   => ['bg' => 'rgba(47,158,68,.12)', 'color' => 'var(--nx-success)', 'label' => 'Unterschrieben'],
            'rejected' => ['bg' => 'rgba(224,49,49,.12)', 'color' => 'var(--nx-danger)', 'label' => 'Abgelehnt'],
        ];
        // Typ-Labels stammen ausschliesslich aus aktiven Dokumentvorlagen.
        $typeLabels = [];
        foreach ($templates as $tpl) {
            if ($tpl->slug) $typeLabels[$tpl->slug] = $tpl->label;
        }
        // Legacy-Fallbacks fuer bereits existierende Vertraege ohne Vorlage
        $legacyLabels = [
            'nutzungsvertrag'     => 'Nutzungsvertrag',
            'optionsbestaetigung' => 'Optionsbestätigung',
        ];

        // Group contracts by root-parent for version history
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
    @endphp

    {{-- Header --}}
    <div class="flex items-center justify-between mb-4">
        <div class="flex items-center gap-2.5">
            <div class="w-[3px] h-4 bg-[color:var(--nx-accent)] rounded-sm"></div>
            <h2 class="text-[0.9rem] font-bold text-[color:var(--nx-text)]">Verträge</h2>
        </div>
        <div class="relative" x-data="{ dropOpen: false }">
            <button type="button" @click="dropOpen = !dropOpen"
                    class="flex items-center gap-1.5 px-3.5 py-1.5 border-0 rounded-md bg-[color:var(--nx-accent)] hover:bg-[color:var(--nx-accent-hover)] text-[color:var(--nx-on-accent)] text-[0.68rem] font-bold cursor-pointer">
                @svg('heroicon-o-plus', 'w-3 h-3')
                Neues Dokument
                @svg('heroicon-o-chevron-down', 'w-2.5 h-2.5 ml-0.5')
            </button>
            <div x-show="dropOpen" @click.outside="dropOpen = false" x-cloak
                 class="absolute right-0 top-[calc(100%+4px)] z-[100] bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-lg p-1 shadow-[var(--nx-shadow-pop)] min-w-[260px]">
                @forelse($templates as $tpl)
                    <button type="button" wire:click="createContract('{{ $tpl->slug }}')" @click="dropOpen = false"
                            class="flex items-center gap-2 w-full px-2.5 py-2 border-0 rounded bg-[color:var(--nx-surface)] hover:bg-[color:var(--nx-hover)] cursor-pointer text-left text-[0.65rem] text-[color:var(--nx-text)] transition">
                        <div class="w-2 h-2 rounded-full flex-shrink-0" style="background: {{ $tpl->color ?: 'var(--nx-tone-violet)' }};"></div>
                        <div class="flex-1 min-w-0">
                            <div class="font-semibold truncate">{{ $tpl->label }}</div>
                            @if($tpl->description)
                                <div class="text-[0.55rem] text-[color:var(--nx-faint)] truncate">{{ $tpl->description }}</div>
                            @endif
                        </div>
                    </button>
                @empty
                    <div class="px-3 py-3 text-center text-[0.6rem] text-[color:var(--nx-faint)]">
                        Noch keine Dokumentvorlagen angelegt.<br>
                        <a href="{{ route('events.settings') }}?tab=templates" class="text-[color:var(--nx-accent)] font-semibold no-underline hover:underline">In Einstellungen anlegen</a>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    @if($contracts->isEmpty())
        <div class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-lg p-10 text-center">
            @svg('heroicon-o-document-text', 'w-10 h-10 text-[color:var(--nx-faint)] mx-auto mb-3')
            <p class="text-[0.72rem] text-[color:var(--nx-muted)] m-0">Noch keine Verträge erstellt.</p>
        </div>
    @else
        {{-- Current contract cards per group --}}
        <div class="space-y-2">
            @foreach($currentByGroup as $rootId => $ct)
                @php
                    $s = $statusMeta[$ct->status] ?? $statusMeta['draft'];
                    $versionHistory = collect($versionGroups[$rootId])->reject(fn($x) => $x->id === $ct->id)->sortBy('version')->values();
                @endphp
                <div>
                    <div class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-lg px-4 py-3.5"
                         x-data="{ historyOpen: false }">
                        <div class="flex items-center gap-3 flex-wrap">
                            <span class="text-[0.58rem] font-bold px-2 py-0.5 rounded-full whitespace-nowrap"
                                  style="background: {{ $s['bg'] }}; color: {{ $s['color'] }};">{{ $s['label'] }}</span>
                            <span class="text-[0.56rem] font-bold px-1.5 py-0.5 rounded-full bg-[color:var(--nx-accent-soft)] text-[color:var(--nx-accent)] border border-[color:var(--nx-line-strong)] flex-shrink-0">v{{ $ct->version ?? 1 }}</span>
                            @if($ct->is_current === false)
                                <span class="text-[0.54rem] font-semibold text-[color:var(--nx-muted)] italic flex-shrink-0">Alte Version</span>
                            @endif

                            <div class="flex-1 min-w-0">
                                <p class="text-[0.72rem] font-semibold text-[color:var(--nx-text)] m-0">
                                    {{ $typeLabels[$ct->type] ?? ($legacyLabels[$ct->type] ?? $ct->type) }} Nr. {{ $event->event_number }}
                                </p>
                                <p class="text-[0.62rem] text-[color:var(--nx-muted)] mt-0.5">
                                    Erstellt am {{ $ct->created_at->format('d.m.Y') }}
                                    @if($ct->sent_at) · Versendet {{ $ct->sent_at->format('d.m.Y') }} @endif
                                </p>
                            </div>

                            <div class="flex gap-1.5 flex-wrap">
                                @if($ct->status === 'draft')
                                    <button wire:click="selectContract({{ $ct->id }}); $wire.openEdit()"
                                            class="px-2.5 py-1 border border-[color:var(--nx-line)] rounded-md bg-[color:var(--nx-surface)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-muted)] text-[0.62rem] font-semibold cursor-pointer">
                                        Editor
                                    </button>
                                @endif
                                <a href="{{ route('events.contract.pdf', ['event' => $event->slug, 'contractId' => $ct->id]) }}" target="_blank"
                                   class="px-2.5 py-1 border border-[color:var(--nx-line)] rounded-md bg-[color:var(--nx-surface)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-muted)] text-[0.62rem] font-semibold no-underline">
                                    PDF
                                </a>
                                <button type="button"
                                        x-data="{ copied: false }"
                                        @click="navigator.clipboard.writeText('{{ route('events.public.contract', ['token' => $ct->token]) }}'); copied = true; setTimeout(() => copied = false, 1500)"
                                        :class="copied ? 'bg-[rgba(47,158,68,.12)] border-[rgba(47,158,68,.3)] text-[color:var(--nx-success)]' : 'bg-[color:var(--nx-surface)] border-[color:var(--nx-line)] text-[color:var(--nx-muted)]'"
                                        class="px-2.5 py-1 border rounded-md hover:bg-[color:var(--nx-hover)] text-[0.62rem] font-semibold cursor-pointer">
                                    <span x-text="copied ? 'Kopiert' : 'Link'"></span>
                                </button>
                                @if($ct->status === 'draft')
                                    <button wire:click="selectContract({{ $ct->id }}); $wire.setStatus('sent')"
                                            class="px-2.5 py-1 border-0 rounded-md bg-[color:var(--nx-accent)] hover:bg-[color:var(--nx-accent-hover)] text-[color:var(--nx-on-accent)] text-[0.62rem] font-bold cursor-pointer">
                                        Versenden
                                    </button>
                                @endif
                                @if(in_array($ct->status, ['sent', 'signed', 'rejected']) && $ct->is_current)
                                    <button x-on:click="if (await $confirm(`Neue Version anlegen?`)) { $wire.selectContract({{ $ct->id }}); $wire.newVersion(); }"
                                            class="px-2.5 py-1 border border-[color:var(--nx-line-strong)] rounded-md bg-[color:var(--nx-surface)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-accent)] text-[0.62rem] font-semibold cursor-pointer">
                                        Neue Version
                                    </button>
                                @endif
                                <button x-on:click="await $confirm(`Vertrag wirklich löschen?`) && $wire.deleteContract({{ $ct->id }})"
                                        class="px-2.5 py-1 border border-[rgba(224,49,49,.3)] rounded-md bg-[rgba(224,49,49,.12)] hover:bg-[rgba(224,49,49,.08)] text-[color:var(--nx-danger)] text-[0.62rem] font-semibold cursor-pointer">
                                    Löschen
                                </button>
                            </div>
                        </div>
                    </div>

                    @if($versionHistory->isNotEmpty())
                        <div class="mt-0.5" x-data="{ historyOpen: false }">
                            <button @click="historyOpen = !historyOpen"
                                    class="flex items-center gap-1 px-2.5 py-0.5 bg-transparent border-0 cursor-pointer text-[0.58rem] font-semibold text-[color:var(--nx-muted)] hover:text-[color:var(--nx-muted)] transition">
                                <svg class="w-2 h-2 transition-transform" :class="historyOpen ? 'rotate-90' : ''"
                                     fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                </svg>
                                <span>{{ $versionHistory->count() }} weitere Version{{ $versionHistory->count() > 1 ? 'en' : '' }}</span>
                            </button>
                            <div x-show="historyOpen" x-cloak class="ml-3.5 border-l-2 border-[color:var(--nx-line-strong)] pl-2.5">
                                @foreach($versionHistory as $hct)
                                    @php $hs = $statusMeta[$hct->status] ?? $statusMeta['draft']; @endphp
                                    <div class="flex items-center gap-2 py-0.5 text-[0.58rem] text-[color:var(--nx-muted)]">
                                        <span class="font-bold text-[color:var(--nx-accent)] bg-[color:var(--nx-accent-soft)] px-1.5 py-0.5 rounded-full text-[0.52rem]">v{{ $hct->version ?? 1 }}</span>
                                        <span class="font-bold px-1.5 py-0.5 rounded-full whitespace-nowrap text-[0.56rem]"
                                              style="background: {{ $hs['bg'] }}; color: {{ $hs['color'] }};">{{ $hs['label'] }}</span>
                                        <span>{{ $hct->created_at->format('d.m.Y') }}</span>
                                        <a href="{{ route('events.contract.pdf', ['event' => $event->slug, 'contractId' => $hct->id]) }}" target="_blank"
                                           class="text-[color:var(--nx-accent)] no-underline font-semibold">PDF</a>
                                        <a href="{{ route('events.public.contract', ['token' => $hct->token]) }}" target="_blank"
                                           class="text-[color:var(--nx-success)] no-underline font-semibold">Ansehen</a>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    {{-- Editor Modal (kept as Livewire-modal fallback) --}}
    <x-nx-modal wire:model="showEditModal" size="xl" :hideFooter="true">
        <x-slot name="header">Vertrag bearbeiten</x-slot>
        <form wire:submit.prevent="saveContent" class="space-y-4">
            <div>
                <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Typ</label>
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
                    <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)]">Inhalt</label>
                    {{-- Toggle: Bearbeiten / Vorschau --}}
                    <div class="inline-flex items-center bg-[color:var(--nx-bg)] border border-[color:var(--nx-line)] rounded-md p-0.5 gap-0.5">
                        <button type="button"
                                wire:click="$set('contractPreviewMode', false)"
                                class="flex items-center gap-1 px-2.5 py-1 rounded text-[0.62rem] font-semibold transition
                                       {{ ! $contractPreviewMode
                                           ? 'bg-[color:var(--nx-surface)] text-[color:var(--nx-text)] shadow-sm'
                                           : 'text-[color:var(--nx-muted)] hover:text-[color:var(--nx-text)]' }}">
                            @svg('heroicon-o-pencil-square', 'w-3 h-3')
                            Bearbeiten
                        </button>
                        <button type="button"
                                wire:click="toggleContractPreview"
                                class="flex items-center gap-1 px-2.5 py-1 rounded text-[0.62rem] font-semibold transition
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
                    <p class="text-[0.58rem] text-[color:var(--nx-muted)] mt-2">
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
                        <div class="px-3 py-1.5 bg-[rgba(47,158,68,.12)] border-b border-[rgba(47,158,68,.3)] text-[0.58rem] font-bold uppercase tracking-wider text-[color:var(--nx-success)] flex items-center gap-1.5">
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
                            class="flex items-center gap-1 text-[0.62rem] font-semibold text-[color:var(--nx-accent)] hover:text-[var(--nx-accent)] border-0 bg-transparent p-0 cursor-pointer">
                        <svg class="w-2.5 h-2.5 transition-transform" :class="open ? 'rotate-90' : ''"
                             fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                        </svg>
                        Verfügbare Platzhalter
                    </button>
                    <div x-show="open" x-cloak class="grid grid-cols-2 gap-1 mt-2 p-2 bg-[color:var(--nx-bg)] rounded border border-[color:var(--nx-line)]">
                        @foreach(\Platform\Events\Services\ContractRenderer::availablePlaceholders() as $key => $desc)
                            <div class="flex items-center gap-1.5 text-[0.6rem]">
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
