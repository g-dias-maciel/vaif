<?php

use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\ArtistController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordSetupController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CalibrationController;
use App\Http\Controllers\CalibrationReviewController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ContentController;
use App\Http\Controllers\ConversationAuditController;
use App\Http\Controllers\CopilotController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Finance\ClientController as FinanceClientController;
use App\Http\Controllers\Finance\ContractController as FinanceContractController;
use App\Http\Controllers\Finance\DashboardController as FinanceDashboardController;
use App\Http\Controllers\Finance\DistributionController as FinanceDistributionController;
use App\Http\Controllers\Finance\ExpenseController as FinanceExpenseController;
use App\Http\Controllers\Finance\InvoiceController as FinanceInvoiceController;
use App\Http\Controllers\Finance\MonthlyController as FinanceMonthlyController;
use App\Http\Controllers\Finance\PartnerController as FinancePartnerController;
use App\Http\Controllers\Finance\PaymentController as FinancePaymentController;
use App\Http\Controllers\Finance\SettingController as FinanceSettingController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\ObservedWriteController;
use App\Http\Controllers\PromotionAdminController;
use App\Http\Controllers\RemarketingController;
use App\Http\Controllers\Sales\BacklogController;
use App\Http\Controllers\Sales\CampaignController;
use App\Http\Controllers\Sales\ProspectController;
use App\Http\Controllers\Sales\SalesDashboardController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StaffMetricsController;
use App\Http\Controllers\TeamCalendarController;
use App\Http\Controllers\TeamController;
use App\Models\Lead;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes — Artist-facing CRM
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1');

    // First-password invite (artist created by staff).
    Route::get('/password/set/{token}', [PasswordSetupController::class, 'show'])->name('password.set');
    Route::post('/password/set', [PasswordSetupController::class, 'store'])->middleware('throttle:5,1')->name('password.set.store');
});

