<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\CalendarController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ClassroomController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\PreceptoryController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\SchoolSettingController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\BimesterReportController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\DescriptiveEvaluationController;
use App\Http\Controllers\DescriptiveQuestionController;
use App\Http\Controllers\ReportCardController;
use App\Http\Controllers\OccurrenceController;
use App\Http\Controllers\OccurrenceTypeController;
use App\Http\Controllers\UserController;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

use App\Models\Classroom;
use App\Models\Student;

require __DIR__ . '/auth.php';

Route::get('/manifest.json', function () {
    return response()->file(public_path('manifest.json'), [
        'Content-Type' => 'application/manifest+json',
    ]);
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Dashboard e Turmas
    // Route::get('/', [ClassroomController::class, 'index'])->name('dashboard');
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::resource('classrooms', ClassroomController::class);

    // Ações específicas da Turma
    Route::post('/classrooms/{classroom}/enroll', [ClassroomController::class, 'enroll'])
        ->name('classrooms.enroll');
    // Rota para desmatricular/remover o aluno da turma
    Route::delete('/classrooms/{classroom}/students/{student}', [ClassroomController::class, 'unenroll'])
        ->name('classrooms.unenroll');
    Route::post('classrooms/{classroom}/subjects', [ClassroomController::class, 'attachSubject'])->name('classrooms.attachSubject');
    Route::post('classrooms/{classroom}/concepts', [ClassroomController::class, 'updateConcept'])->name('concepts.update');

    Route::resource('evaluations', EvaluationController::class);

    // Gestão de Alunos e Disciplinas
    Route::resource('students', StudentController::class);
    Route::resource('subjects', SubjectController::class);

    Route::put('/classrooms/{classroom}/curriculum', [ClassroomController::class, 'updateCurriculum'])
        ->name('classrooms.curriculum.update');

    // Escopo da Turma (Avaliações e Preceptoria)
    Route::prefix('classrooms/{classroom}')->group(function () {
        // Lançamento de Notas
        Route::get('evaluations/{evaluation}/grades', [GradeController::class, 'create'])->name('grades.create');
        Route::post('evaluations/{evaluation}/grades', [GradeController::class, 'store'])->name('grades.store');

        // Preceptoria (Parecer Descritivo)
        Route::resource('preceptory', PreceptoryController::class);
    });

    // Pareceres Descritivos (Avaliações até o 4° ano)
    Route::get('students/{student}/descriptive-evaluation', [DescriptiveEvaluationController::class, 'edit'])
        ->name('descriptive-evaluation.edit');

    Route::put('students/{student}/descriptive-evaluation', [DescriptiveEvaluationController::class, 'update'])
        ->name('descriptive-evaluation.update');

    // Rota para excluir os lançamentos do aluno em um determinado ano/bimestre (Ajustada para o singular)
    Route::delete('students/{student}/descriptive-evaluation', [DescriptiveEvaluationController::class, 'destroy'])
        ->name('descriptive-evaluation.destroy');

    Route::get('/classrooms/{classroom}/students/{student}/report-card-pdf', [ReportCardController::class, 'generatePDF'])
        ->name('students.report-card.pdf');

    // Gestão de Conceitos Bimestrais
    Route::post('classrooms/{classroom}/concepts', [ClassroomController::class, 'updateConcept'])->name('concepts.update');

    // 1. Rota Genérica (Nomeada para o Menu): Tela de seleção de turmas
    Route::get('/diarios', [AttendanceController::class, 'dashboard'])->name('attendance.index');

    // 2. Tela do Grid de Frequência de uma turma e disciplina específica
    Route::get('/diario/{classroom_id}/{subject_id}', [AttendanceController::class, 'index'])->name('attendance.show');

    // 3. Rota API/AJAX Inline para salvar a falta sem dar reload
    Route::post('/diario/toggle', [AttendanceController::class, 'toggle'])->name('attendance.toggle');

    // Rotas de Ocorrências vinculadas ao Aluno
    Route::get('students/{student}/occurrences/create', [OccurrenceController::class, 'create'])->name('students.occurrences.create');
    Route::post('students/{student}/occurrences', [OccurrenceController::class, 'store'])->name('students.occurrences.store');
    Route::delete('occurrences/{occurrence}', [OccurrenceController::class, 'destroy'])->name('occurrences.destroy');
    Route::get('/occurrences', [OccurrenceController::class, 'index'])->name('occurrences.index');


    // Rotas de Livros vinculados ao Acervo
    Route::resource('books', BookController::class);

    // Rota para o PDF da ficha
    Route::get('/books/{book}/pdf-card', [BookController::class, 'generateCardPdf'])->name('books.pdf-card');

    Route::patch('/books/{book}/toggle-printed', [BookController::class, 'togglePrinted'])
        ->name('books.toggle-printed');

    Route::middleware('can:admin')->group(function () {
        Route::resource('users', UserController::class);

        // Tela com o formulário de geração e listagem resumida
        Route::get('/calendario', [CalendarController::class, 'index'])->name('admin.calendar.index');

        // Processamento da geração automática de dias
        Route::post('/calendario/gerar', [CalendarController::class, 'generate'])->name('admin.calendar.generate');

        // Ação rápida para deletar um dia específico (caso de emenda de feriado)
        Route::delete('/calendario/dia/{id}', [CalendarController::class, 'destroy'])->name('admin.calendar.day.destroy');

        // Ação para limpar todo o calendário do ano (caso de mudança de ano letivo ou erro na geração)
        Route::delete('/calendario/limpar-ano', [CalendarController::class, 'clearYear'])->name('admin.calendar.clearYear');

        // Rota customizada para alternar o status (deve vir antes ou junto ao resource)
        Route::patch('occurrence-types/{occurrence_type}/toggle', [OccurrenceTypeController::class, 'toggleStatus'])
            ->name('occurrence-types.toggle');

        // Painel de Configuração dos Tipos de Ocorrência (Apenas Gestores)
        Route::resource('occurrence-types', OccurrenceTypeController::class)
            ->except(['show'])
            ->names('occurrence-types');

        // Configurações da Escola
        Route::get('/settings/school', [SchoolSettingController::class, 'edit'])
            ->name('settings.school');

        Route::put('/settings/school', [SchoolSettingController::class, 'update'])
            ->name('settings.school.update');

        // Geração de Boletins em Lote (Protegido por Administrador)
        Route::prefix('reports/report-cards')->name('reports.report-cards.')->group(function () {
            Route::get('/batch', [ReportCardController::class, 'batchIndex'])->name('batch-index');
            Route::get('/generate-batch', [ReportCardController::class, 'generateBatchPDF'])->name('generate-batch');
        });
    });

    Route::get('/relatorios/conceitos', [BimesterReportController::class, 'index'])
        ->name('reports.bimesters.index');

    // Rota Resource completa para o CRUD de Questões
    Route::resource('questions', DescriptiveQuestionController::class);

    Route::patch('/students/{student}/toggle-status', [StudentController::class, 'toggleStatus'])
        ->name('students.toggleStatus');
});


