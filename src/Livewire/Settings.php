<?php

namespace Platform\Events\Livewire;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Platform\Events\Livewire\Concerns\HasContractImageUpload;
use Platform\Events\Models\DocumentTemplate;
use Platform\Events\Models\MrFieldConfig;
use Platform\Events\Services\AngebotsDesign;
use Platform\Events\Services\SettingsService;

class Settings extends Component
{
    use WithFileUploads;
    use HasContractImageUpload;

    public function insertImageMarkdown(string $markdown): void
    {
        $this->tplForm['html_content'] = (string) ($this->tplForm['html_content'] ?? '') . $markdown;
    }

    #[Url(as: 'tab', except: 'cost_centers')]
    public string $activeTab = 'cost_centers';

    public array $costCenters     = [];
    public array $costCarriers    = [];
    public array $quoteStatuses   = [];
    public array $orderStatuses   = [];
    public array $eventTypes      = [];
    public array $bestuhlungOptions = [];
    public array $scheduleDescriptions = [];
    public array $dayTypes        = [];
    public array $beverageModes   = [];
    public array $bausteine       = [];
    public string $orderNumberSchema = '';
    public bool $attachFloorPlansDefault = false;
    public int $quoteDefaultValidityDays = 14;

    // Erstinfo-Versand (Lastenheft 2.3.2)
    public bool $initialInfoEnabled = false;
    public ?int $initialInfoTemplateId = null;
    public ?int $initialInfoCommsChannelId = null;
    public string $initialInfoSubject = '';

    // Vertragsmail: Vorlagen fuer Betreff und Text
    // Angebots-Design: Vorlage des Teams plus Bilder, Unterschrift und Schrift
    public string $quoteDesign = 'standard';
    public string $designUnterzeichner = '';
    public string $designFunktion = '';
    public string $designBereichName = '';
    public $designTitel = null;
    public $designSpalte = null;
    public $designLogo = null;
    public $designUnterschrift = null;
    public $designSchrift = null;
    public $designSchriftFett = null;
    public $designBereichBild = null;

    public string $contractMailSubject = '';
    public string $contractMailText = '';

    // Rechnungsstellung ueber easybill
    public bool $easybillEnabled = false;
    public string $easybillMode = 'draft';
    public string $schlussrechnungAbzug = 'positions';
    public string $gutschriftModus = 'related';

    public string $newCostCenter  = '';
    public string $newCostCarrier = '';
    public string $newQuoteStatus = '';
    public string $newOrderStatus = '';
    public string $newEventType   = '';
    public string $newBestuhlung  = '';
    public string $newScheduleDescription = '';
    public string $newDayType     = '';
    public string $newBeverageMode = '';
    public array $newBaustein     = ['name' => '', 'bg' => '#f4f3ee', 'text' => '#787774'];

    // ========== Projektstatus-Felder (frueher Management Report) ==========
    public bool $mrModal = false;
    public ?int $mrEditingId = null;
    public array $mrForm = [
        'group_label' => '',
        'label'       => '',
        'options'     => [], // [['label' => '...', 'color' => 'red|yellow|green|gray'], ...]
        'is_active'   => true,
        // Quelle fuer den automatischen Status ('' = von Hand); bei Bestellungen optional ein Typ
        'source'      => '',
        'source_typ'  => '',
    ];
    public string $mrNewOptionLabel = '';

    /** Erlaubte Farben fuer MR-Optionen (passt zur Detail-Cockpit-Anzeige). */
    public const MR_OPTION_COLORS = ['red', 'yellow', 'green', 'gray'];

    // ========== Document-Templates ==========
    public bool $tplModal = false;
    public ?int $tplEditingId = null;
    public array $tplForm = [
        'label'        => '',
        'slug'         => '',
        'description'  => '',
        'color'        => '#8b6fc0',
        'html_content' => '',
        'is_active'    => true,
    ];
    public $tplHtmlFile = null;

    public function mount(): void
    {
        $this->load();
    }

    protected function teamId(): ?int
    {
        return Auth::user()->currentTeam?->id;
    }

