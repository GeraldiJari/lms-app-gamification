<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Student\CourseController;
use App\Http\Controllers\Student\SessionController as StudentSessionController;
use App\Http\Controllers\Student\MaterialController as StudentMaterialController;
use App\Http\Controllers\Student\AssignmentController as StudentAssignmentController;
use App\Http\Controllers\Admin\SubmissionDownloadController;
use App\Http\Controllers\Student\QuizController as StudentQuizController;
use App\Http\Controllers\Student\ProfileController as StudentProfileController;
use App\Http\Controllers\Student\CollectionController;
use App\Http\Controllers\Student\NotificationController;


Route::get('/phpinfo', function () {
    return phpinfo();
});


Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [
    DashboardController::class,
    'index'
])
->middleware(['auth', 'verified'])
->name('dashboard');

Route::post('/courses/join', [
    CourseController::class,
    'join',
])->name('student.courses.join');

Route::middleware('auth')->group(function () {

    Route::get('/profile', [
        ProfileController::class,
        'edit'
    ])->name('profile.edit');


    Route::patch('/profile', [
        ProfileController::class,
        'update'
    ])->name('profile.update');


    Route::delete('/profile', [
        ProfileController::class,
        'destroy'
    ])->name('profile.destroy');

});

Route::middleware('auth')
    ->get(
        '/admin/submissions/{submission}/download',
        SubmissionDownloadController::class
    )
    ->name('admin.submissions.download');

Route::middleware(['auth','student'])
    ->prefix('learning')
    ->group(function(){

        Route::get('/', [
            StudentDashboardController::class,
            'index'
        ])->name('student.dashboard');

        // Student Profile
        Route::get('/profile', [
            StudentProfileController::class,
            'index'
        ])->name('student.profile.index');

        Route::patch('/profile/customization', [
            StudentProfileController::class,
            'update'
        ])->name('student.profile.customization.update');

        Route::post(
            '/learning/courses/{course}/sessions/{session}/materials/{material}/complete',
            [\App\Http\Controllers\Student\MaterialController::class, 'complete']
        )->middleware('auth')
        ->name('student.materials.complete');

        Route::post(
            '/learning/courses/{course}/sessions/{session}/materials/{material}/uncomplete',
            [\App\Http\Controllers\Student\MaterialController::class, 'uncomplete']
        )->middleware('auth')
        ->name('student.materials.uncomplete');

        // Courses
        Route::get('/courses', [
            CourseController::class,
            'index'
        ])->name('student.courses');

        Route::get('/courses/{course}',[
            CourseController::class,
            'show'
        ])->name('student.courses.show');

        Route::get('/courses/{course}/sessions/{session}', [
            StudentSessionController::class,
            'show'
        ])->name('student.sessions.show');

        // Materials
        Route::get('/courses/{course}/sessions/{session}/materials', [
            StudentMaterialController::class,
            'index'
        ])->name('student.materials.index');

        Route::get('/courses/{course}/sessions/{session}/materials/{material}', [
            StudentMaterialController::class,
            'show'
        ])->name('student.materials.show');

        // Assignments
        Route::get('/courses/{course}/sessions/{session}/assignments/{assignment}', [
            StudentAssignmentController::class,
            'show'
        ])->name('student.assignments.show');

        Route::post(
            '/courses/{course}/sessions/{session}/assignments/{assignment}/submit',[
            StudentAssignmentController::class, 
            'store'
        ])->name('student.assignments.submit');

        // Quizzes
        Route::get(
            '/courses/{course}/sessions/{session}/quizzes',
            [StudentQuizController::class, 'index']
        )->name('student.quizzes.index');

        Route::get(
            '/courses/{course}/sessions/{session}/quizzes/{quiz}',
            [StudentQuizController::class, 'show']
        )->name('student.quizzes.show');

        // Start Quiz
        Route::post(
            '/courses/{course}/sessions/{session}/quizzes/{quiz}/start',
            [StudentQuizController::class, 'start']
        )->name('student.quizzes.start');

        // Quiz Attempt
        Route::get(
            '/courses/{course}/sessions/{session}/quizzes/{quiz}/attempts/{attempt}',
            [StudentQuizController::class, 'attempt']
        )->name('student.quizzes.attempt');

        // Save Quiz Answers
        Route::post(
            '/courses/{course}/sessions/{session}/quizzes/{quiz}/attempts/{attempt}/answers',
            [StudentQuizController::class, 'saveAnswers']
        )->name('student.quizzes.answers.save');

        Route::post(
            '/courses/{course}/sessions/{session}/quizzes/{quiz}/attempts/{attempt}/finish',
            [StudentQuizController::class, 'finish']
        )->name('student.quizzes.finish');

        // // Collections Reward
        // Route::get('/collections', [CollectionController::class, 'index'])
        //     ->name('student.profile.collections.index');

        // Route::get('/collections/{collectionSet}', [CollectionController::class, 'show'])
        //     ->name('student.profile.collections.show');


        // Notifications
        Route::get('/notifications', [
            NotificationController::class,
            'index',
        ])->name('student.notifications.index');

        Route::post('/notifications/{id}/read', [
            NotificationController::class,
            'markAsRead',
        ])->name('student.notifications.read');

        Route::post('/notifications/read-all', [
            NotificationController::class,
            'markAllAsRead',
        ])->name('student.notifications.read-all');

        Route::get('/notifications/{id}/open', [
            NotificationController::class,
            'open',
        ])->name('student.notifications.open');

    });


require __DIR__.'/auth.php';