#!/usr/bin/env python3
"""Generiert ein draw.io (mxGraph) ER-Diagramm fuer das platforms-events Schema.

Quelle: database/migrations/*.php – Stand nach ALLEN Migrationen
(inkl. Drops von events_articles/_article_groups/_article_packages* und
dem Rename von von/bis/beginn/ende/uhrzeit -> start_time/end_time).
"""
from xml.sax.saxutils import escape as _esc


def escape(s):
    return _esc(str(s), {'"': '&quot;', "'": '&apos;', '\n': '&#10;'})

ROW_H = 24
HEAD_H = 32
W = 300
COL_GAP = 90
TABLE_GAP = 55

# Farb-Paletten pro Domaene: (fill, stroke)
C = {
    'core':     ('#dae8fc', '#6c8ebf'),
    'quote':    ('#d5e8d4', '#82b366'),
    'order':    ('#ffe6cc', '#d79b00'),
    'invoice':  ('#f8cecc', '#b85450'),
    'doc':      ('#e1d5e7', '#9673a6'),
    'pick':     ('#fff2cc', '#d6b656'),
    'feedback': ('#d0cee2', '#56517e'),
    'pricing':  ('#b1ddf0', '#10739e'),
    'board':    ('#cdeb8b', '#36393d'),
    'config':   ('#f5f5f5', '#666666'),
    'log':      ('#eeeeee', '#999999'),
    'ext':      ('#ffffff', '#999999'),
}

# ---------------------------------------------------------------------------
# Tabellen-Definitionen: (spalte, typ, key)  key: PK | FK | UQ | ~FK (soft) | ''
# ---------------------------------------------------------------------------
TS = ('created_at / updated_at / deleted_at', 'timestamp', '')
TS_NO_SD = ('created_at / updated_at', 'timestamp', '')

TABLES = {}

TABLES['events_events'] = ('core', 'Veranstaltung (Aggregat-Wurzel)', [
    ('id', 'bigint', 'PK'),
    ('uuid', 'uuid', 'UQ'),
    ('user_id', 'bigint', 'FK'),
    ('team_id', 'bigint', 'FK'),
    ('event_number', 'varchar(30)', 'UQ'),
    ('name', 'varchar', ''),
    ('customer', 'varchar', ''),
    ('crm_company_id', 'bigint', '~FK'),
    ('group', 'varchar', ''),
    ('location', 'varchar', ''),
    ('start_date / end_date', 'date', ''),
    ('status', 'varchar', ''),
    ('quote_price_mode', 'varchar(10)', ''),
    ('status_changed_at', 'timestamp', ''),
    ('is_highlight', 'boolean', ''),
    ('organizer_contact', 'varchar', ''),
    ('organizer_crm_contact_id', 'bigint', '~FK'),
    ('organizer_contact_onsite', 'varchar', ''),
    ('organizer_onsite_crm_contact_id', 'bigint', '~FK'),
    ('organizer_for_whom', 'varchar', ''),
    ('orderer_company', 'varchar', ''),
    ('orderer_contact', 'varchar', ''),
    ('orderer_via', 'varchar', ''),
    ('orderer_crm_company_id', 'bigint', '~FK'),
    ('orderer_crm_contact_id', 'bigint', '~FK'),
    ('invoice_to', 'varchar', ''),
    ('invoice_crm_company_id', 'bigint', '~FK'),
    ('invoice_contact', 'varchar', ''),
    ('invoice_crm_contact_id', 'bigint', '~FK'),
    ('invoice_date_type', 'varchar', ''),
    ('responsible', 'varchar', ''),
    ('responsible_onsite', 'varchar', ''),
    ('cost_center / cost_carrier', 'varchar', ''),
    ('event_type', 'varchar', ''),
    ('sign_left / sign_right', 'varchar', ''),
    ('mr_data', 'json', ''),
    ('internal_rating', 'varchar(64)', ''),
    ('customer_satisfaction', 'varchar(64)', ''),
    ('rebooking_recommendation', 'varchar(64)', ''),
    ('follow_up_date', 'date', ''),
    ('follow_up_note', 'text', ''),
    ('delivery_address_crm_company_id', 'bigint', '~FK'),
    ('delivery_address', 'varchar', ''),
    ('delivery_location_id', 'bigint', '~FK'),
    ('delivery_note', 'varchar(255)', ''),
    ('inquiry_date / inquiry_time', 'date/varchar', ''),
    ('potential', 'varchar', ''),
    ('forwarded', 'boolean', ''),
    ('forwarding_date / _time', 'date/varchar', ''),
    TS,
])

TABLES['events_event_days'] = ('core', 'Veranstaltungstag', [
    ('id', 'bigint', 'PK'),
    ('uuid', 'uuid', 'UQ'),
    ('user_id', 'bigint', 'FK'),
    ('team_id', 'bigint', 'FK'),
    ('event_id', 'bigint', 'FK'),
    ('label', 'varchar', ''),
    ('day_type', 'varchar(40)', ''),
    ('datum', 'date', ''),
    ('color', 'varchar(20)', ''),
    ('day_of_week', 'varchar(5)', ''),
    ('start_time / end_time', 'varchar(10)', ''),
    ('pers_von / pers_bis', 'varchar(20)', ''),
    ('split_a', 'tinyint', ''),
    ('children_count', 'smallint', ''),
    ('day_status', 'varchar', ''),
    ('sort_order', 'smallint', ''),
    TS,
])

TABLES['events_bookings'] = ('core', 'Raum-/Optionsbuchung', [
    ('id', 'bigint', 'PK'),
    ('uuid', 'uuid', 'UQ'),
    ('user_id', 'bigint', 'FK'),
    ('team_id', 'bigint', 'FK'),
    ('event_id', 'bigint', 'FK'),
    ('location_id', 'bigint', 'FK'),
    ('raum', 'varchar', ''),
    ('datum', 'varchar', ''),
    ('start_time / end_time', 'varchar(10)', ''),
    ('pers', 'varchar(20)', ''),
    ('bestuhlung', 'varchar', ''),
    ('optionsrang', 'varchar(20)', ''),
    ('option_until', 'date', ''),
    ('absprache', 'varchar', ''),
    ('sort_order', 'smallint', ''),
    TS,
])

