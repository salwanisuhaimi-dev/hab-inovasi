<?php

use function Livewire\Volt\{layout, state};

layout('layouts.landing');

state(['openIndex' => null]);

$toggle = function ($index) {
    $this->openIndex = $this->openIndex === $index ? null : $index;
};

?>

<div class="min-h-screen bg-gray-50">
    <x-top-nav />

    {{-- Hero Header --}}
    <header class="relative overflow-hidden py-24 bg-slate-900 text-center">
        <div class="absolute inset-0 z-0">
            <img src="{{ asset('images/Corporate-Life.jpg') }}"
                 alt="Latar belakang korporat"
                 class="w-full h-full object-cover">
            <div class="absolute inset-0 bg-gradient-to-b from-slate-950/40 via-slate-900 to-slate-900"></div>
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_top,_var(--tw-gradient-stops))] from-blue-500/10 via-transparent to-transparent"></div>
        </div>

        <div class="relative max-w-3xl mx-auto px-6 z-10 flex flex-col items-center">
            <div class="relative mb-6 animate-[bounce_3s_infinite] ease-in-out">
                <div class="absolute inset-0 bg-blue-500/30 rounded-full blur-xl scale-75 animate-pulse"></div>
                <div class="relative bg-slate-800/80 p-4 rounded-3xl border border-slate-700 shadow-xl backdrop-blur-sm">
                    <img src="{{ asset('images/info-logo.png') }}"
                         alt="Logo Informasi"
                         class="w-14 h-14 object-contain filter drop-shadow-[0_4px_12px_rgba(59,130,246,0.5)]">
                </div>
            </div>

            <h1 class="text-4xl sm:text-5xl font-extrabold tracking-tight text-white mt-4 leading-tight">
                Tentang <span class="text-transparent bg-clip-text bg-gradient-to-r from-blue-400 to-indigo-400 font-serif italic">Kami</span>
            </h1>

            <p class="text-base sm:text-lg text-slate-400 mt-4 max-w-xl mx-auto leading-relaxed font-medium">
                Segala informasi mengenai kami dan perkhidmatan yang disediakan.
            </p>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-6 lg:px-8 py-20 space-y-24">

      {{-- Section 1: Pengenalan, Aspirasi & Dasar --}}
