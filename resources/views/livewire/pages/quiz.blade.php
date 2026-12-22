<?php

use function Livewire\Volt\{layout, state, computed};
use App\Models\Review;
use App\Models\Quiz;
use App\Models\Program;
use App\Models\Submission;
use App\Models\QuizSubmission;
use Carbon\Carbon;

layout('layouts.landing');

state([
    'openIndex' => null,
    'page_name' => '',
    'body' => '',
    'rating' => 5,
    'isPlayModalOpen' => false,
    'quizQuestions' => [],
    'quizTimeLimit' => 0,
    'quizType' => '',
    'programId' => null,
]);

$upcomingPrograms = computed(function () {
    return \App\Models\Program::whereHas('category', function ($query) {
            $query->whereIn('submission_slug', ['take-quiz']);
        })
        ->where(function ($query) {
            $query->where(function ($q) {
                // Case 1: Deadline exists - show before start date up until deadline passes
                $q->whereNotNull('deadline')
                  ->whereDate('deadline', '>=', now());
            })
            ->orWhere(function ($q) {
                // Case 2: One-day quiz with no deadline set - show up until start_date passes
                $q->whereNull('deadline')
                  ->whereDate('submission_start_date', '>=', now());
            });
        })
        ->latest()
        ->get();
});

$activeQuizPrograms = computed(function () {
    // 1. Set zon masa tempatan dengan tepat (Malaysia)
    $now = Carbon::now('Asia/Kuala_Lumpur');
    $today = Carbon::today('Asia/Kuala_Lumpur');

    return Program::where('category_id', 3)
        ->whereDate('start_date', '<=', $today)
        ->whereDate('end_date', '>=', $today)
        ->get()
        ->filter(function ($program) use ($now) {
            try {
                // 2. Bersihkan string tarikh asal
                $startDateString = Carbon::parse($program->start_date)->format('Y-m-d');
                $endDateString = Carbon::parse($program->end_date)->format('Y-m-d');

                // 3. Bina objek masa mula & tamat dengan zon masa yang sama
                $startTime = Carbon::parse($startDateString . ' ' . $program->start_time, 'Asia/Kuala_Lumpur');
                $endTime = Carbon::parse($endDateString . ' ' . $program->end_time, 'Asia/Kuala_Lumpur');

                // 4. Semak lingkungan masa
                return $now->between($startTime, $endTime);
            } catch (\Exception $e) {
                // Jika ada error pada format date/time di DB, catat log supaya tak crash
                logger('Ralat filter kuiz program ID ' . $program->id . ': ' . $e->getMessage());
                return false;
            }
        });
});


$startQuiz = function ($type, $programId = null) {
    // 1. Sekatan Keselamatan: Wajib log masuk dahulu
    if (!auth()->check()) {
        $intendedUrl = urlencode(url()->current());
        return redirect()->to(route('login') . "?intended={$intendedUrl}");
    }

    $this->quizType = $type;
    $this->programId = $programId;

    $this->quizQuestions = Quiz::query()
        ->where('quiz_type', $type)
        ->when($type === 'program' && $programId, function ($query) use ($programId) {
            $query->where('program_id', $programId);
        })
        ->inRandomOrder()
        ->get()
        ->toArray();

    if ($type === 'program' && $programId) {
        $program = Program::find($programId);
        $this->quizTimeLimit = ($program && $program->time_limit) ? ($program->time_limit * 60) : (15 * 60);
    } else {
        $this->quizTimeLimit = 5 * 60;
    }

    if (count($this->quizQuestions) > 0) {
        $this->isPlayModalOpen = true;
    } else {
        session()->flash('error', 'Tiada soalan kuiz yang didaftarkan.');
    }
};

$submitScore = function ($score, $totalQuestions, $correctAnswers, $timeTaken) {

    $newSubmission = Submission::create([
        'program_id' => $this->programId,
        'user_id' => Auth::id(),
    ]);


    QuizSubmission::create([
        'submission_id' => $newSubmission->id,
        'total_questions' => $totalQuestions,
        'correct_answers' => $correctAnswers,
        'score' => $score,
        'time_taken' => $timeTaken,
    ]);

    $this->isPlayModalOpen = false;
    session()->flash('success', 'Rekod pencapaian kuiz anda telah disimpan!');
};
?>