TABLES['events_schedule_items'] = ('core', 'Ablaufplan-Zeile', [
    ('id', 'bigint', 'PK'),
    ('uuid', 'uuid', 'UQ'),
    ('user_id', 'bigint', 'FK'),
    ('team_id', 'bigint', 'FK'),
    ('event_id', 'bigint', 'FK'),
    ('datum', 'varchar(10)', ''),
    ('start_time / end_time', 'varchar(10)', ''),
    ('beschreibung', 'varchar', ''),
    ('raum', 'varchar', ''),
    ('bemerkung', 'varchar', ''),
    ('linked', 'boolean', ''),
    ('sort_order', 'smallint', ''),
    TS,
])

TABLES['events_event_notes'] = ('core', 'Notiz (liefertext|absprache|vereinbarung)', [
    ('id', 'bigint', 'PK'),
    ('uuid', 'uuid', 'UQ'),
    ('user_id', 'bigint', 'FK'),
    ('team_id', 'bigint', 'FK'),
    ('event_id', 'bigint', 'FK'),
    ('type', 'varchar', ''),
    ('text', 'text', ''),
    ('user_name', 'varchar', ''),
    TS,
])

TABLES['events_quote_items'] = ('quote', 'Angebots-Vorgang (pro Tag)', [
    ('id', 'bigint', 'PK'),
    ('uuid', 'uuid', 'UQ'),
    ('user_id', 'bigint', 'FK'),
    ('team_id', 'bigint', 'FK'),
    ('event_day_id', 'bigint', 'FK'),
    ('typ', 'varchar', ''),
    ('beverage_mode', 'varchar(32)', ''),
    ('status', 'varchar', ''),
    ('artikel / positionen', 'smallint', ''),
    ('umsatz', 'decimal(10,2)', ''),
    ('mwst', 'varchar(20)', ''),
    ('sort_order', 'smallint', ''),
    TS,
])

TABLES['events_quote_positionen'] = ('quote', 'Angebotsposition', [
    ('id', 'bigint', 'PK'),
    ('uuid', 'uuid', 'UQ'),
    ('user_id', 'bigint', 'FK'),
    ('team_id', 'bigint', 'FK'),
    ('quote_item_id', 'bigint', 'FK'),
    ('gruppe', 'varchar(255)', ''),
    ('beverage_mode', 'varchar(32)', ''),
    ('name', 'varchar(500)', ''),
    ('anz / anz2', 'varchar(20)', ''),
    ('start_time / end_time', 'varchar(10)', ''),
    ('inhalt', 'text', ''),
    ('gebinde', 'varchar(80)', ''),
    ('basis_ek / ek / preis', 'decimal(10,2)', ''),
    ('mwst', 'varchar(5)', ''),
    ('procurement_type', 'varchar(16)', ''),
    ('gesamt', 'decimal(10,2)', ''),
    ('bemerkung', 'varchar(500)', ''),
    ('sort_order', 'smallint', ''),
    TS,
])

TABLES['events_quotes'] = ('quote', 'Angebots-Dokument (versioniert)', [
    ('id', 'bigint', 'PK'),
    ('uuid', 'uuid', 'UQ'),
    ('user_id', 'bigint', 'FK'),
    ('team_id', 'bigint', 'FK'),
    ('event_id', 'bigint', 'FK'),
    ('token', 'varchar(64)', 'UQ'),
    ('status', 'varchar(30)', ''),
    ('approval_status', 'varchar(16)', ''),
    ('approver_id', 'bigint', '~FK'),
    ('approval_requested_by', 'bigint', '~FK'),
    ('approval_requested_at', 'timestamp', ''),
    ('approval_decided_at', 'timestamp', ''),
    ('approval_comment', 'text', ''),
    ('valid_until', 'date', ''),
    ('sent_at / responded_at', 'timestamp', ''),
    ('response_note', 'text', ''),
    ('last_viewed_at', 'timestamp', ''),
    ('view_count', 'int', ''),
    ('version', 'int', ''),
    ('parent_id', 'bigint', 'FK'),
    ('is_current', 'boolean', ''),
    ('pdf_snapshot', 'longtext', ''),
    ('attach_floor_plans', 'boolean', ''),
    TS,
])

TABLES['events_order_items'] = ('order', 'Bestell-Vorgang (pro Tag)', [
    ('id', 'bigint', 'PK'),
    ('uuid', 'uuid', 'UQ'),
    ('user_id', 'bigint', 'FK'),
    ('team_id', 'bigint', 'FK'),
    ('event_day_id', 'bigint', 'FK'),
    ('typ', 'varchar', ''),
    ('status', 'varchar', ''),
    ('price_mode', 'varchar(10)', ''),
    ('artikel / positionen', 'smallint', ''),
    ('einkauf', 'decimal(10,2)', ''),
    ('lieferant', 'varchar', ''),
    ('crm_company_id', 'bigint', '~FK'),
    ('crm_contact_id', 'bigint', '~FK'),
    ('empfaenger_tel', 'varchar', ''),
    ('empfaenger_email', 'varchar', ''),
    ('bemerkung', 'text', ''),
    ('order_form_mode', 'varchar(8)', ''),
    ('sort_order', 'smallint', ''),
    TS,
])

TABLES['events_order_positionen'] = ('order', 'Bestellposition', [
    ('id', 'bigint', 'PK'),
    ('uuid', 'uuid', 'UQ'),
    ('user_id', 'bigint', 'FK'),
    ('team_id', 'bigint', 'FK'),
    ('order_item_id', 'bigint', 'FK'),
    ('gruppe', 'varchar(255)', ''),
    ('name', 'varchar(500)', ''),
    ('anz / anz2', 'varchar(20)', ''),
    ('start_time / end_time', 'varchar(10)', ''),
    ('inhalt', 'text', ''),
    ('gebinde', 'varchar(80)', ''),
    ('ek', 'decimal(10,2)', ''),
    ('mwst', 'varchar(5)', ''),
    ('procurement_type', 'varchar(16)', ''),
    ('gesamt', 'decimal(10,2)', ''),
    ('bemerkung', 'varchar(500)', ''),
    ('sort_order', 'smallint', ''),
    TS,
])