    protected function load(): void
    {
        $teamId = $this->teamId();
        $this->costCenters       = SettingsService::costCenters($teamId);
        $this->costCarriers      = SettingsService::costCarriers($teamId);
        $this->quoteStatuses     = SettingsService::quoteStatuses($teamId);
        $this->orderStatuses     = SettingsService::orderStatuses($teamId);
        $this->eventTypes        = SettingsService::eventTypes($teamId);
        $this->bestuhlungOptions     = SettingsService::bestuhlungOptions($teamId);
        $this->scheduleDescriptions  = SettingsService::scheduleDescriptions($teamId);
        $this->dayTypes              = SettingsService::dayTypes($teamId);
        $this->beverageModes         = SettingsService::beverageModesFull($teamId);
        $this->bausteine             = SettingsService::bausteine($teamId);
        $this->orderNumberSchema     = SettingsService::orderNumberSchema($teamId);
        $this->attachFloorPlansDefault = SettingsService::attachFloorPlansDefault($teamId);
        $this->quoteDefaultValidityDays = SettingsService::quoteDefaultValidityDays($teamId);
        $this->initialInfoEnabled        = SettingsService::initialInfoEnabled($teamId);
        $this->initialInfoTemplateId     = SettingsService::initialInfoTemplateId($teamId);
        $this->initialInfoCommsChannelId = SettingsService::initialInfoCommsChannelId($teamId);
        $this->initialInfoSubject        = SettingsService::initialInfoSubject($teamId);
        $this->quoteDesign               = AngebotsDesign::aktiv($teamId);
        $designOptionen                  = AngebotsDesign::optionen($teamId);
        $this->designUnterzeichner       = $designOptionen['unterzeichner'];
        $this->designFunktion            = $designOptionen['funktion'];
        $this->contractMailSubject       = SettingsService::contractMailSubject($teamId);
        $this->contractMailText          = SettingsService::contractMailText($teamId);
        $this->easybillEnabled           = SettingsService::easybillEnabled($teamId);
        $this->easybillMode              = SettingsService::easybillMode($teamId);
        $this->schlussrechnungAbzug      = SettingsService::schlussrechnungAbzug($teamId);
        $this->gutschriftModus           = SettingsService::gutschriftModus($teamId);
    }

    public function updatedInitialInfoEnabled(bool $value): void
    {
        SettingsService::setInitialInfoEnabled($this->teamId(), $value);
    }

    public function updatedInitialInfoTemplateId($value): void
    {
        $id = is_numeric($value) && (int) $value > 0 ? (int) $value : null;
        $this->initialInfoTemplateId = $id;
        SettingsService::setInitialInfoTemplateId($this->teamId(), $id);
    }

    public function updatedInitialInfoCommsChannelId($value): void
    {
        $id = is_numeric($value) && (int) $value > 0 ? (int) $value : null;
        $this->initialInfoCommsChannelId = $id;
        SettingsService::setInitialInfoCommsChannelId($this->teamId(), $id);
    }

    /** Leer gespeichert heisst: wieder die eingebaute Vorlage. */
    // ---- Angebots-Design ----

    public function updatedQuoteDesign(string $value): void
    {
        AngebotsDesign::setAktiv($this->teamId(), $value);
        $this->quoteDesign = AngebotsDesign::aktiv($this->teamId());
    }

    public function updatedDesignUnterzeichner(string $value): void
    {
        AngebotsDesign::setze($this->teamId(), 'unterzeichner', trim($value));
    }

    public function updatedDesignFunktion(string $value): void
    {
        AngebotsDesign::setze($this->teamId(), 'funktion', trim($value));
    }

    public function updatedDesignTitel(): void        { $this->designBild('titel', 'designTitel', 'titel'); }
    public function updatedDesignSpalte(): void       { $this->designBild('spalte', 'designSpalte', 'spalte'); }
    public function updatedDesignLogo(): void         { $this->designBild('logo', 'designLogo', 'logo'); }
    public function updatedDesignUnterschrift(): void { $this->designBild('unterschrift', 'designUnterschrift', 'unterschrift'); }

    public function updatedDesignSchrift(): void      { $this->designSchriftSpeichern('schrift', 'designSchrift'); }
    public function updatedDesignSchriftFett(): void  { $this->designSchriftSpeichern('schrift_fett', 'designSchriftFett'); }

    /** Bild fuer einen festen Platz (Titel, Spalte, Logo, Unterschrift) ablegen; das alte wird ersetzt. */
    protected function designBild(string $feld, string $prop, string $platz): void
    {
        if (!$this->{$prop}) return;
        $this->resetErrorBag('design');
        try {
            $this->validate([$prop => 'file|mimes:jpg,jpeg,png|max:12288'], [], [$prop => 'Bild']);
            $teamId = $this->teamId();
            $alt = AngebotsDesign::optionen($teamId)[$feld] ?? null;
            AngebotsDesign::setze($teamId, $feld, AngebotsDesign::speichereBild($teamId, $platz, $this->{$prop}));
            AngebotsDesign::loesche($teamId, $alt);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->addError('design', 'Bitte ein JPG oder PNG mit höchstens 12 MB hochladen.');
        } catch (\Throwable $e) {
            $this->addError('design', 'Das Bild konnte nicht gespeichert werden: ' . $e->getMessage());
        } finally {
            $this->{$prop} = null;
        }
    }

