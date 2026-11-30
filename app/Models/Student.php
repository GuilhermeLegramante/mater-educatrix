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
        'birth_date'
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
     * Calcula a média final ponderada dos 4 bimestres em uma disciplina.
     * Fórmula: (B1 + B2 + B3 + (B4 * 2)) / 5
     * Retorna null caso algum dos 4 bimestres ainda não tenha nota lançada.
     */
    public function getFinalScore(int $classroomId, int $subjectId): ?float
    {
        $scores = [];

        for ($bimester = 1; $bimester <= 4; $bimester++) {
            $score = $this->getBimesterScore($classroomId, $subjectId, $bimester);

            // Se algum bimestre ainda não possui nota, não fecha a média anual
            if ($score === null) {
                return null;
            }

            $scores[$bimester] = $score;
        }

        $weightedSum = $scores[1] + $scores[2] + $scores[3] + ($scores[4] * 2);

        return round($weightedSum / 5, 1);
    }

    /**
     * Retorna a nota final formatada (ex: "7,4") ou um valor padrão.
     */
    public function getFormattedFinalScore(int $classroomId, int $subjectId, string $default = '-'): string
    {
        $finalScore = $this->getFinalScore($classroomId, $subjectId);

        return $finalScore !== null ? number_format($finalScore, 1, ',', '.') : $default;
    }

    /**
     * Verifica se o aluno está em recuperação na disciplina.
     * Retorna null se a nota final ainda não puder ser calculada (bimestres pendentes).
     */
    public function isInRecovery(int $classroomId, int $subjectId, float $passingGrade = 6.0): ?bool
    {
        $finalScore = $this->getFinalScore($classroomId, $subjectId);

        if ($finalScore === null) {
            return null;
        }

        return $finalScore < $passingGrade;
    }

    /**
     * Retorna a situação geral do aluno na turma considerando todas as disciplinas.
     * Possíveis retornos: 'pending', 'approved', 'recovery'
     */
    public function getOverallAcademicStatus(int $classroomId, $subjects, float $passingGrade = 6.0): array
    {
        $recoveryCount = 0;
        $hasPending = false;

        foreach ($subjects as $subject) {
            $inRecovery = $this->isInRecovery($classroomId, $subject->id, $passingGrade);

            if ($inRecovery === null) {
                $hasPending = true;
            } elseif ($inRecovery === true) {
                $recoveryCount++;
            }
        }

        if ($recoveryCount > 0) {
            return ['status' => 'recovery', 'count' => $recoveryCount];
        }

        if ($hasPending || $subjects->isEmpty()) {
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

        if ($b1 === null && $b2 === null) {
            return null;
        }

        $score1 = $b1 ?? 0.0;
        $score2 = $b2 ?? 0.0;

        return round(($score1 + $score2) / 2, 1);
    }

    /**
     * Verifica se o aluno está em recuperação R1 (Meio do Ano - 1º e 2º Bimestres).
     */
    public function isInRecoveryR1(int $classroomId, int $subjectId, float $passingGrade = 6.0): ?bool
    {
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

        // Padrão / R2: verifica a nota final anual
        return $this->isInRecovery($classroomId, $subjectId, $passingGrade) === true;
    }
}