TABLES['events_invoices'] = ('invoice', 'Rechnung (versioniert)', [
    ('id', 'bigint', 'PK'),
    ('uuid', 'uuid', 'UQ'),
    ('user_id', 'bigint', 'FK'),
    ('team_id', 'bigint', 'FK'),
    ('event_id', 'bigint', 'FK'),
    ('quote_id', 'bigint', 'FK'),
    ('invoice_number', 'varchar(30)', 'UQ*'),
    ('type', 'varchar(30)', ''),
    ('status', 'varchar(30)', ''),
    ('customer_company', 'varchar(255)', ''),
    ('customer_contact', 'varchar(255)', ''),
    ('customer_address', 'text', ''),
    ('customer_city', 'varchar(255)', ''),
    ('invoice_date / due_date', 'date', ''),
    ('payment_date', 'date', ''),
    ('payment_reference', 'varchar(255)', ''),
    ('netto', 'decimal(12,2)', ''),
    ('mwst_7 / mwst_19', 'decimal(12,2)', ''),
    ('brutto', 'decimal(12,2)', ''),
    ('notes / internal_notes', 'text', ''),
    ('cost_center / cost_carrier', 'varchar(50)', ''),
    ('related_invoice_id', 'bigint', 'FK'),
    ('pdf_snapshot', 'longtext', ''),
    ('token', 'varchar(48)', 'UQ'),
    ('version', 'int', ''),
    ('parent_id', 'bigint', 'FK'),
    ('is_current', 'boolean', ''),
    ('view_count', 'int', ''),
    ('last_viewed_at', 'timestamp', ''),
    ('sent_at / reminded_at', 'timestamp', ''),
    ('reminder_level', 'smallint', ''),
    ('created_by', 'varchar(100)', ''),
    TS,
])

TABLES['events_invoice_items'] = ('invoice', 'Rechnungsposition', [
    ('id', 'bigint', 'PK'),
    ('uuid', 'uuid', 'UQ'),
    ('user_id', 'bigint', 'FK'),
    ('team_id', 'bigint', 'FK'),
    ('invoice_id', 'bigint', 'FK'),
    ('article_id', 'bigint', '~FK'),
    ('gruppe', 'varchar(100)', ''),
    ('name', 'varchar(500)', ''),
    ('description', 'text', ''),
    ('quantity / quantity2', 'decimal(10,2)', ''),
    ('gebinde', 'varchar(80)', ''),
    ('unit_price', 'decimal(10,2)', ''),
    ('mwst_rate', 'smallint', ''),
    ('total', 'decimal(12,2)', ''),
    ('sort_order', 'smallint', ''),
    TS,
])

TABLES['events_contracts'] = ('doc', 'Vertrag / Bestaetigung (versioniert)', [
    ('id', 'bigint', 'PK'),
    ('uuid', 'uuid', 'UQ'),
    ('user_id', 'bigint', 'FK'),
    ('team_id', 'bigint', 'FK'),
    ('event_id', 'bigint', 'FK'),
    ('type', 'varchar(30)', ''),
    ('token', 'varchar(64)', 'UQ'),
    ('status', 'varchar(30)', ''),
    ('content', 'json', ''),
    ('sent_at / signed_at', 'timestamp', ''),
    ('last_viewed_at', 'timestamp', ''),
    ('view_count', 'int', ''),
    ('version', 'int', ''),
    ('parent_id', 'bigint', 'FK'),
    ('is_current', 'boolean', ''),
    ('pdf_snapshot', 'longtext', ''),
    TS,
])

TABLES['events_document_signatures'] = ('doc', 'Signatur — UQ(event_id, role)', [
    ('id', 'bigint', 'PK'),
    ('uuid', 'uuid', 'UQ'),
    ('team_id', 'bigint', 'FK'),
    ('event_id', 'bigint', 'FK'),
    ('user_id', 'bigint', 'FK'),
    ('role', "varchar 'left'|'right'", ''),
    ('signature_image', 'longtext (base64)', ''),
    ('document_hash', 'varchar(64)', ''),
    ('ip_address', 'varchar(45)', ''),
    ('user_agent', 'varchar', ''),
    ('signed_at', 'timestamp', ''),
    TS,
])

TABLES['events_document_templates'] = ('config', 'Dokument-Vorlage — UQ(team_id, slug)', [
    ('id', 'bigint', 'PK'),
    ('uuid', 'uuid', 'UQ'),
    ('user_id', 'bigint', 'FK'),
    ('team_id', 'bigint', 'FK'),
    ('label', 'varchar', ''),
    ('slug', 'varchar', ''),
    ('description', 'text', ''),
    ('color', 'varchar(20)', ''),
    ('placeholders', 'json', ''),
    ('html_content', 'longtext', ''),
    ('is_active', 'boolean', ''),
    ('sort_order', 'int', ''),
    TS,
])

TABLES['events_pick_lists'] = ('pick', 'Packliste', [
    ('id', 'bigint', 'PK'),
    ('uuid', 'uuid', 'UQ'),
    ('user_id', 'bigint', 'FK'),
    ('team_id', 'bigint', 'FK'),
    ('event_id', 'bigint', 'FK'),
    ('title', 'varchar(255)', ''),
    ('status', 'varchar(30)', ''),
    ('token', 'varchar(48)', 'UQ'),
    ('created_by', 'varchar(100)', ''),
    TS,
])