    protected function designSchriftSpeichern(string $feld, string $prop): void
    {
        if (!$this->{$prop}) return;
        $this->resetErrorBag('design');
        try {
            $teamId = $this->teamId();
            $alt = AngebotsDesign::optionen($teamId)[$feld] ?? null;
            AngebotsDesign::setze($teamId, $feld, AngebotsDesign::speichereSchrift($teamId, $this->{$prop}));
            AngebotsDesign::loesche($teamId, $alt);
        } catch (\Throwable $e) {
            $this->addError('design', $e->getMessage());
        } finally {
            $this->{$prop} = null;
        }
    }

    /** Bild oder Schrift eines festen Platzes wieder entfernen. */
    public function removeDesignDatei(string $feld): void
    {
        if (!in_array($feld, ['titel', 'spalte', 'logo', 'unterschrift', 'schrift', 'schrift_fett'], true)) return;
        $teamId = $this->teamId();
        $alt = AngebotsDesign::optionen($teamId)[$feld] ?? null;
        AngebotsDesign::setze($teamId, $feld, null);
        AngebotsDesign::loesche($teamId, $alt);
    }

    /** Eigenes Spaltenbild fuer einen Bereich (z. B. „Getränke") hinzufuegen oder ersetzen. */
    public function addDesignBereich(): void
    {
        $this->resetErrorBag('design');
        $name = trim($this->designBereichName);
        if ($name === '' || !$this->designBereichBild) {
            $this->addError('design', 'Bitte den Bereich eintragen und ein Bild wählen.');
            return;
        }
        try {
            $this->validate(['designBereichBild' => 'file|mimes:jpg,jpeg,png|max:12288']);
            $teamId = $this->teamId();
            $o = AngebotsDesign::optionen($teamId);
            $pfad = AngebotsDesign::speichereBild($teamId, 'spalte', $this->designBereichBild);
            $neu = [];
            foreach ($o['bereiche'] as $b) {
                if (mb_strtolower($b['name']) === mb_strtolower($name)) {
                    AngebotsDesign::loesche($teamId, $b['bild']);
                    continue;
                }
                $neu[] = $b;
            }
            $neu[] = ['name' => $name, 'bild' => $pfad];
            AngebotsDesign::setze($teamId, 'bereiche', $neu);
            $this->designBereichName = '';
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->addError('design', 'Bitte ein JPG oder PNG mit höchstens 12 MB hochladen.');
        } catch (\Throwable $e) {
            $this->addError('design', 'Das Bild konnte nicht gespeichert werden: ' . $e->getMessage());
        } finally {
            $this->designBereichBild = null;
        }
    }

    /** Hinterlegte Dateien des Designs mit Vorschau fuer die Einstellungsseite. */
    protected function designDateien(?int $teamId): array
    {
        $o = AngebotsDesign::optionen($teamId);
        $bild = fn (?string $pfad) => $pfad ? ['vorschau' => AngebotsDesign::vorschau($teamId, $pfad)] : null;

        return [
            'titel'        => $bild($o['titel']),
            'spalte'       => $bild($o['spalte']),
            'logo'         => $bild($o['logo']),
            'unterschrift' => $bild($o['unterschrift']),
            'schrift'      => (bool) $o['schrift'],
            'schrift_fett' => (bool) $o['schrift_fett'],
            'bereiche'     => array_map(fn ($b) => ['name' => $b['name'], 'vorschau' => AngebotsDesign::vorschau($teamId, $b['bild'])], $o['bereiche']),
        ];
    }

    public function removeDesignBereich(int $i): void
    {
        $teamId = $this->teamId();
        $o = AngebotsDesign::optionen($teamId);
        if (!isset($o['bereiche'][$i])) return;
        AngebotsDesign::loesche($teamId, $o['bereiche'][$i]['bild']);
        unset($o['bereiche'][$i]);
        AngebotsDesign::setze($teamId, 'bereiche', array_values($o['bereiche']));
    }

    public function updatedContractMailSubject(string $value): void
    {
        SettingsService::setContractMailSubject($this->teamId(), $value);
        if (trim($value) === '') $this->contractMailSubject = SettingsService::CONTRACT_MAIL_DEFAULT_SUBJECT;
    }

    public function updatedContractMailText(string $value): void
    {
        SettingsService::setContractMailText($this->teamId(), $value);
    }

    public function resetContractMail(): void
    {
        SettingsService::setContractMailSubject($this->teamId(), '');
        SettingsService::setContractMailText($this->teamId(), '');
        $this->contractMailSubject = SettingsService::CONTRACT_MAIL_DEFAULT_SUBJECT;
        $this->contractMailText = SettingsService::CONTRACT_MAIL_DEFAULT_TEXT;
    }

    public function updatedInitialInfoSubject(string $value): void
    {
        $this->initialInfoSubject = trim($value);
        SettingsService::setInitialInfoSubject($this->teamId(), $this->initialInfoSubject);
    }