<div class="min-h-screen bg-[#faf7f2] text-[#4a3728] font-sans pb-20 overflow-x-hidden">
     <style>
          .quiz-gradient-header {
              background: linear-gradient(135deg, #6a1b9a 0%, #ab47bc 100%);
          }
          @keyframes float {
              0%, 100% { transform: translateY(0) rotate(-12deg); }
              50% { transform: translateY(-20px) rotate(-8deg); }
          }
          .animate-float {
              animation: float 6s ease-in-out infinite;
          }
     </style>

     <x-top-nav />

     <div class="max-w-7xl mx-auto px-6">
         @if (session()->has('error'))
             <div class="my-4 bg-red-50 border border-red-200 text-red-800 text-xs font-semibold p-4 rounded-2xl flex items-center gap-2 max-w-7xl mx-auto">
                 <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-4 h-4 text-red-600">
                     <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                 </svg>
                 <span>{{ session('error') }}</span>
             </div>
         @endif

         <header class="my-5 quiz-gradient-header rounded-[50px] p-10 md:p-16 mb-16 shadow-2xl border-4 border-white/20 relative overflow-hidden text-white bg-gradient-to-br from-[#064e3b] to-[#022c22]">
                <div class="absolute top-0 right-0 w-96 h-96 bg-emerald-500/10 rounded-full -mr-32 -mt-32 blur-[100px]"></div>
                <div class="relative z-10 grid lg:grid-cols-2 gap-12 items-center">
                    <div class="space-y-6 text-center lg:text-left">
                        <div class="inline-flex items-center px-4 py-1.5 bg-emerald-600/30 border border-emerald-500/40 rounded-full">
                            <span class="text-emerald-300 text-[9px] font-black uppercase tracking-[0.3em]">JOM UJI PENGETAHUAN ANDA</span>
                        </div>

                        <div class="flex flex-col lg:flex-row items-center gap-6">
                            <h1 class="text-5xl md:text-6xl font-black leading-tight tracking-tighter">
                                Kuiz <span class="text-amber-500 italic">Inovasi</span>
                            </h1>
                        </div>

                        <p class="text-emerald-100/70 text-lg max-w-md font-medium leading-relaxed">
                            Uji tahap literasi teknologi dan inovasi anda melalui siri cabaran interaktif kami.
                        </p>
                    </div>

                    <div class="bg-white/5 backdrop-blur-md rounded-[2.5rem] p-8 border border-white/10 shadow-inner">
                        <h3 class="text-amber-500 font-black text-sm mb-4 uppercase tracking-widest flex items-center gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            Terma & Syarat
                        </h3>

                        <ul class="space-y-3">
                            <li class="flex items-start gap-3 text-sm text-emerald-50/80">
                                <span class="text-amber-500 font-bold">•</span>
                                Terbuka kepada semua warga JPA
                            </li>
                            <li class="flex items-start gap-3 text-sm text-emerald-50/80">
                                <span class="text-amber-500 font-bold">•</span>
                                Setiap peserta hanya dibenarkan menjawab satu kali sahaja
                            </li>
                            <li class="flex items-start gap-3 text-sm text-emerald-50/80">
                                <span class="text-amber-500 font-bold">•</span>
                                Masa menjawab adalah 5 minit
                            </li>
                            <li class="flex items-start gap-3 text-sm text-emerald-50/80">
                                <span class="text-amber-500 font-bold">•</span>
                                Markah lulus minimum adalah 80% untuk sijil digital
                            </li>
                        </ul>

                        <div class="mt-6 pt-4 border-t border-white/5">
                            <p class="text-[10px] text-emerald-200/50 uppercase tracking-widest italic">
                                *Keputusan pertandingan adalah muktamad
                            </p>
                        </div>
                    </div>
                </div>
            </header>

            <div class="grid lg:grid-cols-12 gap-12">
                   <div class="lg:col-span-4 space-y-12">
                        <section class="bg-[#efebe9] rounded-[32px] p-8 border border-stone-200">
                            <h3 class="text-lg font-bold mb-6 flex items-center gap-2">
                                <span class="bg-[#3e2723] text-white p-1 rounded-md text-xs italic">Akan Datang</span> Kuiz
                            </h3>
                            <div class="space-y-4">
                                @forelse($this->upcomingPrograms as $program)
                                <div class="group flex items-center gap-4 p-3 hover:bg-white rounded-2xl transition-all cursor-default">
                                    <div class="bg-white group-hover:bg-orange-600 group-hover:text-white w-12 h-12 rounded-xl flex flex-col items-center justify-center shadow-sm transition-colors">
                                         <span class="text-[10px] font-bold">{{ \Carbon\Carbon::parse($program->start_date)->format('M') }}</span>
                                         <span class="text-lg font-black leading-none text-orange-600 group-hover:text-white">{{ \Carbon\Carbon::parse($program->start_date)->format('d') }}</span>
                                    </div>
                                    <div>
                                         <h4 class="text-sm font-bold text-stone-800">{{ Str::limit($program->title, 30, '...') }}</h4>
                                         <p class="text-[10px] text-stone-500 uppercase">{{\Carbon\Carbon::parse($program->start_time)->format('h:i A')}} • {{$program->location}}</p>
                                    </div>
                                </div>
                                @empty
                                <div class="py-12 flex flex-col items-center justify-center border-2 border-dashed border-stone-300 rounded-[24px] opacity-60">
                                     <svg class="w-10 h-10 text-stone-400 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M18.5 8V18a2 2 0 0 1-2 2h-10a2 2 0 0 1-2-2V8M15 11v-4a3 3 0 0 0-6 0v4M2 8h20" />
                                     </svg>
                                     <p class="text-[10px] font-black uppercase tracking-[0.2em] text-stone-500 italic">Tiada Sesi Dijadualkan</p>
                                     <p class="text-[9px] text-stone-400 mt-1 uppercase">Sila semak semula kemudian</p>
                                </div>
                                @endforelse
                            </div>
                         </section>

                   </div>

                <div class="lg:col-span-8 space-y-16">
                    <div class="grid grid-cols-1 gap-8 p-4">
                        <div class="flex items-center justify-between">
                            <h3 class="text-sm font-black text-stone-800 uppercase tracking-widest">Senarai Kuiz</h3>
                            <div class="h-[1px] flex-1 bg-stone-200 mx-4"></div>
                        </div>
                        @forelse($this->activeQuizPrograms as $program)
                        <div class="group bg-white rounded-[50px] p-4 shadow-sm hover:shadow-2xl transition-all duration-500 border border-stone-50">
                            <div class="bg-[#faf7f2] rounded-[42px] p-8 md:p-10 flex flex-col md:flex-row items-center gap-10">
                                <div class="relative flex-shrink-0">
                                    <div class="w-32 h-32 bg-[#63249d] rounded-[40px] flex items-center justify-center shadow-2xl rotate-[-6deg] group-hover:rotate-0 transition-all duration-500">
                                        <span class="text-6xl">🧠</span>
                                    </div>
                                    <!--<div class="absolute -bottom-1 -right-3 bg-[#d651e0] text-white text-[10px] font-black px-4 py-1.5 rounded-full uppercase tracking-widest shadow-lg border-4 border-[#faf7f2]">
                                        New
                                    </div>-->
                                </div>

                                <div class="flex-1 space-y-6">
                                    <div class="space-y-2">
                                        <h4 class="text-3xl font-black text-[#2d1b69] uppercase leading-[0.9] tracking-tighter">
                                            {{ $program->title }}
                                        </h4>
                                        <p class="text-sm text-[#a08cc5] font-medium italic">
                                            {{ $program->description }}
                                        </p>
                                    </div>

                                    @auth
                                    @if($program->hasSubmitted())
                                    <div class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-50/60 text-emerald-700 text-xs font-bold rounded-lg select-none">

                                        Telah Dijawab
                                    </div>
                                    @else
                                    <a href="{{ route('submissions.create', ['program' => $program->id, 'submission_slug' => $program->category->submission_slug]) }}"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg transition shadow-sm">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        Mula Kuiz
                                    </a>
                                    @endif
                                    @else
                                    <a href="{{ route('login') }}?intended={{ urlencode(url()->current()) }}"
                                        class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg transition-all duration-200 shadow-sm hover:shadow active:scale-95">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M11 16l-4-4m0 0l4-4m-4 4h14" />
                                        </svg>
                                        Log Masuk
                                    </a>
                                    @endauth
                                </div>
                            </div>
                        </div>
                        @empty
                        <div class="col-span-full py-20 flex flex-col items-center justify-center bg-white rounded-[50px] border-2 border-dashed border-purple-100 relative overflow-hidden group">
                            <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-64 h-64 bg-purple-50 rounded-full blur-[80px] opacity-50 group-hover:opacity-100 transition-opacity"></div>
                            <div class="relative z-10 flex flex-col items-center text-center">
                                <div class="w-24 h-24 bg-[#faf7f2] rounded-[35px] flex items-center justify-center shadow-inner mb-6 rotate-[-6deg] group-hover:rotate-0 transition-transform duration-500">
                                    <span class="text-5xl grayscale opacity-40 group-hover:grayscale-0 group-hover:opacity-100 transition-all">🧩</span>
                                </div>
                                <h3 class="text-2xl font-black text-[#2d1b69] uppercase italic tracking-tighter leading-none">
                                    Tiada Cabaran <br> <span class="text-[#d651e0]">Buat Masa Ini</span>
                                </h3>
                                <p class="mt-4 text-xs text-[#a08cc5] font-medium italic max-w-[280px] leading-relaxed">
                                    Tiada kuiz untuk disertai buat masa sekarang. Sila semak semula nanti!
                                </p>
                                <button wire:click="$refresh" class="mt-8 px-8 py-3 bg-[#faf7f2] border border-purple-100 rounded-2xl text-[10px] font-black uppercase tracking-[0.2em] text-[#63249d] hover:bg-white hover:shadow-lg transition-all">
                                    Semak Semula ↻
                                </button>
                            </div>
                            <div class="absolute top-10 left-10 text-purple-200 opacity-20 animate-bounce">❓</div>
                            <div class="absolute bottom-10 right-10 text-purple-200 opacity-20 animate-pulse">❓</div>
                        </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        @if($isPlayModalOpen)
            <div x-data="{
                    questions: @js($quizQuestions),
                    currentIndex: 0,
                    selectedAnswer: null,
                    score: 0,
                    correctCount: 0,

                    totalDuration: @js($quizTimeLimit),
                    countdown: @js($quizTimeLimit),
                    timeTaken: 0,
                    globalInterval: null,
                    quizFinished: false,

                    init() {
                        this.globalInterval = setInterval(() => {
                            if (!this.quizFinished) {
                                if (this.countdown > 0) {
                                    this.countdown--;
                                    this.timeTaken++;
                                } else {
                                    clearInterval(this.globalInterval);
                                    this.quizFinished = true;
                                }
                            }
                        }, 1000);
                    },
                    formatTime(seconds) {
                        let minutes = Math.floor(seconds / 60);
                        let remainingSeconds = seconds % 60;
                        return `${minutes.toString().padStart(2, '0')}:${remainingSeconds.toString().padStart(2, '0')}`;
                    },
                    selectOption(option) {
                        if (this.selectedAnswer !== null) return;
                        this.selectedAnswer = option;

                        if (option === this.questions[this.currentIndex].correct_answer) {
                            this.score += 10;
                            this.correctCount++;
                        }
                    },
                    nextQuestion() {
                        this.selectedAnswer = null;
                        if (this.currentIndex < this.questions.length - 1) {
                            this.currentIndex++;
                        } else {
                            clearInterval(this.globalInterval);
                            this.quizFinished = true;
                        }
                    }
                 }"
                 class="fixed inset-0 z-[70] flex items-center justify-center p-4 bg-gray-900/80 backdrop-blur-md"
                 role="dialog" aria-modal="true">

                <div class="bg-white w-full max-w-2xl rounded-3xl shadow-2xl p-8 flex flex-col relative min-h-[500px]">

                    <template x-if="!quizFinished">
                        <div class="flex-1 flex flex-col">
                            <div class="flex items-center justify-between mb-6">
                                <span class="text-xs font-black text-blue-600 bg-blue-50 px-3 py-1.5 rounded-full uppercase tracking-wider">
                                    Soalan <span x-text="currentIndex + 1"></span> daripada <span x-text="questions.length"></span>
                                </span>

                                <div class="flex items-center gap-2 text-base font-black" :class="countdown <= 60 ? 'text-red-500 animate-pulse' : 'text-gray-700'">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span x-text="formatTime(countdown)"></span>
                                </div>
                            </div>

                            <div class="w-full bg-gray-100 h-2 rounded-full mb-8 overflow-hidden">
                                <div class="bg-blue-600 h-2 transition-all duration-500" :style="`width: ${((currentIndex + 1) / questions.length) * 100}%`"></div>
                            </div>

                            <div class="mb-8 flex-1">
                                <h2 class="text-xl font-black text-gray-900 leading-relaxed" x-text="questions[currentIndex].question"></h2>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-8">
                                <template x-for="opt in ['a', 'b', 'c', 'd']">
                                    <button @click="selectOption(opt.toUpperCase())"
                                            :disabled="selectedAnswer !== null"
                                            class="p-5 text-left border-2 rounded-2xl font-bold text-sm transition-all duration-200 flex items-center justify-between"
                                            :class="{
                                                'border-gray-200 hover:border-blue-500 hover:bg-blue-50/30 text-gray-700': selectedAnswer === null,
                                                'border-green-500 bg-green-50 text-green-700': selectedAnswer !== null && opt.toUpperCase() === questions[currentIndex].correct_answer,
                                                'border-red-500 bg-red-50 text-red-700': selectedAnswer !== null && selectedAnswer === opt.toUpperCase() && selectedAnswer !== questions[currentIndex].correct_answer,
                                                'border-gray-100 opacity-50 text-gray-400': selectedAnswer !== null && opt.toUpperCase() !== questions[currentIndex].correct_answer && selectedAnswer !== opt.toUpperCase()
                                            }">
                                        <span x-text="questions[currentIndex]['option_' + opt]"></span>
                                        <template x-if="selectedAnswer !== null && opt.toUpperCase() === questions[currentIndex].correct_answer">
                                            <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                        </template>
                                    </button>
                                </template>
                            </div>

                            <div x-show="selectedAnswer !== null && questions[currentIndex].extras" class="p-4 bg-amber-50 rounded-2xl border border-amber-200/60 mb-6">
                                <span class="text-xs font-black text-amber-700 uppercase tracking-wider block mb-1">💡 Fakta Menarik:</span>
                                <p class="text-xs text-amber-800 font-medium leading-relaxed" x-text="questions[currentIndex].extras"></p>
                            </div>

                            <div class="flex justify-end mt-auto">
                                <button @click="nextQuestion()"
                                        :disabled="selectedAnswer === null"
                                        class="px-6 py-3 bg-blue-600 text-white rounded-xl font-black text-sm hover:bg-blue-700 transition disabled:opacity-50 shadow-lg shadow-blue-100">
                                    <span x-text="currentIndex === questions.length - 1 ? 'Hantar Jawapan 🏁' : 'Soalan Seterusnya'"></span>
                                </button>
                            </div>
                        </div>
                    </template>

                    <template x-if="quizFinished">
                        <div class="flex flex-col items-center justify-center text-center my-auto">
                            <div class="w-20 h-20 rounded-full flex items-center justify-center text-3xl mb-6" :class="countdown === 0 ? 'bg-red-100' : 'bg-green-100'">
                                <span x-text="countdown === 0 ? '⏰' : '🎉'"></span>
                            </div>

                            <h2 class="text-2xl font-black text-gray-900 mb-2" x-text="countdown === 0 ? 'Masa Telah Tamat!' : 'Tahniah! Kuiz Selesai'"></h2>
                            <p class="text-sm text-gray-500 mb-6" x-text="countdown === 0 ? 'Masa yang diperuntukkan telah habis.' : 'Anda berjaya menamatkan kuiz sebelum had masa.'"></p>

                            <div class="flex gap-4 mb-8">
                                <div class="bg-gray-50 border border-gray-100 rounded-2xl px-6 py-4">
                                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block mb-1">Betul</span>
                                    <span class="text-2xl font-black text-blue-600" x-text="correctCount + ' / ' + questions.length"></span>
                                </div>
                                <div class="bg-gray-50 border border-gray-100 rounded-2xl px-6 py-4">
                                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block mb-1">Masa Digunakan</span>
                                    <span class="text-2xl font-black text-indigo-600" x-text="formatTime(timeTaken)"></span>
                                </div>
                            </div>

                            <button @click="$wire.submitScore(score, questions.length, correctCount, timeTaken)"
                                    class="px-8 py-3.5 bg-gray-900 text-white font-black text-sm rounded-xl hover:bg-gray-800 transition w-full max-xs shadow-xl shadow-gray-200">
                                Simpan
                            </button>
                        </div>
                    </template>

                </div>
            </div>
        @endif
    </div>

    <x-footer />