<section class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-16 items-start">
  <div class="lg:col-span-7 space-y-10">

      {{-- Pengenalan --}}
      <div class="space-y-4">
          <div class="inline-flex items-center gap-2 text-xs font-extrabold text-blue-600 uppercase tracking-[0.15em]">
              <span class="w-6 h-0.5 bg-blue-600 rounded-full"></span>
              Pengenalan kepada Pengurusan Inovasi JPA
          </div>

          <h2 class="text-3xl md:text-4xl font-black text-stone-900 tracking-tight leading-tight">
              Membudayakan Inovasi, <br>
              <span class="text-blue-600 italic font-serif">Memacu Transformasi Perkhidmatan Awam</span>
          </h2>

          <div class="space-y-4 text-stone-600 text-base leading-relaxed pt-1">
              <p class="text-justify">
                  Inovasi merupakan pemangkin kepada penambahbaikan berterusan dalam organisasi dan
                  penyampaian perkhidmatan awam. Jabatan Perkhidmatan Awam (JPA) komited untuk
                  membudayakan inovasi melalui pendekatan yang tersusun, inklusif dan mampan bagi
                  memperkasa warga kerja, meningkatkan kecekapan operasi serta menghasilkan
                  penyelesaian yang memberi nilai kepada organisasi dan rakyat.
              </p>
              <p class="text-justify">
                  Melalui Sistem Pengurusan Inovasi berasaskan <strong class="text-stone-900 font-bold">MS ISO 56001:2024</strong>,
                  JPA memperkukuh ekosistem inovasi yang menggalakkan penjanaan idea, pembangunan penyelesaian kreatif,
                  kerjasama strategik dan perkongsian ilmu.
              </p>
          </div>
      </div>

      {{-- Aspirasi & Dasar Cards --}}
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 pt-2">
          {{-- Aspirasi --}}
          <div class="flex flex-col space-y-2.5">
              <span class="block text-xs font-black text-blue-600 uppercase tracking-widest pl-1">
                  Aspirasi Inovasi JPA
              </span>
              <div class="group flex-1 flex flex-col bg-white border border-stone-100 border-l-4 border-l-blue-600 p-7 rounded-r-3xl shadow-sm hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300 space-y-3">
                  <h3 class="text-lg font-extrabold text-stone-900 leading-snug">
                      Inovasi sebagai Budaya, <span class="text-blue-600 font-serif">Kecemerlangan sebagai Matlamat</span>
                  </h3>
                  <p class="text-stone-600 text-sm leading-relaxed text-justify pt-1">
                      Membudayakan inovasi melalui pelaksanaan Sistem Pengurusan Inovasi yang tersusun dan
                      mampan dengan mengambil kira peluang, keperluan, jangkaan serta kehendak pihak
                      berkepentingan JPA bagi meningkatkan kecekapan dan keberkesanan penyampaian perkhidmatan.
                  </p>
              </div>
          </div>

          {{-- Dasar --}}
          <div class="flex flex-col space-y-2.5">
              <span class="block text-xs font-black text-stone-600 uppercase tracking-widest pl-1">
                  Dasar Inovasi JPA
              </span>
              <div class="group flex-1 flex flex-col bg-white border border-stone-100 border-l-4 border-l-stone-800 p-7 rounded-r-3xl shadow-sm hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300 space-y-3">
                  <h3 class="text-lg font-extrabold text-stone-900 leading-snug">
                      Komitmen Kami <span class="text-blue-600 font-serif">Terhadap Inovasi</span>
                  </h3>
                  <p class="text-stone-600 text-sm leading-relaxed text-justify pt-1">
                      JPA komited dalam membudayakan inovasi bagi meningkatkan kecekapan dan
                      keberkesanan penyampaian perkhidmatan secara berterusan, ke arah memperkasa
                      organisasi dan sektor awam yang berpaksikan rakyat.
                  </p>
              </div>
          </div>
      </div>
  </div>

  {{-- Image Column --}}
  <div class="lg:col-span-5 lg:sticky lg:top-24 flex justify-center">
      <div class="relative w-full max-w-md p-3">
          <div class="absolute -inset-1 bg-gradient-to-tr from-blue-600/20 to-indigo-400/20 rounded-[2.75rem] blur-xl"></div>
          <div class="relative z-10 rounded-[2.5rem] overflow-hidden shadow-2xl border-8 border-white bg-white">
              <img src="{{ asset('images/jpa.jpg') }}"
                   class="w-full h-[460px] object-cover object-top transition duration-700 hover:scale-105"
                   alt="Gambar Korporat JPA">
          </div>
      </div>
  </div>