TABLES['events_pick_items'] = ('pick', 'Packlisten-Zeile', [
    ('id', 'bigint', 'PK'),
    ('uuid', 'uuid', 'UQ'),
    ('user_id', 'bigint', 'FK'),
    ('team_id', 'bigint', 'FK'),
    ('pick_list_id', 'bigint', 'FK'),
    ('article_id', 'bigint', '~FK'),
    ('name', 'varchar(500)', ''),
    ('quantity', 'int', ''),
    ('gebinde', 'varchar(80)', ''),
    ('gruppe', 'varchar(255)', ''),
    ('lagerort', 'varchar(100)', ''),
    ('status', 'varchar(30)', ''),
    ('picked_by', 'varchar(100)', ''),
    ('picked_at', 'timestamp', ''),
    ('sort_order', 'smallint', ''),
    TS,
])

TABLES['events_feedback_links'] = ('feedback', 'Feedback-Link', [
    ('id', 'bigint', 'PK'),
    ('uuid', 'uuid', 'UQ'),
    ('user_id', 'bigint', 'FK'),
    ('team_id', 'bigint', 'FK'),
    ('event_id', 'bigint', 'FK'),
    ('label', 'varchar', ''),
    ('audience', 'varchar(30)', ''),
    ('token', 'varchar(48)', 'UQ'),
    ('view_count', 'int', ''),
    ('last_viewed_at', 'timestamp', ''),
    ('is_active', 'boolean', ''),
    TS,
])

TABLES['events_feedback_entries'] = ('feedback', 'Feedback-Antwort', [
    ('id', 'bigint', 'PK'),
    ('uuid', 'uuid', 'UQ'),
    ('team_id', 'bigint', 'FK'),
    ('feedback_link_id', 'bigint', 'FK'),
    ('event_id', 'bigint', 'FK'),
    ('name', 'varchar', ''),
    ('rating_overall', 'tinyint', ''),
    ('rating_location', 'tinyint', ''),
    ('rating_catering', 'tinyint', ''),
    ('rating_organization', 'tinyint', ''),
    ('comment', 'text', ''),
    ('ip_address', 'varchar(45)', ''),
    ('user_agent', 'varchar', ''),
    TS_NO_SD,
])

TABLES['events_flat_rate_rules'] = ('pricing', 'Pauschal-Regel (Expression)', [
    ('id', 'bigint', 'PK'),
    ('uuid', 'uuid', 'UQ'),
    ('team_id', 'bigint', 'FK'),
    ('user_id', 'bigint', 'FK'),
    ('name', 'varchar', ''),
    ('description', 'text', ''),
    ('scope_typs', 'json', ''),
    ('scope_event_types', 'json', ''),
    ('formula', 'longtext', ''),
    ('output_name', 'varchar', ''),
    ('output_gruppe', 'varchar', ''),
    ('output_mwst', 'varchar(10)', ''),
    ('output_procurement_type', 'varchar(40)', ''),
    ('priority', 'smallint', ''),
    ('is_active', 'boolean', ''),
    ('last_error / last_error_at', 'text/timestamp', ''),
    TS,
])

TABLES['events_flat_rate_applications'] = ('pricing', 'Regel-Anwendung (Snapshot)', [
    ('id', 'bigint', 'PK'),
    ('uuid', 'uuid', 'UQ'),
    ('team_id', 'bigint', 'FK'),
    ('user_id', 'bigint', 'FK'),
    ('rule_id', 'bigint', 'FK'),
    ('quote_item_id', 'bigint', 'FK'),
    ('quote_position_id', 'bigint', 'FK'),
    ('input_snapshot', 'json', ''),
    ('result_value', 'decimal(12,2)', ''),
    ('result_breakdown', 'json', ''),
    ('superseded_at', 'timestamp', ''),
    TS_NO_SD,
])

TABLES['events_location_pricing_applications'] = ('pricing', 'Location-Preis-Anwendung', [
    ('id', 'bigint', 'PK'),
    ('uuid', 'uuid', 'UQ'),
    ('team_id', 'bigint', 'FK'),
    ('user_id', 'bigint', 'FK'),
    ('quote_item_id', 'bigint', 'FK'),
    ('location_id', 'bigint', 'FK'),
    ('input_snapshot', 'json', ''),
    ('created_positions', 'json', ''),
    ('superseded_at', 'timestamp', ''),
    TS,
])

TABLES['events_board_slots'] = ('board', 'Board-Spalte', [
    ('id', 'bigint', 'PK'),
    ('uuid', 'varchar(36)', 'UQ'),
    ('event_id', 'bigint', 'FK'),
    ('name', 'varchar', ''),
    ('order', 'int', ''),
    ('user_id', 'bigint', 'FK'),
    ('team_id', 'bigint', 'FK'),
    TS_NO_SD,
])

TABLES['events_board_cards'] = ('board', 'Board-Karte — UQ(event_id, panel_key)', [
    ('id', 'bigint', 'PK'),
    ('uuid', 'varchar(36)', 'UQ'),
    ('event_id', 'bigint', 'FK'),
    ('slot_id', 'bigint', 'FK'),
    ('panel_key', 'varchar(64)', ''),
    ('order', 'int', ''),
    ('user_id', 'bigint', 'FK'),
    ('team_id', 'bigint', 'FK'),
    TS_NO_SD,
])

TABLES['events_mr_field_configs'] = ('config', 'Management-Report-Feld', [
    ('id', 'bigint', 'PK'),
    ('uuid', 'uuid', 'UQ'),
    ('user_id', 'bigint', 'FK'),
    ('team_id', 'bigint', 'FK'),
    ('group_label', 'varchar', ''),
    ('label', 'varchar', ''),
    ('options', 'json', ''),
    ('sort_order', 'int', ''),
    ('is_active', 'boolean', ''),
    TS,
])

TABLES['events_settings'] = ('config', 'Einstellung — UQ(team_id, key)', [
    ('id', 'bigint', 'PK'),
    ('uuid', 'uuid', 'UQ'),
    ('user_id', 'bigint', 'FK'),
    ('team_id', 'bigint', 'FK'),
    ('key', 'varchar', ''),
    ('value', 'longtext', ''),
    TS,
])