Route::get('/teste', function () {
    // User::updateOrCreate(
    //     ['email' => "aline@escolamatereducatrix.com.br"], // Critério de busca (evita duplicação)
    //     [
    //         'name'     => "Aline L. Becker Martins",
    //         'password' => Hash::make("Aline@2026"),
    //     ]
    // );
    dd(auth()->user()->role);
});



Route::get('/debug-notas/{classroom}/{student?}', function (Classroom $classroom, ?Student $student = null) {
    $classroom->load(['students', 'subjects']);
    $studentsToInspect = $student ? collect([$student]) : $classroom->students;

    $report = $studentsToInspect->map(function ($st) use ($classroom) {
        return [
            'aluno' => "{$st->name} (ID: {$st->id})",
            'status_geral' => $st->getOverallAcademicStatus($classroom->id, $classroom->subjects),
            'disciplinas' => $classroom->subjects->mapWithKeys(function ($sub) use ($st, $classroom) {
                $b1 = $st->getBimesterScore($classroom->id, $sub->id, 1);
                $b2 = $st->getBimesterScore($classroom->id, $sub->id, 2);
                $b3 = $st->getBimesterScore($classroom->id, $sub->id, 3);
                $b4 = $st->getBimesterScore($classroom->id, $sub->id, 4);

                return [
                    $sub->name => [
                        'notas_bimestres' => [
                            '1B' => $b1 ?? 'NULL (sem nota)',
                            '2B' => $b2 ?? 'NULL (sem nota)',
                            '3B' => $b3 ?? 'NULL (sem nota)',
                            '4B (peso 2)' => $b4 ?? 'NULL (sem nota)',
                        ],
                        'conceitos_consolidados' => [
                            '1B' => $st->getConsolidatedConcept($classroom->id, $sub->id, 1),
                            '2B' => $st->getConsolidatedConcept($classroom->id, $sub->id, 2),
                            '3B' => $st->getConsolidatedConcept($classroom->id, $sub->id, 3),
                            '4B' => $st->getConsolidatedConcept($classroom->id, $sub->id, 4),
                        ],
                        'media_final_calculada' => $st->getFinalScore($classroom->id, $sub->id) ?? 'NULL',
                        'em_recuperacao' => match ($st->isInRecovery($classroom->id, $sub->id)) {
                            true => 'SIM (EM RECUPERAÇÃO)',
                            false => 'NÃO (APROVADO)',
                            null => 'PENDENTE (retornou null)',
                        },
                    ],
                ];
            }),
        ];
    });

    return response()->json($report, 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
});
