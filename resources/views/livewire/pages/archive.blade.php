<?php

use App\Models\Archive;
use function Livewire\Volt\{layout, state, computed, usesPagination, with};

layout('layouts.landing');
usesPagination();

with([
    'competitions' => fn() => \App\Models\Competition::orderBy('name')->get(),
]);


state([
    'search' => '',
    'year' => '',
    'showDetailModal' => false,
    'viewingArchive' => null,
    'competitionId'
])->url();

$updatedSearch = function () {
    $this->resetPage();
};

$selectYear = function ($selectedYear) {
    $this->year = $selectedYear;
    $this->resetPage();
};

$selectCompetition = function ($selectedCompetition) {
    $this->competitionId = $selectedCompetition;
    $this->resetPage();
};

$archives = computed(function () {
    return Archive::query()
        ->with(['department', 'competitions'])
        ->when($this->search, function ($query) {
            $query->where('project_name', 'like', '%' . $this->search . '%');
        })

        ->when($this->year && $this->competitionId, function ($query) {
            $query->whereHas('competitions', function ($q) {
                $q->where('archive_competition.competition_id', $this->competitionId)
                  ->where('archive_competition.year', $this->year);
            });
        })

        ->when($this->year && !$this->competitionId, function ($query) {
            $query->whereHas('competitions', function ($q) {
                $q->whereIn('archive_id', function($subquery) {
                    $subquery->select('archive_id')
                        ->from('archive_competition')
                        ->groupBy('archive_id')
                        ->havingRaw('MIN(year) = ?', [$this->year]);
                });
            });
        })

        ->when($this->competitionId && !$this->year, function ($query) {
                    $query->whereHas('competitions', function ($q) {
                        $q->where('archive_competition.competition_id', $this->competitionId);
                    });
        })
        ->orderByRaw('(SELECT MAX(year) FROM archive_competition WHERE archive_competition.archive_id = archives.id) DESC')
        ->paginate(12);
});

$viewDetails = function ($id) {
    $this->viewingArchive = Archive::with(['department', 'competitions'])->find($id);
    $this->showDetailModal = true;
};


?>