TABLES['events_activities'] = ('log', 'Aktivitaets-Feed', [
    ('id', 'bigint', 'PK'),
    ('uuid', 'uuid', 'UQ'),
    ('user_id', 'bigint', 'FK'),
    ('team_id', 'bigint', 'FK'),
    ('event_id', 'bigint', 'FK'),
    ('type', 'varchar(50)', ''),
    ('description', 'varchar', ''),
    ('user', 'varchar (legacy)', ''),
    TS_NO_SD,
])

TABLES['events_app_notifications'] = ('log', 'In-App-Benachrichtigung', [
    ('id', 'bigint', 'PK'),
    ('uuid', 'uuid', 'UQ'),
    ('team_id', 'bigint', 'FK'),
    ('user_id', 'bigint', 'FK'),
    ('type', 'varchar(50)', ''),
    ('title', 'varchar', ''),
    ('body', 'text', ''),
    ('link', 'varchar', ''),
    ('icon', 'varchar(30)', ''),
    ('read_at', 'timestamp', ''),
    TS_NO_SD,
])

TABLES['events_email_log'] = ('log', 'E-Mail-Protokoll', [
    ('id', 'bigint', 'PK'),
    ('uuid', 'uuid', 'UQ'),
    ('user_id', 'bigint', 'FK'),
    ('team_id', 'bigint', 'FK'),
    ('event_id', 'bigint', 'FK'),
    ('type', 'varchar(30)', ''),
    ('to / cc', 'varchar', ''),
    ('subject', 'varchar', ''),
    ('body', 'text', ''),
    ('attachment_name', 'varchar', ''),
    ('status', 'varchar(20)', ''),
    ('sent_by', 'varchar', ''),
    ('tracking_token', 'varchar(48)', 'UQ'),
    ('opened_at', 'timestamp', ''),
    TS_NO_SD,
])

TABLES['events_audit_log'] = ('log', 'Audit-Trail (polymorph)', [
    ('id', 'bigint', 'PK'),
    ('uuid', 'uuid', 'UQ'),
    ('team_id', 'bigint', 'FK'),
    ('auditable_type', 'varchar(120)', ''),
    ('auditable_id', 'bigint', '~FK'),
    ('event_id', 'bigint', 'FK'),
    ('user_id', 'bigint', 'FK'),
    ('user_name', 'varchar(100)', ''),
    ('action', 'varchar(20)', ''),
    ('changes', 'json', ''),
    ('created_at', 'timestamp', ''),
])

# Externe Tabellen (andere Module / Core)
TABLES['users'] = ('ext', 'Core — Platform', [
    ('id', 'bigint', 'PK'),
    ('…', '', ''),
])
TABLES['teams'] = ('ext', 'Core — Platform (Mandant)', [
    ('id', 'bigint', 'PK'),
    ('…', '', ''),
])
TABLES['locations_locations'] = ('ext', 'Modul platform-locations', [
    ('id', 'bigint', 'PK'),
    ('…', '', ''),
])
TABLES['crm_companies'] = ('ext', 'Modul platform-crm (lose Kopplung)', [
    ('id', 'bigint', 'PK'),
    ('…', '', ''),
])
TABLES['crm_contacts'] = ('ext', 'Modul platform-crm (lose Kopplung)', [
    ('id', 'bigint', 'PK'),
    ('…', '', ''),
])
TABLES['commerce_articles'] = ('ext', 'Artikel-Stamm (Commerce) — events_articles\nwurde 2026-05-01 entfernt', [
    ('id', 'bigint', 'PK'),
    ('…', '', ''),
])

# ---------------------------------------------------------------------------
# Beziehungen: (from_table, from_col, to_table, label, soft)
# ---------------------------------------------------------------------------
REL = [
    ('events_event_days', 'event_id', 'events_events', '1:n  cascade', False),
    ('events_bookings', 'event_id', 'events_events', '1:n  cascade', False),
    ('events_schedule_items', 'event_id', 'events_events', '1:n  cascade', False),
    ('events_event_notes', 'event_id', 'events_events', '1:n  cascade', False),
    ('events_quotes', 'event_id', 'events_events', '1:n  cascade', False),
    ('events_contracts', 'event_id', 'events_events', '1:n  cascade', False),
    ('events_document_signatures', 'event_id', 'events_events', '1:n  cascade', False),
    ('events_pick_lists', 'event_id', 'events_events', '1:n  set null', False),
    ('events_invoices', 'event_id', 'events_events', '1:n  set null', False),
    ('events_activities', 'event_id', 'events_events', '1:n  cascade', False),
    ('events_email_log', 'event_id', 'events_events', '1:n  set null', False),
    ('events_audit_log', 'event_id', 'events_events', '1:n  set null', False),
    ('events_feedback_links', 'event_id', 'events_events', '1:n  cascade', False),
    ('events_feedback_entries', 'event_id', 'events_events', '1:n  cascade', False),
    ('events_board_slots', 'event_id', 'events_events', '1:n  cascade', False),
    ('events_board_cards', 'event_id', 'events_events', '1:n  cascade', False),

    ('events_quote_items', 'event_day_id', 'events_event_days', '1:n  cascade', False),
    ('events_order_items', 'event_day_id', 'events_event_days', '1:n  cascade', False),
    ('events_quote_positionen', 'quote_item_id', 'events_quote_items', '1:n  cascade', False),
    ('events_order_positionen', 'order_item_id', 'events_order_items', '1:n  cascade', False),

    ('events_quotes', 'parent_id', 'events_quotes', 'Version 1:n', False),
    ('events_contracts', 'parent_id', 'events_contracts', 'Version 1:n', False),
    ('events_invoices', 'parent_id', 'events_invoices', 'Version 1:n', False),
    ('events_invoices', 'related_invoice_id', 'events_invoices', 'Storno/Gutschrift', False),
    ('events_invoices', 'quote_id', 'events_quotes', 'n:1  set null', False),
    ('events_invoice_items', 'invoice_id', 'events_invoices', '1:n  cascade', False),

    ('events_pick_items', 'pick_list_id', 'events_pick_lists', '1:n  cascade', False),
    ('events_feedback_entries', 'feedback_link_id', 'events_feedback_links', '1:n  cascade', False),

    ('events_flat_rate_applications', 'rule_id', 'events_flat_rate_rules', 'n:1  set null', False),
    ('events_flat_rate_applications', 'quote_item_id', 'events_quote_items', 'n:1  cascade', False),
    ('events_flat_rate_applications', 'quote_position_id', 'events_quote_positionen', 'n:1  set null', False),
    ('events_location_pricing_applications', 'quote_item_id', 'events_quote_items', 'n:1  cascade', False),
    ('events_location_pricing_applications', 'location_id', 'locations_locations', 'n:1  set null', False),
    ('events_bookings', 'location_id', 'locations_locations', 'n:1  set null', False),
    ('events_board_cards', 'slot_id', 'events_board_slots', 'n:1  set null', False),
    ('events_document_signatures', 'user_id', 'users', 'n:1  cascade', False),
    ('events_app_notifications', 'user_id', 'users', 'n:1  cascade', False),

    # weiche Kopplungen (keine DB-Constraint)
    ('events_events', 'crm_company_id', 'crm_companies', 'weich', True),
    ('events_events', 'orderer_crm_company_id', 'crm_companies', 'weich', True),
    ('events_events', 'invoice_crm_company_id', 'crm_companies', 'weich', True),
    ('events_events', 'delivery_address_crm_company_id', 'crm_companies', 'weich', True),
    ('events_events', 'organizer_crm_contact_id', 'crm_contacts', 'weich', True),
    ('events_events', 'organizer_onsite_crm_contact_id', 'crm_contacts', 'weich', True),
    ('events_events', 'orderer_crm_contact_id', 'crm_contacts', 'weich', True),
    ('events_events', 'invoice_crm_contact_id', 'crm_contacts', 'weich', True),
    ('events_events', 'delivery_location_id', 'locations_locations', 'weich', True),
    ('events_order_items', 'crm_company_id', 'crm_companies', 'weich', True),
    ('events_order_items', 'crm_contact_id', 'crm_contacts', 'weich', True),
    ('events_invoice_items', 'article_id', 'commerce_articles', 'weich (FK entfernt)', True),
    ('events_pick_items', 'article_id', 'commerce_articles', 'weich (FK entfernt)', True),
    ('events_quotes', 'approver_id', 'users', 'weich', True),
]