    public function updatedAttachFloorPlansDefault(bool $value): void
    {
        SettingsService::setAttachFloorPlansDefault($this->teamId(), $value);
    }

    public function updatedEasybillEnabled(bool $value): void
    {
        SettingsService::setEasybillEnabled($this->teamId(), $value);
    }

    public function updatedEasybillMode(string $value): void
    {
        $mode = in_array($value, ['draft', 'complete'], true) ? $value : 'draft';
        $this->easybillMode = $mode;
        SettingsService::setEasybillMode($this->teamId(), $mode);
    }

    public function updatedSchlussrechnungAbzug(string $value): void
    {
        SettingsService::setSchlussrechnungAbzug($this->teamId(), $value);
        $this->schlussrechnungAbzug = SettingsService::schlussrechnungAbzug($this->teamId());
    }

    public function updatedGutschriftModus(string $value): void
    {
        SettingsService::setGutschriftModus($this->teamId(), $value);
        $this->gutschriftModus = SettingsService::gutschriftModus($this->teamId());
    }

    public function updatedQuoteDefaultValidityDays(int|string $value): void
    {
        $days = max(1, (int) $value);
        $this->quoteDefaultValidityDays = $days;
        SettingsService::setQuoteDefaultValidityDays($this->teamId(), $days);
    }

    public function addCostCenter(): void      { $this->pushSimple('costCenters', 'newCostCenter'); SettingsService::setCostCenters($this->teamId(), $this->costCenters); }
    public function removeCostCenter(int $i): void { $this->removeAt('costCenters', $i); SettingsService::setCostCenters($this->teamId(), $this->costCenters); }
    public function addCostCarrier(): void     { $this->pushSimple('costCarriers', 'newCostCarrier'); SettingsService::setCostCarriers($this->teamId(), $this->costCarriers); }
    public function removeCostCarrier(int $i): void { $this->removeAt('costCarriers', $i); SettingsService::setCostCarriers($this->teamId(), $this->costCarriers); }
    public function addQuoteStatus(): void     { $this->pushSimple('quoteStatuses', 'newQuoteStatus'); SettingsService::setQuoteStatuses($this->teamId(), $this->quoteStatuses); }
    public function removeQuoteStatus(int $i): void { $this->removeAt('quoteStatuses', $i); SettingsService::setQuoteStatuses($this->teamId(), $this->quoteStatuses); }
    public function addOrderStatus(): void     { $this->pushSimple('orderStatuses', 'newOrderStatus'); SettingsService::setOrderStatuses($this->teamId(), $this->orderStatuses); }
    public function removeOrderStatus(int $i): void { $this->removeAt('orderStatuses', $i); SettingsService::setOrderStatuses($this->teamId(), $this->orderStatuses); }
    public function addEventType(): void       { $this->pushSimple('eventTypes', 'newEventType'); SettingsService::setEventTypes($this->teamId(), $this->eventTypes); }
    public function removeEventType(int $i): void { $this->removeAt('eventTypes', $i); SettingsService::setEventTypes($this->teamId(), $this->eventTypes); }
    public function addBestuhlung(): void      { $this->pushSimple('bestuhlungOptions', 'newBestuhlung'); SettingsService::setBestuhlungOptions($this->teamId(), $this->bestuhlungOptions); }
    public function removeBestuhlung(int $i): void { $this->removeAt('bestuhlungOptions', $i); SettingsService::setBestuhlungOptions($this->teamId(), $this->bestuhlungOptions); }
    public function addScheduleDescription(): void { $this->pushSimple('scheduleDescriptions', 'newScheduleDescription'); SettingsService::setScheduleDescriptions($this->teamId(), $this->scheduleDescriptions); }
    public function removeScheduleDescription(int $i): void { $this->removeAt('scheduleDescriptions', $i); SettingsService::setScheduleDescriptions($this->teamId(), $this->scheduleDescriptions); }
    public function addDayType(): void          { $this->pushSimple('dayTypes', 'newDayType'); SettingsService::setDayTypes($this->teamId(), $this->dayTypes); }
    public function removeDayType(int $i): void { $this->removeAt('dayTypes', $i); SettingsService::setDayTypes($this->teamId(), $this->dayTypes); }
    public function addBeverageMode(): void
    {
        $name = trim($this->newBeverageMode);
        if ($name === '') return;
        // Duplikate per Name (case-insensitive) verhindern.
        foreach ($this->beverageModes as $existing) {
            if (mb_strtolower((string) ($existing['name'] ?? '')) === mb_strtolower($name)) {
                $this->newBeverageMode = '';
                return;
            }
        }
        // „Auf Anfrage"-Substring setzt die Flags vor, damit bestehende
        // Bestaetigungslogik weiterhin greift; sonst beide off.
        $onRequest = SettingsService::isOnRequestBeverageMode($name);
        $this->beverageModes[] = [
            'name'                => $name,
            'hide_unit_price'     => $onRequest,
            'hide_total_price'    => $onRequest,
            'exclude_from_totals' => false,
        ];
        $this->newBeverageMode = '';
        SettingsService::setBeverageModes($this->teamId(), $this->beverageModes);
    }