// Signed invoice PDFs sent over WhatsApp (no login, signature required).
Route::get('/finance/invoices/{invoice}/pdf-public', [FinanceInvoiceController::class, 'publicPdf'])
    ->middleware('signed')
    ->name('finance.invoices.public-pdf');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/', DashboardController::class)->name('dashboard');

    // ---- Artist tabs (artist + staff-with-selected-artist) ----
    Route::middleware(['role:artist,staff', 'artist.context'])->group(function () {
        Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');

        Route::get('/clients', [ClientController::class, 'index'])->name('clients.index');
        Route::delete('/clients/{lead}', [ClientController::class, 'destroy'])->name('clients.destroy');

        Route::get('/remarketing', [RemarketingController::class, 'index'])->name('remarketing.index');
        Route::post('/remarketing/{lead}/contact', [RemarketingController::class, 'contact'])->name('remarketing.contact');

        Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
        Route::post('/bookings/block', [BookingController::class, 'block'])->name('bookings.block');

        Route::get('/config', [SettingsController::class, 'index'])->name('settings.index');
        Route::post('/config/toggle', [SettingsController::class, 'toggle'])->name('settings.toggle');
        Route::post('/config/waha/connect', [SettingsController::class, 'connectWaha'])->name('settings.waha.connect');
        Route::post('/config/waha/relink', [SettingsController::class, 'relinkWaha'])->name('settings.waha.relink');
        Route::post('/config/waha/restart', [SettingsController::class, 'restartWaha'])->name('settings.waha.restart');
        Route::post('/config/payment', [SettingsController::class, 'updatePayment'])->name('settings.payment');
        Route::post('/config/negotiation', [SettingsController::class, 'updateNegotiation'])->name('settings.negotiation');
        Route::post('/config/styles', [SettingsController::class, 'updateStyles'])->name('settings.styles');
        Route::post('/config/studio', [SettingsController::class, 'updateStudio'])->name('settings.studio');
        Route::post('/config/blocked-numbers', [SettingsController::class, 'updateBlockedNumbers'])->name('settings.blocked-numbers');
        Route::post('/config/selling', [SettingsController::class, 'updateSelling'])->name('settings.selling');
        Route::post('/config/google', [SettingsController::class, 'connectGoogle'])->name('settings.google.connect');
        Route::post('/config/google/detect', [SettingsController::class, 'detectGoogleCalendars'])->name('settings.google.detect');
        Route::post('/config/google/sync', [SettingsController::class, 'syncGoogle'])->name('settings.google.sync');
        Route::post('/config/google/recheck', [SettingsController::class, 'recheckGoogle'])->name('settings.google.recheck');
        Route::post('/config/google/disconnect', [SettingsController::class, 'disconnectGoogle'])->name('settings.google.disconnect');
        Route::post('/pricing/bulk', [SettingsController::class, 'storePricingBulk'])->name('pricing.bulk');
        Route::post('/pricing/add-location', [SettingsController::class, 'addLocation'])->name('pricing.add-location');
        Route::post('/pricing/add-size', [SettingsController::class, 'addSize'])->name('pricing.add-size');
    });

    // ---- Shared (artist + staff): lead detail + booking actions ----
    Route::middleware('role:artist,staff')->group(function () {
        Route::get('/leads/{lead}', [LeadController::class, 'show'])->name('leads.show');
        Route::post('/leads/{lead}/agent', [LeadController::class, 'toggleAgent'])->name('leads.agent.toggle');
        Route::post('/leads/{lead}/contact-gate', [LeadController::class, 'decideContactGate'])->name('leads.contact-gate');
        Route::get('/leads/{lead}/conversation', [LeadController::class, 'conversation'])->name('leads.conversation');
        Route::post('/leads/{lead}/notes', [LeadController::class, 'storeNote'])->name('leads.notes.store');
        Route::post('/leads/{lead}/return-chat', [LeadController::class, 'returnChat'])->name('leads.return-chat');
        Route::post('/projects/{project}/schedule', [LeadController::class, 'scheduleProject'])->name('projects.schedule');
        Route::post('/projects/{project}/lost', [LeadController::class, 'markLost'])->name('projects.mark-lost');
        Route::post('/projects/{project}/handoff/accept', [LeadController::class, 'acceptHandoff'])->name('projects.handoff.accept');
        Route::post('/projects/{project}/handoff/return', [LeadController::class, 'returnHandoff'])->name('projects.handoff.return');
        Route::post('/projects/{project}/confirm-deposit', [LeadController::class, 'confirmDeposit'])->name('projects.confirm-deposit');
        Route::post('/projects/{project}/complete', [LeadController::class, 'completeProject'])->name('projects.complete');

        // Observe mode's review queue: booking, quote, deposit and reschedule
        // suggestions that need one explicit human decision.
        Route::post('/observed-writes/{write}/decision', [ObservedWriteController::class, 'decide'])->name('observed-writes.decide');

        // Tattoos used to be a separate entity; a Lead is now the project.
        // Keep old links working with a permanent redirect.
        Route::get('/tattoos/{lead}', fn (Lead $lead) => redirect()
            ->route('leads.show', $lead, 301))->name('tattoos.show');

        Route::post('/bookings/{slot}/unblock', [BookingController::class, 'unblock'])->name('bookings.unblock');
        Route::post('/bookings/{slot}/confirm-deposit', [BookingController::class, 'confirmDeposit'])->name('bookings.confirm-deposit');
        Route::post('/bookings/{slot}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
        Route::get('/bookings/{slot}/reschedule', [BookingController::class, 'rescheduleForm'])->name('bookings.reschedule');
        Route::post('/bookings/{slot}/reschedule', [BookingController::class, 'reschedule'])->name('bookings.reschedule.store');
    });

    // ---- VAIF staff (full access + artist management) ----
    Route::middleware('role:staff')->group(function () {
        Route::get('/artists', [ArtistController::class, 'index'])->name('artists.index');
        Route::get('/artists/create', [ArtistController::class, 'create'])->name('artists.create');
        Route::post('/artists', [ArtistController::class, 'store'])->name('artists.store');
        Route::get('/artists/{artist}/select', [ArtistController::class, 'select'])->name('artists.select');
        Route::get('/artists/{artist}/edit', [ArtistController::class, 'edit'])->name('artists.edit');
        Route::get('/artists/{artist}/landing-page', [ArtistController::class, 'landingPage'])->name('artists.landing-page');
        Route::post('/artists/{artist}/intake-link', [ArtistController::class, 'intakeLink'])->name('artists.intake-link');
        Route::put('/artists/{artist}', [ArtistController::class, 'update'])->name('artists.update');
        Route::delete('/artists/{artist}', [ArtistController::class, 'destroy'])->name('artists.destroy');
        Route::get('/artists/{artist}', [ArtistController::class, 'show'])->name('artists.show');
        Route::post('/artists/{artist}/invite', [ArtistController::class, 'resendInvite'])->name('artists.invite');
        Route::post('/artists/{artist}/toggle', [ArtistController::class, 'toggleAgent'])->name('artists.toggle');

        Route::get('/team', [TeamController::class, 'index'])->name('team.index');
        Route::get('/team/create', [TeamController::class, 'create'])->name('team.create');
        Route::post('/team', [TeamController::class, 'store'])->name('team.store');
        Route::get('/team/{user}/edit', [TeamController::class, 'edit'])->name('team.edit');
        Route::put('/team/{user}', [TeamController::class, 'update'])->name('team.update');
        Route::delete('/team/{user}', [TeamController::class, 'destroy'])->name('team.destroy');
        Route::post('/team/{user}/google-calendar', [TeamController::class, 'connectGoogle'])->name('team.google.connect');
        Route::post('/team/{user}/google-calendar/detect', [TeamController::class, 'detectGoogleCalendars'])->name('team.google.detect');
        Route::post('/team/{user}/google-calendar/sync', [TeamController::class, 'syncGoogle'])->name('team.google.sync');
        Route::delete('/team/{user}/google-calendar', [TeamController::class, 'disconnectGoogle'])->name('team.google.disconnect');

        Route::get('/calendar', [TeamCalendarController::class, 'index'])->name('calendar.index');
        Route::get('/calendar/create', [TeamCalendarController::class, 'create'])->name('calendar.events.create');
        Route::post('/calendar', [TeamCalendarController::class, 'store'])->name('calendar.events.store');
        Route::get('/calendar/{event}/edit', [TeamCalendarController::class, 'edit'])->name('calendar.events.edit');
        Route::put('/calendar/{event}', [TeamCalendarController::class, 'update'])->name('calendar.events.update');
        Route::delete('/calendar/{event}', [TeamCalendarController::class, 'destroy'])->name('calendar.events.destroy');

        Route::get('/copilot', [CopilotController::class, 'index'])->name('copilot.index');
        Route::post('/copilot/generate', [CopilotController::class, 'generate'])->name('copilot.generate');
        Route::get('/copilot/{report}', [CopilotController::class, 'show'])->name('copilot.show');

        // Blog content cockpit: weekly calendar, AI draft, Copilot review,
        // admin approval and GitHub publishing.
        Route::get('/content', [ContentController::class, 'index'])->name('content.index');
        Route::post('/content/generate', [ContentController::class, 'generate'])->name('content.generate');
        Route::post('/content/topics', [ContentController::class, 'storeTopic'])->name('content.topics.store');
        Route::get('/content/{post}', [ContentController::class, 'show'])->name('content.show');
        Route::post('/content/{post}/approve', [ContentController::class, 'approve'])->name('content.approve');
        Route::post('/content/{post}/regenerate', [ContentController::class, 'regenerate'])->name('content.regenerate');
        Route::post('/content/{post}/reject', [ContentController::class, 'reject'])->name('content.reject');
        Route::post('/content/{post}/publish', [ContentController::class, 'retryPublish'])->name('content.publish');
        Route::post('/content/{post}/reset', [ContentController::class, 'reset'])->name('content.reset');

        Route::get('/metrics', [StaffMetricsController::class, 'index'])->name('metrics.index');
        Route::post('/leads/{lead}/audit', [ConversationAuditController::class, 'store'])->name('leads.audit');
        Route::get('/calibration', [CalibrationController::class, 'index'])->name('calibration.index');
        Route::get('/calibration/{artist}', [CalibrationController::class, 'show'])->name('calibration.show');
        Route::post('/calibration/{artist}/mode', [CalibrationController::class, 'updateMode'])->name('calibration.mode');
        Route::post('/calibration/{artist}/webhook', [CalibrationController::class, 'updateWebhook'])->name('calibration.webhook');
        Route::post('/calibration/{artist}/leads/{lead}/mock', [CalibrationController::class, 'mock'])->name('calibration.mock');
        Route::post('/calibration/{artist}/drafts/{draft}/media-note', [CalibrationController::class, 'mediaNote'])->name('calibration.media-note');
        Route::post('/calibration/{artist}/drafts/{draft}/review', [CalibrationReviewController::class, 'store'])->name('calibration.review');
        Route::delete('/calibration/{artist}/drafts/{draft}/review', [CalibrationReviewController::class, 'destroy'])->name('calibration.review.destroy');

        Route::get('/promotions', [PromotionAdminController::class, 'index'])->name('promotions.index');
        Route::get('/promotions/create', [PromotionAdminController::class, 'create'])->name('promotions.create');
        Route::post('/promotions', [PromotionAdminController::class, 'store'])->name('promotions.store');
        Route::get('/promotions/{promotion}/edit', [PromotionAdminController::class, 'edit'])->name('promotions.edit');
        Route::put('/promotions/{promotion}', [PromotionAdminController::class, 'update'])->name('promotions.update');
        Route::post('/promotions/{promotion}/activate', [PromotionAdminController::class, 'activate'])->name('promotions.activate');
        Route::post('/promotions/{promotion}/pause', [PromotionAdminController::class, 'pause'])->name('promotions.pause');
        Route::post('/promotions/{promotion}/end', [PromotionAdminController::class, 'end'])->name('promotions.end');
    });

    // ---- Internal sales CRM (VAIF's own pipeline) ----
    Route::middleware('role:sales,staff')->prefix('sales')->name('sales.')->group(function () {
        Route::get('/', SalesDashboardController::class)->name('dashboard');
        Route::get('/pipeline', [ProspectController::class, 'index'])->name('pipeline');

        Route::get('/prospects/create', [ProspectController::class, 'create'])->name('prospects.create');
        Route::post('/prospects', [ProspectController::class, 'store'])->name('prospects.store');
        Route::get('/prospects/{prospect}', [ProspectController::class, 'show'])->name('prospects.show');
        Route::get('/prospects/{prospect}/edit', [ProspectController::class, 'edit'])->name('prospects.edit');
        Route::put('/prospects/{prospect}', [ProspectController::class, 'update'])->name('prospects.update');
        Route::post('/prospects/{prospect}/stage', [ProspectController::class, 'updateStage'])->name('prospects.stage');
        Route::post('/prospects/{prospect}/next-action', [ProspectController::class, 'updateNextAction'])->name('prospects.next-action');
        Route::post('/prospects/{prospect}/activities', [ProspectController::class, 'storeActivity'])->name('prospects.activities.store');
        Route::post('/prospects/{prospect}/activities/{activity}/complete', [ProspectController::class, 'completeActivity'])->name('prospects.activities.complete');
        Route::post('/prospects/{prospect}/outcome', [ProspectController::class, 'recordOutcome'])->name('prospects.outcome');
        Route::post('/prospects/{prospect}/check-chat', [ProspectController::class, 'checkChat'])->name('prospects.check-chat');
        Route::get('/prospects/{prospect}/draft', [ProspectController::class, 'draft'])->name('prospects.draft');
        Route::post('/prospects/{prospect}/draft/send', [ProspectController::class, 'sendDraft'])->name('prospects.draft.send');
        Route::delete('/prospects/{prospect}', [ProspectController::class, 'destroy'])->name('prospects.destroy');
        Route::post('/prospects/{prospect}/assign', [ProspectController::class, 'assign'])->name('prospects.assign');
        Route::post('/prospects/{prospect}/handoff', [ProspectController::class, 'handoff'])->name('prospects.handoff');

        Route::get('/backlog', [BacklogController::class, 'index'])->name('backlog');
        Route::post('/backlog/{prospect}/promote', [BacklogController::class, 'promote'])->name('backlog.promote');
        Route::get('/campaigns', [CampaignController::class, 'index'])->name('campaigns.index');
    });

    // ---- Finance (staff only; a `finance` role can join this group later) ----
    Route::middleware('role:staff')->prefix('finance')->name('finance.')->group(function () {
        Route::get('/', [FinanceDashboardController::class, 'index'])->name('dashboard');
        Route::get('/clients', [FinanceDashboardController::class, 'clients'])->name('clients');
        Route::get('/clients/{prospect}', [FinanceClientController::class, 'show'])->name('clients.show');
        Route::post('/clients/{prospect}/remind', [FinanceClientController::class, 'remind'])->name('clients.remind');
        Route::get('/months', [FinanceMonthlyController::class, 'index'])->name('months');
        Route::post('/months/distribution', [FinanceDistributionController::class, 'store'])->name('months.distribution');

        Route::get('/expenses', [FinanceExpenseController::class, 'index'])->name('expenses.index');
        Route::get('/expenses/create', [FinanceExpenseController::class, 'create'])->name('expenses.create');
        Route::post('/expenses', [FinanceExpenseController::class, 'store'])->name('expenses.store');
        Route::get('/expenses/copy', [FinanceExpenseController::class, 'copyForm'])->name('expenses.copy');
        Route::post('/expenses/copy', [FinanceExpenseController::class, 'copy'])->name('expenses.copy.store');
        Route::post('/expenses/generate-recurring', [FinanceExpenseController::class, 'generateRecurring'])->name('expenses.generate-recurring');
        Route::get('/expenses/{expense}/edit', [FinanceExpenseController::class, 'edit'])->name('expenses.edit');
        Route::put('/expenses/{expense}', [FinanceExpenseController::class, 'update'])->name('expenses.update');
        Route::post('/expenses/{expense}/paid', [FinanceExpenseController::class, 'markPaid'])->name('expenses.paid');
        Route::post('/expenses/{expense}/cancel', [FinanceExpenseController::class, 'cancel'])->name('expenses.cancel');
        Route::delete('/expenses/{expense}', [FinanceExpenseController::class, 'destroy'])->name('expenses.destroy');

        Route::get('/clients/{prospect}/contract/create', [FinanceContractController::class, 'create'])->name('contracts.create');
        Route::post('/clients/{prospect}/contract', [FinanceContractController::class, 'store'])->name('contracts.store');
        Route::get('/contracts/{contract}/edit', [FinanceContractController::class, 'edit'])->name('contracts.edit');
        Route::put('/contracts/{contract}', [FinanceContractController::class, 'update'])->name('contracts.update');
        Route::post('/contracts/{contract}/generate-invoice', [FinanceContractController::class, 'generateInvoice'])->name('contracts.generate-invoice');
        Route::post('/contracts/{contract}/finish', [FinanceContractController::class, 'finish'])->name('contracts.finish');

        Route::get('/invoices', [FinanceInvoiceController::class, 'index'])->name('invoices.index');
        Route::get('/invoices/create', [FinanceInvoiceController::class, 'create'])->name('invoices.create');
        Route::post('/invoices', [FinanceInvoiceController::class, 'store'])->name('invoices.store');
        Route::post('/invoices/remind-overdue', [FinanceInvoiceController::class, 'remindOverdue'])->name('invoices.remind-overdue');
        Route::get('/invoices/{invoice}/edit', [FinanceInvoiceController::class, 'edit'])->name('invoices.edit');
        Route::put('/invoices/{invoice}', [FinanceInvoiceController::class, 'update'])->name('invoices.update');
        Route::get('/invoices/{invoice}', [FinanceInvoiceController::class, 'show'])->name('invoices.show');
        Route::post('/invoices/{invoice}/approve', [FinanceInvoiceController::class, 'approve'])->name('invoices.approve');
        Route::post('/invoices/{invoice}/resend', [FinanceInvoiceController::class, 'resend'])->name('invoices.resend');
        Route::post('/invoices/{invoice}/remind', [FinanceInvoiceController::class, 'remind'])->name('invoices.remind');
        Route::post('/invoices/{invoice}/cancel', [FinanceInvoiceController::class, 'cancel'])->name('invoices.cancel');
        Route::get('/invoices/{invoice}/pdf', [FinanceInvoiceController::class, 'pdf'])->name('invoices.pdf');
        Route::get('/invoices/{invoice}/receipt', [FinanceInvoiceController::class, 'receipt'])->name('invoices.receipt');

        Route::get('/payments', [FinancePaymentController::class, 'index'])->name('payments.index');
        Route::post('/payments', [FinancePaymentController::class, 'store'])->name('payments.store');

        Route::get('/settings', [FinanceSettingController::class, 'edit'])->name('settings');
        Route::put('/settings', [FinanceSettingController::class, 'update'])->name('settings.update');
        Route::post('/settings/partners', [FinancePartnerController::class, 'store'])->name('partners.store');
        Route::put('/settings/partners/{partner}', [FinancePartnerController::class, 'update'])->name('partners.update');
        Route::delete('/settings/partners/{partner}', [FinancePartnerController::class, 'destroy'])->name('partners.destroy');
    });
});