</section>

        {{-- Section 2: Tiga Strategi --}}
        <section class="pt-16 border-t border-stone-200 space-y-10">
            <div class="space-y-3">
              <span class="block text-xs font-bold text-blue-600 uppercase tracking-wider mb-1.5">Fokus Strategik</span>

                <h2 class="text-3xl md:text-4xl font-black text-blue-950 tracking-tight">
                    Tiga Strategi, Satu Matlamat: <span class="text-blue-600">Memacu Inovasi</span>
                </h2>
                <p class="text-stone-600 text-base leading-relaxed">
                    Strategi inovasi JPA merangkumi inovasi secara pendigitalan dan bukan pendigitalan yang dilaksanakan melalui tiga fokus strategik.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                {{-- Strategi 01 --}}
                <div class="flex flex-col bg-white border border-stone-200/80 p-8 rounded-3xl shadow-sm hover:shadow-md transition duration-300">
                    <div class="inline-flex self-start px-3.5 py-1.5 bg-blue-50 text-blue-700 rounded-xl mb-5 font-bold text-xs uppercase tracking-wider">
                        Strategi 01
                    </div>
                    <h3 class="text-xl font-bold text-stone-900 mb-3 leading-snug">
                        Kecemerlangan Operasi dan Proses
                    </h3>
                    <p class="text-stone-600 text-sm leading-relaxed mb-5 text-justify">
                        Meningkatkan produktiviti melalui pendigitalan dan penambahbaikan proses kerja dalaman.
                    </p>

                    <div class="mb-6 text-justify">
                        <p class="text-xs font-bold text-stone-800 uppercase tracking-wider mb-2.5">Fokus Utama:</p>
                        <ul class="space-y-2 text-sm text-stone-600">
                            <li class="flex items-start gap-2.5">
                                <span class="mt-1.5 w-1.5 h-1.5 rounded-full bg-indigo-600 shrink-0"></span>
                                <span>Mengoptimumkan proses kerja.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="mt-1.5 w-1.5 h-1.5 rounded-full bg-indigo-600 shrink-0"></span>
                                <span>Mengurangkan proses manual dan ralat.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="mt-1.5 w-1.5 h-1.5 rounded-full bg-indigo-600 shrink-0"></span>
                                <span>Memanfaatkan teknologi dan automasi, termasuk AI.</span>
                            </li>
                        </ul>
                    </div>

                    <div class="mt-auto bg-indigo-50/70 border border-indigo-100 rounded-2xl p-4">
                        <span class="block text-[11px] font-black text-indigo-700 uppercase tracking-wider mb-1">Contoh Peluang</span>
                        <p class="text-sm text-stone-700 leading-relaxed text-justify">
                            Penambahbaikan proses kerja secara berterusan.
                        </p>
                    </div>
                </div>

                {{-- Strategi 02 --}}
                <div class="flex flex-col bg-white border border-stone-200/80 p-8 rounded-3xl shadow-sm hover:shadow-md transition duration-300">
                    <div class="inline-flex self-start px-3.5 py-1.5 bg-blue-50 text-blue-700 rounded-xl mb-5 font-bold text-xs uppercase tracking-wider">
                        Strategi 02
                    </div>
                    <h3 class="text-xl font-bold text-stone-900 mb-3 leading-snug">
                        Penyampaian Perkhidmatan Berpaksikan Rakyat
                    </h3>
                    <p class="text-stone-600 text-sm leading-relaxed mb-5 text-justify">
                        Meningkatkan keberkesanan penyampaian perkhidmatan dengan menambah baik perkhidmatan berdasarkan keperluan rakyat.
                    </p>

                    <div class="mb-6 text-justify">
                        <p class="text-xs font-bold text-stone-800 uppercase tracking-wider mb-2.5">Fokus Utama:</p>
                        <ul class="space-y-2 text-sm text-stone-600">
                            <li class="flex items-start gap-2.5">
                                <span class="mt-1.5 w-1.5 h-1.5 rounded-full bg-indigo-600 shrink-0"></span>
                                <span>Mempermudah urusan pelanggan.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="mt-1.5 w-1.5 h-1.5 rounded-full bg-indigo-600 shrink-0"></span>
                                <span>Mempercepat tempoh pemprosesan.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="mt-1.5 w-1.5 h-1.5 rounded-full bg-indigo-600 shrink-0"></span>
                                <span>Meningkatkan akses dan respons perkhidmatan.</span>
                            </li>
                        </ul>
                    </div>

                    <div class="mt-auto bg-indigo-50/70 border border-indigo-100 rounded-2xl p-4">
                        <span class="block text-[11px] font-black text-indigo-700 uppercase tracking-wider mb-1">Contoh Peluang</span>
                        <p class="text-sm text-stone-700 leading-relaxed text-justify">
                            Sistem janji temu dalam talian dan saluran maklum balas respons pantas.
                        </p>
                    </div>
                </div>

                {{-- Strategi 03 --}}
                <div class="flex flex-col bg-white border border-stone-200/80 p-8 rounded-3xl shadow-sm hover:shadow-md transition duration-300">
                    <div class="inline-flex self-start px-3.5 py-1.5 bg-blue-50 text-blue-700 rounded-xl mb-5 font-bold text-xs uppercase tracking-wider">
                        Strategi 03
                    </div>
                    <h3 class="text-xl font-bold text-stone-900 mb-3 leading-snug">
                        Kerjasama dan Inovasi Terbuka
                    </h3>
                    <p class="text-stone-600 text-sm leading-relaxed mb-5 text-justify">
                        Mewujudkan kolaborasi strategik dengan Kementerian dan Agensi untuk memanfaatkan kepakaran, teknologi serta idea bagi menghasilkan penyelesaian berimpak tinggi kepada sektor awam.
                    </p>

                    <div class="mb-6 text-justify">
                        <p class="text-xs font-bold text-stone-800 uppercase tracking-wider mb-2.5">Fokus Utama:</p>
                        <ul class="space-y-2 text-sm text-stone-600">
                            <li class="flex items-start gap-2.5">
                                <span class="mt-1.5 w-1.5 h-1.5 rounded-full bg-indigo-600 shrink-0"></span>
                                <span>Menggalakkan perkongsian kepakaran.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="mt-1.5 w-1.5 h-1.5 rounded-full bg-indigo-600 shrink-0"></span>
                                <span>Meneroka penyelesaian rentas agensi.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="mt-1.5 w-1.5 h-1.5 rounded-full bg-indigo-600 shrink-0"></span>
                                <span>Memperluas jaringan dan kerjasama inovasi.</span>
                            </li>
                        </ul>
                    </div>

                    <div class="mt-auto bg-indigo-50/70 border border-indigo-100 rounded-2xl p-4">
                        <span class="block text-[11px] font-black text-indigo-700 uppercase tracking-wider mb-1">Contoh Peluang</span>
                        <p class="text-sm text-stone-700 leading-relaxed text-justify">
                            Program inovasi rentas Kementerian dan Agensi seperti KIK Hibrid.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        {{-- Section 3: Hala Tuju Inovasi JPA --}}
        <section class="pt-16 border-t border-stone-200 space-y-12">
            <div class="space-y-3">
                <span class="block text-xs font-bold text-blue-600 uppercase tracking-wider mb-1.5">Pelan Pelaksanaan</span>
                <h2 class="text-3xl md:text-4xl font-black text-blue-950 tracking-tight">
                    Hala Tuju <span class="text-blue-600">Inovasi JPA</span>
                </h2>
                <p class="text-stone-600 text-base leading-relaxed">
                    JPA menetapkan portfolio inovasi jangka pendek dan jangka panjang bagi memastikan pelaksanaan inisiatif inovasi kekal selaras dengan strategi serta objektif inovasi Jabatan.
                </p>
            </div>

            {{-- Jangka Masa Pendek --}}
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start pt-8 border-t border-stone-200/80">
                <div class="lg:col-span-1 space-y-3">
                    <div class="inline-flex items-center gap-2 bg-gradient-to-r from-indigo-600 to-blue-600 text-white px-4 py-1.5 rounded-md shadow-md text-xs font-black uppercase tracking-widest">
                       <span class="w-1.5 h-1.5 bg-white rounded-sm"></span>
                       Jangka Masa Pendek
                   </div>
                    <h3 class="text-xl font-bold text-stone-900 leading-snug">
                        Memperkasa Kecekapan dan Perkhidmatan
                    </h3>
                    <p class="text-stone-600 text-sm leading-relaxed">
                        Fokus kepada penambahbaikan yang memberi manfaat secara langsung kepada operasi dalaman dan penyampaian perkhidmatan.
                    </p>
                </div>

                <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div class="flex flex-col bg-white border border-stone-200/80 p-7 rounded-3xl shadow-sm hover:shadow-md transition duration-300">
                        <div class="w-11 h-11 bg-blue-50 text-blue-700 rounded-2xl flex items-center justify-center mb-5 font-black text-base">
                            01
                        </div>
                        <h4 class="text-lg font-bold text-stone-900 mb-2">Inovasi Proses dan Operasi</h4>
                        <p class="text-stone-600 text-sm leading-relaxed mb-5 text-justify">
                            Meningkatkan produktiviti melalui pendigitalan dan penambahbaikan proses kerja dalaman.
                        </p>
                        <div class="mt-auto bg-indigo-50/60 border border-indigo-100 rounded-2xl p-4">
                            <span class="block text-[11px] font-black text-blue-700 uppercase tracking-wider mb-1">Contoh</span>
                            <p class="text-sm text-stone-700 leading-relaxed text-justify">
                                Penambahbaikan proses kerja secara berterusan melalui pemanfaatan teknologi dan Kecerdasan Buatan (AI).
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-col bg-white border border-stone-200/80 p-7 rounded-3xl shadow-sm hover:shadow-md transition duration-300">
                        <div class="w-11 h-11 bg-blue-50 text-blue-700 rounded-2xl flex items-center justify-center mb-5 font-black text-base">
                            02
                        </div>
                        <h4 class="text-lg font-bold text-stone-900 mb-2">Inovasi Penyampaian Perkhidmatan</h4>
                        <p class="text-stone-600 text-sm leading-relaxed mb-5 text-justify">
                            Meningkatkan keberkesanan penyampaian perkhidmatan dengan menambah baik perkhidmatan berdasarkan keperluan rakyat.
                        </p>
                        <div class="mt-auto bg-indigo-50/60 border border-indigo-100 rounded-2xl p-4">
                          <span class="block text-[11px] font-black text-blue-700 uppercase tracking-wider mb-1">Contoh</span>
                            <p class="text-sm text-stone-700 leading-relaxed text-justify">
                                Sistem janji temu dalam talian atau saluran maklum balas respons pantas seperti chatbot.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Jangka Masa Panjang --}}
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start pt-8 border-t border-stone-200/80">
                <div class="lg:col-span-1 space-y-3">
                   <div class="inline-flex items-center gap-2 bg-gradient-to-r from-indigo-600 to-blue-600 text-white px-4 py-1.5 rounded-md shadow-md text-xs font-black uppercase tracking-widest">
                        <span class="w-1.5 h-1.5 bg-white rounded-sm"></span>
                        Jangka Masa Panjang
                    </div>
                    <h3 class="text-xl font-bold text-stone-900 leading-snug">
                        Memperluas Kerjasama dan Inovasi
                    </h3>
                    <p class="text-stone-600 text-sm leading-relaxed">
                        Fokus kepada penyelesaian yang dibangunkan melalui perkongsian kepakaran dan kolaborasi strategik.
                    </p>
                </div>

                <div class="lg:col-span-2">
                    <div class="flex flex-col bg-white border border-stone-200/80 p-7 rounded-3xl shadow-sm hover:shadow-md transition duration-300">
                        <div class="w-11 h-11 bg-blue-50 text-blue-700 rounded-2xl flex items-center justify-center mb-5 font-black text-base">
                            03
                        </div>
                        <h4 class="text-lg font-bold text-stone-900 mb-2">Inovasi Kerjasama dan Inovasi Terbuka</h4>
                        <p class="text-stone-600 text-sm leading-relaxed mb-5 text-justify">
                            Mewujudkan kolaborasi strategik dengan Kementerian dan Agensi untuk memanfaatkan kepakaran, teknologi serta idea bagi menghasilkan penyelesaian berimpak tinggi kepada sektor awam.
                        </p>
                        <div class="mt-auto bg-indigo-50/60 border border-indigo-100 rounded-2xl p-4">
                            <span class="block text-[11px] font-black text-blue-700 uppercase tracking-wider mb-1">Contoh</span>
                            <p class="text-sm text-stone-700 leading-relaxed text-justify">
                                Program inovasi rentas Kementerian dan Agensi seperti KIK Hibrid.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

    </main>

    <x-footer />
</div>