    public function removeBeverageMode(int $i): void
    {
        $this->removeAt('beverageModes', $i);
        SettingsService::setBeverageModes($this->teamId(), $this->beverageModes);
    }

    /** Schaltet eine Einstellung eines Modus um: Einzelpreis aus, Gesamtpreis aus, nicht in Summe. */
    public function toggleBeverageModeFlag(int $i, string $flag): void
    {
        if (!in_array($flag, ['hide_unit_price', 'hide_total_price', 'exclude_from_totals'], true)) return;
        if (!isset($this->beverageModes[$i])) return;
        $this->beverageModes[$i][$flag] = !($this->beverageModes[$i][$flag] ?? false);
        SettingsService::setBeverageModes($this->teamId(), $this->beverageModes);
    }

    /** Livewire-Property -> SettingsService::set*-Methode (fuer Reorder der Simple-Listen). */
    protected const SIMPLE_LIST_SETTERS = [
        'costCenters'          => 'setCostCenters',
        'costCarriers'         => 'setCostCarriers',
        'quoteStatuses'        => 'setQuoteStatuses',
        'orderStatuses'        => 'setOrderStatuses',
        'eventTypes'           => 'setEventTypes',
        'bestuhlungOptions'    => 'setBestuhlungOptions',
        'scheduleDescriptions' => 'setScheduleDescriptions',
        'dayTypes'             => 'setDayTypes',
        'beverageModes'        => 'setBeverageModes',
    ];

    public function moveSimpleItem(string $list, int $i, int $direction): void
    {
        if (!isset(self::SIMPLE_LIST_SETTERS[$list])) return;
        if ($direction !== -1 && $direction !== 1) return;
        $arr = $this->{$list};
        $j = $i + $direction;
        if (!isset($arr[$i]) || !isset($arr[$j])) return;
        [$arr[$i], $arr[$j]] = [$arr[$j], $arr[$i]];
        $this->{$list} = $arr;
        $setter = self::SIMPLE_LIST_SETTERS[$list];
        SettingsService::{$setter}($this->teamId(), $arr);
    }

    public function saveOrderNumberSchema(): void
    {
        SettingsService::setOrderNumberSchema($this->teamId(), $this->orderNumberSchema);
    }

    public function resetOrderNumberSchema(): void
    {
        $this->orderNumberSchema = \Platform\Events\Services\OrderNumberBuilder::DEFAULT_SCHEMA;
        SettingsService::setOrderNumberSchema($this->teamId(), $this->orderNumberSchema);
    }

    public function addBaustein(): void
    {
        if (trim($this->newBaustein['name']) === '') return;
        $this->bausteine[] = [
            'name'          => trim($this->newBaustein['name']),
            'bg'            => $this->newBaustein['bg']   ?: '#f4f3ee',
            'text'          => $this->newBaustein['text'] ?: '#787774',
            'show_in_quote' => true,
        ];
        $this->newBaustein = ['name' => '', 'bg' => '#f4f3ee', 'text' => '#787774'];
        SettingsService::setBausteine($this->teamId(), $this->bausteine);
    }

    public function removeBaustein(int $i): void
    {
        unset($this->bausteine[$i]);
        $this->bausteine = array_values($this->bausteine);
        SettingsService::setBausteine($this->teamId(), $this->bausteine);
    }

    /** Schaltet `show_in_quote` fuer einen Baustein um. */
    public function toggleBausteinShowInQuote(int $i): void
    {
        if (!isset($this->bausteine[$i])) return;
        $current = (bool) ($this->bausteine[$i]['show_in_quote'] ?? true);
        $this->bausteine[$i]['show_in_quote'] = !$current;
        SettingsService::setBausteine($this->teamId(), $this->bausteine);
    }

    protected function pushSimple(string $list, string $inputProp): void
    {
        $value = trim((string) $this->{$inputProp});
        if ($value === '') return;
        $arr = $this->{$list};
        if (in_array($value, $arr, true)) return;
        $arr[] = $value;
        $this->{$list} = $arr;
        $this->{$inputProp} = '';
    }

    protected function removeAt(string $list, int $i): void
    {
        $arr = $this->{$list};
        unset($arr[$i]);
        $this->{$list} = array_values($arr);
    }

    // ========== MR-Felder ==========

