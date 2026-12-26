<?php

use App\Models\Archive;
use App\Models\Quiz;
use App\Models\Program;
use App\Models\Winner;
use App\Models\ArchiveCompetition;
use App\Models\Review;
use function Livewire\Volt\{layout, with, state, mount, rules, computed};
use Illuminate\Support\Carbon;

layout('layouts.landing');

state([
    'showWelcome' => true,
    'userAnswer' => null,
    'isCorrect' => null,
    'activeQuestion' => null,
    'extras' => null,
    'showWinnerPortalModal' => false,
    'selectedActiveProgram' => null,
    'activeProgramWinners'  => [],
    'body' => '',
    'rating' => 5,
]);

rules([
    'body' => 'required|min:3|max:1000',
    'rating' => 'required|integer|min:1|max:5',
]);

$reviews = computed(function () {
    return Review::with('user')->latest()->get();
});

$save = function () {
    if (!Auth::check()) {
        return redirect()->route('login');
    }

    $this->validate();

    Review::create([
        'user_id' => Auth::id(),
        'body' => $this->body,
        'rating' => $this->rating,
    ]);

    $this->reset(['body']);
    $this->rating = 5;

    session()->flash('success', 'Terima kasih! Ulasan anda telah dihantar.');
};

$delete = function ($id) {
    $review = Review::where('id', $id)
        ->where('user_id', Auth::id())
        ->first();

    if ($review) {
        $review->delete();
    }
};

// Helper function to load winners (ArchiveCompetition first, fallback to winners table)
$loadProgramWinners = function ($program) {
    $year = $program->start_date
        ? Carbon::parse($program->start_date)->year
        : Carbon::now()->year;

    // 1. Check archive_competitions table first
    $winners = ArchiveCompetition::where('competition_id', $program->competition_id)
        ->where('year', $year)
        ->with('archive.department')
        ->orderByRaw("FIELD(achievement, 'Juara', 'Naib Juara', 'Tempat Ketiga', 'Penyertaan')")
        ->get();

    // 2. Fallback to winners table if empty
    if ($winners->isEmpty()) {
        $rawWinners = Winner::whereHas('submission', function ($q) use ($program) {
                $q->where('program_id', $program->id);
            })
            ->with(['submission.user.department'])
            ->orderBy('position', 'asc')
            ->get();

        $winners = $rawWinners->map(function ($winner) {
            $submission = $winner->submission;
            $user = $submission->user ?? null;

            return (object) [
                'id'          => $winner->id,
                'achievement' => $winner->label,
                'archive'     => (object) [
                    'project_name' => $submission->project_name ?? $user->name,
                    'group_name'   => $submission->group_name ?? $user->department->name,
                    'thumbnail'    => $submission->thumbnail ?? null,
                    'description'  => $submission->description ?? null,
                    'department'   => (object) [
                        'name' => $user->department->name ?? ($submission->department->name ?? '-')
                    ],
                ],
            ];
        });
    }

    return $winners;
};

with([
    'projects' => Archive::latest()->get(),

    'programs' => fn() => Program::where(function ($query) {
            $query->whereDate('start_date', '>=', now())
                  ->orWhereNull('start_date')
                  ->orWhere('start_date', '0000-00-00');
        })
        ->latest()
        ->get(),

    // Fetch active announcement programs and attach their winners
    'activeAnnouncements' => function () use ($loadProgramWinners) {
        return Program::query()
            ->whereNotNull('announcement_start_date')
            ->whereRaw('announcement_start_date <= NOW()')
            ->where(function ($query) {
                $query->whereNull('announcement_end_date')
                      ->orWhereRaw('announcement_end_date >= NOW()');
            })
            ->whereHas('category', function ($q) {
                $q->where('has_winner_announcement', 1);
            })
            ->with(['category'])
            ->get()
            ->map(function ($program) use ($loadProgramWinners) {
                $program->winners = $loadProgramWinners($program);
                return $program;
            });
    }
]);

mount(function () {
    $data = Quiz::inRandomOrder()->first();

    if ($data) {
        $this->activeQuestion = [
            'id'      => $data->id,
            'text'    => $data->question,
            'options' => [
                'A' => $data->option_a,
                'B' => $data->option_b,
                'C' => $data->option_c,
                'D' => $data->option_d,
            ],
            'answer'  => strtoupper(trim($data->correct_answer)),
            'extras'  => $data->extras,
        ];
    }
});

$checkAnswer = function ($key) {
    if ($this->userAnswer === null && $this->activeQuestion) {
        $this->userAnswer = strtoupper(trim($key));
        $this->isCorrect = ($this->userAnswer === $this->activeQuestion['answer']);
    }
};

$viewWinners = function ($programId) use ($loadProgramWinners) {
    $program = Program::findOrFail($programId);

    $this->selectedActiveProgram = $program;
    $this->activeProgramWinners  = $loadProgramWinners($program);
    $this->showWinnerPortalModal = true;
};

?>

