<?php

use Platform\Events\Http\Controllers\CalendarIcalController;
use Platform\Events\Http\Controllers\ContractAssetController;
use Platform\Events\Http\Controllers\ContractPdfController;
use Platform\Events\Http\Controllers\InvoicePdfController;
use Platform\Events\Http\Controllers\OrderFormPdfController;
use Platform\Events\Http\Controllers\QuotePdfController;
use Platform\Events\Http\Controllers\ReportPdfController;
use Platform\Events\Http\Controllers\SignatureController;
use Platform\Events\Livewire\Dashboard;
use Platform\Events\Livewire\Detail;
use Platform\Events\Livewire\Manage;
use Platform\Events\Livewire\Settings;

Route::get('/', Dashboard::class)->name('events.dashboard');
Route::get('/liste', Manage::class)->name('events.manage');
Route::get('/va/{slug}', Detail::class)->name('events.show');
Route::get('/einstellungen', Settings::class)->name('events.settings');

// iCal/ICS-Export aller Team-Events (gefiltert per Query-Param).
Route::get('/calendar.ics', [CalendarIcalController::class, 'download'])->name('events.calendar.ics');

// Contract-Editor Asset-Upload (TinyMCE)
Route::post('/contract-assets/upload', [ContractAssetController::class, 'upload'])->name('events.contract-assets.upload');

// Signatur-Flow
Route::post('/va/{event}/sign', [SignatureController::class, 'sign'])->name('events.sign');
Route::delete('/va/{event}/sign/{role}', [SignatureController::class, 'reset'])->name('events.sign.reset');

// PDF-Downloads
Route::get('/va/{event}/angebot/{quoteId}/pdf', [QuotePdfController::class, 'download'])->name('events.quote.pdf');
// Angebot aus easybill zur Ansicht im Browser (Vorschau auf der Seite „Angebote versenden")
Route::get('/va/{event}/angebot/{quoteId}/beleg', [QuotePdfController::class, 'beleg'])->name('events.quote.beleg');
Route::get('/va/{event}/vertrag/{contractId}/pdf', [ContractPdfController::class, 'download'])->name('events.contract.pdf');
Route::get('/va/{event}/rechnung/{invoiceId}/pdf', [InvoicePdfController::class, 'download'])->name('events.invoice.pdf');
// Beleg aus easybill zur Ansicht im Browser (Vorschau in der Rechnungsliste)
Route::get('/va/{event}/rechnung/{invoiceId}/beleg', [InvoicePdfController::class, 'beleg'])->name('events.invoice.beleg');
Route::get('/va/{event}/bestellung/{orderItemId}/bestellschein/pdf', [OrderFormPdfController::class, 'download'])->name('events.order-form.pdf');
Route::get('/va/{event}/projekt-function/pdf', [ReportPdfController::class, 'projektFunction'])->name('events.projekt-function.pdf');
Route::get('/va/{event}/schlussbericht/pdf', [ReportPdfController::class, 'finalReport'])->name('events.final-report.pdf');
Route::get('/va/{event}/function-sheet/pdf', [ReportPdfController::class, 'functionSheet'])->name('events.function-sheet.pdf');
Route::get('/va/{event}/ablaufplan/pdf', [ReportPdfController::class, 'ablaufplan'])->name('events.ablaufplan.pdf');
