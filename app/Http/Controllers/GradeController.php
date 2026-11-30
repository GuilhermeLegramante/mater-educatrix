<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Evaluation;
use App\Models\Grade;
use App\Services\AcademicService;
use Illuminate\Http\Request;

class GradeController extends Controller
{
    protected AcademicService $academicService;

    public function __construct(AcademicService $academicService)
    {
        $this->academicService = $academicService;
    }

    /**
     *  Lista o histórico de notas lançadas
     */
    public function index()
    {
        $grades = Grade::with(['student', 'evaluation.subject'])
            ->latest()
            ->paginate(15);

        return view('grades.index', compact('grades'));
    }

    /**
     * Exibe o formulário de lançamento de notas para uma avaliação específica.
     */
    public function create(Classroom $classroom, Evaluation $evaluation)
    {
        $students = $classroom->students->sortBy('name');

        // Se for 5º Bimestre (Recuperação), filtra apenas os alunos em recuperação na disciplina
        if ((int) $evaluation->bimester === 5) {
            $students = $students->filter(function ($student) use ($classroom, $evaluation) {
                return $student->isEligibleForRecovery(
                    $classroom->id,
                    $evaluation->subject_id,
                    $evaluation->recovery_type
                );
            })->values();
        }

        return view('grades.create', compact('classroom', 'evaluation', 'students'));
    }

    // No GradeController.php
    public function edit(int $evaluationId)
    {
        $evaluation = Evaluation::with(['subject.students.grades' => function ($query) use ($evaluationId) {
            $query->where('evaluation_id', $evaluationId);
        }])->findOrFail($evaluationId);

        $students = $evaluation->subject->students->sortBy('name');

        return view('grades.edit', compact('evaluation', 'students'));
    }

    /**
     * Importante: Receber Classroom antes de Evaluation para bater com a rota
     */
    public function store(Request $request, Classroom $classroom, Evaluation $evaluation)
    {
        // Filtra o array para remover os inputs que vieram vazios
        $scores = array_filter($request->input('scores', []), function ($value) {
            return $value !== null && $value !== '';
        });

        // Se for recuperação (5º bimestre), descarta qualquer ID que não esteja em recuperação
        if ((int) $evaluation->bimester === 5) {
            $eligibleIds = $classroom->students
                ->filter(fn($student) => $student->isEligibleForRecovery(
                    $classroom->id,
                    $evaluation->subject_id,
                    $evaluation->recovery_type
                ))
                ->pluck('id')
                ->all();

            $scores = array_intersect_key($scores, array_flip($eligibleIds));
        }

        // Valida apenas os scores preenchidos
        $request->merge(['scores' => $scores]);

        $request->validate([
            'scores'   => 'nullable|array',
            'scores.*' => 'numeric|between:0,' . $evaluation->max_score,
        ]);

        $this->academicService->saveGrades($evaluation->id, $scores);

        return redirect()->route('evaluations.show', $evaluation->id)
            ->with('success', 'Notas processadas com sucesso!');
    }
}