# ---------------------------------------------------------------------------
# Layout: Spalten von links nach rechts
# ---------------------------------------------------------------------------
COLUMNS = [
    ['crm_companies', 'crm_contacts', 'commerce_articles', 'users', 'teams'],
    ['events_events'],
    ['events_event_days', 'events_bookings', 'locations_locations',
     'events_schedule_items', 'events_event_notes'],
    ['events_quote_items', 'events_quote_positionen', 'events_order_items',
     'events_order_positionen'],
    ['events_quotes', 'events_flat_rate_applications', 'events_flat_rate_rules',
     'events_location_pricing_applications'],
    ['events_invoices', 'events_invoice_items', 'events_contracts',
     'events_document_signatures'],
    ['events_pick_lists', 'events_pick_items', 'events_feedback_links',
     'events_feedback_entries', 'events_board_slots', 'events_board_cards'],
    ['events_activities', 'events_email_log', 'events_audit_log',
     'events_app_notifications', 'events_document_templates',
     'events_mr_field_configs', 'events_settings'],
]

Y0 = 120
X0 = 40

pos = {}
for ci, col in enumerate(COLUMNS):
    x = X0 + ci * (W + COL_GAP)
    y = Y0
    for t in col:
        rows = TABLES[t][2]
        h = HEAD_H + len(rows) * ROW_H
        pos[t] = (x, y, h)
        y += h + TABLE_GAP

missing = set(TABLES) - set(pos)
assert not missing, f"nicht platziert: {missing}"

# ---------------------------------------------------------------------------
# XML-Ausgabe
# ---------------------------------------------------------------------------
out = []
add = out.append
add('<mxfile host="app.diagrams.net" version="24.0.0">')
add('  <diagram id="events-er" name="platforms-events · ER-Modell">')
add('    <mxGraphModel dx="1422" dy="800" grid="1" gridSize="10" guides="1" '
    'tooltips="1" connect="1" arrows="1" fold="1" page="1" pageScale="1" '
    'pageWidth="1169" pageHeight="826" math="0" shadow="0">')
add('      <root>')
add('        <mxCell id="0" />')
add('        <mxCell id="1" parent="0" />')

def cell(cid, value, style, parent, x, y, w, h, vertex=True, extra=''):
    add(f'        <mxCell id="{cid}" value="{escape(value)}" style="{style}" '
        f'{"vertex=\"1\"" if vertex else ""} parent="{parent}"{extra}>')
    add(f'          <mxGeometry x="{x}" y="{y}" width="{w}" height="{h}" as="geometry" />')
    add('        </mxCell>')

# Titel
cell('title',
     'platforms-events — ER-Modell (Stand: alle 62 Migrationen angewandt)',
     'text;html=1;fontSize=28;fontStyle=1;align=left;verticalAlign=middle;'
     'strokeColor=none;fillColor=none;', '1', X0, 30, 1200, 40)

TABLE_STYLE = ('shape=table;startSize={hs};container=1;collapsible=1;'
               'childLayout=tableLayout;fixedRows=1;rowLines=0;fontStyle=1;'
               'align=center;resizeLast=1;html=1;fontSize=13;verticalAlign=middle;'
               'fillColor={fill};strokeColor={stroke};swimlaneFillColor=#ffffff;')
ROW_STYLE = ('shape=tableRow;horizontal=0;startSize=0;swimlaneHead=0;swimlaneBody=0;'
             'fillColor=none;collapsible=0;dropTarget=0;points=[[0,0.5],[1,0.5]];'
             'portConstraint=eastwest;top=0;left=0;right=0;bottom=0;')
KEY_STYLE = ('shape=partialRectangle;connectable=0;fillColor=none;align=left;'
             'verticalAlign=middle;strokeColor=none;overflow=hidden;spacingLeft=6;'
             'html=1;fontSize=11;fontStyle=1;fontColor={fc};')
