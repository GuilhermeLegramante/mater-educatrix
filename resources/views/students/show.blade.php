@extends('layouts.app')

@section('content')
    @php
        $currentUser = auth()->user();
        // Utiliza o método isAdmin() já definido no model User.php
        $isAdmin = $currentUser ? $currentUser->isAdmin() : false;
    @endphp

    @if (!$activeClassroom)
        {{-- TELA: ALUNO NÃO MATRICULADO --}}
        <div
            class="max-w-4xl mx-auto bg-white border border-slate-100 rounded-3xl p-10 text-center shadow-sm backdrop-blur-sm transition-all">

            {{-- BOTÃO VOLTAR (TELA SEM MATRÍCULA) --}}
            <div class="flex justify-start mb-6">
                <a href="javascript:history.back()"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl font-bold text-xs uppercase tracking-wider transition-all border border-slate-200/60 shadow-sm cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Voltar
                </a>
            </div>

            <div class="text-6xl mb-4">📚</div>

            <h2 class="text-2xl font-classic text-navy-900 mb-2">
                Aluno ainda não matriculado
            </h2>

            <p class="text-slate-500 font-mono text-sm uppercase tracking-widest">
                Este aluno não possui matrícula ativa em nenhuma turma.
            </p>

            <div class="mt-6">
                <button onclick="openModal('modal-enroll')"
                    class="px-6 py-3 bg-gold-500 text-navy-900 rounded-xl font-black uppercase text-xs hover:bg-gold-600 transition-all shadow-lg shadow-gold-500/20">
                    Matricular Aluno
                </button>
            </div>
        </div>
    @else
        <div class="max-w-7xl mx-auto space-y-8 animate-fade-in">

            {{-- BOTÃO VOLTAR (TOPO DA PÁGINA) --}}
            <div class="flex items-center justify-between">
                <a href="javascript:history.back()"
                    class="inline-flex items-center gap-2 px-4 py-2.5 bg-white hover:bg-slate-50 text-navy-900 rounded-xl font-black text-xs uppercase tracking-widest border border-slate-200 shadow-sm hover:border-gold-500 transition-all group cursor-pointer">
                    <svg class="w-4 h-4 text-slate-400 group-hover:text-gold-600 group-hover:-translate-x-1 transition-all"
                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                            d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    <span>Voltar</span>
                </a>
            </div>

            {{-- HEADER DO PERFIL --}}
            <div class="flex flex-col lg:flex-row justify-between gap-6 border-b border-slate-200 pb-6">

                <div class="flex items-center gap-6">
                    {{-- Avatar com iniciais --}}
                    <div
                        class="w-20 h-20 bg-navy-900 rounded-2xl flex items-center justify-center border-b-4 border-gold-500 shadow-xl shrink-0">
                        <span class="text-gold-500 font-classic text-4xl">
                            {{ mb_substr($student->name, 0, 1) }}
                        </span>
                    </div>

                    <div>
                        <p class="text-gold-600 font-bold uppercase tracking-widest text-[10px] mb-1">
                            Desempenho Acadêmico
                        </p>

                        <h1
                            class="font-classic text-4xl lg:text-5xl text-navy-900 uppercase tracking-tight transition-colors">
                            {{ $student->name }}
                        </h1>

                        <div class="flex flex-wrap items-center gap-2 mt-2">
                            <span
                                class="px-3 py-1 rounded-xl bg-slate-100 text-slate-600 text-[10px] font-black uppercase tracking-widest">
                                Matrícula: {{ $student->registration_number }}
                            </span>

                            <span
                                class="px-3 py-1 rounded-xl bg-gold-500/10 text-gold-600 text-[10px] font-black uppercase tracking-widest border border-gold-500/20">
                                {{ $activeClassroom->name }} • {{ $activeClassroom->year }}
                            </span>

                            @php
                                $overallStatus = $student->getOverallAcademicStatus($activeClassroom->id, $subjects);
                            @endphp

                            @if ($overallStatus['status'] === 'approved')
                                <span
                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-emerald-50 text-emerald-700 text-[10px] font-black uppercase tracking-widest border border-emerald-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    Aprovado
                                </span>
                            @elseif ($overallStatus['status'] === 'recovery')
                                <span
                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-amber-50 text-amber-800 text-[10px] font-black uppercase tracking-widest border border-amber-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                    Em Recuperação ({{ $overallStatus['count'] }}
                                    {{ $overallStatus['count'] === 1 ? 'disciplina' : 'disciplinas' }})
                                </span>
                            @elseif ($overallStatus['status'] === 'reproved')
                                <span
                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-rose-50 text-rose-700 text-[10px] font-black uppercase tracking-widest border border-rose-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                    Reprovado ({{ $overallStatus['count'] }}
                                    {{ $overallStatus['count'] === 1 ? 'disciplina' : 'disciplinas' }})
                                </span>
                            @else
                                <span
                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-slate-100 text-slate-500 text-[10px] font-black uppercase tracking-widest border border-slate-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                    Ano Letivo em Andamento
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- AÇÕES PRINCIPAIS --}}
                <div class="flex flex-wrap items-center gap-3">
                    {{-- Botão Boletim PDF Padronizado --}}
                    <button type="button" onclick="openBulletinModal()"
                        class="px-6 py-3 bg-navy-900 text-white border-2 border-transparent rounded-xl font-black text-[10px] uppercase tracking-widest hover:bg-navy-950 transition-all text-center shadow-lg cursor-pointer">
                        Gerar Boletim PDF
                    </button>

                    {{-- REGRA CONDICIONAL: Botão de Atalho para 1º ao 4º Ano --}}
                    @php
                        $isEarlyYears = Str::contains($activeClassroom->name, ['1º Ano', '2º Ano', '3º Ano', '4º Ano']);
                    @endphp

                    @if ($isEarlyYears)
                        <a href="{{ route('descriptive-evaluation.edit', [$student, 'bimester' => $bimester]) }}"
                            class="px-6 py-3 bg-[#0b1329] border border-amber-500/30 text-amber-400 rounded-xl font-black text-[10px] uppercase tracking-widest hover:border-amber-500/60 transition-all shadow-lg flex items-center gap-2">
                            <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                            </svg>
                            Matriz de Avaliação
                        </a>
                    @endif

                    <button type="button" onclick="openConceptModal()"
                        class="px-6 py-3 bg-gold-500 text-navy-900 rounded-xl font-black text-[10px] uppercase tracking-widest hover:bg-gold-600 transition-all shadow-lg shadow-gold-500/20 cursor-pointer">
                        Avaliação Qualitativa
                    </button>
                </div>
            </div>

            {{-- FILTRO DE BIMESTRES --}}
            <div class="flex flex-wrap gap-3">
                @for ($i = 1; $i <= 4; $i++)
                    <a href="{{ route('students.show', [$student, 'bimester' => $i]) }}"
                        class="px-5 py-3 rounded-2xl text-xs font-black uppercase tracking-widest transition-all border
                        {{ $bimester == $i
                            ? 'bg-gold-500 text-navy-900 border-gold-500 shadow-lg shadow-gold-500/20'
                            : 'bg-white border-slate-200 text-slate-500 hover:border-gold-500 hover:text-gold-600' }}">
                        {{ $i }}º Bimestre
                    </a>
                @endfor
            </div>

            {{-- CORPO DASHBOARD: ESQUERDA (DISCIPLINAS) | DIREITA (CONTEÚDO) --}}
            <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">

                {{-- SIDEBAR: SELEÇÃO DE DISCIPLINAS --}}
                <div class="space-y-4">
                    <h3 class="font-bold text-navy-900 uppercase text-[10px] tracking-widest px-2">
                        Conceito por Disciplina
                    </h3>

                    {{-- CARD: FILTRO TODAS --}}
                    <a href="{{ route('students.show', [$student, 'bimester' => $bimester]) }}" class="block">
                        <div
                            class="bg-white p-4 rounded-2xl border shadow-sm flex justify-between items-center transition-all
                            {{ !request('subject') ? 'border-gold-500 ring-2 ring-gold-100' : 'border-slate-100 hover:border-gold-500' }}">
                            <div>
                                <span class="block font-black text-navy-900 text-[11px] uppercase tracking-tight">
                                    Todas
                                </span>
                                <span class="text-[9px] text-slate-400 font-bold uppercase">
                                    Mostrar todas disciplinas
                                </span>
                            </div>
                            <div
                                class="w-10 h-10 bg-navy-900 text-gold-500 rounded-xl flex items-center justify-center font-black">
                                *
                            </div>
                        </div>
                    </a>

                    {{-- CARDS: DISCIPLINAS INDIVIDUAIS --}}
                    @foreach ($subjects as $subject)
                        @php
                            $score = $student->getFormattedBimesterScore($activeClassroom->id, $subject->id, $bimester);
                            $concept = $student->getConsolidatedConcept($activeClassroom->id, $subject->id, $bimester);
                            $activeSubject = request('subject') == $subject->id;

                            $subjectStatus = $student->getSubjectAcademicStatus($activeClassroom->id, $subject->id);
                            $finalScore = $student->getFormattedFinalScore($activeClassroom->id, $subject->id);
                        @endphp

                        <a href="{{ route('students.show', [$student, 'bimester' => $bimester, 'subject' => $subject->id]) }}"
                            class="block">
                            <div
                                class="bg-white p-4 rounded-2xl border shadow-sm flex justify-between items-center group transition-all
            {{ $activeSubject ? 'border-gold-500 ring-2 ring-gold-100' : 'border-slate-100 hover:border-gold-500' }}">
                                <div class="space-y-1">
                                    <span
                                        class="block font-black text-navy-900 text-[11px] uppercase tracking-tight group-hover:text-gold-500 transition-colors">
                                        {{ $subject->name }}
                                    </span>

                                    <div class="flex items-center gap-2">
                                        <span class="text-[9px] text-slate-400 font-bold uppercase">
                                            {{ $bimester }}º Bim:
                                        </span>
                                        <span
                                            class="text-[10px] font-mono font-bold text-navy-900 bg-slate-100 px-1.5 py-0.5 rounded-md">
                                            {{ $score }}
                                        </span>
                                    </div>

                                    @if ($subjectStatus === 'recovery')
                                        <span
                                            class="inline-block px-2 py-0.5 rounded-md text-[8px] font-black uppercase tracking-wider bg-amber-50 text-amber-800 border border-amber-200">
                                            Recuperação • NA {{ $finalScore }}
                                        </span>
                                    @elseif ($subjectStatus === 'reproved')
                                        <span
                                            class="inline-block px-2 py-0.5 rounded-md text-[8px] font-black uppercase tracking-wider bg-rose-50 text-rose-700 border border-rose-200">
                                            Reprovado • NF {{ $finalScore }}
                                        </span>
                                    @elseif ($subjectStatus === 'approved')
                                        <span
                                            class="inline-block px-2 py-0.5 rounded-md text-[8px] font-black uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            Aprovado • NF {{ $finalScore }}
                                        </span>
                                    @endif
                                </div>

                                <div
                                    class="w-10 h-10 rounded-xl flex items-center justify-center font-black shadow-sm group-hover:scale-110 transition-transform shrink-0
                {{ $concept == 'A' ? 'bg-navy-900 text-gold-500' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $concept }}
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>

                {{-- COLUNA DIREITA: CONTEÚDO PRINCIPAL --}}
                <div class="lg:col-span-3 space-y-8">

                    {{-- BLOCO: CONSOLIDADO ANUAL (4 BIMESTRES + NA + RECUPERAÇÃO + NF) --}}
                    <div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden backdrop-blur-sm">

                        {{-- Header do Card --}}
                        <div
                            class="px-8 py-5 border-b border-slate-100 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3">
                            <div>
                                <h3 class="font-classic text-xl text-navy-900">
                                    Consolidado Anual por Disciplina
                                </h3>
                                <p class="text-[10px] uppercase tracking-widest text-slate-400 font-bold">
                                    NA = (1ºB + 2ºB + 3ºB + 4ºB×2) ÷ 5 • NF = (NA + R) ÷ 2 • Média: 6,0
                                </p>
                            </div>

                            <button type="button" onclick="toggleAnnualCard()"
                                class="self-end sm:self-auto w-10 h-10 rounded-xl bg-slate-100 hover:bg-slate-200 flex items-center justify-center transition-all cursor-pointer"
                                title="Expandir/Recolher Consolidado">
                                <svg id="annual-icon" class="w-5 h-5 text-slate-600 transition-transform" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                        </div>

                        {{-- Tabela Consolidada --}}
                        <div id="annual-body" class="overflow-x-auto">
                            <table class="w-full min-w-[960px] text-left border-collapse">
                                <thead class="bg-slate-50 text-slate-400 text-[9px] uppercase font-black tracking-wider">
                                    <tr>
                                        <th class="px-6 py-4">Disciplina</th>
                                        <th class="px-3 py-4 text-center">1ºB</th>
                                        <th class="px-3 py-4 text-center">2ºB</th>
                                        <th class="px-3 py-4 text-center">3ºB</th>
                                        <th class="px-3 py-4 text-center">4ºB <span class="text-gold-600">(×2)</span></th>
                                        <th class="px-3 py-4 text-center border-l border-slate-100">Nota Anual (NA)</th>
                                        <th class="px-3 py-4 text-center">R1 / R2</th>
                                        <th class="px-3 py-4 text-center">Rec. (R)</th>
                                        <th class="px-3 py-4 text-center">Nota Final (NF)</th>
                                        <th class="px-6 py-4 text-right">Situação</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-50">
                                    @forelse ($subjects as $subject)
                                        @php
                                            $isSelected = request('subject') == $subject->id;

                                            $b1 = $student->getBimesterScore($activeClassroom->id, $subject->id, 1);
                                            $b2 = $student->getBimesterScore($activeClassroom->id, $subject->id, 2);
                                            $b3 = $student->getBimesterScore($activeClassroom->id, $subject->id, 3);
                                            $b4 = $student->getBimesterScore($activeClassroom->id, $subject->id, 4);

                                            $annualScore = $student->getAnnualScore($activeClassroom->id, $subject->id);
                                            $r1 = $student->getRecoveryExamScore(
                                                $activeClassroom->id,
                                                $subject->id,
                                                'R1',
                                            );
                                            $r2 = $student->getRecoveryExamScore(
                                                $activeClassroom->id,
                                                $subject->id,
                                                'R2',
                                            );
                                            $recoveryScore = $student->getRecoveryScore(
                                                $activeClassroom->id,
                                                $subject->id,
                                            );
                                            $finalScore = $student->getFinalScore($activeClassroom->id, $subject->id);
                                            $status = $student->getSubjectAcademicStatus(
                                                $activeClassroom->id,
                                                $subject->id,
                                            );
                                        @endphp

                                        <tr
                                            class="transition-colors {{ $isSelected ? 'bg-gold-500/[0.06]' : 'hover:bg-slate-50/60' }}">
                                            {{-- Disciplina --}}
                                            <td class="px-6 py-4">
                                                <a href="{{ route('students.show', [$student, 'bimester' => $bimester, 'subject' => $subject->id]) }}"
                                                    class="font-bold text-navy-900 text-xs uppercase tracking-tight hover:text-gold-600 transition-colors">
                                                    {{ $subject->name }}
                                                </a>
                                            </td>

                                            {{-- 1º ao 3º Bimestre --}}
                                            @foreach ([$b1, $b2, $b3] as $idx => $bScore)
                                                <td class="px-3 py-4 text-center font-mono text-xs">
                                                    @if ($bScore !== null)
                                                        <span
                                                            class="px-2 py-1 rounded-lg font-bold {{ $bScore < 6.0 ? 'text-rose-600 bg-rose-50/70' : 'text-navy-900' }} {{ $bimester == $idx + 1 ? 'ring-1 ring-gold-400' : '' }}">
                                                            {{ number_format($bScore, 1, ',', '.') }}
                                                        </span>
                                                    @else
                                                        <span class="text-slate-300">-</span>
                                                    @endif
                                                </td>
                                            @endforeach

                                            {{-- 4º Bimestre (Peso 2) --}}
                                            <td class="px-3 py-4 text-center font-mono text-xs">
                                                @if ($b4 !== null)
                                                    <span
                                                        class="px-2 py-1 rounded-lg font-bold {{ $b4 < 6.0 ? 'text-rose-600 bg-rose-50/70' : 'text-navy-900 bg-gold-500/10' }} {{ $bimester == 4 ? 'ring-1 ring-gold-400' : '' }}">
                                                        {{ number_format($b4, 1, ',', '.') }}
                                                    </span>
                                                @else
                                                    <span class="text-slate-300">-</span>
                                                @endif
                                            </td>

                                            {{-- Nota Anual (NA) --}}
                                            <td class="px-3 py-4 text-center font-mono text-xs border-l border-slate-100">
                                                @if ($annualScore !== null)
                                                    <span
                                                        class="px-2 py-1 rounded-lg font-bold {{ $annualScore < 6.0 ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-slate-100 text-navy-900' }}">
                                                        {{ number_format($annualScore, 1, ',', '.') }}
                                                    </span>
                                                @else
                                                    <span class="text-slate-300">-</span>
                                                @endif
                                            </td>

                                            {{-- Detalhe R1 / R2 --}}
                                            <td class="px-3 py-4 text-center font-mono text-[11px]">
                                                @if ($r1 !== null || $r2 !== null)
                                                    <div
                                                        class="inline-flex items-center gap-1 bg-slate-100 px-2 py-1 rounded-lg">
                                                        <span title="Recuperação R1 (Meio do Ano)"
                                                            class="{{ $r1 !== null ? 'font-bold text-navy-900' : 'text-slate-400' }}">
                                                            {{ $r1 !== null ? number_format($r1, 1, ',', '.') : '-' }}
                                                        </span>
                                                        <span class="text-slate-300">/</span>
                                                        <span title="Recuperação R2 (Final)"
                                                            class="{{ $r2 !== null ? 'font-bold text-navy-900' : 'text-slate-400' }}">
                                                            {{ $r2 !== null ? number_format($r2, 1, ',', '.') : '-' }}
                                                        </span>
                                                    </div>
                                                @else
                                                    <span class="text-slate-300">-</span>
                                                @endif
                                            </td>

                                            {{-- Nota de Recuperação Consolidada (R) --}}
                                            <td class="px-3 py-4 text-center font-mono text-xs">
                                                @if ($recoveryScore !== null)
                                                    <span
                                                        class="px-2 py-1 rounded-lg font-bold bg-blue-50 text-blue-800 border border-blue-200">
                                                        {{ number_format($recoveryScore, 1, ',', '.') }}
                                                    </span>
                                                @else
                                                    <span class="text-slate-300">-</span>
                                                @endif
                                            </td>

                                            {{-- Nota Final (NF) --}}
                                            <td class="px-3 py-4 text-center font-mono text-xs">
                                                @if ($finalScore !== null)
                                                    <span
                                                        class="inline-block px-2.5 py-1 rounded-lg font-black {{ $status === 'reproved' ? 'bg-rose-100 text-rose-800' : ($status === 'recovery' ? 'bg-amber-100 text-amber-800' : 'bg-navy-900 text-gold-400') }}">
                                                        {{ number_format($finalScore, 1, ',', '.') }}
                                                    </span>
                                                @else
                                                    <span class="text-slate-300 font-bold">-</span>
                                                @endif
                                            </td>

                                            {{-- Situação --}}
                                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                                @if ($status === 'approved')
                                                    <span
                                                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[9px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-700 border border-emerald-200">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                        Aprovado
                                                    </span>
                                                @elseif ($status === 'recovery')
                                                    <span
                                                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[9px] font-black uppercase tracking-wider bg-amber-100 text-amber-800 border border-amber-200">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                        Em Recuperação
                                                    </span>
                                                @elseif ($status === 'reproved')
                                                    <span
                                                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[9px] font-black uppercase tracking-wider bg-rose-100 text-rose-700 border border-rose-200">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                                        Reprovado
                                                    </span>
                                                @else
                                                    <span
                                                        class="inline-flex items-center px-3 py-1 rounded-full text-[9px] font-black uppercase tracking-wider bg-slate-100 text-slate-400">
                                                        Pendente
                                                    </span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="10" class="py-10 text-center text-slate-400 italic text-xs">
                                                Nenhuma disciplina vinculada a esta turma.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- BLOCO: OCORRÊNCIAS --}}
                    <div x-data="{ showDeleteModal: false, deleteUrl: '' }"
                        class="bg-navy-900 rounded-3xl p-8 shadow-2xl relative overflow-hidden border border-transparent transition-all">

                        <div class="relative z-10">
                            {{-- CABEÇALHO DO CARD --}}
                            <div class="flex justify-between items-center mb-8">
                                <div>
                                    <h3 class="font-classic text-2xl text-gold-500 uppercase tracking-tight">
                                        Ocorrências & Atendimentos
                                    </h3>
                                    <p class="text-white/40 text-[10px] font-bold uppercase tracking-widest">
                                        Histórico de intercorrências e prontuário do estudante
                                    </p>
                                </div>

                                <button type="button" onclick="openOccurrenceModal()"
                                    class="flex items-center gap-2 px-4 py-2 bg-white/5 border border-white/10 rounded-xl text-gold-500 hover:bg-white/10 transition-all cursor-pointer">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 4v16m8-8H4" />
                                    </svg>
                                    <span class="text-[10px] font-black uppercase tracking-widest">
                                        Nova Ocorrência
                                    </span>
                                </button>
                            </div>

                            {{-- GRID DE OCORRÊNCIAS --}}
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                @forelse($student->occurrences as $occurrence)
                                    @php
                                        // Permite exclusão se for admin ou se for o criador da ocorrência
                                        $canDeleteOccurrence = $isAdmin || $occurrence->user_id === $currentUser->id;
                                    @endphp

                                    <div
                                        class="bg-white/5 border-l-4 border-{{ $occurrence->type->color }}-500 p-5 sm:p-6 rounded-r-2xl hover:bg-white/[0.08] transition-colors relative group">

                                        <div class="flex justify-between items-start gap-4 mb-3">
                                            <div class="flex flex-col gap-0.5 min-w-0">
                                                <span
                                                    class="text-{{ $occurrence->type->color }}-400 font-bold text-[10px] uppercase tracking-widest truncate">
                                                    {{ $occurrence->type->name }}
                                                </span>
                                                <span class="text-white/30 text-[9px] truncate">
                                                    por {{ $occurrence?->user?->name }}
                                                </span>
                                            </div>

                                            <div class="flex items-center gap-2 flex-shrink-0">
                                                <span class="text-white/30 text-[10px] font-mono whitespace-nowrap pt-1">
                                                    {{ $occurrence->date->format('d/m/Y') }}
                                                    {{ $occurrence->time ? ' ' . substr($occurrence->time, 0, 5) : '' }}
                                                </span>

                                                {{-- BOTÃO EXCLUIR (MOBILE) --}}
                                                @if ($canDeleteOccurrence)
                                                    <button type="button"
                                                        @click="deleteUrl = '{{ route('occurrences.destroy', $occurrence->id) }}'; showDeleteModal = true"
                                                        class="p-2 -mr-2 text-slate-400 hover:text-rose-400 active:scale-95 transition-all md:hidden cursor-pointer"
                                                        title="Excluir Ocorrência">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                            viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                        </svg>
                                                    </button>
                                                @endif
                                            </div>
                                        </div>

                                        <p class="text-white/80 font-sans text-sm leading-relaxed mb-3 break-words">
                                            {{ $occurrence->description }}
                                        </p>

                                        @if ($occurrence->actions_taken)
                                            <div class="mt-3 pt-2 border-t border-white/5">
                                                <span
                                                    class="block text-[8px] uppercase font-black tracking-widest text-gold-500/60 mb-1">
                                                    Providências Tomadas
                                                </span>
                                                <p class="text-white/60 italic text-xs break-words">
                                                    {{ $occurrence->actions_taken }}
                                                </p>
                                            </div>
                                        @endif

                                        {{-- BOTÃO EXCLUIR (DESKTOP) --}}
                                        @if ($canDeleteOccurrence)
                                            <button type="button"
                                                @click="deleteUrl = '{{ route('occurrences.destroy', $occurrence->id) }}'; showDeleteModal = true"
                                                class="hidden md:flex absolute top-3 right-3 opacity-0 group-hover:opacity-100 transition-all duration-200 transform scale-95 group-hover:scale-100 z-20 items-center justify-center w-8 h-8 rounded-xl bg-slate-900/40 backdrop-blur-sm border border-white/10 text-slate-300 hover:text-rose-400 hover:bg-rose-500/20 hover:border-rose-500/30 shadow-md cursor-pointer"
                                                title="Excluir Ocorrência">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        @endif
                                    </div>
                                @empty
                                    <div
                                        class="col-span-2 py-12 text-center border-2 border-dashed border-white/10 rounded-3xl">
                                        <p class="text-white/30 italic font-serif text-lg">
                                            Nenhuma ocorrência ou atendimento registrado para este aluno.
                                        </p>
                                    </div>
                                @endforelse
                            </div>
                        </div>

                        {{-- MARCA D'ÁGUA DE FUNDO --}}
                        <div
                            class="absolute -right-10 -bottom-10 text-white/[0.03] text-9xl font-classic pointer-events-none select-none">
                            REGISTRUM
                        </div>

                        {{-- MODAL DE CONFIRMAÇÃO DE EXCLUSÃO --}}
                        <div x-show="showDeleteModal" x-transition.opacity
                            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
                            style="display: none;">

                            <div @click.away="showDeleteModal = false"
                                class="bg-navy-900 border border-white/10 rounded-3xl p-6 max-w-md w-full shadow-2xl relative text-center">

                                <div
                                    class="w-12 h-12 rounded-2xl bg-rose-500/10 border border-rose-500/20 text-rose-400 flex items-center justify-center mx-auto mb-4">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                    </svg>
                                </div>

                                <h4 class="text-lg font-bold text-white mb-2">Confirmar Exclusão</h4>
                                <p class="text-slate-400 text-xs mb-6">
                                    Tem certeza que deseja apagar esta ocorrência? Esta ação não poderá ser desfeita.
                                </p>

                                <form :action="deleteUrl" method="POST"
                                    class="flex items-center justify-center gap-3">
                                    @csrf
                                    @method('DELETE')

                                    <button type="button" @click="showDeleteModal = false"
                                        class="px-5 py-2.5 bg-white/5 border border-white/10 rounded-xl text-slate-300 hover:bg-white/10 text-xs font-bold uppercase tracking-wider transition-all cursor-pointer">
                                        Cancelar
                                    </button>

                                    <button type="submit"
                                        class="px-5 py-2.5 bg-rose-600 hover:bg-rose-500 text-white rounded-xl text-xs font-bold uppercase tracking-wider transition-all shadow-lg shadow-rose-600/30 cursor-pointer">
                                        Sim, Excluir
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    {{-- BLOCO: RELATOS DE PRECEPTORIA (PARECER DESCRITIVO) --}}
                    <div x-data="{ showDeleteModal: false, deleteUrl: '' }"
                        class="bg-navy-900 rounded-3xl p-8 shadow-2xl relative overflow-hidden border border-transparent transition-all">

                        <div class="relative z-10">
                            {{-- CABEÇALHO DO CARD --}}
                            <div class="flex justify-between items-center mb-8">
                                <div>
                                    <h3 class="font-classic text-2xl text-gold-500 uppercase tracking-tight">
                                        Parecer Descritivo
                                    </h3>
                                    <p class="text-white/40 text-[10px] font-bold uppercase tracking-widest">
                                        {{ $bimester }}º Bimestre
                                    </p>
                                </div>

                                <button type="button" onclick="openPreceptoryModal()"
                                    class="flex items-center gap-2 px-4 py-2 bg-white/5 border border-white/10 rounded-xl text-gold-500 hover:bg-white/10 transition-all cursor-pointer">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 4v16m8-8H4" />
                                    </svg>
                                    <span class="text-[10px] font-black uppercase tracking-widest">
                                        Novo Relato
                                    </span>
                                </button>
                            </div>

                            {{-- GRID DE RELATOS --}}
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                @forelse($reports as $report)
                                    @php
                                        $classroomId =
                                            $classroom->id ?? ($report->classroom_id ?? $activeClassroom->id);
                                        $destroyUrl = route('preceptory.destroy', [
                                            'classroom' => $classroomId,
                                            'preceptory' => $report->id,
                                        ]);
                                        $updateUrl = route('preceptory.update', [
                                            'classroom' => $classroomId,
                                            'preceptory' => $report->id,
                                        ]);

                                        // Permite editar/excluir se for admin ou se for o autor do parecer
                                        // $canManageReport =
                                        //     $isAdmin || ($currentUser && $report->user_id === $currentUser->id);
                                        $canManageReport = true; // Permitir edição/exclusão para todos os usuários
                                    @endphp

                                    <div
                                        class="bg-white/5 border-l-4 border-gold-500 p-6 rounded-r-2xl hover:bg-white/[0.08] transition-colors relative group">
                                        <div class="flex justify-between items-start mb-3 gap-4">
                                            <span
                                                class="text-gold-500 font-bold text-[10px] uppercase tracking-widest truncate">
                                                {{ $report->subject->name ?? 'Desenvolvimento Geral' }}
                                            </span>

                                            <div class="flex items-center gap-2 flex-shrink-0">
                                                <span class="text-white/30 text-[10px] font-mono">
                                                    {{ $report->created_at->format('d/m/Y') }}
                                                </span>

                                                {{-- BOTÕES EDITAR E EXCLUIR (MOBILE) --}}
                                                @if ($canManageReport)
                                                    <div class="flex items-center gap-1 md:hidden">
                                                        <button type="button"
                                                            onclick='openEditPreceptoryModal(@json($updateUrl), @json($report->bimester), @json($report->subject_id), @json($report->content))'
                                                            class="p-1 text-slate-400 hover:text-gold-400 active:scale-95 transition-all cursor-pointer"
                                                            title="Editar Relato">
                                                            <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                                viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    stroke-width="2"
                                                                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                            </svg>
                                                        </button>

                                                        <button type="button"
                                                            @click="deleteUrl = '{{ $destroyUrl }}'; showDeleteModal = true"
                                                            class="p-1 -mr-1 text-slate-400 hover:text-rose-400 active:scale-95 transition-all cursor-pointer"
                                                            title="Excluir Relato">
                                                            <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                                viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    stroke-width="2"
                                                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                            </svg>
                                                        </button>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>

                                        <p class="text-white/80 font-serif italic text-lg leading-relaxed break-words">
                                            "{!! nl2br(e($report->content)) !!}"
                                        </p>

                                        {{-- BOTÕES EDITAR E EXCLUIR (DESKTOP - VISÍVEIS NO HOVER) --}}
                                        @if ($canManageReport)
                                            <div
                                                class="hidden md:flex items-center gap-1.5 absolute top-3 right-3 opacity-0 group-hover:opacity-100 transition-all duration-200 transform scale-95 group-hover:scale-100 z-20">
                                                <button type="button"
                                                    onclick='openEditPreceptoryModal(@json($updateUrl), @json($report->bimester), @json($report->subject_id), @json($report->content))'
                                                    class="flex items-center justify-center w-8 h-8 rounded-xl bg-slate-900/40 backdrop-blur-sm border border-white/10 text-slate-300 hover:text-gold-400 hover:bg-gold-500/20 hover:border-gold-500/30 shadow-md transition-all cursor-pointer"
                                                    title="Editar Relato">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                    </svg>
                                                </button>

                                                <button type="button"
                                                    @click="deleteUrl = '{{ $destroyUrl }}'; showDeleteModal = true"
                                                    class="flex items-center justify-center w-8 h-8 rounded-xl bg-slate-900/40 backdrop-blur-sm border border-white/10 text-slate-300 hover:text-rose-400 hover:bg-rose-500/20 hover:border-rose-500/30 shadow-md transition-all cursor-pointer"
                                                    title="Excluir Relato">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                    </svg>
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                @empty
                                    <div
                                        class="col-span-2 py-12 text-center border-2 border-dashed border-white/10 rounded-3xl">
                                        <p class="text-white/30 italic font-serif text-lg">
                                            Nenhum relato lançado neste bimestre.
                                        </p>
                                    </div>
                                @endforelse
                            </div>
                        </div>

                        {{-- MARCA D'ÁGUA DE FUNDO --}}
                        <div
                            class="absolute -right-10 -bottom-10 text-white/[0.03] text-9xl font-classic pointer-events-none select-none">
                            MATER
                        </div>

                        {{-- MODAL DE CONFIRMAÇÃO DE EXCLUSÃO --}}
                        <div x-show="showDeleteModal" x-transition.opacity
                            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
                            style="display: none;">

                            <div @click.away="showDeleteModal = false"
                                class="bg-navy-900 border border-white/10 rounded-3xl p-6 max-w-md w-full shadow-2xl relative text-center">

                                <div
                                    class="w-12 h-12 rounded-2xl bg-rose-500/10 border border-rose-500/20 text-rose-400 flex items-center justify-center mx-auto mb-4">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                    </svg>
                                </div>

                                <h4 class="text-lg font-bold text-white mb-2">Confirmar Exclusão</h4>
                                <p class="text-slate-400 text-xs mb-6">
                                    Tem certeza que deseja apagar este parecer descritivo? Esta ação não poderá ser
                                    desfeita.
                                </p>

                                <form :action="deleteUrl" method="POST"
                                    class="flex items-center justify-center gap-3">
                                    @csrf
                                    @method('DELETE')

                                    <button type="button" @click="showDeleteModal = false"
                                        class="px-5 py-2.5 bg-white/5 border border-white/10 rounded-xl text-slate-300 hover:bg-white/10 text-xs font-bold uppercase tracking-wider transition-all cursor-pointer">
                                        Cancelar
                                    </button>

                                    <button type="submit"
                                        class="px-5 py-2.5 bg-rose-600 hover:bg-rose-500 text-white rounded-xl text-xs font-bold uppercase tracking-wider transition-all shadow-lg shadow-rose-600/30 cursor-pointer">
                                        Sim, Excluir
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- INCLUSÃO DOS MODAIS DO SISTEMA --}}
        @include('partials.modals.preceptory')
        @include('partials.modals.concept')
        @include('partials.modals.occurrence')
        @include('partials.modals.boletim')
    @endif

    <script>
        // Funções de Controle com animação para os Modais
        function openModal(id) {
            const modal = document.getElementById(id);
            if (modal) {
                modal.classList.remove('hidden');
                setTimeout(() => {
                    const content = modal.querySelector('#modal-content') || modal.querySelector('.modal-content');
                    if (content) {
                        content.classList.remove('scale-95', 'opacity-0');
                        content.classList.add('scale-100', 'opacity-100');
                    }
                }, 10);
            }
        }

        function closeModal(id) {
            const modal = document.getElementById(id);
            if (modal) {
                const content = modal.querySelector('#modal-content') || modal.querySelector('.modal-content');
                if (content) {
                    content.classList.remove('scale-100', 'opacity-100');
                    content.classList.add('scale-95', 'opacity-0');
                }
                setTimeout(() => {
                    modal.classList.add('hidden');
                }, 200);
            }
        }

        function openBulletinModal() {
            openModal('modal-boletim');
        }

        const storePreceptoryUrl = @json(route('preceptory.store', $activeClassroom));
        const defaultPreceptoryBimester = @json($bimester);
        const defaultPreceptorySubject = @json($subjectId ?? '');

        function openPreceptoryModal() {
            const form = document.getElementById('preceptory-form');
            const methodField = document.getElementById('preceptory-method-field');
            const title = document.getElementById('preceptory-modal-title');
            const submitBtn = document.getElementById('preceptory-submit-btn');

            form.action = storePreceptoryUrl;
            methodField.innerHTML = '';
            title.textContent = 'Novo Parecer Descritivo';
            submitBtn.textContent = 'Gravar Parecer';

            document.getElementById('preceptory-bimester').value = defaultPreceptoryBimester;
            document.getElementById('preceptory-subject').value = defaultPreceptorySubject || '';
            document.getElementById('preceptory-content').value = '';

            openModal('modal-preceptoria');
        }

        function openEditPreceptoryModal(updateUrl, bimester, subjectId, content) {
            const form = document.getElementById('preceptory-form');
            const methodField = document.getElementById('preceptory-method-field');
            const title = document.getElementById('preceptory-modal-title');
            const submitBtn = document.getElementById('preceptory-submit-btn');

            form.action = updateUrl;
            methodField.innerHTML = '<input type="hidden" name="_method" value="PUT">';
            title.textContent = 'Editar Parecer Descritivo';
            submitBtn.textContent = 'Atualizar Parecer';

            document.getElementById('preceptory-bimester').value = bimester;
            document.getElementById('preceptory-subject').value = subjectId || '';
            document.getElementById('preceptory-content').value = content || '';

            openModal('modal-preceptoria');
        }

        function openConceptModal() {
            openModal('modal-conceito');
            if (typeof updateSelectedConcept === 'function') {
                updateSelectedConcept();
            }
        }

        function openOccurrenceModal() {
            openModal('modal-ocorrencia');
        }

        // Função auxiliar para contrair/expandir card de notas de forma fluida
        function toggleGradesCard() {
            const body = document.getElementById('grades-body');
            const icon = document.getElementById('grades-icon');
            if (body && icon) {
                body.classList.toggle('hidden');
                icon.classList.toggle('rotate-180');
            }
        }

        // DISPARO AUTOMÁTICO EM CASO DE ERRO DE VALIDAÇÃO
        @if ($errors->any())
            document.addEventListener('DOMContentLoaded', function() {
                // Abre o modal de ocorrência automaticamente após a recarga com erros
                openOccurrenceModal();
            });
        @endif

        function toggleAnnualCard() {
            const body = document.getElementById('annual-body');
            const icon = document.getElementById('annual-icon');
            if (body && icon) {
                body.classList.toggle('hidden');
                icon.classList.toggle('rotate-180');
            }
        }
    </script>
@endsection
