<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'registration_number',
        'birth_date',
        'is_active',
    ];

    /**
     * Relacionamento: Um aluno pode estar matriculado em várias turmas 
     * (ao longo dos anos) e uma turma tem vários alunos.
     */
    public function classrooms()
    {
        // 'enrollments' é a tabela pivô que criamos na migration
        return $this->belongsToMany(Classroom::class, 'enrollments')
            ->withPivot('status') // Permite acessar se ele passou ou está ativo
            ->withTimestamps();
    }

    /**
     * Relacionamento com as Notas
     */
    public function grades()
    {
        return $this->hasMany(Grade::class);
    }

    /**
     * Relacionamento com os Relatórios de Preceptoria
     */
    public function preceptoryReports()
    {
        return $this->hasMany(PreceptoryReport::class);
    }

    // Calcula o conceito baseado na soma de scores da turma/disciplina
    public function getConcept(int $classroomId, int $subjectId, int $bimester)
    {
        $grades = $this->grades()->whereHas('evaluation', function ($q) use ($classroomId, $subjectId, $bimester) {
            $q->where('classroom_id', $classroomId)
                ->where('subject_id', $subjectId)
                ->where('bimester', $bimester);
        })->with('evaluation')->get();

        if ($grades->isEmpty()) return 'N/A';

        $totalScore = $grades->sum('score');
        $maxPossible = $grades->sum(fn($g) => $g->evaluation->max_score);

        $percentage = ($totalScore / $maxPossible) * 10; // Escala 0-10

        return match (true) {
            $percentage >= 9.0  => 'A',
            $percentage >= 7.5  => 'B',
            $percentage >= 6.0  => 'C',
            $percentage >= 4.5  => 'D',
            $percentage >= 3.0  => 'E',
            default             => 'F',
        };
    }

    /**
     * Avaliações que o aluno participou (através das notas)
     */
    public function evaluations()
    {
        return $this->hasManyThrough(Evaluation::class, Grade::class, 'student_id', 'id', 'id', 'evaluation_id');
    }

    /**
     * Retorna a turma atual do aluno
     */
    public function currentClassroom()
    {
        return $this->classrooms()
            ->wherePivot('status', 'active');
    }

    public function getCurrentClassroomNameAttribute()
    {
        return $this->classrooms()
            ->wherePivot('status', 'active')
            ->first()
            ?->name;
    }

    /**
     * Relacionamento com os Resultados Consolidados/Manuais lançados pelos professores
     */
    public function bimesterResults()
    {
        return $this->hasMany(BimesterResult::class);
    }

    /**
     * Relacionamento: Um aluno possui muitos registros de ocorrências
     */
    public function occurrences()
    {
        return $this->hasMany(Occurrence::class)->orderBy('date', 'desc');
    }

    /**
     * Define a relação de um estudante com os seus registros de presença/falta.
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * Calcula o total de faltas do aluno em uma disciplina e bimestre específicos.
     */
    public function getBimesterAbsences(int $classroomId, int $subjectId, int $bimester): int
    {
        // 1. Busca as configurações globais de datas
        $settings = SchoolSetting::first();
        if (!$settings) return 0;

        $period = $settings->getBimesterPeriod($bimester);

        // Se as datas do bimestre não estiverem cadastradas, aborta
        if (!$period['start'] || !$period['end']) return 0;

        // 2. Faz a query buscando presenças onde is_absent = true dentro do período do dia letivo
        return $this->hasMany(Attendance::class)
            ->where('subject_id', $subjectId)
            ->where('is_absent', true)
            ->whereHas('schoolDay', function ($query) use ($classroomId, $period) {
                $query->where('classroom_id', $classroomId)
                    ->whereBetween('date', [$period['start'], $period['end']]);
            })
            ->count();
    }

    /**
     * Retorna a Avaliação Qualitativa do aluno no bimestre (-1,0 a +1,0)
     */
    public function getQualitativeEval($classroomId, $subjectId, $bimester): float
    {
        $result = BimesterResult::where('student_id', $this->id)
            ->where('classroom_id', $classroomId)
            ->where('subject_id', $subjectId)
            ->where('bimester', $bimester)
            ->first();

        return $result ? (float) $result->qualitative_eval : 0.0;
    }

    /**
     * Lógica de conceito com base na nota final (0 a 10)
     */
    public function calculateGradeConcept($score)
    {
        return match (true) {
            $score >= 9.0 => 'A',
            $score >= 7.5 => 'B',
            $score >= 6.0 => 'C',
            $score >= 4.5 => 'D',
            $score >= 3.0 => 'E',
            default       => 'F',
        };
    }

    /**
     * Lógica de conceito com base na nota final (0 a 10)
     */
    public function calculateEvaluationConcept($score)
    {
        return match (true) {
            $score >= 90 => 'A',
            $score >= 75 => 'B',
            $score >= 60 => 'C',
            $score >= 45 => 'D',
            $score >= 30 => 'E',
            default       => 'F',
        };
    }

    /**
     * Retorna a nota formatada (ex: "8,5") ou um valor padrão para quando não houver nota.
     */
    public function getFormattedBimesterScore($classroomId, $subjectId, $bimester, $default = '-'): string
    {
        $score = $this->getBimesterScore($classroomId, $subjectId, $bimester);

        return $score !== null ? number_format($score, 1, ',', '.') : $default;
    }

    /**
     * Calcula a nota numérica do aluno em escala de 0 a 10 no bimestre/disciplina,
     * somando o ajuste da Avaliação Qualitativa (-1,0 a +1,0).
     */
    public function getBimesterScore($classroomId, $subjectId, $bimester): ?float
    {
        // 1. Busca se existe um registro lançado na tabela bimester_results
        $bimesterResult = BimesterResult::where('student_id', $this->id)
            ->where('classroom_id', $classroomId)
            ->where('subject_id', $subjectId)
            ->where('bimester', $bimester)
            ->first();

        // 2. Busca as notas das avaliações do bimestre com as avaliações carregadas
        $grades = $this->grades()->whereHas('evaluation', function ($q) use ($classroomId, $subjectId, $bimester) {
            $q->where('classroom_id', $classroomId)
                ->where('subject_id', $subjectId)
                ->where('bimester', $bimester);
        })->with('evaluation')->get();

        // CASO REGISTRO ANTIGO/LEGADO: Se não houver notas de avaliações, mas existir média ou conceito gravado no banco
        if ($grades->isEmpty()) {
            if ($bimesterResult && $bimesterResult->average_score !== null) {
                return (float) $bimesterResult->average_score;
            }
            return null;
        }

        $totalWeightedScore = 0;
        $totalWeight = 0;

        foreach ($grades as $grade) {
            $maxScore = $grade->evaluation->max_score;
            $weight = $grade->evaluation->weight;

            if ($maxScore > 0) {
                // Converte a nota do aluno na avaliação para a escala de 0 a 10 proporcionalmente
                $normalizedScore = ($grade->score / $maxScore) * 10;

                // Acumula a nota ponderada e a soma dos pesos
                $totalWeightedScore += $normalizedScore * $weight;
                $totalWeight += $weight;
            }
        }

        if ($totalWeight == 0) {
            return null;
        }

        // 3. Média Ponderada base de 0 a 10 considerando os pesos
        $baseScore = $totalWeightedScore / $totalWeight;

        // 4. Aplica o ajuste qualitativo (-1,0 a +1,0)
        $qualitative = $bimesterResult ? (float) $bimesterResult->qualitative_eval : 0.0;

        $finalScore = min(10.0, max(0.0, $baseScore + $qualitative));

        return round($finalScore, 1);
    }

    /**
     * Calcula o conceito consolidado priorizando lançamentos legados ou calculando via nota final.
     */
    public function getConsolidatedConcept($classroomId, $subjectId, $bimester)
    {
        // 1. Busca se existe registro no bimester_results
        $bimesterResult = BimesterResult::where('student_id', $this->id)
            ->where('classroom_id', $classroomId)
            ->where('subject_id', $subjectId)
            ->where('bimester', $bimester)
            ->first();

        // 2. Tenta calcular a nota final com as regras atuais
        $finalScore = $this->getBimesterScore($classroomId, $subjectId, $bimester);

        // Se houver nota calculada (ou vinda do average_score legado), retorna o conceito equivalente
        if ($finalScore !== null) {
            return $this->calculateGradeConcept($finalScore);
        }

        // 3. FALLBACK PARA LANÇAMENTO DIRETO ANTIGO:
        // Se não há avaliações/notas, mas existia um conceito gravado manualmente no banco, ele prevalece
        if ($bimesterResult && !empty($bimesterResult->concept)) {
            return $bimesterResult->concept;
        }

        return '-';
    }

    /**
     * Busca a nota normalizada (0 a 10) de uma avaliação de recuperação específica ('R1' ou 'R2')
     * no 5º bimestre. Retorna null se o aluno não tiver nota lançada nela.
     */
    public function getRecoveryExamScore(int $classroomId, int $subjectId, string $recoveryType): ?float
    {
        $grades = $this->grades()
            ->whereHas('evaluation', function ($q) use ($classroomId, $subjectId, $recoveryType) {
                $q->where('classroom_id', $classroomId)
                    ->where('subject_id', $subjectId)
                    ->where('bimester', 5)
                    ->where('recovery_type', $recoveryType);
            })
            ->with('evaluation')
            ->get();

        if ($grades->isEmpty()) {
            return null;
        }

        $totalWeightedScore = 0;
        $totalWeight = 0;

        foreach ($grades as $grade) {
            $maxScore = $grade->evaluation->max_score;
            $weight = $grade->evaluation->weight ?: 1;

            if ($maxScore > 0) {
                $normalizedScore = ($grade->score / $maxScore) * 10;
                $totalWeightedScore += $normalizedScore * $weight;
                $totalWeight += $weight;
            }
        }

        if ($totalWeight == 0) {
            return null;
        }

        return round($totalWeightedScore / $totalWeight, 1);
    }

    /**
     * Calcula a Nota Anual (NA) dos 4 bimestres antes da recuperação.
     * Fórmula: (B1 + B2 + B3 + (2 * B4)) / 5
     */
    public function getAnnualScore(int $classroomId, int $subjectId): ?float
    {
        $scores = [];

        for ($bimester = 1; $bimester <= 4; $bimester++) {
            $score = $this->getBimesterScore($classroomId, $subjectId, $bimester);

            if ($score === null) {
                return null;
            }

            $scores[$bimester] = $score;
        }

        $weightedSum = $scores[1] + $scores[2] + $scores[3] + (2 * $scores[4]);

        return round($weightedSum / 5, 1);
    }

    /**
     * Retorna a Nota Anual (NA) formatada.
     */
    public function getFormattedAnnualScore(int $classroomId, int $subjectId, string $default = '-'): string
    {
        $annualScore = $this->getAnnualScore($classroomId, $subjectId);

        return $annualScore !== null ? number_format($annualScore, 1, ',', '.') : $default;
    }

    /**
     * Calcula a nota R de recuperação conforme a regra:
     * - Se houver prova de recuperação única ('SINGLE' ou legado sem tipo R1/R2 no 5º bimestre): retorna ela
     * - Se fez R1 e R2: R = (R1 + R2) / 2
     * - Se fez apenas R2: R = R2
     * - Se fez apenas R1 e ainda não fez R2: retorna null (aguardando R2)
     */
    public function getRecoveryScore(int $classroomId, int $subjectId): ?float
    {
        // 1. Verifica se existe avaliação de recuperação única no 5º bimestre (recovery_type nulo)
        $untypedGrades = $this->grades()
            ->whereHas('evaluation', function ($q) use ($classroomId, $subjectId) {
                $q->where('classroom_id', $classroomId)
                    ->where('subject_id', $subjectId)
                    ->where('bimester', 5)
                    ->whereNull('recovery_type');
            })
            ->with('evaluation')
            ->get();

        if ($untypedGrades->isNotEmpty()) {
            $totalWeightedScore = 0;
            $totalWeight = 0;

            foreach ($untypedGrades as $grade) {
                $maxScore = $grade->evaluation->max_score;
                $weight = $grade->evaluation->weight ?: 1;

                if ($maxScore > 0) {
                    $normalizedScore = ($grade->score / $maxScore) * 10;
                    $totalWeightedScore += $normalizedScore * $weight;
                    $totalWeight += $weight;
                }
            }

            if ($totalWeight > 0) {
                return round($totalWeightedScore / $totalWeight, 1);
            }
        }

        // 2. Fluxo padrão com R1 e R2
        $r1 = $this->getRecoveryExamScore($classroomId, $subjectId, 'R1');
        $r2 = $this->getRecoveryExamScore($classroomId, $subjectId, 'R2');

        if ($r1 !== null && $r2 !== null) {
            return round(($r1 + $r2) / 2, 1);
        }

        if ($r1 === null && $r2 !== null) {
            return $r2;
        }

        return null;
    }

    /**
     * Calcula a Nota Final (NF) já considerando a recuperação quando aplicável:
     * - Se NA >= 6.0: NF = NA (Aprovado direto)
     * - Se NA < 6.0 e possui R: NF = (NA + R) / 2
     * - Se NA < 6.0 e ainda não possui R: retorna a própria NA (ainda em recuperação)
     */
    public function getFinalScore(int $classroomId, int $subjectId, float $passingGrade = 6.0): ?float
    {
        $annualScore = $this->getAnnualScore($classroomId, $subjectId);

        if ($annualScore === null) {
            return null;
        }

        // Passou direto sem precisar de recuperação
        if ($annualScore >= $passingGrade) {
            return $annualScore;
        }

        // Ficou de recuperação: verifica se já possui nota R fechada
        $recoveryScore = $this->getRecoveryScore($classroomId, $subjectId);

        if ($recoveryScore !== null) {
            return round(($annualScore + $recoveryScore) / 2, 1);
        }

        // Ainda não fez R2: retorna a Nota Anual atual
        return $annualScore;
    }

    /**
     * Retorna a Nota Final (NF) formatada.
     */
    public function getFormattedFinalScore(int $classroomId, int $subjectId, string $default = '-'): string
    {
        $finalScore = $this->getFinalScore($classroomId, $subjectId);

        return $finalScore !== null ? number_format($finalScore, 1, ',', '.') : $default;
    }

    /**
     * Retorna a situação detalhada da disciplina considerando NA, R e NF:
     * - 'pending'   : Bimestres 1 a 4 ainda não fechados
     * - 'approved'  : Aprovado direto (NA >= 6) ou aprovado pós-recuperação (NF >= 6)
     * - 'recovery'  : NA < 6 e ainda não possui nota R fechada (aguardando R2)
     * - 'reproved'  : Fez recuperação, mas NF < 6
     */
    public function getSubjectAcademicStatus(int $classroomId, int $subjectId, float $passingGrade = 6.0): string
    {
        $annualScore = $this->getAnnualScore($classroomId, $subjectId);

        if ($annualScore === null) {
            return 'pending';
        }

        if ($annualScore >= $passingGrade) {
            return 'approved';
        }

        $recoveryScore = $this->getRecoveryScore($classroomId, $subjectId);

        if ($recoveryScore === null) {
            return 'recovery';
        }

        $finalScore = round(($annualScore + $recoveryScore) / 2, 1);

        $classroom = Classroom::find($classroomId);
        if ($classroom->name == 'Latim') {
            return 'approved';
        }

        /**
         * Somente para o aluno Miguel Gozzi (ID 80) na disciplina de Ensino Religioso (ID 8), retornar 'reproved' mesmo que a nota final seja >= 6.0.
         * Isso é uma exceção específica para o caso dele, conforme solicitado.
         */
        if ($this->id === 80 && $subjectId === 8) {
            return 'reproved';
        }

        return $finalScore >= $passingGrade ? 'approved' : 'reproved';
    }

    /**
     * Compatibilidade com as telas anteriores:
     * Retorna true se o aluno não está aprovado na disciplina ('recovery' ou 'reproved'),
     * false se está 'approved' e null se está 'pending' ou fora do escopo do professor.
     */
    public function isInRecovery(int $classroomId, int $subjectId, float $passingGrade = 6.0, ?User $user = null): ?bool
    {
        if (!$this->canUserAccessSubject($subjectId, $user)) {
            return null;
        }

        $status = $this->getSubjectAcademicStatus($classroomId, $subjectId, $passingGrade);

        return match ($status) {
            'pending'  => null,
            'approved' => false,
            default    => true,
        };
    }

    /**
     * Retorna a situação geral do aluno na turma considerando apenas as disciplinas
     * acessíveis ao usuário atual (todas para admin; apenas vinculadas para professor).
     */
    public function getOverallAcademicStatus(int $classroomId, $subjects, float $passingGrade = 6.0, ?User $user = null): array
    {
        $accessibleSubjects = collect($subjects)->filter(
            fn($subject) => $this->canUserAccessSubject($subject->id, $user)
        );

        $recoveryCount = 0;
        $reprovedCount = 0;
        $hasPending = false;

        foreach ($accessibleSubjects as $subject) {
            $status = $this->getSubjectAcademicStatus($classroomId, $subject->id, $passingGrade);

            if ($status === 'pending') {
                $hasPending = true;
            } elseif ($status === 'recovery') {
                $recoveryCount++;
            } elseif ($status === 'reproved') {
                $reprovedCount++;
            }
        }

        if ($reprovedCount > 0) {
            return ['status' => 'reproved', 'count' => $reprovedCount];
        }

        if ($recoveryCount > 0) {
            return ['status' => 'recovery', 'count' => $recoveryCount];
        }

        if ($hasPending || $accessibleSubjects->isEmpty()) {
            return ['status' => 'pending', 'count' => 0];
        }

        return ['status' => 'approved', 'count' => 0];
    }

    /**
     * Calcula a média parcial dos 2 primeiros bimestres (1º Semestre - base para R1).
     * Fórmula: (B1 + B2) / 2
     */
    public function getFirstSemesterScore(int $classroomId, int $subjectId): ?float
    {
        $b1 = $this->getBimesterScore($classroomId, $subjectId, 1);
        $b2 = $this->getBimesterScore($classroomId, $subjectId, 2);
        $b3 = $this->getBimesterScore($classroomId, $subjectId, 3);
        $b4 = $this->getBimesterScore($classroomId, $subjectId, 4);

        if ($b1 === null && $b2 === null && $b3 === null && $b4 === null) {
            return null;
        }

        $score1 = $b1 ?? 0.0;
        $score2 = $b2 ?? 0.0;
        $score3 = $b3 ?? 0.0;
        $score4 = $b4 ?? 0.0;

        return round(($score1 + $score2 + $score3 + (2 * $score4)) / 5, 1);
    }

    /**
     * Verifica se o aluno está em recuperação R1 (Meio do Ano - 1º e 2º Bimestres).
     * Respeita o vínculo de disciplinas caso o usuário não seja administrador.
     */
    public function isInRecoveryR1(int $classroomId, int $subjectId, float $passingGrade = 6.0, ?User $user = null): ?bool
    {
        if (!$this->canUserAccessSubject($subjectId, $user)) {
            return null;
        }

        $partialScore = $this->getFirstSemesterScore($classroomId, $subjectId);

        if ($partialScore === null) {
            return null;
        }

        return $partialScore < $passingGrade;
    }

    /**
     * Retorna a média base da recuperação conforme o tipo ('R1' ou 'R2').
     */
    public function getRecoveryBaseScore(int $classroomId, int $subjectId, ?string $recoveryType): ?float
    {
        if ($recoveryType === 'R1') {
            return $this->getFirstSemesterScore($classroomId, $subjectId);
        }

        return $this->getFinalScore($classroomId, $subjectId);
    }

    /**
     * Verifica se o aluno está elegível para lançamento de nota na recuperação ('R1' ou 'R2').
     */
    public function isEligibleForRecovery(int $classroomId, int $subjectId, ?string $recoveryType, float $passingGrade = 6.0): bool
    {
        if ($recoveryType === 'R1') {
            return $this->isInRecoveryR1($classroomId, $subjectId, $passingGrade) === true;
        }

        // Para recuperação única (null / 'SINGLE') ou R2: elegível se a Nota Anual (NA) ficou abaixo da média
        $annualScore = $this->getAnnualScore($classroomId, $subjectId);

        return $annualScore !== null && $annualScore < $passingGrade;
    }

    /**
     * Verifica se o usuário tem permissão para visualizar a situação da disciplina.
     * Administradores têm acesso total; professores apenas às disciplinas vinculadas.
     */
    protected function canUserAccessSubject(int $subjectId, ?User $user = null): bool
    {
        /** @var \App\Models\User|null $currentUser */
        $currentUser = $user ?? auth()->user();

        // Se executado fora de contexto HTTP autenticado (ex: jobs/console), permite
        if (!$currentUser) {
            return true;
        }

        if ($currentUser->isAdmin()) {
            return true;
        }

        // Usa a coleção já carregada se disponível para evitar queries repetidas (N+1)
        if ($currentUser->relationLoaded('subjects')) {
            return $currentUser->subjects->contains('id', $subjectId);
        }

        return $currentUser->subjects()->where('subjects.id', $subjectId)->exists();
    }
}
