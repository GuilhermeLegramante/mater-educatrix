<?php

namespace App\Http\Controllers;

use App\Models\Evaluation;
use App\Models\Classroom;
use App\Models\SchoolSetting;
use App\Models\Subject;
use Illuminate\Http\Request;

class EvaluationController extends Controller
{
    public function index(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = auth()->user();

        // 1. Inicia a consulta com relacionamentos pré-carregados
        $query = Evaluation::with(['subject', 'classroom']);

        // 2. Trava de Segurança por Perfil (Admin vs Professor)
        if (!$user->isAdmin()) {
            $teacherClassroomIds = $user->classrooms()->pluck('classrooms.id')->toArray();
            $teacherSubjectIds   = $user->subjects()->pluck('subjects.id')->toArray();

            $query->whereIn('classroom_id', $teacherClassroomIds)
                ->whereIn('subject_id', $teacherSubjectIds);
        }

        // 3. Captura dos Filtros da URL (incluindo classroom_id)
        $filters = $request->only(['search', 'subject_id', 'classroom_id', 'bimester']);

        if (!empty($filters['search'])) {
            $query->where('title', 'LIKE', '%' . $filters['search'] . '%');
        }

        if (!empty($filters['subject_id'])) {
            $query->where('subject_id', $filters['subject_id']);
        }

        // Filtro por Turma
        if (!empty($filters['classroom_id'])) {
            $query->where('classroom_id', $filters['classroom_id']);
        }

        if (!empty($filters['bimester'])) {
            $query->where('bimester', $filters['bimester']);
        }

        // 4. Carrega listas para os selects do filtro (respeitando permissões)
        $subjects = $user->isAdmin()
            ? Subject::orderBy('name')->get()
            : $user->subjects()->orderBy('name')->get();

        $classrooms = $user->isAdmin()
            ? Classroom::orderBy('name')->get()
            : $user->classrooms()->orderBy('name')->get();

        // 5. Cálculo dos Insights (Métricas da tela)
        $activeBimester = SchoolSetting::first()?->active_bimester ?? 1;

        // Clona a consulta base com as permissões aplicadas para calcular os totais
        $baseQuery = clone $query;
        $insights = [
            'total_evaluations' => (clone $baseQuery)->count(),
            'current_bimester'  => (clone $baseQuery)->where('bimester', $activeBimester)->count(),
            'avg_score'          => round((clone $baseQuery)->avg('max_score') ?? 0, 1),
        ];

        // 6. Paginação dos resultados
        $evaluations = $query->latest()->paginate(10)->withQueryString();

        return view('evaluations.index', compact('evaluations', 'subjects', 'classrooms', 'filters', 'insights', 'activeBimester'));
    }

    public function show(Evaluation $evaluation)
    {
        // Carrega as relações para exibir na tela de detalhes
        $evaluation->load(['classroom.students', 'subject', 'grades.student']);

        return view('evaluations.show', compact('evaluation'));
    }

    public function create(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = auth()->user();

        // 1. Filtragem de Turmas e Disciplinas com base no perfil do usuário
        if (!$user->isAdmin()) {
            // Professor: Carrega apenas suas turmas e disciplinas vinculadas
            $classrooms = $user->classrooms()->orderBy('name')->get();
            $subjects = $user->subjects()->orderBy('name')->get();
        } else {
            // Administrador: Carrega todas as turmas e disciplinas cadastradas
            $classrooms = Classroom::orderBy('name')->get();
            $subjects = Subject::orderBy('name')->get();
        }

        // 2. Busca a turma caso venha um ID na URL (ex: acessado a partir da página da turma)
        $classroom = null;
        if ($request->filled('classroom_id')) {
            // Garante que a turma solicitada esteja entre as turmas permitidas para o usuário
            $classroom = $classrooms->firstWhere('id', $request->classroom_id);
        }

        return view('evaluations.create', compact('classroom', 'classrooms', 'subjects'));
    }