    public function openMrModal(?int $id = null): void
    {
        $this->mrEditingId = $id;
        $this->mrNewOptionLabel = '';
        if ($id) {
            $cfg = MrFieldConfig::where('team_id', $this->teamId())->find($id);
            if (!$cfg) return;
            $this->mrForm = [
                'group_label' => $cfg->group_label,
                'label'       => $cfg->label,
                'options'     => $this->normalizeMrOptions($cfg->options ?? []),
                'is_active'   => (bool) $cfg->is_active,
                'source'      => str_starts_with((string) $cfg->source, 'bestellung') ? 'bestellung' : (string) $cfg->source,
                'source_typ'  => str_starts_with((string) $cfg->source, 'bestellung:') ? substr((string) $cfg->source, strlen('bestellung:')) : '',
            ];
        } else {
            $defaults = ['fehlende Eingabe', 'in Bearbeitung', 'OK', 'abgeschlossen', 'nicht benötigt'];
            $total = count($defaults);
            $opts = [];
            foreach ($defaults as $i => $l) {
                $opts[] = ['label' => $l, 'color' => MrFieldConfig::deriveOptionColor($i, $total, $l)];
            }
            $this->mrForm = [
                'group_label' => '',
                'label'       => '',
                'options'     => $opts,
                'is_active'   => true,
                'source'      => '',
                'source_typ'  => '',
            ];
        }
        $this->mrModal = true;
    }

    /** @param  array<int,mixed>  $options */
    protected function normalizeMrOptions(array $options): array
    {
        $out = [];
        foreach ($options as $o) {
            if (is_array($o)) {
                $l = trim((string) ($o['label'] ?? ''));
                $c = in_array($o['color'] ?? '', self::MR_OPTION_COLORS, true) ? $o['color'] : 'gray';
            } else {
                $l = trim((string) $o);
                $c = 'gray';
            }
            if ($l === '') continue;
            $out[] = ['label' => $l, 'color' => $c];
        }
        return $out;
    }

    public function addMrOption(): void
    {
        $label = trim((string) $this->mrNewOptionLabel);
        if ($label === '') return;
        $i = count($this->mrForm['options']);
        $this->mrForm['options'][] = [
            'label' => $label,
            'color' => MrFieldConfig::deriveOptionColor($i, $i + 1, $label),
        ];
        $this->mrNewOptionLabel = '';
    }

    public function removeMrOption(int $i): void
    {
        if (!isset($this->mrForm['options'][$i])) return;
        unset($this->mrForm['options'][$i]);
        $this->mrForm['options'] = array_values($this->mrForm['options']);
    }

    public function setMrOptionColor(int $i, string $color): void
    {
        if (!in_array($color, self::MR_OPTION_COLORS, true)) return;
        if (!isset($this->mrForm['options'][$i])) return;
        $this->mrForm['options'][$i]['color'] = $color;
    }

    public function moveMrOption(int $i, int $direction): void
    {
        if ($direction !== -1 && $direction !== 1) return;
        $arr = $this->mrForm['options'];
        $j = $i + $direction;
        if (!isset($arr[$i]) || !isset($arr[$j])) return;
        [$arr[$i], $arr[$j]] = [$arr[$j], $arr[$i]];
        $this->mrForm['options'] = $arr;
    }

    public function saveMrField(): void
    {
        $teamId = $this->teamId();
        if (!$teamId) return;

        $label = trim((string) $this->mrForm['label']);
        $group = trim((string) $this->mrForm['group_label']);
        if ($label === '' || $group === '') return;

        $options = $this->normalizeMrOptions($this->mrForm['options'] ?? []);
        $source = $this->mrQuelleAusFormular();

        if ($this->mrEditingId) {
            $cfg = MrFieldConfig::where('team_id', $teamId)->find($this->mrEditingId);
            if ($cfg) {
                $cfg->update([
                    'group_label' => $group,
                    'label'       => $label,
                    'options'     => $options,
                    'source'      => $source,
                    'is_active'   => (bool) $this->mrForm['is_active'],
                ]);
            }
        } else {
            $maxSort = (int) MrFieldConfig::where('team_id', $teamId)->max('sort_order');
            MrFieldConfig::create([
                'team_id'     => $teamId,
                'user_id'     => Auth::id(),
                'group_label' => $group,
                'label'       => $label,
                'options'     => $options,
                'source'      => $source,
                'sort_order'  => $maxSort + 1,
                'is_active'   => (bool) $this->mrForm['is_active'],
            ]);
        }

        $this->mrModal = false;
        $this->mrEditingId = null;
    }

    /** Quelle aus dem Formular: gueltiger Schluessel, bei Bestellungen mit optionalem Typ. null = von Hand. */
    protected function mrQuelleAusFormular(): ?string
    {
        $quelle = (string) ($this->mrForm['source'] ?? '');
        if ($quelle === '' || !array_key_exists($quelle, \Platform\Events\Services\ProjektStatus::quellen())) {
            return null;
        }
        $typ = trim((string) ($this->mrForm['source_typ'] ?? ''));

        return $quelle === 'bestellung' && $typ !== '' ? 'bestellung:' . mb_substr($typ, 0, 60) : $quelle;
    }

