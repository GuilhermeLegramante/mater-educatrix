@extends('layouts.app')

@section('content')
    <div class="max-w-4xl mx-auto" x-data="{
        openModal: false,
        activeStudentId: null,
        activeStudentName: '',
        adaptedMaxScore: '',
        adaptedStudentScore: '',
        standardMaxScore: {{ $evaluation->max_score }},
    
        // Função para abrir o modal para um aluno específico
        openAdaptedModal(id, name) {
            this.activeStudentId = id;
            this.activeStudentName = name;
            this.adaptedMaxScore = '';
            this.adaptedStudentScore = '';
            this.openModal = true;
        },
    
        // Calcula a equivalência proporcional
        get equivalentScore() {
            let max = parseFloat(this.adaptedMaxScore);
            let score = parseFloat(this.adaptedStudentScore);
    
            if (!max || !score || max <= 0) return 0;
    
            let result = (score * this.standardMaxScore) / max;
            return Math.min(result, this.standardMaxScore).toFixed(1);
        },
    
        // Aplica o valor calculado no input do aluno
        applyScore() {
            if (this.activeStudentId) {
                let input = document.getElementById('score_input_' + this.activeStudentId);
                if (input) {
                    input.value = this.equivalentScore;
                }
            }
            this.openModal = false;
        }
    }">
        @php
            $isRecovery = (int) $evaluation->bimester === 5;
            $isR1 = $isRecovery && $evaluation->recovery_type === 'R1';
        @endphp

        <div class="mb-8 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <div class="flex items-center gap-3">
                    <h2 class="font-classic text-2xl text-navy-900 uppercase tracking-widest">
                        {{ $evaluation->title }}
                    </h2>

                    @if ($isRecovery)
                        <span
                            class="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest bg-amber-100 text-amber-800 border border-amber-200">
                            {{ $isR1 ? 'Recuperação R1 • 1º Semestre' : 'Recuperação R2 • Final' }}
                        </span>
                    @endif
                </div>

                <p class="text-gold-500 text-xs font-bold uppercase tracking-[0.2em] mt-1">
                    {{ $classroom ? "Turma: {$classroom->name}" : 'Definição de Atividade Acadêmica' }}
                </p>
                <p class="text-slate-500">
                    Disciplina: <span class="font-bold text-navy-900">{{ $evaluation->subject->name }}</span>
                </p>
            </div>

            @if ($isRecovery)
                <div class="px-4 py-2.5 rounded-2xl bg-slate-100 border border-slate-200 text-right">
                    <span class="block text-[9px] font-black uppercase tracking-widest text-slate-400">
                        Base de Cálculo
                    </span>
                    <span class="text-xs font-bold text-navy-900">
                        {{ $isR1 ? '(1º Bim + 2º Bim) ÷ 2' : '(1ºB + 2ºB + 3ºB + 4ºB×2) ÷ 5' }}
                    </span>
                </div>
            @endif
        </div>

        <form action="{{ route('grades.store', [$classroom->id, $evaluation->id]) }}" method="POST"
            class="bg-white rounded-3xl shadow-xl overflow-hidden border border-slate-200">
            @csrf
            <table class="w-full text-left">
                {{-- 1. CABEÇALHO DA TABELA --}}
                <thead class="bg-slate-50 border-b border-slate-100">
                    <tr>
                        <th class="px-6 py-4 text-[10px] font-black uppercase text-slate-400">
                            Aluno {{ $isRecovery ? 'em Recuperação' : '' }}
                        </th>

                        @if ($isRecovery)
                            <th class="px-4 py-4 text-[10px] font-black uppercase text-slate-400 text-center">
                                {{ $isR1 ? 'Média Parcial (1º-2ºB)' : 'Média Anual' }}
                            </th>
                        @endif

                        <th class="px-6 py-4 text-[10px] font-black uppercase text-slate-400 text-center">
                            Pontos Obtidos (Máx: {{ $evaluation->max_score }})
                        </th>
                        <th class="px-4 py-4 text-[10px] font-black uppercase text-slate-400 text-center w-36">
                            Adaptação
                        </th>
                    </tr>
                </thead>

                {{-- 2. CORPO DA TABELA --}}
                <tbody class="divide-y divide-slate-100">
                    @forelse ($students as $student)
                        @php
                            $baseScore = $isRecovery
                                ? $student->getRecoveryBaseScore(
                                    $classroom->id,
                                    $evaluation->subject_id,
                                    $evaluation->recovery_type,
                                )
                                : null;
                        @endphp

                        <tr class="hover:bg-slate-50/50 transition-colors">
                            {{-- Coluna 1: Nome do Aluno --}}
                            <td class="px-6 py-4 font-semibold text-navy-900">
                                {{ $student->name }}
                            </td>

                            {{-- Coluna Extra (somente Recuperação): Média de Referência --}}
                            @if ($isRecovery)
                                <td class="px-4 py-4 text-center">
                                    <span
                                        class="inline-block px-2.5 py-1 rounded-lg font-mono font-bold text-xs bg-rose-50 text-rose-700 border border-rose-200">
                                        {{ $baseScore !== null ? number_format($baseScore, 1, ',', '.') : '-' }}
                                    </span>
                                </td>
                            @endif

                            {{-- Coluna 2: Input da Nota --}}
                            <td class="px-6 py-4">
                                <input type="number" id="score_input_{{ $student->id }}"
                                    name="scores[{{ $student->id }}]"
                                    value="{{ $evaluation->grades->where('student_id', $student->id)->first()?->score ?? '' }}"
                                    step="0.1" max="{{ $evaluation->max_score }}"
                                    class="w-full bg-slate-50 border-slate-200 rounded-lg focus:ring-gold-500 focus:border-gold-500 font-bold text-center py-2 text-sm">
                            </td>

                            {{-- Coluna 3: Botão Prova Adaptada --}}
                            <td class="px-4 py-4 text-center">
                                <button type="button"
                                    @click="openAdaptedModal({{ $student->id }}, '{{ addslashes($student->name) }}')"
                                    title="Calcular Prova Adaptada"
                                    class="px-3 py-2 bg-slate-100 hover:bg-gold-500 text-slate-600 hover:text-navy-950 rounded-lg transition-colors cursor-pointer inline-flex items-center justify-center gap-1.5 text-[10px] font-bold uppercase tracking-wider">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                    </svg>
                                    <span>Calcular</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isRecovery ? 4 : 3 }}" class="py-12 text-center">
                                <p class="text-slate-500 font-bold text-sm">
                                    Nenhum aluno em recuperação nesta disciplina.
                                </p>
                                <p class="text-slate-400 text-xs mt-1">
                                    Todos os estudantes atingiram a média mínima necessária
                                    ({{ $isR1 ? '1º Semestre' : 'Nota Final Anual' }}).
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            @if ($students->isNotEmpty())
                <div class="p-6 bg-slate-50 flex justify-end">
                    <button type="submit"
                        class="bg-gold-500 text-navy-950 px-8 py-3 rounded-xl font-black uppercase text-xs tracking-widest hover:scale-105 transition-transform shadow-lg shadow-gold-500/20 cursor-pointer">
                        Salvar Notas
                    </button>
                </div>
            @endif
        </form>

        {{-- MODAL DE CÁLCULO DE PROVA ADAPTADA --}}
        <div x-show="openModal" class="fixed inset-0 z-50 overflow-y-auto" style="display: none;"
            x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">

            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 transition-opacity bg-slate-900/40 backdrop-blur-sm" @click="openModal = false">
                </div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div
                    class="inline-block w-full max-w-md p-6 my-8 overflow-hidden text-left align-middle transition-all transform bg-white border border-slate-200 shadow-2xl rounded-3xl sm:w-full">

                    <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
                        <div>
                            <h3 class="font-classic text-lg font-bold text-navy-900 uppercase tracking-wider">Calculadora de
                                Prova Adaptada</h3>
                            <p class="text-xs text-slate-400 mt-0.5" x-text="`Aluno: ${activeStudentName}`"></p>
                        </div>
                        <button type="button" @click="openModal = false"
                            class="text-slate-400 hover:text-slate-600 transition-colors">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-[10px] uppercase font-black tracking-widest text-slate-400 mb-1">
                                Máximo de Scores/Questões da Prova Adaptada
                            </label>
                            <input type="number" x-model="adaptedMaxScore" placeholder="Ex: 30"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-navy-900 focus:ring-2 focus:ring-gold-500/20 focus:border-gold-500">
                        </div>

                        <div>
                            <label class="block text-[10px] uppercase font-black tracking-widest text-slate-400 mb-1">
                                Scores/Pontos Obtidos pelo Aluno
                            </label>
                            <input type="number" x-model="adaptedStudentScore" placeholder="Ex: 24"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-navy-900 focus:ring-2 focus:ring-gold-500/20 focus:border-gold-500">
                        </div>

                        {{-- RESULTADO DA CONVERSÃO --}}
                        <div class="p-4 bg-slate-50 border border-slate-100 rounded-2xl text-center">
                            <span class="block text-[10px] uppercase font-black tracking-widest text-slate-400">
                                Nota Proporcional Equivalente (Máx: {{ $evaluation->max_score }})
                            </span>
                            <span class="text-3xl font-black text-gold-600 mt-1 block" x-text="equivalentScore"></span>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-6 border-t border-slate-100 mt-6">
                        <button type="button" @click="openModal = false"
                            class="px-5 py-2.5 rounded-xl text-xs font-bold uppercase tracking-widest text-slate-500 hover:bg-slate-100 transition-colors">
                            Cancelar
                        </button>
                        <button type="button" @click="applyScore()"
                            class="bg-gold-500 text-navy-950 px-6 py-2.5 rounded-xl font-black uppercase text-xs tracking-widest hover:scale-105 transition-transform shadow-lg shadow-gold-500/20">
                            Aplicar Nota
                        </button>
                    </div>

                </div>
            </div>
        </div>

    </div>
@endsection