    public function store(Request $request)
    {
        // 1. Validação dos dados
        $validated = $request->validate([
            'classroom_id'  => 'required|exists:classrooms,id',
            'subject_id'    => 'required|exists:subjects,id',
            'title'         => 'required|string|max:255',
            'bimester'      => 'required|integer|between:1,5',
            'recovery_type' => 'nullable|required_if:bimester,5|in:SINGLE,R1,R2',
            'max_score'     => 'required|integer|min:1',
            'weight'        => 'required|numeric|between:1,10',
        ], [
            'recovery_type.required_if' => 'Selecione o tipo de recuperação (Única, R1 ou R2).',
        ]);

        if ((int) $validated['bimester'] === 5) {
            $isSingle = ($validated['recovery_type'] ?? 'SINGLE') === 'SINGLE';
            $validated['recovery_type'] = $isSingle ? null : $validated['recovery_type'];
            $validated['weight'] = $isSingle ? 10 : 5;
        } else {
            $validated['recovery_type'] = null;
        }

        // 3. Criação da Avaliação
        $evaluation = Evaluation::create($validated);

        // 4. Redirecionamento Estratégico
        return redirect()->route('grades.create', [
            'classroom'  => $evaluation->classroom_id,
            'evaluation' => $evaluation->id
        ])->with('success', 'Avaliação criada com sucesso! Agora, lance os scores dos alunos.');
    }

    /**
     * Exibe o formulário de edição de uma avaliação existente.
     */
    public function edit(Evaluation $evaluation)
    {
        /** @var \App\Models\User $user */
        $user = auth()->user();

        // Garante que o professor não edite uma avaliação de turma à qual não tem acesso
        if (!$user->isAdmin()) {
            $teacherClassroomIds = $user->classrooms()->pluck('classrooms.id')->toArray();
            if (!in_array($evaluation->classroom_id, $teacherClassroomIds)) {
                abort(403, 'Acesso não autorizado para editar esta avaliação.');
            }

            $classrooms = $user->classrooms()->orderBy('name')->get();
            $subjects = $user->subjects()->orderBy('name')->get();
        } else {
            $classrooms = Classroom::orderBy('name')->get();
            $subjects = Subject::orderBy('name')->get();
        }

        return view('evaluations.edit', compact('evaluation', 'classrooms', 'subjects'));
    }

    /**
     * Atualiza os dados da avaliação no banco de dados.
     */
    public function update(Request $request, Evaluation $evaluation)
    {
        /** @var \App\Models\User $user */
        $user = auth()->user();

        // Validação de acesso
        if (!$user->isAdmin()) {
            $teacherClassroomIds = $user->classrooms()->pluck('classrooms.id')->toArray();
            if (!in_array($evaluation->classroom_id, $teacherClassroomIds)) {
                abort(403, 'Acesso não autorizado para atualizar esta avaliação.');
            }
        }

        $validated = $request->validate([
            'classroom_id'  => 'required|exists:classrooms,id',
            'subject_id'    => 'required|exists:subjects,id',
            'title'         => 'required|string|max:255',
            'bimester'      => 'required|integer|between:1,5',
            'recovery_type' => 'nullable|required_if:bimester,5|in:SINGLE,R1,R2',
            'max_score'     => 'required|integer|min:1',
            'weight'        => 'required|numeric|between:1,10',
        ], [
            'recovery_type.required_if' => 'Selecione o tipo de recuperação (Única, R1 ou R2).',
        ]);

        if ((int) $validated['bimester'] === 5) {
            $isSingle = ($validated['recovery_type'] ?? 'SINGLE') === 'SINGLE';
            $validated['recovery_type'] = $isSingle ? null : $validated['recovery_type'];
            $validated['weight'] = $isSingle ? 10 : 5;
        } else {
            $validated['recovery_type'] = null;
        }

        $evaluation->update($validated);

        return redirect()->route('evaluations.index')
            ->with('success', 'Avaliação atualizada com sucesso!');
    }

    /**
     * Remove a avaliação (e suas notas associadas se não houver CASCADE na migration).
     */
    public function destroy(Evaluation $evaluation)
    {
        /** @var \App\Models\User $user */
        $user = auth()->user();

        // Validação de acesso
        if (!$user->isAdmin()) {
            $teacherClassroomIds = $user->classrooms()->pluck('classrooms.id')->toArray();
            if (!in_array($evaluation->classroom_id, $teacherClassroomIds)) {
                abort(403, 'Acesso não autorizado para excluir esta avaliação.');
            }
        }

        // Deleta as notas vinculadas antes de excluir a avaliação (garantia de integridade)
        $evaluation->grades()->delete();
        $evaluation->delete();

        return redirect()->route('evaluations.index')
            ->with('success', 'Avaliação excluída com sucesso!');
    }
}
