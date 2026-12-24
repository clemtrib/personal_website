<?php

use App\Http\Controllers\{
    BillPaymentController,
    DashboardController,
    FreelancerController,
    LegalController,
    OnboardingController,
    OvhController,
    ProfileReportController,
    SPAController,
    GoogleAuthController,
    ContactController,
    ProjectController,
    SubscriptionController,
    SupportController,
    TaskDashboardController,
    TaskController,
    TaskMessageController,
    TaskProjectController,
    TaskInvoiceController,
};
use App\Services\GoogleMeetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Route;

/* Starter Laravel + VueJS */

Route::get('/', [SPAController::class, 'load'])->name('home');
Route::get('/me', [SPAController::class, 'portfolio'])->name('cv');

Route::get('/download', [SPAController::class, 'download'])->name('cv.download');

/* Onboarding */
Route::middleware(['auth', 'verified', 'subscribed'])->group(function () {
    Route::get('/onboarding', [OnboardingController::class, 'show'])->name('onboarding');
    Route::post('/onboarding/billing', [OnboardingController::class, 'saveBilling'])->name('onboarding.billing');
    Route::post('/onboarding/customer', [OnboardingController::class, 'saveCustomer'])->name('onboarding.customer');
    Route::post('/onboarding/profile', [OnboardingController::class, 'saveProfile'])->name('onboarding.profile');
    Route::post('/onboarding/complete', [OnboardingController::class, 'complete'])->name('onboarding.complete');
});

Route::prefix('dashboard')->middleware(['auth', 'verified', 'subscribed', 'onboarded'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/clear-cache', [DashboardController::class, 'clearCache'])->name('dashboard.cache');
    Route::get('/clear-timeslots-table', [DashboardController::class, 'clearTimeslotsTable'])->name('dashboard.clearTimeslotsTable');
});

require __DIR__ . '/settings.php';
require __DIR__ . '/auth.php';

/* Abonnements Stripe */
Route::get('/subscription/pricing', [SubscriptionController::class, 'pricing'])->name('subscription.pricing');

Route::prefix('subscription')->middleware(['auth', 'verified'])->group(function () {
    Route::post('/checkout', [SubscriptionController::class, 'checkout'])->name('subscription.checkout');
    Route::get('/success', [SubscriptionController::class, 'success'])->name('subscription.success');
    Route::get('/portal', [SubscriptionController::class, 'portal'])->name('subscription.portal');
    Route::post('/cancel', [SubscriptionController::class, 'cancel'])->name('subscription.cancel');
});

/* CRUD */
require __DIR__ . '/messages.php';
require __DIR__ . '/experiences.php';
require __DIR__ . '/education.php';
require __DIR__ . '/hobbies.php';
require __DIR__ . '/skills.php';
require __DIR__ . '/pages.php';
require __DIR__ . '/meets.php';
require __DIR__ . '/customers.php';
require __DIR__ . '/bills.php';
require __DIR__ . '/exports.php';
require __DIR__ . '/service-offers.php';
require __DIR__ . '/contracts.php';