    /**
     * Quellen vorschlagen: Felder ohne Quelle bekommen eine, wenn ihr Name
     * eindeutig darauf hinweist (z. B. "Abschlussrechnung" -> Schlussrechnung).
     * Bereits gesetzte Quellen bleiben unberuehrt.
     */
    public function suggestMrSources(): void
    {
        $teamId = $this->teamId();
        if (!$teamId) return;

        $gesetzt = 0;
        foreach (MrFieldConfig::where('team_id', $teamId)->where(fn ($q) => $q->whereNull('source')->orWhere('source', ''))->get() as $cfg) {
            if ($vorschlag = \Platform\Events\Services\ProjektStatus::vorschlag((string) $cfg->label)) {
                $cfg->update(['source' => $vorschlag]);
                $gesetzt++;
            }
        }
        session()->flash('mrSourcesSuggested', $gesetzt > 0
            ? $gesetzt . ($gesetzt === 1 ? ' Feld hat' : ' Felder haben') . ' eine Quelle bekommen. Bitte prüfen und bei Bedarf anpassen.'
            : 'Kein Feld ohne Quelle, dessen Name auf eine Quelle hinweist.');
    }

    public function deleteMrField(int $id): void
    {
        MrFieldConfig::where('team_id', $this->teamId())->where('id', $id)->delete();
    }

    public function toggleMrActive(int $id): void
    {
        $cfg = MrFieldConfig::where('team_id', $this->teamId())->find($id);
        if ($cfg) $cfg->update(['is_active' => !$cfg->is_active]);
    }

    public function moveMrUp(int $id): void
    {
        $cfg = MrFieldConfig::where('team_id', $this->teamId())->find($id);
        if (!$cfg) return;
        $prev = MrFieldConfig::where('team_id', $this->teamId())
            ->where('sort_order', '<', $cfg->sort_order)
            ->orderByDesc('sort_order')->first();
        if ($prev) {
            $a = $cfg->sort_order; $cfg->update(['sort_order' => $prev->sort_order]); $prev->update(['sort_order' => $a]);
        }
    }

    public function moveMrDown(int $id): void
    {
        $cfg = MrFieldConfig::where('team_id', $this->teamId())->find($id);
        if (!$cfg) return;
        $next = MrFieldConfig::where('team_id', $this->teamId())
            ->where('sort_order', '>', $cfg->sort_order)
            ->orderBy('sort_order')->first();
        if ($next) {
            $a = $cfg->sort_order; $cfg->update(['sort_order' => $next->sort_order]); $next->update(['sort_order' => $a]);
        }
    }

    public function resetMrDefaults(): void
    {
        $teamId = $this->teamId();
        if (!$teamId) return;
        MrFieldConfig::where('team_id', $teamId)->forceDelete();
        MrFieldConfig::seedDefaultsFor($teamId, Auth::id());
    }

    // ========== Document-Templates ==========

    public function openTplModal(?int $id = null): void
    {
        $this->tplEditingId = $id;
        if ($id) {
            $tpl = DocumentTemplate::where('team_id', $this->teamId())->find($id);
            if (!$tpl) return;
            $this->tplForm = [
                'label'        => $tpl->label,
                'slug'         => $tpl->slug,
                'description'  => $tpl->description,
                'color'        => $tpl->color ?: '#8b6fc0',
                'html_content' => $this->ensureHtml($tpl->html_content),
                'is_active'    => (bool) $tpl->is_active,
            ];
        } else {
            $this->tplForm = [
                'label'        => '',
                'slug'         => '',
                'description'  => '',
                'color'        => '#8b6fc0',
                'html_content' => '',
                'is_active'    => true,
            ];
        }
        $this->tplModal = true;

        // TinyMCE explizit auf den neuen Inhalt setzen (wire:ignore friert den
        // initial-Wert ein, der Event sorgt fuer Refresh bei jedem Oeffnen).
        $this->dispatch('tinymce-set-content',
            uid: 'tiny-template',
            content: $this->tplForm['html_content']
        );
    }