<div class="min-h-screen bg-[#f8fafc]">
    <x-top-nav />
    <div class="max-w-7xl mx-auto px-6 pt-6">
      <header class="relative overflow-hidden rounded-[28px] p-6 md:px-12 md:py-10 mb-8 border border-white/10 bg-gradient-to-br from-[#0b1120] via-[#131836] to-[#062426] shadow-[0_20px_60px_-15px_rgba(15,23,42,0.8)]">

          <!-- Subtle Corporate Tech Grid Overlay -->
          <div class="absolute inset-0 bg-[linear-gradient(to_right,rgba(255,255,255,0.03)_1px,transparent_1px),linear-gradient(to_bottom,rgba(255,255,255,0.03)_1px,transparent_1px)] bg-[size:32px_32px] [mask-image:radial-gradient(ellipse_75%_65%_at_50%_50%,#000_60%,transparent_100%)] pointer-events-none"></div>

          <!-- Ambient AI Glows -->
          <div class="absolute -top-24 -right-24 w-96 h-96 bg-indigo-500/20 rounded-full blur-[90px] mix-blend-screen pointer-events-none"></div>
          <div class="absolute -bottom-24 left-1/4 w-80 h-80 bg-cyan-500/15 rounded-full blur-[80px] mix-blend-screen pointer-events-none"></div>

          <!-- Top Subtle Accent Line -->
          <div class="absolute top-0 inset-x-0 h-[1px] bg-gradient-to-r from-transparent via-cyan-400/40 to-transparent"></div>

          <div class="relative z-10 max-w-2xl space-y-4">
              <h1 class="text-3xl md:text-5xl font-extrabold leading-tight text-white tracking-tight">
                  Arkib <span class="bg-gradient-to-r from-indigo-300 via-cyan-300 to-emerald-300 bg-clip-text text-transparent italic font-serif font-light">Inovasi</span>
              </h1>

              <p class="text-slate-300/80 text-sm md:text-base font-normal leading-relaxed">
                  Terokai idea, projek dan pencapaian inovasi JPA yang boleh menjadi inspirasi untuk anda mencetuskan inovasi baharu.
              </p>

              <div class="pt-2 max-w-md relative group">
                  <div class="absolute -inset-0.5 bg-gradient-to-r from-indigo-500 via-cyan-500 to-emerald-500 rounded-xl blur opacity-25 group-hover:opacity-50 transition duration-300"></div>
                  <div class="relative flex items-center">
                      <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari nama projek..."
                          class="w-full pl-11 pr-4 py-3 rounded-xl border border-white/10 bg-slate-950/70 backdrop-blur-xl text-sm text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-cyan-400/70 focus:border-transparent transition-all shadow-xl">
                      <svg class="w-4 h-4 text-cyan-300 absolute left-4 top-1/2 -translate-y-1/2 group-hover:scale-110 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                      </svg>
                  </div>
              </div>
          </div>
      </header>

      <section>
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-6">
          <div class="flex items-center gap-3">
              <div class="p-2 rounded-xl bg-gradient-to-br from-indigo-500/10 to-cyan-500/10 border border-indigo-500/20 text-indigo-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9" />
                </svg>
              </div>
              <div>
                  <h2 class="text-xl md:text-2xl font-extrabold text-slate-900 tracking-tight">
                      Portfolio Inovasi JPA
                  </h2>
                  <p class="text-xs text-slate-500">Pilih kategori untuk meneroka repositori projek mengikut portfolio.</p>
              </div>
          </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
          <!-- Card 1: Sosial -->
          <div class="group relative rounded-3xl p-[1px] bg-gradient-to-b from-slate-200 to-slate-100 hover:from-indigo-400 hover:via-cyan-400 hover:to-emerald-400 transition-all duration-300 shadow-[0_8px_30px_rgb(0,0,0,0.04)] hover:shadow-[0_20px_40px_-15px_rgba(99,102,241,0.25)]">
              <div class="relative h-full bg-white rounded-[23px] p-6 overflow-hidden flex flex-col justify-between">
                  <!-- Subtle AI corner glow on hover -->
                  <div class="absolute -top-12 -right-12 w-32 h-32 bg-indigo-500/10 rounded-full blur-2xl opacity-0 group-hover:opacity-100 transition-opacity duration-500 pointer-events-none"></div>
                  <!-- Subtle dot matrix -->
                  <div class="absolute inset-0 bg-[radial-gradient(#e2e8f0_1px,transparent_1px)] [background-size:16px_16px] opacity-40 pointer-events-none"></div>

                  <div class="relative z-10 flex items-start justify-between mb-6">
                      <!-- Crisp SVG Icon Badge -->
                      <div class="w-12 h-12 rounded-2xl bg-indigo-50 border border-indigo-100 text-indigo-600 flex items-center justify-center group-hover:bg-gradient-to-br group-hover:from-indigo-600 group-hover:to-cyan-500 group-hover:text-white group-hover:border-transparent transition-all duration-300 shadow-sm">
                          <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                              <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
                          </svg>
                      </div>

                      <!-- AI Data Pill -->
                      <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-900 text-white text-xs font-mono font-semibold shadow-sm group-hover:bg-gradient-to-r group-hover:from-indigo-600 group-hover:to-cyan-600 transition-colors">
                          <span class="w-1.5 h-1.5 rounded-full bg-cyan-400"></span>
                          659 <span class="text-[10px] font-sans font-normal text-slate-300">projek</span>
                      </div>
                  </div>

                  <div class="relative z-10 flex-1">
                      <h3 class="text-base font-extrabold text-slate-900 uppercase tracking-wider mb-1.5 group-hover:text-indigo-600 transition-colors">
                          Sosial
                      </h3>
                      <p class="text-xs md:text-sm text-slate-500 leading-relaxed mb-5">
                          Inovasi dalam bidang sosial, kebajikan dan kemasyarakatan
                      </p>
                  </div>

                  <!-- Compact Year Pills -->
                  <div class="relative z-10 pt-4 border-t border-slate-100">
                      <div class="flex items-center justify-between mb-2.5">
                          <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Pilih Tahun</span>
                          <button type="button" class="inline-flex items-center gap-1 text-[11px] font-medium text-indigo-600 hover:text-indigo-700 hover:underline transition-colors">
                              <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                                  <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                              </svg>
                              Definisi
                          </button>
                      </div>

                      <div class="flex flex-wrap gap-2">
                          <button type="button" wire:click="selectYear('sosial', 2026)"
                              class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-50 border border-slate-200/80 hover:border-indigo-400 hover:bg-indigo-50 text-xs font-semibold text-slate-700 hover:text-indigo-700 transition-all cursor-pointer">
                              <span>2026</span>
                              <span class="px-1.5 py-0.5 rounded-md bg-white border border-slate-200/60 text-[10px] font-mono text-slate-500">13</span>
                          </button>
                          <button type="button" wire:click="selectYear('sosial', 2025)"
                              class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-50 border border-slate-200/80 hover:border-indigo-400 hover:bg-indigo-50 text-xs font-semibold text-slate-700 hover:text-indigo-700 transition-all cursor-pointer">
                              <span>2025</span>
                              <span class="px-1.5 py-0.5 rounded-md bg-white border border-slate-200/60 text-[10px] font-mono text-slate-500">64</span>
                          </button>
                          <button type="button" wire:click="selectYear('sosial', 2024)"
                              class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-50 border border-slate-200/80 hover:border-indigo-400 hover:bg-indigo-50 text-xs font-semibold text-slate-700 hover:text-indigo-700 transition-all cursor-pointer">
                              <span>2024</span>
                              <span class="px-1.5 py-0.5 rounded-md bg-white border border-slate-200/60 text-[10px] font-mono text-slate-500">243</span>
                          </button>
                          <button type="button" wire:click="selectYear('sosial', 2023)"
                              class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-50 border border-slate-200/80 hover:border-indigo-400 hover:bg-indigo-50 text-xs font-semibold text-slate-700 hover:text-indigo-700 transition-all cursor-pointer">
                              <span>2023</span>
                              <span class="px-1.5 py-0.5 rounded-md bg-white border border-slate-200/60 text-[10px] font-mono text-slate-500">235</span>
                          </button>
                          <button type="button" wire:click="selectYear('sosial', 2022)"
                              class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-50 border border-slate-200/80 hover:border-indigo-400 hover:bg-indigo-50 text-xs font-semibold text-slate-700 hover:text-indigo-700 transition-all cursor-pointer">
                              <span>2022</span>
                              <span class="px-1.5 py-0.5 rounded-md bg-white border border-slate-200/60 text-[10px] font-mono text-slate-500">101</span>
                          </button>
                      </div>
                  </div>
              </div>
          </div>

          <!-- Card 2: Penyampaian Perkhidmatan -->
          <div class="group relative rounded-3xl p-[1px] bg-gradient-to-b from-slate-200 to-slate-100 hover:from-cyan-400 hover:via-teal-400 hover:to-emerald-400 transition-all duration-300 shadow-[0_8px_30px_rgb(0,0,0,0.04)] hover:shadow-[0_20px_40px_-15px_rgba(6,182,212,0.25)]">
              <div class="relative h-full bg-white rounded-[23px] p-6 overflow-hidden flex flex-col justify-between">
                  <div class="absolute -top-12 -right-12 w-32 h-32 bg-cyan-500/10 rounded-full blur-2xl opacity-0 group-hover:opacity-100 transition-opacity duration-500 pointer-events-none"></div>
                  <div class="absolute inset-0 bg-[radial-gradient(#e2e8f0_1px,transparent_1px)] [background-size:16px_16px] opacity-40 pointer-events-none"></div>

                  <div class="relative z-10 flex items-start justify-between mb-6">
                      <div class="w-12 h-12 rounded-2xl bg-cyan-50 border border-cyan-100 text-cyan-600 flex items-center justify-center group-hover:bg-gradient-to-br group-hover:from-cyan-500 group-hover:to-emerald-500 group-hover:text-white group-hover:border-transparent transition-all duration-300 shadow-sm">
                          <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                              <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008zm0 3h.008v.008h-.008v-.008zm0 3h.008v.008h-.008v-.008z" />
                          </svg>
                      </div>

                      <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-900 text-white text-xs font-mono font-semibold shadow-sm group-hover:bg-gradient-to-r group-hover:from-cyan-600 group-hover:to-emerald-600 transition-colors">
                          <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                          271 <span class="text-[10px] font-sans font-normal text-slate-300">projek</span>
                      </div>
                  </div>

                  <div class="relative z-10 flex-1">
                      <h3 class="text-base font-extrabold text-slate-900 uppercase tracking-wider mb-1.5 group-hover:text-cyan-600 transition-colors">
                          Penyampaian Perkhidmatan
                      </h3>
                      <p class="text-xs md:text-sm text-slate-500 leading-relaxed mb-5">
                          Inovasi dalam penyampaian perkhidmatan awam dan pengurusan
                      </p>
                  </div>

                  <!-- Compact Year Pills -->
                  <div class="relative z-10 pt-4 border-t border-slate-100">
                      <div class="flex items-center justify-between mb-2.5">
                          <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Pilih Tahun</span>
                          <button type="button" class="inline-flex items-center gap-1 text-[11px] font-medium text-cyan-600 hover:text-cyan-700 hover:underline transition-colors">
                              <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                                  <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                              </svg>
                              Definisi
                          </button>
                      </div>

                      <div class="flex flex-wrap gap-2">
                          <button type="button" wire:click="selectYear('penyampaian', 2026)"
                              class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-50 border border-slate-200/80 hover:border-cyan-400 hover:bg-cyan-50 text-xs font-semibold text-slate-700 hover:text-cyan-700 transition-all cursor-pointer">
                              <span>2026</span>
                              <span class="px-1.5 py-0.5 rounded-md bg-white border border-slate-200/60 text-[10px] font-mono text-slate-500">6</span>
                          </button>
                          <button type="button" wire:click="selectYear('penyampaian', 2025)"
                              class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-50 border border-slate-200/80 hover:border-cyan-400 hover:bg-cyan-50 text-xs font-semibold text-slate-700 hover:text-cyan-700 transition-all cursor-pointer">
                              <span>2025</span>
                              <span class="px-1.5 py-0.5 rounded-md bg-white border border-slate-200/60 text-[10px] font-mono text-slate-500">43</span>
                          </button>
                          <button type="button" wire:click="selectYear('penyampaian', 2024)"
                              class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-50 border border-slate-200/80 hover:border-cyan-400 hover:bg-cyan-50 text-xs font-semibold text-slate-700 hover:text-cyan-700 transition-all cursor-pointer">
                              <span>2024</span>
                              <span class="px-1.5 py-0.5 rounded-md bg-white border border-slate-200/60 text-[10px] font-mono text-slate-500">77</span>
                          </button>
                          <button type="button" wire:click="selectYear('penyampaian', 2023)"
                              class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-50 border border-slate-200/80 hover:border-cyan-400 hover:bg-cyan-50 text-xs font-semibold text-slate-700 hover:text-cyan-700 transition-all cursor-pointer">
                              <span>2023</span>
                              <span class="px-1.5 py-0.5 rounded-md bg-white border border-slate-200/60 text-[10px] font-mono text-slate-500">70</span>
                          </button>
                          <button type="button" wire:click="selectYear('penyampaian', 2022)"
                              class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-50 border border-slate-200/80 hover:border-cyan-400 hover:bg-cyan-50 text-xs font-semibold text-slate-700 hover:text-cyan-700 transition-all cursor-pointer">
                              <span>2022</span>
                              <span class="px-1.5 py-0.5 rounded-md bg-white border border-slate-200/60 text-[10px] font-mono text-slate-500">79</span>
                          </button>
                      </div>
                  </div>
              </div>
          </div>

          <!-- Card 3: Teknologi & Digital -->
          <div class="group relative rounded-3xl p-[1px] bg-gradient-to-b from-slate-200 to-slate-100 hover:from-purple-400 hover:via-indigo-400 hover:to-cyan-400 transition-all duration-300 shadow-[0_8px_30px_rgb(0,0,0,0.04)] hover:shadow-[0_20px_40px_-15px_rgba(168,85,247,0.25)]">
              <div class="relative h-full bg-white rounded-[23px] p-6 overflow-hidden flex flex-col justify-between">
                  <div class="absolute -top-12 -right-12 w-32 h-32 bg-purple-500/10 rounded-full blur-2xl opacity-0 group-hover:opacity-100 transition-opacity duration-500 pointer-events-none"></div>
                  <div class="absolute inset-0 bg-[radial-gradient(#e2e8f0_1px,transparent_1px)] [background-size:16px_16px] opacity-40 pointer-events-none"></div>

                  <div class="relative z-10 flex items-start justify-between mb-6">
                      <div class="w-12 h-12 rounded-2xl bg-purple-50 border border-purple-100 text-purple-600 flex items-center justify-center group-hover:bg-gradient-to-br group-hover:from-purple-600 group-hover:to-indigo-500 group-hover:text-white group-hover:border-transparent transition-all duration-300 shadow-sm">
                          <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                              <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 3v1.5M4.5 8.25H3m18 0h-1.5M4.5 12H3m18 0h-1.5m-15 3.75H3m18 0h-1.5M8.25 19.5V21M12 3v1.5m0 15V21m3.75-18v1.5m0 15V21m-9-1.5h10.5a2.25 2.25 0 002.25-2.25V6.75a2.25 2.25 0 00-2.25-2.25H6.75A2.25 2.25 0 004.5 6.75v10.5a2.25 2.25 0 002.25 2.25zm.75-12h9v9h-9v-9z" />
                          </svg>
                      </div>

                      <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-900 text-white text-xs font-mono font-semibold shadow-sm group-hover:bg-gradient-to-r group-hover:from-purple-600 group-hover:to-indigo-600 transition-colors">
                          <span class="w-1.5 h-1.5 rounded-full bg-purple-400"></span>
                          0 <span class="text-[10px] font-sans font-normal text-slate-300">projek</span>
                      </div>
                  </div>

                  <div class="relative z-10 flex-1">
                      <h3 class="text-base font-extrabold text-slate-900 uppercase tracking-wider mb-1.5 group-hover:text-purple-600 transition-colors">
                          Teknologi & Digital
                      </h3>
                      <p class="text-xs md:text-sm text-slate-500 leading-relaxed mb-5">
                          Inovasi dalam bidang teknologi, kecerdasan buatan dan automasi
                      </p>
                  </div>

                  <!-- Compact Year Pills -->
                  <div class="relative z-10 pt-4 border-t border-slate-100">
                      <div class="flex items-center justify-between mb-2.5">
                          <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Pilih Tahun</span>
                          <button type="button" class="inline-flex items-center gap-1 text-[11px] font-medium text-purple-600 hover:text-purple-700 hover:underline transition-colors">
                              <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                                  <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                              </svg>
                              Definisi
                          </button>
                      </div>

                      <div class="flex flex-wrap gap-2">
                          <button type="button" wire:click="selectYear('teknologi', 2026)"
                              class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-50 border border-slate-200/80 hover:border-purple-400 hover:bg-purple-50 text-xs font-semibold text-slate-700 hover:text-purple-700 transition-all cursor-pointer">
                              <span>2026</span>
                              <span class="px-1.5 py-0.5 rounded-md bg-white border border-slate-200/60 text-[10px] font-mono text-slate-500">0</span>
                          </button>
                          <button type="button" wire:click="selectYear('teknologi', 2025)"
                              class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-50 border border-slate-200/80 hover:border-purple-400 hover:bg-purple-50 text-xs font-semibold text-slate-700 hover:text-purple-700 transition-all cursor-pointer">
                              <span>2025</span>
                              <span class="px-1.5 py-0.5 rounded-md bg-white border border-slate-200/60 text-[10px] font-mono text-slate-500">0</span>
                          </button>
                          <button type="button" wire:click="selectYear('teknologi', 2024)"
                              class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-50 border border-slate-200/80 hover:border-purple-400 hover:bg-purple-50 text-xs font-semibold text-slate-700 hover:text-purple-700 transition-all cursor-pointer">
                              <span>2024</span>
                              <span class="px-1.5 py-0.5 rounded-md bg-white border border-slate-200/60 text-[10px] font-mono text-slate-500">0</span>
                          </button>
                      </div>
                  </div>
              </div>
          </div>
      </div>
    </section>
  </div>



    <section class="max-w-7xl mx-auto px-6 mt-12">
        <div class="flex flex-col gap-5">
            <div class="flex flex-wrap justify-center items-center gap-3 mt-2">
              <button wire:click="selectYear('')"
                  class="min-w-[100px] px-6 py-3 rounded-xl text-sm font-bold transition-all duration-200
                  {{ $year === '' ? 'bg-blue-600 text-white shadow-lg' : 'bg-white text-slate-600 border border-gray-100 hover:bg-slate-50' }}">
                  Semua
              </button>

              @foreach(['2025', '2024', '2023', '2022'] as $y)
              <button wire:click="selectYear('{{ $y }}')"
                  class="min-w-[100px] px-6 py-3 rounded-xl text-sm font-bold transition-all duration-200
                  {{ $year === $y ? 'bg-blue-600 text-white shadow-lg' : 'bg-white text-slate-600 border border-gray-100 hover:bg-slate-50' }}">
                  {{ $y }}
              </button>
              @endforeach
            </div>
        </div>
    </section>

    <main class="max-w-7xl mx-auto px-6 py-20">
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-10 items-start">
            <aside class="lg:col-span-1 bg-white p-6 rounded-[2rem] border border-gray-100 shadow-sm sticky top-6">
                <h2 class="text-lg font-black text-gray-900 mb-6 flex items-center gap-2">
                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path></svg>
                    Saringan
                </h2>

                <div class="space-y-6">
                    <div>
                        <label class="text-xs font-bold text-gray-400 uppercase tracking-wider block mb-2">Carian Nama</label>
                        <input type="text" wire:model.live="search" placeholder="Taip projek..." class="w-full px-4 py-3 text-sm bg-gray-50 border border-gray-100 rounded-xl focus:outline-none focus:border-blue-500 transition">
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-4">
                            <label class="text-[11px] font-black text-gray-400 uppercase tracking-widest">Pertandingan</label>
                            <span class="h-px bg-gray-100 flex-1 ml-4"></span>
                        </div>

                        <div class="space-y-2">
                           <button type="button" wire:click="selectCompetition('')"
                                class="w-full flex items-center justify-between px-5 py-3.5 rounded-2xl text-left text-sm transition-all duration-300 relative group
                                {{ $competitionId === ''
                                    ? 'bg-gradient-to-r from-blue-50 to-indigo-50/30 text-blue-600 font-bold shadow-sm border-l-4 border-blue-600 pl-4'
                                    : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 border-l-4 border-transparent' }}">

                                 <span class="tracking-tight">Semua Pertandingan</span>

                                 <!--<span class="text-[10px] font-bold px-2.5 py-1 rounded-full transition-all duration-300
                                      {{ $competitionId === '' ? 'bg-blue-600 text-white shadow-sm' : 'bg-gray-100 text-gray-500 group-hover:bg-gray-200' }}">
                                      {{ \App\Models\Archive::count() }}
                                 </span>-->
                            </button>
                            @foreach($competitions as $compt)
                                        <button type="button" wire:key="filter-compt-{{ $compt->id }}"
                                            wire:click="selectCompetition('{{ $compt->id }}')"
                                            class="w-full flex items-center justify-between px-5 py-3.5 rounded-2xl text-left text-sm transition-all duration-300 relative group
                                            {{ $competitionId == $compt->id
                                                ? 'bg-gradient-to-r from-blue-50 to-indigo-50/30 text-blue-600 font-bold shadow-sm border-l-4 border-blue-600 pl-4'
                                                : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 border-l-4 border-transparent' }}">

                                            <span class="tracking-tight">{{ $compt->name }}</span>

                                            <!--<span class="text-[10px] font-bold px-2.5 py-1 rounded-full transition-all duration-300
                                                {{ $competitionId == $compt->id ? 'bg-blue-600 text-white shadow-sm' : 'bg-gray-100 text-gray-500 group-hover:bg-gray-200' }}">
                                                0
                                            </span>-->
                                        </button>
                            @endforeach
                        </div>
                    </div>
                 </div>
            </aside>

            <div class="lg:col-span-3">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-10">
                    @forelse($this->archives as $archive)
                        <div class="group bg-white rounded-[2.5rem] overflow-hidden border border-gray-100 shadow-sm hover:shadow-2xl transition-all duration-500">
                            <div class="relative h-60 overflow-hidden bg-gray-100">
                                @if($archive->thumbnail)
                                    <img src="{{ asset('storage/' . $archive->thumbnail) }}" class="w-full h-full object-cover group-hover:scale-110 transition duration-700">
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-gray-300">
                                        <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                    </div>
                                @endif

                                <div class="absolute top-4 right-4 px-4 py-1.5 bg-white/90 backdrop-blur rounded-full text-[10px] font-black text-blue-600 shadow-sm">
                                    {{ $archive->competitions->first()->pivot->year ?? 'N/A' }}
                                </div>
                            </div>

                            <div class="p-8">
                                <span class="text-[10px] font-bold text-blue-500 uppercase tracking-widest">
                                    {{ $archive->department->name ?? 'Jabatan' }}
                                </span>
                                <h3 class="text-xl font-bold text-gray-900 mt-2 mb-4 leading-tight group-hover:text-blue-600 transition min-h-[3rem]">
                                    {{ $archive->project_name }}
                                </h3>

                                <p class="text-xs text-gray-500 line-clamp-2 mb-6">
                                    {{ $archive->description }}
                                </p>

                                <div class="flex items-center justify-between pt-6 border-t border-gray-50">
                                    <button wire:click="viewDetails({{ $archive->id }})" class="text-sm font-bold text-gray-400 hover:text-blue-600 transition flex items-center group/btn">
                                        Lebih Lanjut
                                        <svg class="w-4 h-4 ml-2 transform group-hover/btn:translate-x-1 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"></path></svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full text-center py-20">
                            <div class="inline-flex items-center justify-center w-20 h-20 bg-gray-50 rounded-full mb-6 text-gray-300">
                                 <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            </div>
                            <p class="text-gray-400 font-medium tracking-tight uppercase text-xs">Tiada projek ditemui untuk kriteria tersebut.</p>
                        </div>
                    @endforelse
                </div>

                <div class="mt-10">
                    {{ $this->archives->links() }}
                </div>
            </div>
        </div>
    </main>
    <x-footer />

@if($showDetailModal && $viewingArchive)
<div class="fixed inset-0 z-[150] overflow-y-auto"
     x-data="{ show: false }"
     x-init="setTimeout(() => show = true, 50)"
     x-show="show"
     x-transition:enter="transition ease-out duration-300"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100">

    <div class="flex items-center justify-center min-h-screen p-4 md:p-10">
        <div class="fixed inset-0 bg-slate-900/80 backdrop-blur-md transition-opacity"
             wire:click="$set('showDetailModal', false)"></div>

        <div class="relative bg-white rounded-[3.5rem] shadow-2xl max-w-6xl w-full overflow-hidden transform transition-all flex flex-col md:flex-row min-h-[650px]">

           <div class="md:w-1/2 bg-slate-50 p-8 flex flex-col gap-6"
               x-data="{
                  images: {{ json_encode(collect($viewingArchive->image_paths)->map(fn($path) => asset('storage/' . $path))) }},
                  activeImage: '',
                  isPortrait: false,
                  checkOrientation(url) {
                      if (!url) return;
                      let img = new Image();
                      img.src = url;
                      img.onload = () => {
                          this.isPortrait = img.height > img.width;
                      }
                  }
               }"
               x-init="
                  // Set imej pertama sebagai imej aktif asal
                  activeImage = images[0] || '';
                  checkOrientation(activeImage);
               ">

              <div :class="isPortrait ? 'aspect-[3/4]' : 'aspect-video'"
                   class="relative w-full overflow-hidden bg-gray-950 rounded-[2.5rem] flex items-center justify-center transition-all duration-500 shadow-sm">

                  <template x-if="activeImage">
                      <img :src="activeImage"
                           :class="isPortrait ? 'h-full w-auto object-contain' : 'w-full h-auto object-contain'"
                           class="transition-all duration-700 hover:scale-105"
                           @load="checkOrientation(activeImage)">
                  </template>

                  <template x-if="!activeImage">
                      <div class="w-full h-full flex items-center justify-center text-gray-300 bg-gray-100">
                          <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                      </div>
                  </template>

                  <div class="absolute top-6 left-6">
                      <span class="px-4 py-2 bg-white/90 backdrop-blur text-blue-600 text-[10px] font-black uppercase tracking-widest rounded-2xl shadow-sm border border-white/50">
                          {{ $viewingArchive->department->name ?? '' }}
                      </span>
                  </div>
              </div>

              <div class="grid grid-cols-5 gap-4">
                  <template x-for="(img, index) in images" :key="index">
                      <button @click="activeImage = img; checkOrientation(img);"
                              type="button"
                              class="aspect-square relative rounded-2xl overflow-hidden border-2 transition-all duration-300 transform hover:-translate-y-1"
                              :class="activeImage === img ? 'border-blue-500 shadow-lg ring-4 ring-blue-50 opacity-100' : 'border-transparent opacity-60 hover:opacity-100'">
                          <img :src="img" class="w-full h-full object-cover">
                      </button>
                  </template>
              </div>
           </div>
            <div class="md:w-1/2 p-10 md:p-14 bg-white flex flex-col relative max-h-[90vh] overflow-y-auto">

                <button wire:click="$set('showDetailModal', false)"
                        class="absolute top-8 right-8 p-3 text-slate-300 hover:text-slate-900 hover:bg-slate-100 rounded-full transition-all">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>

                <div class="mb-10 text-left">
                    <h2 class="text-4xl font-black text-slate-900 leading-tight tracking-tighter uppercase">
                        {{ $viewingArchive->project_name }}
                    </h2>
                    <div class="flex items-center gap-2 mt-4 text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                        <span class="text-sm font-bold italic">{{ $viewingArchive->group_name }}</span>
                    </div>
                </div>

                <div class="mb-12">
                    <h4 class="text-[10px] font-black text-slate-300 uppercase tracking-[0.3em] mb-4 text-left">Ringkasan Eksekutif</h4>
                    <p class="text-slate-600 leading-relaxed text-sm bg-slate-50 p-8 rounded-[2rem] border border-slate-100 italic">
                        "{{ $viewingArchive->description ?? 'Tiada maklumat deskripsi tambahan disediakan untuk projek ini.' }}"
                    </p>
                </div>

                <div class="mb-10 text-left">
                    <h4 class="text-[10px] font-black text-slate-300 uppercase tracking-[0.3em] mb-8">Garis Masa Pencapaian</h4>
                    <div class="space-y-8 relative before:absolute before:inset-y-0 before:left-4 before:w-px before:bg-slate-100">
                        @forelse($viewingArchive->competitions as $comp)
                            <div class="relative pl-12 group/item">
                                <div class="absolute left-0 w-8 h-8 bg-white border-2 border-slate-200 rounded-full flex items-center justify-center z-10 group-hover/item:border-blue-500 transition-colors">
                                    <div class="w-2.5 h-2.5 bg-slate-200 rounded-full group-hover/item:bg-blue-500 transition-colors"></div>
                                </div>

                                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-5 rounded-2xl border border-transparent hover:border-slate-100 hover:shadow-sm transition-all">
                                    <div>
                                        <h5 class="text-sm font-black text-slate-800 uppercase tracking-tight">{{ $comp->name }}</h5>
                                        <span class="text-[10px] font-black text-blue-500 uppercase">{{ $comp->pivot->year }}</span>
                                    </div>
                                    <div class="inline-flex items-center gap-2 px-4 py-2 bg-amber-50 text-amber-700 rounded-xl text-[10px] font-black uppercase tracking-widest border border-amber-100 shadow-sm">
                                        {{ $comp->pivot->achievement }}
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="pl-12 text-slate-400 text-xs italic">Tiada rekod pertandingan ditemui.</div>
                        @endforelse
                    </div>
                </div>

                <div class="mt-auto pt-10 flex items-center justify-between border-t border-slate-50">
                    <div class="flex gap-2">
                         <span class="px-3 py-1 bg-slate-100 rounded text-[9px] font-bold text-slate-500 uppercase">{{ $viewingArchive->track ?? '' }}</span>
                    </div>

                    @if($viewingArchive->video_link)
                    <a href="{{ $viewingArchive->video_link }}" target="_blank"
                       class="inline-flex items-center gap-3 px-8 py-4 bg-slate-900 text-white rounded-2xl text-[10px] font-black uppercase tracking-widest hover:bg-blue-600 transition-all shadow-xl shadow-slate-200 active:scale-95">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.828a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path></svg>
                        Buka Bahan Projek
                    </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endif

</div>