/** TASKS MANAGER */
Route::prefix('projects_manager')->middleware(['auth', 'verified', 'subscribed', 'onboarded'])->group(function () {
	// Dashboard
	Route::get('/dashboard', [TaskDashboardController::class, 'index'])->name('projects_manager.dashboard');

	// Contacts
	Route::get('/contacts', [ContactController::class, 'index'])->name('contact.list');
	Route::get('/contacts/create', [ContactController::class, 'form'])->name('contact.create');
	Route::post('/contacts/create', [ContactController::class, 'store']);
	Route::get('/contacts/{contact}/show', [ContactController::class, 'show'])->name('contact.show');
	Route::put('/contacts/{contact}', [ContactController::class, 'update'])->name('contact.update');
	Route::delete('/contacts/{contact}', [ContactController::class, 'destroy'])->name('contact.destroy');

	// Projects
	Route::get('/projects', [TaskProjectController::class, 'index'])->name('project.list');
	Route::get('/projects/create', [TaskProjectController::class, 'form'])->name('project.create');
	Route::post('/projects/create', [TaskProjectController::class, 'store']);
	Route::get('/projects/{project}/show', [TaskProjectController::class, 'show'])->name('project.show');
	Route::put('/projects/{project}', [TaskProjectController::class, 'update'])->name('project.update');
	Route::delete('/projects/{project}', [TaskProjectController::class, 'destroy'])->name('project.destroy');
	Route::get('/projects/{project}/stats', [TaskProjectController::class, 'stats'])->name('project.stats');

	// Tasks
	Route::get('/tasks', [TaskController::class, 'index'])->name('task.list');
    Route::get('/tasks/archives', [TaskController::class, 'archives'])->name('task.archives');
	Route::get('/tasks/create', [TaskController::class, 'form'])->name('task.create');
	Route::post('/tasks/create', [TaskController::class, 'store']);
	Route::get('/tasks/{task}/view', [TaskController::class, 'view'])->name('task.view');;
	Route::post('/tasks/{task}/update-status', [TaskController::class, 'updateStatus']);
	Route::get('/tasks/{task}/show', [TaskController::class, 'show'])->name('tasks.show');
	Route::put('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
	Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');
	Route::put('/tasks/{task}/status', [TaskController::class, 'updateStatus']);

	// Messages
	Route::get('/tasks/{task}/messages', [TaskMessageController::class, 'index'])->name('tasks.messages.index');
	Route::post('/tasks/{task}/messages', [TaskMessageController::class, 'store'])->name('tasks.messages.store');
	Route::get('/tasks/{task}/messages/{message}', [TaskMessageController::class, 'show'])->name('tasks.messages.show');
	Route::put('/tasks/{task}/messages/{message}', [TaskMessageController::class, 'update'])->name('tasks.messages.update');
	Route::delete('/tasks/{task}/messages/{message}', [TaskMessageController::class, 'destroy'])->name('tasks.messages.destroy');

	// Invoices
	Route::get('/invoices/create', [TaskInvoiceController::class, 'create']);
	Route::get('/invoices/get-tasks', [TaskInvoiceController::class, 'getTasks']);
	Route::post('/invoices/generate', [TaskInvoiceController::class, 'generate']);

	// Users
	Route::get('/contact', [ContactController::class, 'index']);
	Route::get('/contact/{user}', [ContactController::class, 'show']);
	Route::get('/contact/{user}/tasks', [ContactController::class, 'tasks']);
});

/* Front: affichage des données */
Route::prefix('api/spa')->group(function () {
    Route::get('/list', [SPAController::class, 'index'])->name('spa.index');
    Route::get('/timeslots/{date}', [SPAController::class, 'getMeetingTimeslots'])->name('spa.timeslots');
});

/* OVH: gestion des images */
Route::get('uploads-ovh/{filename}', [OvhController::class, 'getFile']);

/* OVH: déploiement — POST + en-tête X-Deploy-Token (voir deploy.yml), sans CSRF, limité à 10 appels/min */
Route::prefix('deploy')->middleware('throttle:10,1')->group(function () {
    Route::post('/run-migrations', [OvhController::class, 'runMigrations']);
    Route::post('/clear-cache', [OvhController::class, 'clearCache']);
    Route::post('/storage-link', [OvhController::class, 'storageLink']);
});

/* Page publique de confirmation de paiement */
Route::get('/pay/{hash}/confirm', [BillPaymentController::class, 'confirm'])->name('bills.paymentConfirm');

/* Pages légales */
Route::get('/conditions-utilisation', [LegalController::class, 'terms'])->name('legal.terms');
Route::get('/politique-confidentialite', [LegalController::class, 'privacy'])->name('legal.privacy');

/* Support */
Route::get('/support', [SupportController::class, 'show'])->name('support');
Route::post('/support', [SupportController::class, 'store'])->name('support.store');

/* Répertoire public de freelancers */
Route::get('/freelancers', [FreelancerController::class, 'index'])->name('freelancers.index');
Route::get('/freelancers/{slug}', [FreelancerController::class, 'show'])->name('freelancers.show');
Route::post('/freelancers/{slug}/report', [ProfileReportController::class, 'store'])->name('freelancers.report');

Route::get('/google/redirect', [GoogleAuthController::class, 'redirect']);
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('google.callback');
Route::get('/auth/google/crm/redirect', [GoogleAuthController::class, 'crmRedirect'])->name('google.crm.redirect');

Route::get('/auth/google', function (GoogleMeetService $meet): RedirectResponse {
    return Redirect::away($meet->getAuthUrl());
})->name('google.auth');