    public function updatedTplHtmlFile(): void
    {
        if (!$this->tplHtmlFile) return;
        try {
            $path = $this->tplHtmlFile->getRealPath();
            $raw = @file_get_contents($path);
            if ($raw === false) {
                throw new \RuntimeException('Datei konnte nicht gelesen werden.');
            }

            // Nur den <body>-Inhalt uebernehmen, falls ein komplettes HTML-Dokument
            if (preg_match('#<body\b[^>]*>(.*?)</body>#is', $raw, $m)) {
                $raw = $m[1];
            }

            // Scripts/Styles entfernen
            $raw = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $raw);
            $raw = preg_replace('#<style\b[^>]*>.*?</style>#is', '', $raw);

            $this->tplForm['html_content'] = trim($raw);

            $this->dispatch('tinymce-set-content',
                uid: 'tiny-template',
                content: \Platform\Events\Services\ContractRenderer::resolveForEditor($this->tplForm['html_content'])
            );
        } catch (\Throwable $e) {
            session()->flash('tplHtmlFileError', 'HTML-Datei konnte nicht geladen werden: ' . $e->getMessage());
        } finally {
            $this->tplHtmlFile = null;
        }
    }

    /**
     * Liefert HTML fuer den TinyMCE-Editor. Wenn der gespeicherte Inhalt noch
     * Markdown/Plaintext ist (alte Vorlagen vor der TinyMCE-Umstellung), wird
     * einmalig Markdown -> HTML konvertiert. Wird der Text gespeichert, liegt
     * er danach dauerhaft als HTML vor. events-asset://-Schemes werden zu
     * frischen signierten URLs aufgeloest, damit TinyMCE Bilder anzeigt.
     */
    protected function ensureHtml(?string $content): string
    {
        $content = (string) $content;
        if ($content === '') return '';
        $html = preg_match('/<\/?[a-z][a-z0-9]*\b[^>]*>/i', $content)
            ? $content
            : \Platform\Events\Services\ContractRenderer::markdownToHtml($content);
        return \Platform\Events\Services\ContractRenderer::resolveForEditor($html);
    }

    public function saveTemplate(): void
    {
        $teamId = $this->teamId();
        if (!$teamId) return;
        $label = trim((string) $this->tplForm['label']);
        if ($label === '') return;

        $slug = trim((string) $this->tplForm['slug']);
        if ($slug === '') $slug = Str::slug($label);

        // HTML direkt speichern (TinyMCE-Output). Signed-Asset-URLs ins
        // events-asset://-Scheme normalisieren, damit der Text zukunftssicher
        // gespeichert ist (Signatur laeuft sonst nach 24h ab).
        $content = (string) $this->tplForm['html_content'];
        $content = \Platform\Events\Services\ContractRenderer::normalizeAssetUrls($content);

        $data = [
            'label'        => $label,
            'slug'         => $slug,
            'description'  => trim((string) $this->tplForm['description']),
            'color'        => $this->tplForm['color'] ?: '#8b6fc0',
            'html_content' => $content,
            'is_active'    => (bool) $this->tplForm['is_active'],
        ];

        if ($this->tplEditingId) {
            $tpl = DocumentTemplate::where('team_id', $teamId)->find($this->tplEditingId);
            if ($tpl) $tpl->update($data);
        } else {
            $maxSort = (int) DocumentTemplate::where('team_id', $teamId)->max('sort_order');
            DocumentTemplate::create(array_merge($data, [
                'team_id'    => $teamId,
                'user_id'    => Auth::id(),
                'sort_order' => $maxSort + 1,
            ]));
        }

        $this->tplModal = false;
        $this->tplEditingId = null;
    }

    public function deleteTemplate(int $id): void
    {
        DocumentTemplate::where('team_id', $this->teamId())->where('id', $id)->delete();
    }

    public function toggleTemplateActive(int $id): void
    {
        $tpl = DocumentTemplate::where('team_id', $this->teamId())->find($id);
        if ($tpl) $tpl->update(['is_active' => !$tpl->is_active]);
    }

    public function render()
    {
        $teamId = $this->teamId();
        if ($teamId) {
            MrFieldConfig::seedDefaultsFor($teamId, Auth::id());
        }

        $mrFields = $teamId
            ? MrFieldConfig::where('team_id', $teamId)->orderBy('sort_order')->get()
            : collect();

        $templates = $teamId
            ? DocumentTemplate::where('team_id', $teamId)->orderBy('sort_order')->get()
            : collect();

        // Comms-Email-Channels fuer den Erstinfo-Versand (loose coupled).
        // Liefert leere Liste, wenn das CRM-/Comms-Modul nicht installiert ist.
        $commsChannels = collect();
        if ($teamId && class_exists(\Platform\Crm\Models\CommsChannel::class)) {
            try {
                // Kanaele liegen im CRM am Hauptteam – MailKanal sucht dort mit.
                $commsChannels = \Platform\Events\Services\MailKanal::alle($teamId);
            } catch (\Throwable $e) {
                $commsChannels = collect();
            }
        }

        return view('events::livewire.settings', [
            'mrFields'               => $mrFields,
            'templates'              => $templates,
            'commsChannels'          => $commsChannels,
            // Bilder nur laden, wenn der Reiter offen ist (sie kommen als Vorschau mit).
            'designDateien'          => $this->activeTab === 'quote_options' ? $this->designDateien($teamId) : null,
        ])->layout('platform::layouts.app');
    }
}