NAME_STYLE = ('shape=partialRectangle;connectable=0;fillColor=none;align=left;'
              'verticalAlign=middle;strokeColor=none;overflow=hidden;spacingLeft=4;'
              'html=1;fontSize=11;')

KEY_COLOR = {'PK': '#b85450', 'UQ': '#6c8ebf', 'UQ*': '#6c8ebf',
             'FK': '#82b366', '~FK': '#d79b00', '': '#000000'}

row_id = {}   # (table, col) -> row cell id
KEY_W = 34

for t, (group, comment, rows) in TABLES.items():
    x, y, h = pos[t]
    fill, stroke = C[group]
    tid = 't_' + t
    header = t if group != 'ext' else f'{t}  (extern)'
    cell(tid, header,
         TABLE_STYLE.format(hs=HEAD_H, fill=fill, stroke=stroke),
         '1', x, y, W, h)
    for ri, (cname, ctype, key) in enumerate(rows):
        rid = f'{tid}_r{ri}'
        cell(rid, '', ROW_STYLE, tid, 0, HEAD_H + ri * ROW_H, W, ROW_H)
        cell(f'{rid}_k', key, KEY_STYLE.format(fc=KEY_COLOR.get(key, '#000000')),
             rid, 0, 0, KEY_W, ROW_H)
        label = cname if not ctype else f'{cname}  <font color="#888888">{ctype}</font>'
        add(f'        <mxCell id="{rid}_n" value="{escape(cname)}'
            f'{escape("  ") + "&lt;font color=&quot;#8a8a8a&quot;&gt;" + escape(ctype) + "&lt;/font&gt;" if ctype else ""}" '
            f'style="{NAME_STYLE}" vertex="1" parent="{rid}">')
        add(f'          <mxGeometry x="{KEY_W}" y="0" width="{W-KEY_W}" height="{ROW_H}" as="geometry" />')
        add('        </mxCell>')
        row_id[(t, cname)] = rid
    # Kommentar unter der Tabelle
    if comment:
        cell(f'{tid}_note', comment,
             'text;html=1;fontSize=10;fontColor=#666666;align=left;'
             'verticalAlign=top;strokeColor=none;fillColor=none;',
             '1', x, y + h + 4, W, 30)

# Kanten
SOLID = ('edgeStyle=entityRelationEdgeStyle;rounded=0;html=1;exitX=0;exitY=0.5;'
         'exitDx=0;exitDy=0;entryX=1;entryY=0.5;entryDx=0;entryDy=0;'
         'startArrow=ERmany;startFill=0;endArrow=ERone;endFill=0;'
         'strokeColor=#4d4d4d;strokeWidth=1.5;fontSize=10;labelBackgroundColor=#ffffff;')
DASH = ('edgeStyle=entityRelationEdgeStyle;rounded=0;html=1;dashed=1;'
        'startArrow=ERmany;startFill=0;endArrow=ERone;endFill=0;'
        'strokeColor=#d79b00;strokeWidth=1.5;fontSize=10;labelBackgroundColor=#ffffff;')

for i, (ft, fc, tt, label, soft) in enumerate(REL):
    src = row_id.get((ft, fc))
    if src is None:
        # Spalte in Sammelzeile? -> auf Tabelle zeigen
        src = 't_' + ft
    dst = row_id.get((tt, 'id'), 't_' + tt)
    style = DASH if soft else SOLID
    add(f'        <mxCell id="e{i}" value="{escape(label)}" style="{style}" '
        f'edge="1" parent="1" source="{src}" target="{dst}">')
    add('          <mxGeometry relative="1" as="geometry" />')
    add('        </mxCell>')

# Legende
lx = X0
ly = max(y + h for (x, y, h) in pos.values()) + 90
legend = (
    '<b>Legende</b><br><br>'
    '<font color="#b85450"><b>PK</b></font> Primaerschluessel &nbsp;·&nbsp; '
    '<font color="#6c8ebf"><b>UQ</b></font> unique &nbsp;·&nbsp; '
    '<font color="#82b366"><b>FK</b></font> echte DB-Constraint &nbsp;·&nbsp; '
    '<font color="#d79b00"><b>~FK</b></font> weiche Kopplung ohne Constraint<br><br>'
    '<b>UQ*</b> = unique zusammengesetzt (siehe Tabellen-Untertitel)<br>'
    'Durchgezogene Linie = FK mit Constraint · gestrichelt/orange = Cross-Modul-Referenz ohne Constraint<br><br>'
    '<b>Nicht gezeichnet:</b> nahezu jede Tabelle hat <i>user_id</i> → users (nullOnDelete) und '
    '<i>team_id</i> → teams (Mandanten-Scope). Diese Kanten sind aus Lesbarkeitsgruenden weggelassen '
    '(nur bei document_signatures / app_notifications gezeigt, dort ist user_id NOT NULL + cascade).<br><br>'
    '<b>Soft Deletes:</b> alle Tabellen mit <i>deleted_at</i> in der Zeitstempel-Zeile. '
    'Log-Tabellen (activities, email_log, audit_log, app_notifications, feedback_entries, '
    'flat_rate_applications, board_*) haben keine.'
)
add(f'        <mxCell id="legend" value="{escape(legend)}" '
    'style="rounded=0;whiteSpace=wrap;html=1;align=left;verticalAlign=top;'
    'fillColor=#f9f9f9;strokeColor=#999999;spacing=10;fontSize=12;" '
    'vertex="1" parent="1">')
add(f'          <mxGeometry x="{lx}" y="{ly}" width="{W*3+COL_GAP*2}" height="260" as="geometry" />')
add('        </mxCell>')

add('      </root>')
add('    </mxGraphModel>')
add('  </diagram>')

# ---------------------------------------------------------------------------
# Seite 2: kompakte Uebersicht — nur Tabellen + Beziehungen
# ---------------------------------------------------------------------------
BW, BH, BGAPX, BGAPY = 250, 46, 80, 46

