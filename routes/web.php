<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\CbtController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\StatusController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/vacancies/{vacancy}', [HomeController::class, 'show'])->name('vacancies.show');

Route::get('/vacancies/{vacancy}/apply', [ApplicationController::class, 'create'])->name('applications.create');
Route::post('/vacancies/{vacancy}/apply', [ApplicationController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('applications.store');
Route::get('/applications/{application}/confirmation', [ApplicationController::class, 'confirmation'])
    ->middleware('signed')
    ->name('applications.confirmation');

Route::get('/status', [StatusController::class, 'show'])->name('status.show');
Route::post('/status', [StatusController::class, 'lookup'])->middleware('throttle:10,1')->name('status.lookup');
Route::post('/status/clear', [StatusController::class, 'clear'])->name('status.clear');

Route::prefix('cbt/{token}')->name('cbt.')->middleware('throttle:120,1')->group(function () {
    Route::get('/', [CbtController::class, 'welcome'])->name('welcome');
    Route::get('/check', [CbtController::class, 'check'])->name('check');
    Route::get('/check/ping', [CbtController::class, 'ping'])->name('check.ping');
    Route::post('/start', [CbtController::class, 'start'])->name('start');
    Route::get('/test', [CbtController::class, 'test'])->name('test');
    Route::post('/answer', [CbtController::class, 'answer'])->name('answer');
    Route::post('/snapshot', [CbtController::class, 'snapshot'])->name('snapshot');
    Route::post('/room-scan', [CbtController::class, 'roomScan'])->name('room-scan');
    Route::post('/recording', [CbtController::class, 'recording'])->name('recording');
    Route::post('/event', [CbtController::class, 'event'])->name('event');
    Route::post('/submit', [CbtController::class, 'submit'])->name('submit');
    Route::get('/finished', [CbtController::class, 'finished'])->name('finished');
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [Admin\AuthController::class, 'create'])->name('login');
        Route::post('/login', [Admin\AuthController::class, 'store'])->middleware('throttle:5,1');
    });

    Route::middleware(['auth', 'active'])->group(function () {
        Route::post('/logout', [Admin\AuthController::class, 'destroy'])->name('logout');
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        Route::resource('departments', Admin\DepartmentController::class)->except('show')
            ->middlewareFor('index', 'can:departments.view')
            ->middlewareFor(['create', 'store'], 'can:departments.create')
            ->middlewareFor(['edit', 'update'], 'can:departments.edit')
            ->middlewareFor('destroy', 'can:departments.delete');

        Route::resource('vacancies', Admin\VacancyController::class)
            ->middlewareFor(['index', 'show'], 'can:vacancies.view')
            ->middlewareFor(['create', 'store'], 'can:vacancies.create')
            ->middlewareFor(['edit', 'update'], 'can:vacancies.edit')
            ->middlewareFor('destroy', 'can:vacancies.delete');
        Route::middleware('can:vacancies.edit')->group(function () {
            Route::post('vacancies/{vacancy}/publish', [Admin\VacancyController::class, 'publish'])->name('vacancies.publish');
            Route::post('vacancies/{vacancy}/close', [Admin\VacancyController::class, 'close'])->name('vacancies.close');
        });

        Route::middleware('can:applications.view')->group(function () {
            Route::get('applications', [Admin\ApplicationController::class, 'index'])->name('applications.index');
            Route::get('applications/export', [Admin\ApplicationController::class, 'export'])->name('applications.export');
            Route::get('invitations', [Admin\InvitationController::class, 'index'])->name('invitations.index');
            Route::get('invitations/example', [Admin\InvitationController::class, 'template'])->name('invitations.template');
            Route::get('applications/{application}', [Admin\ApplicationController::class, 'show'])->name('applications.show');
            Route::get('applications/{application}/documents/{document}', [Admin\ApplicationController::class, 'document'])
                ->whereIn('document', ['cv', 'credentials', 'photo'])
                ->name('applications.document');
        });
        Route::post('invitations', [Admin\InvitationController::class, 'store'])->middleware('can:applications.create')->name('invitations.store');
        Route::middleware('can:applications.edit')->group(function () {
            Route::post('applications/notify', [Admin\ApplicationController::class, 'notify'])->name('applications.notify');
            Route::put('applications/{application}', [Admin\ApplicationController::class, 'update'])->name('applications.update');
        });
        Route::middleware('can:applications.delete')->group(function () {
            Route::delete('applications', [Admin\ApplicationController::class, 'destroyMany'])->name('applications.destroy-many');
            Route::delete('applications/{application}', [Admin\ApplicationController::class, 'destroy'])->name('applications.destroy');
        });

        Route::resource('exams', Admin\ExamController::class)
            ->middlewareFor(['index', 'show'], 'can:exams.view')
            ->middlewareFor(['create', 'store'], 'can:exams.create')
            ->middlewareFor(['edit', 'update'], 'can:exams.edit')
            ->middlewareFor('destroy', 'can:exams.delete');
        Route::middleware('can:exams.view')->group(function () {
            Route::get('exams/{exam}/results', [Admin\ExamController::class, 'results'])->name('exams.results');
            Route::get('exams/{exam}/results/export', [Admin\ExamController::class, 'exportResults'])->name('exams.results.export');
            Route::get('attempts/{attempt}/proctoring', [Admin\ExamController::class, 'proctoring'])->name('attempts.proctoring');
            Route::get('snapshots/{snapshot}', [Admin\ExamController::class, 'snapshot'])->name('snapshots.show');
            Route::get('recordings/{recording}', [Admin\ExamController::class, 'recording'])->name('recordings.show');
            Route::get('questions/template', [Admin\QuestionController::class, 'template'])->name('exams.questions.template');
        });
        Route::middleware('can:exams.edit')->group(function () {
            Route::post('exams/{exam}/results/visibility', [Admin\ExamController::class, 'toggleResults'])->name('exams.results.visibility');
            Route::post('attempts/{attempt}/reset-device', [Admin\ExamController::class, 'resetDevice'])->name('attempts.reset-device');
            Route::post('exams/{exam}/questions', [Admin\QuestionController::class, 'store'])->name('exams.questions.store');
            Route::post('exams/{exam}/questions/import', [Admin\QuestionController::class, 'import'])->name('exams.questions.import');
            Route::get('questions/{question}/edit', [Admin\QuestionController::class, 'edit'])->name('questions.edit');
            Route::put('questions/{question}', [Admin\QuestionController::class, 'update'])->name('questions.update');
            Route::delete('questions/{question}', [Admin\QuestionController::class, 'destroy'])->name('questions.destroy');
        });

        Route::get('password', [Admin\PasswordController::class, 'edit'])->name('password.edit');
        Route::put('password', [Admin\PasswordController::class, 'update'])->name('password.update');

        Route::middleware('can:manage-users')->group(function () {
            Route::resource('users', Admin\UserController::class)->except(['show', 'destroy']);
        });
    });
});
