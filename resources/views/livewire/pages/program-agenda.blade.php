<?php

use App\Models\Program;
use function Livewire\Volt\{layout, mount, state};

layout('layouts.landing');

state([
    'program'  => null,
    'agendas'  => [],
    'speakers' => [],
]);

mount(function (Program $program) {
    // Load agendas ordered by 'order', then 'start_time', with their speaker
    $this->program = $program->load([
        'agendas' => fn ($q) => $q->orderBy('order')->orderBy('start_time')->with('speaker'),
    ]);

    $this->agendas = $this->program->agendas;

    // Collect unique speakers participating in this program's agenda
    $this->speakers = $this->agendas
        ->pluck('speaker')
        ->filter()
        ->unique('id')
        ->values();
});

?>

<div class="min-h-screen bg-gray-50/70 pb-16">

    <x-top-nav />

    {{-- Top Navigation / Back Button --}}
    <div class="bg-white border-b border-gray-200 sticky top-0 z-20">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 h-14 flex items-center justify-between">
      

            <button type="button"
                    onclick="window.print()"
                    class="print:hidden inline-flex items-center gap-1.5 px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl text-xs font-bold transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                Cetak / PDF
            </button>
        </div>
    </div>

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 space-y-6">

        {{-- Program Hero Card --}}
        <div class="bg-white rounded-3xl border border-gray-200 overflow-hidden shadow-sm">
            @if($program->image_path)
                <div class="h-48 sm:h-64 w-full bg-gray-100 overflow-hidden">
                    <img src="{{ asset('storage/' . $program->image_path) }}"
                         alt="{{ $program->title }}"
                         class="w-full h-full object-cover">
                </div>
            @endif

            <div class="p-6 sm:p-8">
                <div class="flex flex-wrap items-center gap-2 mb-3">
                    <span class="px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-[11px] font-bold uppercase tracking-wider">
                        Agenda Program
                    </span>
                    @if($program->start_date)
                        <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-gray-100 text-gray-700 text-[11px] font-semibold">
                            <svg class="w-3.5 h-3.5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            {{ \Illuminate\Support\Carbon::parse($program->start_date)->translatedFormat('d F Y') }}
                            @if($program->end_date && $program->end_date !== $program->start_date)
                                – {{ \Illuminate\Support\Carbon::parse($program->end_date)->translatedFormat('d F Y') }}
                            @endif
                        </span>
                    @endif
                    @if($program->location)
                        <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-gray-100 text-gray-700 text-[11px] font-semibold">
                            <svg class="w-3.5 h-3.5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            {{ $program->location }}
                        </span>
                    @endif
                </div>

                <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 leading-tight">
                    {{ $program->title }}
                </h1>

                @if($program->description)
                    <p class="mt-3 text-sm text-gray-600 leading-relaxed whitespace-pre-line">{{ $program->description }}</p>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            {{-- LEFT: Agenda Timeline --}}
            <div class="lg:col-span-8 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-bold text-gray-900 flex items-center gap-2">
                        <span class="w-2 h-5 bg-blue-600 rounded-full"></span>
                        Atur Cara & Jadual Sesi
                    </h2>
                    <span class="text-xs font-semibold text-gray-500">
                        {{ $agendas->count() }} Sesi
                    </span>
                </div>

                @forelse($agendas as $index => $agenda)
                    <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm hover:border-blue-200 transition">
                        <div class="flex flex-col sm:flex-row sm:items-start gap-4">

                            {{-- Time Badge --}}
                            <div class="sm:w-32 shrink-0">
                                @if($agenda->start_time || $agenda->end_time)
                                    <div class="inline-flex sm:flex flex-col items-center sm:items-start bg-blue-50 text-blue-700 px-3 py-2 rounded-xl border border-blue-100">
                                        <span class="text-xs font-extrabold tracking-tight">
                                            {{ $agenda->start_time ? \Illuminate\Support\Carbon::parse($agenda->start_time)->format('g:i A') : '-' }}
                                        </span>
                                        @if($agenda->end_time)
                                            <span class="text-[10px] font-semibold text-blue-500">
                                                hingga {{ \Illuminate\Support\Carbon::parse($agenda->end_time)->format('g:i A') }}
                                            </span>
                                        @endif
                                    </div>
                                @else
                                    <span class="inline-block bg-gray-100 text-gray-500 px-3 py-1.5 rounded-xl text-xs font-bold">
                                        Sesi {{ $index + 1 }}
                                    </span>
                                @endif
                            </div>

                            {{-- Session Content --}}
                            <div class="flex-1 min-w-0 space-y-2.5">
                                <h3 class="text-sm sm:text-base font-bold text-gray-900 leading-snug">
                                    {{ $agenda->title }}
                                </h3>

                                {{-- Multi-line description / bullet points --}}
                                @if($agenda->description)
                                    <div class="text-xs sm:text-sm text-gray-600 leading-relaxed whitespace-pre-line bg-gray-50/80 rounded-xl p-3.5 border border-gray-100">
                                        {{ $agenda->description }}
                                    </div>
                                @endif

                                {{-- Assigned Speaker Tag --}}
                                @if($agenda->speaker)
                                    <div class="pt-1 flex items-center gap-3">
                                        @if($agenda->speaker->photo_path)
                                            <img src="{{ asset('storage/' . $agenda->speaker->photo_path) }}"
                                                 alt="{{ $agenda->speaker->name }}"
                                                 class="w-9 h-9 rounded-full object-cover border border-gray-200 shrink-0">
                                        @else
                                            <div class="w-9 h-9 rounded-full bg-blue-100 text-blue-700 font-bold text-xs flex items-center justify-center shrink-0">
                                                {{ strtoupper(substr($agenda->speaker->name, 0, 1)) }}
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <p class="text-xs font-bold text-gray-900 truncate">
                                                {{ $agenda->speaker->name }}
                                            </p>
                                            @if($agenda->speaker->position || $agenda->speaker->organization)
                                                <p class="text-[11px] text-gray-500 truncate">
                                                    {{ collect([$agenda->speaker->position, $agenda->speaker->organization])->filter()->implode(' • ') }}
                                                </p>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            </div>

                        </div>
                    </div>
                @empty
                    <div class="bg-white rounded-2xl border-2 border-dashed border-gray-200 p-10 text-center">
                        <svg class="w-10 h-10 text-gray-300 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <p class="text-sm font-bold text-gray-600">Agenda belum ditetapkan</p>
                        <p class="text-xs text-gray-400 mt-1">Jadual sesi untuk program ini akan dikemaskini tidak lama lagi.</p>
                    </div>
                @endforelse
            </div>

            {{-- RIGHT: Featured Speakers & Bahan Rujukan Sidebar --}}
            <div class="lg:col-span-4 space-y-6">

                {{-- Senarai Penceramah --}}
                <div class="space-y-4">
                    <h2 class="text-base font-bold text-gray-900 flex items-center gap-2">
                        <span class="w-2 h-5 bg-indigo-600 rounded-full"></span>
                        Senarai Penceramah
                    </h2>

                    <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm space-y-4">
                        @forelse($speakers as $spk)
                            <div class="flex items-start gap-3 pb-4 last:pb-0 border-b last:border-b-0 border-gray-100">
                                @if($spk->photo_path)
                                    <img src="{{ asset('storage/' . $spk->photo_path) }}"
                                         alt="{{ $spk->name }}"
                                         class="w-12 h-12 rounded-full object-cover border border-gray-200 shrink-0">
                                @else
                                    <div class="w-12 h-12 rounded-full bg-indigo-100 text-indigo-700 font-bold text-sm flex items-center justify-center shrink-0">
                                        {{ strtoupper(substr($spk->name, 0, 1)) }}
                                    </div>
                                @endif

                                <div class="min-w-0">
                                    <h4 class="text-xs font-bold text-gray-900 leading-snug">{{ $spk->name }}</h4>
                                    @if($spk->position)
                                        <p class="text-[11px] font-medium text-indigo-600 mt-0.5">{{ $spk->position }}</p>
                                    @endif
                                    @if($spk->organization)
                                        <p class="text-[11px] text-gray-500">{{ $spk->organization }}</p>
                                    @endif
                                    @if($spk->bio)
                                        <p class="text-[11px] text-gray-500 mt-1.5 leading-relaxed line-clamp-3">{{ $spk->bio }}</p>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-gray-400 text-center py-4">
                                Tiada penceramah disenaraikan untuk program ini.
                            </p>
                        @endforelse
                    </div>
                </div>

                {{-- Bahan Rujukan (Google Drive Link) --}}
                <div class="space-y-4">
                    <h2 class="text-base font-bold text-gray-900 flex items-center gap-2">
                        <span class="w-2 h-5 bg-emerald-600 rounded-full"></span>
                        Bahan Rujukan
                    </h2>

                    <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                        @if(!empty($program->material_url))
                            <a href="{{ $program->material_url }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="group flex items-center gap-3 p-3.5 rounded-xl bg-emerald-50/70 hover:bg-emerald-100/70 border border-emerald-200 transition">
                                <div class="w-10 h-10 rounded-xl bg-white border border-emerald-200 flex items-center justify-center text-emerald-600 shrink-0 shadow-sm">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/>
                                    </svg>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-xs font-bold text-emerald-900 group-hover:text-emerald-700">
                                        Akses Bahan Program
                                    </p>
                                    <p class="text-[11px] text-emerald-600 truncate">
                                        Buka di Google Drive
                                    </p>
                                </div>
                                <svg class="w-4 h-4 text-emerald-600 shrink-0 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                </svg>
                            </a>
                        @else
                            <p class="text-xs text-gray-400 text-center py-4">
                                Tiada bahan rujukan disediakan buat masa ini.
                            </p>
                        @endif
                    </div>
                </div>

            </div>

        </div>
    </div>

</div>