OVERVIEW = [
    ['crm_companies', 'crm_contacts', 'commerce_articles', 'locations_locations',
     'users', 'teams'],
    ['events_events'],
    ['events_event_days', 'events_bookings', 'events_schedule_items',
     'events_event_notes', 'events_board_slots', 'events_board_cards'],
    ['events_quote_items', 'events_quote_positionen', 'events_order_items',
     'events_order_positionen', 'events_flat_rate_rules',
     'events_flat_rate_applications', 'events_location_pricing_applications'],
    ['events_quotes', 'events_contracts', 'events_document_signatures',
     'events_pick_lists', 'events_pick_items', 'events_feedback_links',
     'events_feedback_entries'],
    ['events_invoices', 'events_invoice_items', 'events_activities',
     'events_email_log', 'events_audit_log', 'events_app_notifications',
     'events_document_templates', 'events_mr_field_configs', 'events_settings'],
]

opos = {}
for ci, col in enumerate(OVERVIEW):
    x = X0 + ci * (BW + BGAPX)
    # events_events vertikal mittig zur laengsten Spalte setzen
    y = Y0 + (0 if len(col) > 1 else 5 * (BH + BGAPY))
    for t in col:
        opos[t] = (x, y)
        y += BH + BGAPY

o = []
o.append('  <diagram id="events-er-overview" name="Uebersicht (Beziehungen)">')
o.append('    <mxGraphModel dx="1422" dy="800" grid="1" gridSize="10" guides="1" '
         'tooltips="1" connect="1" arrows="1" fold="1" page="1" pageScale="1" '
         'pageWidth="1169" pageHeight="826" math="0" shadow="0">')
o.append('      <root>')
o.append('        <mxCell id="0" />')
o.append('        <mxCell id="1" parent="0" />')
o.append('        <mxCell id="ov_title" value="platforms-events — Tabellen-Uebersicht" '
         'style="text;html=1;fontSize=28;fontStyle=1;align=left;strokeColor=none;'
         'fillColor=none;" vertex="1" parent="1">')
o.append(f'          <mxGeometry x="{X0}" y="30" width="900" height="40" as="geometry" />')
o.append('        </mxCell>')

for t, (x, y) in opos.items():
    group = TABLES[t][0]
    fill, stroke = C[group]
    dashed = 'dashed=1;' if group == 'ext' else ''
    label = t if group != 'ext' else t + ' (extern)'
    o.append(f'        <mxCell id="ov_{t}" value="{escape(label)}" '
             f'style="rounded=1;whiteSpace=wrap;html=1;fillColor={fill};'
             f'strokeColor={stroke};{dashed}fontSize=13;fontStyle=1;" '
             'vertex="1" parent="1">')
    o.append(f'          <mxGeometry x="{x}" y="{y}" width="{BW}" height="{BH}" as="geometry" />')
    o.append('        </mxCell>')

# Beziehungen aggregieren: mehrere Spalten zwischen denselben Tabellen -> eine Kante
agg = {}
for ft, fc, tt, label, soft in REL:
    key = (ft, tt, soft)
    agg.setdefault(key, []).append(fc)

OV_SOLID = ('edgeStyle=orthogonalEdgeStyle;rounded=1;html=1;startArrow=ERmany;'
            'startFill=0;endArrow=ERone;endFill=0;strokeColor=#4d4d4d;'
            'strokeWidth=1.5;fontSize=10;labelBackgroundColor=#ffffff;jumpStyle=arc;')
OV_DASH = ('edgeStyle=orthogonalEdgeStyle;rounded=1;html=1;dashed=1;startArrow=ERmany;'
           'startFill=0;endArrow=ERone;endFill=0;strokeColor=#d79b00;'
           'strokeWidth=1.5;fontSize=10;labelBackgroundColor=#ffffff;jumpStyle=arc;')

for i, ((ft, tt, soft), cols) in enumerate(agg.items()):
    lbl = cols[0] if len(cols) == 1 else f'{len(cols)}\u00d7 (z.B. {cols[0]})'
    style = OV_DASH if soft else OV_SOLID
    o.append(f'        <mxCell id="ove{i}" value="{escape(lbl)}" style="{style}" '
             f'edge="1" parent="1" source="ov_{ft}" target="ov_{tt}">')
    o.append('          <mxGeometry relative="1" as="geometry" />')
    o.append('        </mxCell>')

ov_legend = (
    '<b>Legende</b> — durchgezogen: echte FK-Constraint · '
    'gestrichelt/orange: weiche Cross-Modul-Referenz ohne DB-Constraint · '
    'gestrichelter Rahmen: Tabelle aus einem anderen Modul.<br>'
    'Kanten zu <i>users</i>/<i>teams</i> aus jeder Tabelle (user_id/team_id) sind nicht '
    'gezeichnet — nur dort, wo die Spalte NOT NULL ist.<br>'
    'Vollstaendige Spalten mit Typen: Seite <b>platforms-events \u00b7 ER-Modell</b>.'
)
oy = max(y for (x, y) in opos.values()) + BH + 80
o.append(f'        <mxCell id="ov_legend" value="{escape(ov_legend)}" '
         'style="rounded=0;whiteSpace=wrap;html=1;align=left;verticalAlign=top;'
         'fillColor=#f9f9f9;strokeColor=#999999;spacing=10;fontSize=12;" '
         'vertex="1" parent="1">')
o.append(f'          <mxGeometry x="{X0}" y="{oy}" width="{BW*3+BGAPX*2}" height="120" as="geometry" />')
o.append('        </mxCell>')
o.append('      </root>')
o.append('    </mxGraphModel>')
o.append('  </diagram>')

out.extend(o)
add('</mxfile>')

xml = '\n'.join(out)
target = '/Users/cwolf/Coding/Platforms/platform/modules/platforms-events/docs/er-modell.drawio'
with open(target, 'w', encoding='utf-8') as f:
    f.write(xml)
print(f'{target}: {len(TABLES)} Tabellen, {len(REL)} Beziehungen, {len(xml)} Bytes')