<div class="min-h-screen bg-[#f8fafc] relative">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Caveat:wght@700&family=Great+Vibes&display=swap" rel="stylesheet">
    <style>
    @keyframes slideInUp {
        0% {
            transform: translateY(70px);
            opacity: 0;
        }
        100% {
            transform: translateY(0);
            opacity: 1;
        }
    }

    .animate-slide-in {
        animation: slideInUp 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    @keyframes gold-shimmer {
        0% { background-position: 200% 0; }
        100% { background-position: -200% 0; }
    }

    .animate-gold-shimmer {
        background: linear-gradient(110deg, #b45309 20%, #fef08a 45%, #ffffff 50%, #fef08a 55%, #b45309 80%);
        background-size: 200% 100%;
        -webkit-background-clip: text;
        background-clip: text;
        -webkit-text-fill-color: transparent;
        -webkit-box-decoration-break: clone;
        box-decoration-break: clone;
        animation: gold-shimmer 3.5s infinite linear;
    }

    .font-script {
        font-family: 'Great Vibes', 'Caveat', cursive;
    }
    </style>
    <!--<div class="fixed inset-0 pointer-events-none" style="z-index: 0; overflow: hidden;">
        <div style="position: absolute; inset: 0; opacity: 0.35; background-image: radial-gradient(#334155 2px, transparent 2px); background-size: 40px 40px;"></div>

        <div style="position: absolute; top: 0; right: 0; width: 800px; height: 800px; background: radial-gradient(circle, rgba(37, 99, 235, 0.3) 0%, transparent 70%); filter: blur(60px); transform: translate(20%, -20%);"></div>

        <div style="position: absolute; bottom: 0; left: 0; width: 600px; height: 600px; background: radial-gradient(circle, rgba(124, 58, 237, 0.25) 0%, transparent 70%); filter: blur(60px); transform: translate(-20%, 20%);"></div>

        <div style="position: absolute; inset: 0; background: radial-gradient(circle at center, transparent 0%, rgba(253, 253, 252, 0.4) 100%);"></div>
    </div>-->


    <x-top-nav />
    <div class="relative z-10">

      <header class="relative min-h-[85vh] flex items-center justify-center px-6 overflow-hidden bg-slate-950">

          <!-- 1. Background Image with Subtle Ken Burns Zoom (No flat gray overlay) -->
          <div class="absolute inset-0 z-0 overflow-hidden">
              <img src="{{ asset('images/corporate.jpeg') }}"
                   class="w-full h-full object-cover object-center select-none pointer-events-none brightness-90 contrast-105 animate-kenburns"
                   loading="eager"
                   fetchpriority="high"
                   decoding="async"
                   alt="Innovation Background">

              <!-- Natural Vignette to protect edge contrast -->
              <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/40 to-slate-950/70"></div>
          </div>

          <!-- 2. Hero Content -->
          <div class="max-w-4xl mx-auto text-center relative z-10 py-20">

              <!-- Ambient Text Backlight (Makes text crisp without darkening the whole image) -->
              <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-3/4 max-w-xl h-36 bg-blue-500/20 blur-[100px] rounded-full pointer-events-none -z-10"></div>

              <!-- Headline: Tight tracking + Flowing gradient animation -->
              <h2 class="text-4xl sm:text-6xl md:text-7xl font-extrabold text-white mb-8 tracking-tight leading-[1.15] drop-shadow-md">
                  Memacu Inovasi, <br class="hidden sm:inline">
                  <span class="font-black text-transparent bg-clip-text bg-gradient-to-r from-blue-400 via-indigo-200 to-cyan-300 bg-[length:200%_auto] animate-gradient-flow inline-block">
                      Merealisasi Reformasi.
                  </span>
              </h2>

              <!-- Description: Airy typography with balanced line-height for readability -->
              <p class="text-base sm:text-lg text-slate-200/90 max-w-3xl mx-auto leading-relaxed font-light tracking-wide mb-10 drop-shadow antialiased">
                  Platform sehenti inovasi JPA yang menghubungkan idea, pengetahuan, teknologi dan warga untuk meneroka peluang penambahbaikan serta menghasilkan penyelesaian yang memberi nilai tambah kepada organisasi dan perkhidmatan awam.
              </p>

              <!-- CTA Buttons with Micro-interactions -->
              <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
                  <a href="{{ route('archive') }}"
                     class="group relative inline-flex items-center justify-center gap-2 w-full sm:w-auto px-8 py-4 bg-blue-600 hover:bg-blue-500 text-white rounded-2xl font-bold transition-all duration-300 hover:scale-[1.03] hover:shadow-[0_0_25px_rgba(37,99,235,0.45)] active:scale-[0.98]">
                      <span>Lihat Arkib Projek</span>
                      <svg class="w-4 h-4 transition-transform duration-200 group-hover:translate-x-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                      </svg>
                  </a>

                  <a href="{{ route('pitch') }}"
                     class="inline-flex items-center justify-center w-full sm:w-auto px-8 py-4 bg-black/30 hover:bg-white/10 text-white border border-white/25 hover:border-white/40 rounded-2xl font-bold backdrop-blur-md transition-all duration-300 hover:scale-[1.03] active:scale-[0.98] shadow-lg shadow-black/30">
                      Hantar Idea Baru
                  </a>
              </div>

          </div>
      </header>

      <!-- Styles for animations (Place in your layout head or app.css) -->
      <style>
          @keyframes kenburns {
              0% {
                  transform: scale(1.0);
              }
              50% {
                  transform: scale(1.05);
              }
              100% {
                  transform: scale(1.0);
              }
          }

          @keyframes gradientFlow {
              0% {
                  background-position: 0% 50%;
              }
              50% {
                  background-position: 100% 50%;
              }
              100% {
                  background-position: 0% 50%;
              }
          }

          .animate-kenburns {
              animation: kenburns 20s ease-in-out infinite alternate;
              transform-origin: center center;
          }

          .animate-gradient-flow {
              animation: gradientFlow 5s ease-in-out infinite;
          }
      </style>



        <section class="relative mx-auto max-w-7xl px-6" style="margin-top: -60px; z-index: 30;">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <a href="{{ route('archive') }}" wire:navigate class="flex group">
                    <div class="bg-white p-8 rounded-[2rem] shadow-xl shadow-gray-200/50 border border-gray-50 hover:bg-blue-600 transition-all duration-500 transform hover:-translate-y-2 h-full">
                        <div class="w-14 h-14 bg-blue-50 rounded-2xl flex items-center justify-center mb-6 group-hover:bg-blue-500 transition">
                            <svg class="w-7 h-7 text-blue-600 group-hover:text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2"></path>
                            </svg>
                        </div>
                        <h3 class="text-xl font-bold text-gray-900 group-hover:text-white mb-2">Arkib Inovasi</h3>
                        <p class="text-gray-500 group-hover:text-blue-100 text-sm leading-relaxed">Himpunan idea dan inovasi warga JPA untuk diterokai, dicontohi dan dijadikan inspirasi.</p>
                    </div>
                </a>
                <a href="{{ route('coff-b') }}" wire:navigate class="flex group">
                    <div class="group bg-white p-8 rounded-[2rem] shadow-xl shadow-gray-200/50 border border-gray-50 hover:bg-orange-500 transition-all duration-500 transform hover:-translate-y-2">
                        <div class="w-14 h-14 bg-orange-50 rounded-2xl flex items-center justify-center mb-6 group-hover:bg-orange-400 transition">
                            <svg class="w-7 h-7 text-orange-600 group-hover:text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 8h1a4 4 0 010 8h-1M2 8h16v9a4 4 0 01-4 4H6a4 4 0 01-4-4V8z"></path>
                                <line x1="6" y1="1" x2="6" y2="4" stroke-linecap="round" stroke-width="2"></line>
                                <line x1="10" y1="1" x2="10" y2="4" stroke-linecap="round" stroke-width="2"></line>
                                <line x1="14" y1="1" x2="14" y2="4" stroke-linecap="round" stroke-width="2"></line>
                            </svg>
                        </div>
                        <h3 class="text-xl font-bold text-gray-900 group-hover:text-white mb-2">Coffee Break (Coff-B)</h3>
                        <p class="text-gray-500 group-hover:text-orange-100 text-sm leading-relaxed">Santai seketika, bertukar pandangan dan cetuskan idea baharu! Ruang untuk perkongsian inspirasi dan percambahan idea bersama warga JPA.</p>
                    </div>
                </a>

                <a href="{{ route('quiz') }}" wire:navigate class="flex group">
                    <div class="group bg-white p-8 rounded-[2rem] shadow-xl shadow-gray-200/50 border border-gray-50 hover:bg-purple-500 transition-all duration-500 transform hover:-translate-y-2">
                         <div class="w-14 h-14 bg-purple-50 rounded-2xl flex items-center justify-center mb-6 group-hover:bg-purple-500 transition">
                             <svg class="w-7 h-7 text-purple-600 group-hover:text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.364-6.364l-.707-.707M6.343 17.657l-.707.707m12.728 0l-.707-.707M12 21V3"></path></svg>
                         </div>
                         <h3 class="text-xl font-bold text-gray-900 group-hover:text-white mb-2">Kuiz Inovasi</h3>
                         <p class="text-gray-500 group-hover:text-purple-100 text-sm leading-relaxed">Sejauh mana minda inovatif anda? Uji pengetahuan, cabar minda dan terokai dunia inovasi dengan cara yang menyeronokkan!</p>
                    </div>
                </a>

                <a href="{{ route('entries')}}" wire:navigate class="flex group">
                    <div class="group bg-white p-8 rounded-[2rem] shadow-xl shadow-gray-200/50 border border-gray-50 hover:bg-green-600 transition-all duration-500 transform hover:-translate-y-2">
                        <div class="w-14 h-14 bg-green-50 rounded-2xl flex items-center justify-center mb-6 group-hover:bg-green-500 transition">
                            <svg class="w-7 h-7 text-green-600 group-hover:text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        </div>
                        <h3 class="text-xl font-bold text-gray-900 group-hover:text-white mb-2">Penyertaan Pertandingan</h3>
                        <p class="text-gray-500 group-hover:text-green-100 text-sm leading-relaxed">Ada idea atau inovasi yang membanggakan? Inilah peluang untuk mengetengahkan kreativiti dan berkongsi pencapaian!</p>
                    </div>
                </a>
            </div>
        </section>

        @if($activeAnnouncements->count() > 0)
            <div class="mb-10 space-y-6 m-12 mx-4">

                {{-- Main Section Header --}}
                <div class="text-center space-y-1 mb-10 py-2">
                    <div class="py-2">
                        <h2 class="pt-10 pb-4 font-script text-5xl sm:text-6xl md:text-7xl font-bold animate-gold-shimmer leading-relaxed inline-block px-10 filter drop-shadow-[0_2px_8px_rgba(245,158,11,0.25)]">
                            &nbsp;Tahniah dan Syabas&nbsp;
                        </h2>
                    </div>

                    <p class="text-xs md:text-sm font-extrabold uppercase tracking-[0.25em] text-slate-500">
                        Kepada Semua Pemenang
                    </p>
                </div>

                {{-- 1. Container Flexbox: items-stretch memastikan kedua-dua blok sebaris ditarik sama tinggi --}}
                <div class="flex flex-wrap justify-center gap-8 items-stretch">
                    @foreach($activeAnnouncements as $activeProgram)

                    {{-- 2. Kad Program Luar: Dibuang h-full, ditambah flex flex-col supaya ia meregang seragam --}}
                    <div class="w-full lg:w-[calc(50%-1rem)] xl:w-[calc(50%-1rem)] flex flex-col transition-all duration-300 rounded-3xl border-2 border-amber-400/60 shadow-[0_0_30px_rgba(245,158,11,0.25)] overflow-hidden group">

                        {{-- 3. Header Tajuk: Ditambah min-h-[120px] supaya ketinggian kotak tajuk seimbang antara 1 baris & 3 baris --}}
                        <div class="relative w-full min-h-[120px] p-5 sm:p-6 flex items-center justify-center text-center bg-black border-amber-400/40 overflow-hidden flex-shrink-0">

                            {{-- 1. Dramatic Gold Spotlights (Top Left & Top Right) --}}
                            <div class="absolute -top-12 -left-12 w-44 h-44 bg-gradient-to-br from-amber-200/40 via-amber-400/15 to-transparent rounded-full blur-3xl pointer-events-none"></div>
                            <div class="absolute -top-12 -right-12 w-44 h-44 bg-gradient-to-bl from-amber-200/40 via-amber-400/15 to-transparent rounded-full blur-3xl pointer-events-none"></div>

                            {{-- 2. Heavy Animated Floating Gold Confetti Overlay --}}
                            <div class="absolute inset-0 pointer-events-none overflow-hidden opacity-80 z-0">
                                {{-- Confetti Group 1: Falling & Fluttering Gold Foil Rectangles --}}
                                <svg class="absolute top-2 left-[8%] w-3 h-5 text-amber-300 animate-pulse rotate-12" fill="currentColor" viewBox="0 0 20 20"><rect width="8" height="16" rx="2" transform="rotate(20)"/></svg>
                                <svg class="absolute top-4 right-[12%] w-4 h-3 text-yellow-200 animate-bounce -rotate-45" style="animation-duration: 2.5s;" fill="currentColor" viewBox="0 0 20 20"><rect width="14" height="7" rx="1.5"/></svg>
                                <svg class="absolute bottom-2 left-[20%] w-3 h-3 text-amber-400 animate-pulse rotate-45" fill="currentColor" viewBox="0 0 20 20"><rect width="9" height="9" rx="1"/></svg>
                                <svg class="absolute bottom-3 right-[22%] w-2.5 h-4 text-amber-200 -rotate-12" fill="currentColor" viewBox="0 0 20 20"><rect width="7" height="12" rx="1"/></svg>

                                {{-- Confetti Group 2: Sparkling Gold Stars --}}
                                <svg class="absolute top-3 left-[30%] w-4 h-4 text-amber-400 animate-spin" style="animation-duration: 8s;" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2l2.4 7.4H22l-6 4.6 2.3 7.4-6.3-4.6-6.3 4.6 2.3-7.4-6-4.6h7.6z"/></svg>
                                <svg class="absolute bottom-2 right-[38%] w-3.5 h-3.5 text-yellow-300 animate-pulse" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2l2.4 7.4H22l-6 4.6 2.3 7.4-6.3-4.6-6.3 4.6 2.3-7.4-6-4.6h7.6z"/></svg>

                                {{-- Confetti Group 3: Gold Ribbon Swirls & Diamonds --}}
                                <svg class="absolute top-1 left-[48%] w-3 h-3 text-amber-300 rotate-45" fill="currentColor" viewBox="0 0 20 20"><polygon points="10,0 20,10 10,20 0,10"/></svg>
                                <svg class="absolute bottom-1 right-[10%] w-4 h-4 text-amber-400 -rotate-12" fill="currentColor" viewBox="0 0 20 20"><polygon points="10,0 20,10 10,20 0,10"/></svg>
                            </div>

                            {{-- Top Gold Border Accent Line --}}
                            <div class="absolute top-0 left-1/2 -translate-x-1/2 w-4/5 h-[3px] bg-gradient-to-r from-transparent via-amber-400 to-transparent shadow-[0_0_12px_#f59e0b]"></div>

                            {{-- Centered Header Content with Laurel Wreath --}}
                            <div class="relative z-10 flex flex-col items-center justify-center text-center px-2 space-y-1">
                                <div class="relative flex items-center justify-center w-full max-w-xl gap-2 sm:gap-3">
                                    <h3 class="text-lg sm:text-xl md:text-2xl font-black text-transparent bg-clip-text bg-gradient-to-r from-amber-200 via-yellow-100 to-amber-400 tracking-wider uppercase leading-snug drop-shadow-[0_2px_10px_rgba(245,158,11,0.5)]">
                                        {{ $activeProgram->title }}
                                    </h3>
                                </div>

                                {{-- Short Gold Line Underline --}}
                                <div class="w-20 h-0.5 rounded-full bg-gradient-to-r from-amber-500 via-yellow-200 to-amber-500 shadow-[0_0_8px_#f59e0b] mt-1"></div>
                            </div>

                        </div>

                        {{-- Content Body: Ditukar kepada justify-center supaya kad podium berada tepat di tengah-tengah --}}
                        <div class="relative p-2 sm:p-7 md:p-8 bg-black space-y-6 overflow-hidden flex-1 flex flex-col justify-center">

                            {{-- Rich Confetti Particles Layer inside Body --}}
                            <div class="absolute inset-0 pointer-events-none overflow-hidden opacity-60 z-0">
                                <svg class="absolute top-6 left-[5%] w-3 h-5 text-amber-300 rotate-12 animate-pulse" fill="currentColor" viewBox="0 0 20 20"><rect width="8" height="14" rx="1"/></svg>
                                <svg class="absolute top-16 right-[6%] w-4 h-4 text-yellow-300 -rotate-45 animate-bounce" style="animation-duration: 3s;" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2l2.4 7.4H22l-6 4.6 2.3 7.4-6.3-4.6-6.3 4.6 2.3-7.4-6-4.6h7.6z"/></svg>
                                <svg class="absolute top-1/2 left-[3%] w-3 h-3 text-amber-400 rotate-45" fill="currentColor" viewBox="0 0 20 20"><polygon points="10,0 20,10 10,20 0,10"/></svg>
                                <svg class="absolute top-1/3 right-[4%] w-3 h-4 text-amber-200 -rotate-12" fill="currentColor" viewBox="0 0 20 20"><rect width="8" height="12" rx="1"/></svg>
                                <svg class="absolute bottom-10 left-[8%] w-4 h-4 text-yellow-400 animate-spin" style="animation-duration: 10s;" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2l2.4 7.4H22l-6 4.6 2.3 7.4-6.3-4.6-6.3 4.6 2.3-7.4-6-4.6h7.6z"/></svg>
                                <svg class="absolute bottom-6 right-[10%] w-3 h-3 text-amber-300 rotate-12" fill="currentColor" viewBox="0 0 20 20"><polygon points="10,0 20,10 10,20 0,10"/></svg>

                                {{-- Soft Ambient Glow Spot --}}
                                <div class="absolute -bottom-20 left-1/2 -translate-x-1/2 w-80 h-80 bg-amber-500/10 rounded-full blur-3xl pointer-events-none"></div>
                            </div>

                            @php
                                $juara = $activeProgram->winners->firstWhere('achievement', 'Juara');
                                $naibJuara = $activeProgram->winners->firstWhere('achievement', 'Naib Juara');
                                $tempatKetiga = $activeProgram->winners->firstWhere('achievement', 'Tempat Ketiga');

                                $orderedWinners = collect([$naibJuara, $juara, $tempatKetiga])->filter();
                                if($orderedWinners->isEmpty()) {
                                    $orderedWinners = $activeProgram->winners->take(3);
                                }
                            @endphp

                            {{-- Kad Podium 3 Pemenang --}}
                            <div class="relative z-10 grid grid-cols-1 xl:grid-cols-3 gap-5 items-end max-w-full mx-auto pt-1 pb-1 w-full">
                                @forelse($orderedWinners as $index => $winner)
                                    @php
                                        $isJuara = $winner->achievement === 'Juara';

                                        $cardStyle = match($winner->achievement) {
                                            'Juara' => 'bg-gradient-to-b from-neutral-900 via-black to-amber-950/60 border-2 border-amber-400 shadow-[0_0_25px_rgba(245,158,11,0.3)] z-10 xl:-translate-y-2 scale-100 xl:scale-105',
                                            'Naib Juara' => 'bg-neutral-950 border border-slate-400/50 shadow-xl z-0',
                                            'Tempat Ketiga' => 'bg-neutral-950 border border-amber-600/50 shadow-xl z-0',
                                            default => 'bg-neutral-950 border border-slate-800 shadow-md'
                                        };

                                        $badgeBg = match($winner->achievement) {
                                            'Juara' => 'bg-gradient-to-r from-amber-400 via-yellow-200 to-amber-500 text-black font-black shadow-[0_0_10px_rgba(245,158,11,0.5)]',
                                            'Naib Juara' => 'bg-slate-200 text-black font-black shadow-slate-300',
                                            'Tempat Ketiga' => 'bg-gradient-to-r from-orange-400 to-amber-500 text-white font-black shadow-orange-500/30',
                                            default => 'bg-blue-600 text-white font-black'
                                        };
                                    @endphp

                                    <div class="relative group overflow-hidden rounded-[2rem] transition-all duration-500 hover:-translate-y-2 hover:shadow-[0_0_30px_rgba(245,158,11,0.4)] bg-neutral-950 border border-slate-400/50 shadow-xl z-0">

                                        {{-- Banner Gambar Projek --}}
                                        <div class="relative w-full {{ $isJuara ? 'h-52 sm:h-56' : 'h-44 sm:h-48' }} overflow-hidden bg-black">
                                            @if($winner->archive && $winner->archive->thumbnail)
                                                <img src="{{ asset('storage/' . $winner->archive->thumbnail) }}"
                                                     alt="{{ $winner->archive->project_name ?? 'Pemenang' }}"
                                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700 ease-out">
                                            @else
                                                <div class="w-full h-full flex items-center justify-center text-amber-400/40 bg-neutral-900">
                                                    <svg class="w-12 h-12 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                                    </svg>
                                                </div>
                                            @endif

                                            <div class="absolute inset-0 bg-gradient-to-t from-black via-black/40 to-transparent pointer-events-none"></div>

                                            {{-- Floating Badge --}}
                                            <div class="absolute top-3 left-3 right-3 flex items-center justify-between z-10">
                                                <span class="text-[9px] uppercase tracking-widest px-3 py-1 rounded-lg font-sans shadow-lg backdrop-blur-md {{ $badgeBg }}">
                                                    {{ $winner->achievement }}
                                                </span>
                                            </div>

                                            {{-- Nama Kumpulan --}}
                                            <div class="absolute bottom-2.5 left-3 right-3 z-10">
                                                <span class="flex flex-wrap items-center gap-1 px-2.5 py-1 rounded-md bg-black/90 border border-amber-400/30 text-amber-200 text-[10px] font-bold backdrop-blur-md w-full whitespace-normal break-words shadow-md leading-tight">
                                                   {{ $winner->archive->group_name ?? '-' }} K ({{ $winner->archive->department->name ?? '-' }})
                                                </span>
                                            </div>
                                        </div>

                                        {{-- Kandungan Kad --}}
                                        <div class="p-5 flex-1 flex flex-col justify-between space-y-3" x-data="{ showMore: false }">
                                            <div class="space-y-2">
                                                <h4 class="font-black {{ $isJuara ? 'text-base md:text-lg' : 'text-sm' }} text-slate-100 leading-snug line-clamp-2 group-hover:text-amber-300 transition-colors">
                                                    {{ $winner->archive->project_name ?? 'Tiada Tajuk' }}
                                                </h4>

                                                @if($winner->archive && $winner->archive->description)
                                                    <div class="relative">
                                                        <p class="text-[11px] text-slate-300 leading-relaxed font-medium transition-all duration-300"
                                                           :class="showMore ? '' : 'line-clamp-2'">
                                                            {{ $winner->archive->description }}
                                                        </p>

                                                        @if(strlen($winner->archive->description) > 90)
                                                            <button @click="showMore = !showMore"
                                                                    type="button"
                                                                    class="mt-1 text-[10px] font-black text-amber-400 hover:text-amber-300 focus:outline-none flex items-center gap-1 transition-colors">
                                                                <span x-text="showMore ? 'Tunjukkan Kurang' : 'Lihat Penuh'"></span>
                                                                <svg class="w-3 h-3 transition-transform duration-200"
                                                                     :class="{ 'rotate-180': showMore }"
                                                                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path>
                                                                </svg>
                                                            </button>
                                                        @endif
                                                    </div>
                                                @endif
                                            </div>
                                        </div>

                                    </div>
                                @empty
                                    <div class="col-span-3 text-center py-8 bg-neutral-900/80 rounded-2xl border border-amber-400/20 text-slate-400 text-xs font-bold shadow-xs">
                                        Keputusan pemenang sedang dikemaskini.
                                    </div>
                                @endforelse
                            </div>

                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        @endif

        <main id="explore" class="relative z-10 max-w-7xl mx-auto px-6 pt-20 pb-32">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-8 mb-16">
                <div class="relative">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="flex items-center gap-1.5 bg-blue-600 text-white px-3 py-1 rounded-full shadow-lg shadow-blue-200">
                            <span class="relative flex h-2 w-2">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-white opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2 w-2 bg-white"></span>
                            </span>
                            <span class="text-[9px] font-black uppercase tracking-[0.15em]">Jangan Terlepas</span>
                        </div>
                    </div>

                    <h3 class="text-3xl md:text-3xl font-black text-stone-900 tracking-tighter leading-[0.85]">
                        Acara Akan
                        <span class="text-blue-600 italic font-serif">Datang</span>
                    </h3>
                </div>

                @if($programs->isNotEmpty())
                <div class="flex justify-end items-center gap-3 mb-6 px-2">
                    <button onclick="scrollSlider('left')" class="p-3 bg-white border border-gray-100 text-gray-700 hover:bg-orange-500 hover:text-white hover:border-orange-500 rounded-2xl shadow-sm transition duration-300 group">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-5 h-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                        </svg>
                    </button>
                    <button onclick="scrollSlider('right')" class="p-3 bg-white border border-gray-100 text-gray-700 hover:bg-orange-500 hover:text-white hover:border-orange-500 rounded-2xl shadow-sm transition duration-300 group">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-5 h-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                        </svg>
                    </button>
                </div>
                @endif
            </div>

            <div id="programSlider" class="@if($programs->isNotEmpty()) flex space-x-8 overflow-x-auto snap-x snap-mandatory scroll-smooth pb-8 pt-2 px-2 scrollbar-none @else grid grid-cols-1 w-full @endif">
                @forelse($programs as $program)
                <div x-data="{ shown: false }"
                      x-intersect.once="shown = true"
                      class="group bg-white rounded-[2.5rem] shadow-sm overflow-hidden border border-gray-100 hover:shadow-2xl w-[calc(100vw-3rem)] md:w-[calc(50%-1rem)] lg:w-[calc(33.333%-1.35rem)] shrink-0 snap-start transform transition-all duration-700 ease-out"
                      :class="shown ? 'translate-y-0 opacity-100' : 'translate-y-12 opacity-0'">
                    <div class="relative h-64 overflow-hidden">
                        <img src="{{ asset('storage/' . $program->image_path) }}"
                           class="w-full h-full object-cover object-top transition duration-700 group-hover:scale-110" />

                        <div class="absolute top-6 left-6 bg-white/95 backdrop-blur px-4 py-2 rounded-2xl shadow-lg text-center">
                              <span class="block text-xl font-black text-gray-900 leading-none">
                                  {{ ($program->start_date && $program->start_date !== '0000-00-00') ? \Carbon\Carbon::parse($program->start_date)->format('d') : '--' }}
                              </span>
                              <span class="block text-[10px] font-bold text-orange-600 uppercase tracking-widest">
                                  {{ ($program->start_date && $program->start_date !== '0000-00-00') ? \Carbon\Carbon::parse($program->start_date)->format('M') : 'TBD' }}
                              </span>
                        </div>
                    </div>

                    <div class="p-10">
                       <div class="flex items-center space-x-2 mb-4">
                            <span class="px-3 py-1 bg-orange-50 text-orange-600 text-[10px] font-black uppercase rounded-full">{{ $program->category->name ?? 'Tiada Kategori' }}</span>
                            <span class="text-gray-400 text-[10px] font-bold uppercase tracking-widest">{{ $program->location ?? '' }}</span>
                        </div>

                        <h3 class="text-xl font-extrabold text-gray-900 mb-4 leading-tight group-hover:text-orange-600 transition line-clamp-2">
                            <a href="{{ route('program.agenda', $program) }}" class="hover:underline focus:outline-none">
                                {{ $program->title }}
                            </a>
                        </h3>
                        <p class="text-gray-500 text-sm line-clamp-2 leading-relaxed mb-8">{{ $program->description }}</p>

                        @php
                            $isClosed = $program->deadline ? \Carbon\Carbon::parse($program->deadline)->isPast() : false;
                        @endphp

                        @if($isClosed)
                        <button class="w-full py-4 bg-gray-200 text-gray-400 rounded-2xl font-bold text-sm cursor-not-allowed" disabled>
                            Penyertaan Ditutup
                        </button>
                        @else
                        @php
                            // Check if user is allowed to see/join this program
                            $isUserAllowed = false;

                            if (auth()->check()) {
                                if ($program->visibility_type === 'all' || empty($program->visibility_type)) {
                                    $isUserAllowed = true;
                                } elseif ($program->visibility_type === 'program_participants') {
                                    $targetSubmissions = $program->target_submission_ids ?? [];
                                    $isUserAllowed = in_array((int) auth()->id(), array_map('intval', $targetSubmissions));
                                }
                            }
                        @endphp

                        @if(!auth()->check())
                            {{-- 1. Guest User --}}
                            <a href="{{ route('login') }}?intended={{ urlencode(url()->current()) }}"
                               class="w-full py-4 bg-gray-50 text-gray-900 rounded-2xl font-bold text-sm group-hover:bg-purple-600 group-hover:text-white transition duration-300 block text-center">
                                Sertai Kami
                            </a>

                        @elseif($program->has_submitted ?? false)
                            {{-- 2. User has already joined --}}
                            <button class="w-full py-4 bg-gray-200 text-gray-400 rounded-2xl font-bold text-sm cursor-not-allowed" disabled>
                                Telah sertai
                            </button>

                        @elseif(!$isUserAllowed)
                            {{-- 3. Logged-in user is NOT in the allowed list for restricted programs --}}
                            <button class="w-full py-4 bg-gray-100 text-gray-400 rounded-2xl font-bold text-sm cursor-not-allowed flex items-center justify-center gap-1.5" disabled>
                                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                                </svg>
                                Tertutup
                            </button>

                        @else
                            {{-- 4. User is allowed AND hasn't submitted yet --}}
                            <a href="{{ route('submissions.create', ['program' => $program->id, 'submission_slug' => $program->category->submission_slug]) }}"
                               class="w-full py-4 bg-purple-600 hover:bg-purple-700 text-white rounded-2xl font-bold text-sm transition duration-300 block text-center shadow-lg shadow-purple-100">
                                Sertai Sekarang
                            </a>
                        @endif
                        @endif
                   </div>
                </div>
                @empty
                <div class="w-full py-6">
                   <div class="w-full bg-orange-50 border-2 border-dashed border-orange-200 rounded-3xl p-12 flex flex-col items-center text-center shadow-sm">
                        <div class="p-4 bg-white text-orange-500 rounded-2xl mb-5 shadow-sm flex items-center justify-center w-20 h-20">
                             <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-12 h-12 animate-bounce">
                                  <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5m-9-6h.008v.008H12v-.008ZM12 15h.008v.008H12V15Zm0 2.25h.008v.008H12v-.008ZM9.75 15h.008v.008H9.75V15Zm0 2.25h.008v.008H9.75v-.008ZM7.5 15h.008v.008H7.5V15Zm0 2.25h.008v.008H7.5v-.008Zm6.75-4.5h.008v.008H14.25v-.008Zm0 2.25h.008v.008H14.25V15Zm0 2.25h.008v.008H14.25v-.008Zm2.25-4.5h.008v.008H16.5v-.008Zm0 2.25h.008v.008H16.5V15Z" />
                              </svg>
                          </div>

                          <h3 class="text-2xl font-bold text-orange-950 mb-3">Tiada Program Tersedia Buat Masa Ini</h3>
                          <p class="text-orange-800/80 max-w-xl text-base leading-relaxed mx-auto">
                               Sila semak semula seketika lagi atau hubungi pihak kami untuk maklumat lanjut mengenai jadual program akan datang.
                          </p>
                      </div>
                </div>
                @endforelse
            </div>
        </main>
    </div>

    <script>
          function scrollSlider(direction) {
              const slider = document.getElementById('programSlider');
              const cardWidth = slider.querySelector('.group').offsetWidth + 32;

              if (direction === 'left') {
                  slider.scrollLeft -= cardWidth;
              } else {
                  slider.scrollLeft += cardWidth;
              }
           }
    </script>


    <!-- Shared wrapper: unified background & ambient glows -->
    <div class="relative bg-gradient-to-b from-gray-50 via-white to-gray-50 overflow-hidden">
        <!-- Shared soft glows bleeding seamlessly across both sections -->
        <div class="pointer-events-none absolute top-1/2 -left-24 -translate-y-1/2 w-[450px] h-[450px] bg-indigo-300/60 rounded-full blur-[120px]"></div>
        <div class="pointer-events-none absolute bottom-0 right-0 translate-y-1/4 w-[480px] h-[480px] bg-orange-300/60 rounded-full blur-[120px]"></div>
        <!-- Section 1: Info -->
        <section id="info" class="relative py-24">
            <div class="max-w-7xl mx-auto px-6 relative z-10">
                <div class="flex flex-col lg:flex-row items-center gap-16">
                    <div class="w-full lg:w-1/2 relative overflow-visible p-6">
                        <div class="relative z-10 rounded-[2.5rem] overflow-hidden shadow-2xl border-8 border-white">
                            <img src="{{ asset('images/jpa.jpg') }}"
                                 class="w-full h-[450px] object-cover"
                                 alt="Gambar">
                        </div>
                    </div>
                    <div class="w-full lg:w-1/2">
                        <span class="text-blue-600 font-bold text-xs uppercase tracking-[0.3em] mb-4 block">Mengenai Kami</span>
                        <h2 class="text-4xl font-bold text-gray-900 mb-6 tracking-tight">
                            Memacu Budaya <span class="text-blue-600 italic">Kreativiti</span> Dalam Organisasi.
                        </h2>
                        <p class="text-gray-600 text-lg leading-relaxed mb-8">
                            Hab Inovasi merupakan inisiatif digital yang direka khas untuk menjadi pusat rujukan idea dan solusi kreatif. Kami percaya bahawa setiap warga jabatan mempunyai potensi untuk membawa perubahan positif melalui teknologi dan inovasi.
                        </p>

                        <div class="space-y-4 mb-10">
                            <div class="flex items-start space-x-4">
                                <div class="mt-1 w-5 h-5 bg-blue-100 rounded-full flex items-center justify-center text-blue-600 flex-shrink-0">
                                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"/></svg>
                                </div>
                                <p class="text-gray-700 font-medium">Melahirkan bakat inovasi yang kompetitif.</p>
                            </div>
                            <div class="flex items-start space-x-4">
                                <div class="mt-1 w-5 h-5 bg-blue-100 rounded-full flex items-center justify-center text-blue-600 flex-shrink-0">
                                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"/></svg>
                                </div>
                                <p class="text-gray-700 font-medium">Memudahkan akses kepada arkib idea digital.</p>
                            </div>
                        </div>

                        <a href="{{ route('info') }}" class="inline-flex items-center px-8 py-4 bg-blue-600 text-white rounded-2xl font-bold hover:bg-blue-700 transition shadow-lg shadow-blue-200 group">
                            Ketahui Lebih Lanjut
                            <svg class="w-5 h-5 ml-2 transform group-hover:translate-x-1 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"></path></svg>
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <!-- Section 2: Reviews -->
        <section
            x-data="{
                active: 0,
                total: {{ $this->reviews->count() }},
                next() { if (this.total > 0) this.active = (this.active + 1) % this.total },
                prev() { if (this.total > 0) this.active = (this.active - 1 + this.total) % this.total },
                goTo(index) { this.active = index }
            }"
            x-on:review-saved.window="active = 0; total = $wire.reviews ? $wire.reviews.length : total"
            class="relative text-zinc-900 py-24 px-4 sm:px-6 lg:px-8"
        >
            <div class="relative z-10 max-w-7xl mx-auto">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-start">

                    <!-- LEFT COLUMN: Heading + Submit a Review Form -->
                    <div class="lg:col-span-5 flex flex-col gap-8">
                        <div>
                            <h2 class="text-4xl md:text-5xl font-black tracking-tight leading-[1.08] mb-4 text-gray-900">
                                Kongsikan<br>
                                <span class="text-transparent bg-clip-text bg-gradient-to-r from-blue-600 to-indigo-600">
                                    Pandangan Anda
                                </span>
                            </h2>
                            <p class="text-gray-600 text-sm md:text-base leading-relaxed max-w-md">
                                Kongsikan pengalaman, pandangan dan cadangan anda bersama kami. Setiap maklum balas amat bermakna dalam usaha membina platform yang lebih baik, interaktif dan bermanfaat.
                            </p>
                        </div>

                        <!-- Submit a Review Card -->
                        <div class="bg-white/90 backdrop-blur-sm border border-gray-200/80 rounded-2xl p-6 shadow-xl shadow-blue-100/50">
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="text-xs font-extrabold uppercase tracking-widest text-gray-800">
                                    Kongsikan Pandangan
                                </h3>
                                <span class="text-[11px] text-blue-600 font-semibold"></span>
                            </div>

                            @guest
                                <p class="text-gray-500 text-sm mb-5 leading-relaxed">
                                    Log masuk akaun ada dan kongsikan pandangan anda.
                                </p>
                                <a href="{{ route('login') }}?intended={{ urlencode(url()->current()) }}"
                                   class="inline-flex items-center justify-center gap-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm px-6 py-2.5 rounded-xl transition-all shadow-md shadow-blue-200/60">
                                    Log Masuk Untuk Berkongsi
                                    <span aria-hidden="true">→</span>
                                </a>
                            @endguest

                            @auth
                                <form wire:submit.prevent="save" class="space-y-4">
                                    @if (session()->has('success'))
                                        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-medium px-4 py-3 rounded-xl">
                                            {{ session('success') }}
                                        </div>
                                    @endif

                                    <!-- Star Rating Picker -->
                                    <div class="flex items-center justify-between bg-gray-50 border border-gray-200/80 rounded-xl px-4 py-2.5">
                                        <span class="text-xs font-semibold text-gray-500">Penilaian</span>
                                        <div class="flex items-center gap-1">
                                            @for ($i = 1; $i <= 5; $i++)
                                                <button type="button"
                                                        wire:click="$set('rating', {{ $i }})"
                                                        class="text-xl leading-none transition-transform hover:scale-125 focus:outline-none">
                                                    <span class="{{ $i <= $rating ? 'text-amber-400' : 'text-gray-300' }}">★</span>
                                                </button>
                                            @endfor
                                            <span class="text-xs font-bold text-gray-800 ml-2">{{ number_format($rating, 1) }}</span>
                                        </div>
                                    </div>

                                    <!-- Review Textarea -->
                                    <div>
                                        <textarea
                                            wire:model="body"
                                            rows="3"
                                            placeholder="Kongsikan sesuatu..."
                                            class="w-full bg-gray-50 border border-gray-200/80 focus:bg-white focus:border-blue-400 focus:ring-2 focus:ring-blue-100 rounded-xl p-3.5 text-sm text-gray-900 placeholder:text-gray-400 outline-none transition-all resize-none"></textarea>
                                        @error('body')
                                            <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span>
                                        @enderror
                                    </div>

                                    <!-- Submit Button -->
                                    <button type="submit"
                                            wire:loading.attr="disabled"
                                            class="w-full bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-bold text-sm py-3 rounded-xl shadow-lg shadow-blue-200/60 transition-all flex items-center justify-center gap-2 disabled:opacity-50">
                                        <span wire:loading.remove>Hantar</span>
                                        <span wire:loading>Memuatkan...</span>
                                    </button>
                                </form>
                            @endauth
                        </div>
                    </div>

                    <!-- RIGHT COLUMN: Featured Testimonial Carousel -->
                    <div class="lg:col-span-7 flex flex-col">
                        <!-- Top-Right Navigation Arrows -->
                        @if ($this->reviews->count() > 1)
                            <div class="flex items-center justify-end gap-2 mb-6">
                                <button type="button"
                                        @click="prev()"
                                        class="w-10 h-10 rounded-full bg-white/80 border border-gray-200 text-gray-500 hover:text-blue-600 hover:border-blue-300 shadow-sm flex items-center justify-center transition-all focus:outline-none"
                                        aria-label="Previous review">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                                    </svg>
                                </button>
                                <button type="button"
                                        @click="next()"
                                        class="w-10 h-10 rounded-full bg-white/80 border border-gray-200 text-gray-500 hover:text-blue-600 hover:border-blue-300 shadow-sm flex items-center justify-center transition-all focus:outline-none"
                                        aria-label="Next review">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                    </svg>
                                </button>
                            </div>
                        @endif

                        <!-- Review Card -->
                        @forelse ($this->reviews as $index => $review)
                            <div
                                x-show="active === {{ $index }}"
                                x-transition:enter="transition ease-out duration-300"
                                x-transition:enter-start="opacity-0 translate-x-4"
                                x-transition:enter-end="opacity-100 translate-x-0"
                                class="bg-white/95 backdrop-blur-md border border-gray-200/80 rounded-3xl p-8 md:p-12 shadow-2xl shadow-blue-100/50 min-h-[340px] flex flex-col justify-between"
                            >
                                <div>
                                    <!-- Oversized Quote Mark -->
                                    <div class="text-6xl font-serif text-blue-200 leading-none select-none mb-4">“</div>

                                    <!-- Review Body -->
                                    <p class="text-gray-700 text-lg md:text-xl leading-relaxed font-medium">
                                        {{ $review->body }}
                                    </p>
                                </div>

                                <!-- Card Footer: Author + Stars -->
                                <div class="flex flex-wrap items-center justify-between gap-4 mt-10 pt-6 border-t border-gray-100">
                                    <div class="flex items-center gap-3.5">
                                        <div class="w-11 h-11 rounded-full bg-gradient-to-br from-blue-50 to-indigo-100 border border-blue-200/70 text-blue-600 flex items-center justify-center font-bold text-sm uppercase shrink-0">
                                            @php
                                                $words = explode(' ', trim($review->user->name));
                                                $initials = isset($words[1])
                                                    ? substr($words[0], 0, 1) . substr($words[1], 0, 1)
                                                    : substr($words[0], 0, 2);
                                            @endphp
                                            {{ $initials }}
                                        </div>
                                        <div>
                                            <div class="flex items-center gap-2">
                                                <h4 class="text-sm font-bold text-gray-900 leading-tight">
                                                    {{ \Illuminate\Support\Str::words($review->user->name, 2, '') }}
                                                </h4>
                                                @auth
                                                    @if ($review->user_id === auth()->id())
                                                        <button type="button"
                                                                wire:click="delete({{ $review->id }})"
                                                                wire:confirm="Delete this review?"
                                                                class="text-gray-400 hover:text-red-500 transition-colors focus:outline-none"
                                                                title="Delete review">
                                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-3.5 h-3.5">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.34 9m-4.72 0-.34-9m9.96-3.24l-.81 10.63a2.25 2.25 0 0 1-2.24 2.25H8.55a2.25 2.25 0 0 1-2.24-2.25L5.5 5.76M19.5 5.76A10.5 10.5 0 0 0 4.5 5.76M10.5 3.5h3" />
                                                            </svg>
                                                        </button>
                                                    @endif
                                                @endauth
                                            </div>
                                            <span class="text-xs text-gray-400">{{ $review->created_at->diffForHumans() }}</span>
                                        </div>
                                    </div>

                                    <!-- Star Rating Display (warm amber pop) -->
                                    <div class="flex items-center gap-1 select-none bg-amber-50/70 border border-amber-100 px-3 py-1.5 rounded-full">
                                        @for ($i = 1; $i <= 5; $i++)
                                            <span class="text-base {{ $i <= $review->rating ? 'text-amber-400' : 'text-gray-200' }}">★</span>
                                        @endfor
                                        <span class="text-xs font-bold text-gray-800 ml-1">{{ number_format($review->rating, 1) }}</span>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="bg-white/90 backdrop-blur-sm border border-dashed border-blue-200 rounded-3xl p-12 text-center min-h-[340px] flex flex-col items-center justify-center shadow-lg shadow-blue-100/30">
                                <div class="text-5xl font-serif text-blue-200 mb-3">“</div>
                                <p class="text-gray-500 text-base">No reviews yet. Be the first to share your experience on the left!</p>
                            </div>
                        @endforelse

                        <!-- Bottom Pagination Dots -->
                        @if ($this->reviews->count() > 1)
                            <div class="flex items-center justify-center gap-2 mt-8">
                                @foreach ($this->reviews as $index => $review)
                                    <button type="button"
                                            @click="goTo({{ $index }})"
                                            :class="active === {{ $index }} ? 'w-10 bg-blue-600' : 'w-2 bg-gray-300 hover:bg-gray-400'"
                                            class="h-1.5 rounded-full transition-all duration-300 focus:outline-none"
                                            aria-label="Go to review {{ $index + 1 }}">
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>

                </div>
            </div>
        </section>
    </div>
    <x-footer />
</div>

<div
    wire:ignore
    x-data="{
        open: false,
        userAnswer: null,
        correctAnswer: @js($activeQuestion['answer'] ?? ''),
        options: @js($activeQuestion['options'] ?? []),
        extras: @js($activeQuestion['extras'] ?? ''),
        init() {
            const lastSeen = Number(localStorage.getItem('promoLastSeen') || 0);
            const now = Date.now();
            const oneDay = 24 * 60 * 60 * 1000;

            if (!lastSeen || (now - lastSeen) >= oneDay) {
                setTimeout(() => {
                    this.open = true;
                    localStorage.setItem('promoLastSeen', String(now));
                }, 800);
            }
        },
        selectAnswer(key) {
            if (this.userAnswer !== null) return;
            this.userAnswer = key;
        },
        get isCorrect() {
            return this.userAnswer === this.correctAnswer;
        }
    }"
    class="relative">

    <div x-show="open"
         x-cloak
         class="fixed inset-0 z-[100] flex items-center justify-center p-6">

        {{-- Backdrop --}}
        <div x-show="open"
             x-transition:enter="transition ease-out duration-500"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-300"
             class="absolute inset-0 bg-slate-900/10 backdrop-blur-[2px]"></div>

        {{-- Modal Card --}}
        <div x-show="open"
             x-transition:enter="transition cubic-bezier(0.175, 0.885, 0.32, 1.275) duration-600"
             x-transition:enter-start="opacity-0 scale-50 rotate-[-5deg]"
             x-transition:enter-end="opacity-100 scale-100 rotate-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-90"
             class="relative bg-white/95 backdrop-blur-2xl w-full max-w-2xl rounded-[3.5rem] shadow-[0_50px_100px_-20px_rgba(0,0,0,0.2)] border border-white p-12 text-center">

            {{-- Header --}}
            <div class="flex items-center justify-center gap-6 mb-8">
                <div class="w-16 h-16 bg-blue-600 rounded-[1.5rem] flex items-center justify-center shadow-lg shadow-blue-200 shrink-0">
                    <span class="text-3xl animate-bounce">⚡</span>
                </div>

                <h3 class="text-3xl font-black text-gray-900 tracking-wider text-left leading-tight">
                    KUIZ KILAT INOVASI
                </h3>
            </div>

            {{-- Body --}}
            <div class="max-h-[60vh] overflow-y-auto pr-2 custom-scrollbar">
                @if($activeQuestion)
                    <div class="bg-gray-50/80 rounded-[2rem] p-8 mb-6 border border-gray-100 shadow-inner min-h-[100px] flex items-center justify-center">
                        <p class="text-gray-800 font-bold text-lg leading-snug">
                            {{ $activeQuestion['text'] }}
                        </p>
                    </div>

                    <div class="grid grid-cols-2 gap-4 mb-8 text-left">
                        @foreach($activeQuestion['options'] as $key => $value)
                            <button
                                type="button"
                                x-on:click="selectAnswer('{{ $key }}')"
                                x-bind:disabled="userAnswer !== null"
                                x-bind:class="{
                                    'bg-white border-gray-100 text-gray-700 hover:border-blue-400 hover:bg-blue-50 active:scale-95': userAnswer === null,
                                    'bg-green-600 border-green-600 text-white shadow-lg shadow-green-200': userAnswer !== null && correctAnswer === '{{ $key }}',
                                    'bg-red-600 border-red-600 text-white shadow-lg shadow-red-200': userAnswer === '{{ $key }}' && correctAnswer !== '{{ $key }}',
                                    'bg-gray-50 border-gray-100 text-gray-400 opacity-60': userAnswer !== null && userAnswer !== '{{ $key }}' && correctAnswer !== '{{ $key }}'
                                }"
                                class="group w-full py-4 px-6 rounded-2xl font-bold text-sm transition-all duration-300 border-2 flex items-center">

                                <span
                                    x-bind:class="{
                                        'bg-gray-100 text-gray-500 group-hover:bg-blue-100 group-hover:text-blue-600': userAnswer === null,
                                        'bg-white/20 text-white': userAnswer !== null && (correctAnswer === '{{ $key }}' || userAnswer === '{{ $key }}'),
                                        'bg-gray-200 text-gray-400': userAnswer !== null && userAnswer !== '{{ $key }}' && correctAnswer !== '{{ $key }}'
                                    }"
                                    class="w-8 h-8 rounded-lg flex items-center justify-center mr-4 shrink-0 font-black">
                                    {{ $key }}
                                </span>

                                <span class="leading-tight">{{ $value }}</span>
                            </button>
                        @endforeach
                    </div>

                    <div class="min-h-[60px]">
                        <div x-show="userAnswer !== null" x-cloak>
                            <div class="mb-6">
                                <p x-show="isCorrect" class="text-sm font-black text-green-600 uppercase tracking-widest mb-2">
                                    Tahniah! Jawapan Anda Tepat ✨
                                </p>
                                <p x-show="!isCorrect" class="text-sm font-black text-red-600 uppercase tracking-widest mb-2">
                                    Alamak! Jawapan kurang tepat 💡
                                </p>
                                <p x-show="!isCorrect" class="text-sm font-bold text-gray-700">
                                    Jawapan yang betul:
                                    <span class="text-green-600 font-black" x-text="correctAnswer + ' - ' + (options[correctAnswer] || '')"></span>
                                </p>
                            </div>

                            <div x-show="extras" class="bg-blue-50/50 rounded-3xl p-6 mb-6 border border-blue-100 text-left relative overflow-hidden">
                                <div class="absolute -right-2 -top-2 text-blue-100/50 text-4xl select-none">💡</div>
                                <div class="relative z-10">
                                    <h4 class="text-[10px] font-black text-blue-500 uppercase tracking-[0.2em] mb-2">Fakta Menarik</h4>
                                    <p class="text-gray-700 text-sm leading-relaxed font-medium" x-text="extras"></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <button
                        type="button"
                        x-on:click="open = false"
                        class="inline-flex items-center gap-3 px-6 py-2.5 bg-gray-900 text-white rounded-full text-[10px] font-black uppercase tracking-[0.2em] hover:bg-emerald-600 hover:shadow-lg hover:shadow-emerald-200 transition-all duration-300 active:translate-y-0.5">
                        <span>Langkau ke Laman Utama</span>
                        <div class="w-5 h-5 bg-white/20 rounded-full flex items-center justify-center group-hover:rotate-45 transition-transform">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M17 8l4 4m0 0l-4 4m4-4H3"></path>
                            </svg>
                        </div>
                    </button>
                @else
                    <div class="py-10 text-gray-400 italic text-sm">Sedang menyediakan soalan...</div>
                @endif
            </div>
        </div>
    </div>
</div>

<style>
    .custom-scrollbar::-webkit-scrollbar {
        width: 4px;
    }
    .custom-scrollbar::-webkit-scrollbar-track {
        background: transparent;
    }
    .custom-scrollbar::-webkit-scrollbar-thumb {
        background: #e5e7eb;
        border-radius: 10px;
    }
</style>


<script>
    window.addEventListener('hashchange', function() {
        location.reload();
    });
</script>
