<?php

use App\Enums\AppLocale;
use App\Http\Controllers\ExercisePageImageController;
use App\Http\Controllers\ExerciseSourceController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\LogoutController;
use App\Http\Controllers\SpeechController;
use App\Http\Controllers\SurveyExportController;
use App\Http\Middleware\EnsureCompanionChosen;
use App\Livewire\Account\ChangePassword;
use App\Livewire\Achievements;
use App\Livewire\Assignments;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\StaffLogin;
use App\Livewire\Classrooms;
use App\Livewire\Companion\ChooseCompanionPage;
use App\Livewire\Curriculum;
use App\Livewire\Daily;
use App\Livewire\Dashboard;
use App\Livewire\Flashcards;
use App\Livewire\Mistakes;
use App\Livewire\Roleplay\ConversationPage;
use App\Livewire\Roleplay\History;
use App\Livewire\Skills;
use App\Livewire\Surveys;
use App\Livewire\Teachers;
use App\Livewire\Topics;
use Illuminate\Support\Facades\Route;

Route::post('/locale/{locale}', LocaleController::class)
    ->whereIn('locale', AppLocale::values())
    ->name('locale.switch');

Route::middleware('guest')->group(function () {
    Route::view('/', 'public.landing')->name('landing');
    Route::livewire('/login', Login::class)->name('login');
    Route::livewire('/staff/login', StaffLogin::class)->name('login.staff');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', LogoutController::class)->name('logout');
    Route::livewire('/account/password', ChangePassword::class)->name('account.password');
    Route::livewire('/companion', ChooseCompanionPage::class)->name('companion.edit');

    Route::get('/speech/{companion}', SpeechController::class)
        ->middleware('throttle:speech')
        ->name('speech');
});

Route::middleware(['auth', EnsureCompanionChosen::class])->group(function () {
    Route::livewire('/dashboard', Dashboard::class)->name('home');

    Route::livewire('/teachers', Teachers\Index::class)
        ->middleware('can:manageTeachers,App\Models\User')
        ->name('teachers.index');

    Route::livewire('/classrooms', Classrooms\Index::class)
        ->middleware('can:viewAny,App\Models\Classroom')
        ->name('classrooms.index');
    Route::livewire('/classrooms/{classroom}', Classrooms\Show::class)->name('classrooms.show');
    Route::livewire('/classrooms/{classroom}/progress', Classrooms\Progress::class)->name('classrooms.progress');
    Route::livewire('/classrooms/{classroom}/mistakes', Classrooms\Mistakes::class)->name('classrooms.mistakes');
    Route::livewire('/classrooms/{classroom}/promote', Classrooms\Promote::class)->name('classrooms.promote');
    Route::livewire('/classrooms/{classroom}/students/{student}', Classrooms\StudentProgress::class)->whereNumber('student')->name('classrooms.student');

    Route::livewire('/curriculum', Curriculum\Index::class)->name('curriculum.index');
    Route::livewire('/curriculum/{unit}', Curriculum\Show::class)->name('curriculum.show');

    Route::livewire('/flashcards', Flashcards\Index::class)->name('flashcards.index');
    Route::livewire('/flashcards/{unit}', Flashcards\Study::class)->name('flashcards.show');

    Route::livewire('/mistakes', Mistakes\Notebook::class)->name('mistakes.index');

    Route::middleware('feature:daily_practice')->group(function () {
        Route::livewire('/daily', Daily\Index::class)->name('daily.index');
        Route::livewire('/daily/review', Daily\Review::class)->name('daily.review');
        Route::livewire('/daily/{session}', Daily\Practise::class)->whereNumber('session')->name('daily.show');
    });

    Route::livewire('/exercises/create', Skills\CreateExercise::class)->name('exercises.create');
    Route::livewire('/exercises/{exercise}', Skills\ExercisePage::class)->name('exercises.show');
    Route::livewire('/exercises/{exercise}/edit', Skills\EditExercise::class)->name('exercises.edit');
    Route::get('/exercises/{exercise}/source/{index}', ExerciseSourceController::class)
        ->whereNumber('index')
        ->name('exercises.source');
    Route::get('/exercises/{exercise}/pages/{pageImage}', ExercisePageImageController::class)
        ->scopeBindings()
        ->name('exercises.page');

    Route::livewire('/assignments', Assignments\Index::class)->name('assignments.index');
    Route::livewire('/assignments/{assignment}', Assignments\Show::class)->name('assignments.show');

    Route::livewire('/topics', Topics\Index::class)->name('topics.index');
    Route::livewire('/topics/{topic}', Topics\Show::class)->name('topics.show');

    Route::livewire('/achievements', Achievements\Index::class)->name('achievements.index');
    Route::livewire('/class-feed', Achievements\Feed::class)->name('feed.index');
    Route::livewire('/classrooms/{classroom}/feed', Achievements\Feed::class)->name('classrooms.feed');
    Route::livewire('/classmates/{user}', Achievements\Profile::class)->name('classmates.show');

    Route::livewire('/surveys', Surveys\Index::class)->name('surveys.index');
    Route::livewire('/surveys/create', Surveys\Edit::class)
        ->middleware('can:create,App\Models\Survey')
        ->name('surveys.create');
    Route::livewire('/surveys/{survey}/edit', Surveys\Edit::class)->name('surveys.edit');
    Route::livewire('/surveys/{survey}/results', Surveys\Results::class)->name('surveys.results');
    Route::get('/surveys/{survey}/export', SurveyExportController::class)->name('surveys.export');
    Route::livewire('/surveys/{survey}', Surveys\Take::class)->name('surveys.show');

    Route::livewire('/conversations', History::class)->name('conversations.index');
    Route::livewire('/conversations/{conversation}', ConversationPage::class)->name('conversations.show');
});
