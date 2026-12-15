@extends('layouts.app')

@section('content')
    <div class="max-w-3xl mx-auto animate-fade-in">
        <nav class="flex mb-4 text-slate-400 text-[10px] uppercase font-black tracking-widest">
            <a href="{{ route('evaluations.index') }}" class="hover:text-navy-900 transition-colors">Avaliações</a>
            <span class="mx-2">/</span>
            <span class="text-gold-600">Nova Atividade</span>
        </nav>

        <div class="bg-white rounded-3xl shadow-2xl border border-slate-100 overflow-hidden">
            <div class="bg-navy-900 p-8 text-white relative overflow-hidden">
                <div class="relative z-10">
                    <h2 class="font-classic text-3xl">Nova Avaliação</h2>
                    <p class="text-gold-500 text-xs font-bold uppercase tracking-[0.2em] mt-1">
                        {{ $classroom ? "Turma: {$classroom->name}" : 'Definição de Atividade Acadêmica' }}
                    </p>
                </div>
                <div class="absolute right-[-20px] top-[-20px] text-white/[0.05] text-8xl font-classic select-none">
                    MATER
                </div>
            </div>

            <form action="{{ route('evaluations.store') }}" method="POST" class="p-10 space-y-8 text-slate-700"> @csrf

                {{-- Se não houver uma turma pré-selecionada, mostra o Select --}}
                @if (!$classroom)
                    <div class="space-y-2">
                        <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest ml-1">Turma
                            / Ano
                            Letivo</label>
                        <select name="classroom_id" required
                            class="w-full bg-slate-50 border-2 border-slate-100 rounded-2xl px-5 py-4 outline-none focus:border-gold-500 transition-all font-bold text-navy-900">
                            <option value="">Selecione a turma de destino...</option>
                            @foreach ($classrooms as $c)
                                <option value="{{ $c->id }}" {{ old('classroom_id') == $c->id ? 'selected' : '' }}>
                                    {{ $c->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <input type="hidden" name="classroom_id" value="{{ $classroom->id }}">
                @endif

                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div class="space-y-2">
                        <label
                            class="text-[10px] font-black uppercase text-slate-400 tracking-widest ml-1">Disciplina</label>
                        <select name="subject_id" required
                            class="w-full bg-slate-50 border-2 border-slate-100 rounded-2xl px-5 py-4 outline-none focus:border-gold-500 transition-all font-bold text-navy-900">
                            @foreach ($subjects as $subject)
                                <option value="{{ $subject->id }}"
                                    {{ old('subject_id') == $subject->id ? 'selected' : '' }}>
                                    {{ $subject->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-2">
                        <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest ml-1">Título
                            da
                            Avaliação</label>
                        <input type="text" name="title" value="{{ old('title') }}" required
                            placeholder="Ex: Simulado de Latim"
                            class="w-full bg-slate-50 border-2 border-slate-100 rounded-2xl px-5 py-4 outline-none focus:border-gold-500 transition-all font-bold text-navy-900 placeholder:text-slate-300">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                    {{-- Bimestre --}}
                    <div class="space-y-2">
                        <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest ml-1">Bimestre</label>
                        <select name="bimester" id="bimester-select" required
                            class="w-full bg-slate-50 border-2 border-slate-100 rounded-2xl px-5 py-4 outline-none focus:border-gold-500 transition-all font-bold text-navy-900 text-center">

                            @php
                                $settings = \App\Models\SchoolSetting::first();
                                $currentBimester = old(
                                    'bimester',
                                    $selectedBimester ?? ($settings?->active_bimester ?? 1),
                                );
                            @endphp

                            @foreach (range(1, 4) as $bimester)
                                <option value="{{ $bimester }}" @selected($currentBimester == $bimester)>
                                    {{ $bimester }}º Bimestre
                                </option>
                            @endforeach
                            <option value="5" @selected($currentBimester == 5)>
                                5º Bimestre (Recuperação)
                            </option>
                        </select>
                    </div>

                    {{-- Peso --}}
                    <div class="space-y-2">
                        <label
                            class="text-[10px] font-black uppercase text-slate-400 tracking-widest ml-1 flex items-center gap-1.5">
                            <span>Peso (1 a 10)</span>
                            <span id="weight-lock-badge"
                                class="hidden px-2 py-0.5 rounded bg-amber-100 text-amber-800 text-[8px] font-black uppercase">
                                Fixo
                            </span>
                        </label>
                        <input type="number" name="weight" id="weight-input" step="0.1" min="1" max="10"
                            value="{{ old('weight', '1.0') }}" required
                            class="w-full bg-slate-50 border-2 border-slate-100 rounded-2xl px-5 py-4 outline-none focus:border-gold-500 transition-all font-bold text-navy-900 text-center">
                        <p id="weight-helper" class="text-[9px] text-slate-400 font-bold ml-1">
                            Defina a relevância desta avaliação na média (de 1,0 a 10,0).
                        </p>
                    </div>

                    {{-- Pontuação Máxima --}}
                    <div class="space-y-2">
                        <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest ml-1">Pontuação
                            Máxima (Score)</label>
                        <input type="number" name="max_score" value="{{ old('max_score', '100') }}" required
                            class="w-full bg-slate-50 border-2 border-slate-100 rounded-2xl px-5 py-4 outline-none focus:border-gold-500 transition-all font-bold text-navy-900 text-center">
                    </div>
                </div>

                {{-- BLOCO CONDICIONAL: TIPO DE RECUPERAÇÃO (ÚNICA / R1 / R2) --}}
                <div id="recovery-container"
                    class="{{ $currentBimester == 5 ? '' : 'hidden' }} p-6 rounded-2xl bg-amber-50/70 border-2 border-amber-200/80 space-y-4 transition-all">
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="text-[10px] font-black uppercase tracking-widest text-amber-800 block">
                                Etapa de Recuperação (5º Bimestre)
                            </span>
                            <p id="recovery-description" class="text-xs text-slate-600 font-medium mt-0.5">
                                Selecione o formato da recuperação para esta disciplina/turma.
                            </p>
                        </div>
                        <span id="recovery-weight-badge"
                            class="px-3 py-1 rounded-xl bg-navy-900 text-gold-500 text-[10px] font-black uppercase tracking-widest">
                            Peso 10
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        {{-- Opção Única (Peso 10) --}}
                        <label
                            class="relative flex items-center gap-3 p-4 rounded-2xl bg-white border-2 border-slate-200 cursor-pointer hover:border-gold-500 transition-all has-[:checked]:border-navy-900 has-[:checked]:bg-navy-900/5">
                            <input type="radio" name="recovery_type" value="SINGLE" id="recovery-single"
                                {{ old('recovery_type', 'SINGLE') === 'SINGLE' ? 'checked' : '' }}
                                class="w-4 h-4 text-navy-900 focus:ring-gold-500">
                            <div>
                                <span class="block font-black text-navy-900 text-sm">Única • Peso 10</span>
                                <span class="block text-[10px] text-slate-400 font-bold uppercase tracking-wider">
                                    Avaliação Única Final
                                </span>
                            </div>
                        </label>

                        {{-- Opção R1 --}}
                        <label
                            class="relative flex items-center gap-3 p-4 rounded-2xl bg-white border-2 border-slate-200 cursor-pointer hover:border-gold-500 transition-all has-[:checked]:border-navy-900 has-[:checked]:bg-navy-900/5">
                            <input type="radio" name="recovery_type" value="R1" id="recovery-r1"
                                {{ old('recovery_type') === 'R1' ? 'checked' : '' }}
                                class="w-4 h-4 text-navy-900 focus:ring-gold-500">
                            <div>
                                <span class="block font-black text-navy-900 text-sm">R1 • Meio do Ano</span>
                                <span class="block text-[10px] text-slate-400 font-bold uppercase tracking-wider">
                                    Recuperação 1º Semestre
                                </span>
                            </div>
                        </label>

                        {{-- Opção R2 --}}
                        <label
                            class="relative flex items-center gap-3 p-4 rounded-2xl bg-white border-2 border-slate-200 cursor-pointer hover:border-gold-500 transition-all has-[:checked]:border-navy-900 has-[:checked]:bg-navy-900/5">
                            <input type="radio" name="recovery_type" value="R2" id="recovery-r2"
                                {{ old('recovery_type') === 'R2' ? 'checked' : '' }}
                                class="w-4 h-4 text-navy-900 focus:ring-gold-500">
                            <div>
                                <span class="block font-black text-navy-900 text-sm">R2 • Final</span>
                                <span class="block text-[10px] text-slate-400 font-bold uppercase tracking-wider">
                                    Recuperação Anual / Final
                                </span>
                            </div>
                        </label>
                    </div>

                    @error('recovery_type')
                        <p class="text-xs font-bold text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-6">
                    <button type="submit"
                        class="w-full bg-navy-900 text-white font-black py-5 rounded-2xl uppercase tracking-[0.3em] hover:bg-gold-600 hover:text-navy-950 transition-all shadow-xl shadow-navy-900/10 group flex items-center justify-center gap-3">
                        <span>Confirmar e Lançar Notas</span>
                        <svg class="w-5 h-5 group-hover:translate-x-1 transition-transform" fill="none"
                            stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                                d="M13 7l5 5m0 0l-5 5m5-5H6" />
                        </svg>
                    </button>
                    <p class="text-center text-slate-400 text-[9px] mt-4 uppercase font-bold tracking-tight">
                        Ao confirmar, você será redirecionado para a planilha de scores dos alunos.
                    </p>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const bimesterSelect = document.getElementById('bimester-select');
            const weightInput = document.getElementById('weight-input');
            const weightLockBadge = document.getElementById('weight-lock-badge');
            const weightHelper = document.getElementById('weight-helper');
            const recoveryContainer = document.getElementById('recovery-container');
            const recoveryWeightBadge = document.getElementById('recovery-weight-badge');
            const recoveryRadios = document.querySelectorAll('input[name="recovery_type"]');
            const titleInput = document.querySelector('input[name="title"]');

            let previousWeight = !['5', '5.0', '10', '10.0'].includes(weightInput.value) ?
                weightInput.value :
                '1.0';

            function getSelectedRecoveryType() {
                const checked = document.querySelector('input[name="recovery_type"]:checked');
                return checked ? checked.value : 'SINGLE';
            }

            function syncRecoveryWeight() {
                const isRecovery = bimesterSelect.value === '5';
                if (!isRecovery) return;

                const type = getSelectedRecoveryType();
                const targetWeight = type === 'SINGLE' ? '10.0' : '5.0';

                weightInput.value = targetWeight;
                weightInput.readOnly = true;
                weightInput.classList.remove('bg-slate-50', 'text-navy-900');
                weightInput.classList.add('bg-slate-200/70', 'text-slate-500', 'cursor-not-allowed');
                weightLockBadge.classList.remove('hidden');

                if (recoveryWeightBadge) {
                    recoveryWeightBadge.textContent = type === 'SINGLE' ? 'Peso 10' : 'Peso 5';
                }

                weightHelper.textContent = type === 'SINGLE' ?
                    'Recuperação única possui peso fixo 10,0.' :
                    'Avaliações R1/R2 possuem peso fixo 5,0.';
            }

            function handleBimesterChange() {
                const isRecovery = bimesterSelect.value === '5';

                if (isRecovery) {
                    if (!['5', '5.0', '10', '10.0'].includes(weightInput.value)) {
                        previousWeight = weightInput.value;
                    }

                    recoveryContainer.classList.remove('hidden');
                    recoveryRadios.forEach(radio => radio.required = true);

                    if (!document.querySelector('input[name="recovery_type"]:checked')) {
                        const singleRadio = document.getElementById('recovery-single');
                        if (singleRadio) singleRadio.checked = true;
                    }

                    syncRecoveryWeight();
                } else {
                    weightInput.value = previousWeight;
                    weightInput.readOnly = false;
                    weightInput.classList.add('bg-slate-50', 'text-navy-900');
                    weightInput.classList.remove('bg-slate-200/70', 'text-slate-500', 'cursor-not-allowed');
                    weightLockBadge.classList.add('hidden');
                    weightHelper.textContent = 'Defina a relevância desta avaliação na média (de 1,0 a 10,0).';

                    recoveryContainer.classList.add('hidden');
                    recoveryRadios.forEach(radio => {
                        radio.required = false;
                        radio.checked = false;
                    });
                }
            }

            recoveryRadios.forEach(radio => {
                radio.addEventListener('change', function() {
                    syncRecoveryWeight();

                    const autoTitles = [
                        '',
                        'Recuperação Final (Peso 10)',
                        'Recuperação R1 (Meio do Ano)',
                        'Recuperação R2 (Final)'
                    ];

                    if (autoTitles.includes(titleInput.value.trim())) {
                        if (this.value === 'SINGLE') {
                            titleInput.value = 'Recuperação Final (Peso 10)';
                        } else if (this.value === 'R1') {
                            titleInput.value = 'Recuperação R1 (Meio do Ano)';
                        } else {
                            titleInput.value = 'Recuperação R2 (Final)';
                        }
                    }
                });
            });

            bimesterSelect.addEventListener('change', handleBimesterChange);
            handleBimesterChange();
        });
    </script>
@endsection
