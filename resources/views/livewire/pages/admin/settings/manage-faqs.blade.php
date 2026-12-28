<?php

use App\Models\Faq;
use function Livewire\Volt\{layout, state, with};

layout('layouts.app');

state([
    'showModal' => false,
    'editing' => null,
    'question' => '',
    'answer' => '',
    'category' => '',
    'sort_order' => 1,
    'is_active' => true,
]);

with([
    'faqs' => fn() => Faq::orderBy('sort_order')->orderBy('id')->get(),
]);

$openCreateModal = function () {
    $this->reset(['editing', 'question', 'answer', 'category', 'sort_order', 'is_active']);
    $this->sort_order = (Faq::max('sort_order') ?? 0) + 1;
    $this->is_active = true;
    $this->showModal = true;
};

$edit = function (Faq $faq) {
    $this->editing = $faq->id;
    $this->question = $faq->question;
    $this->answer = $faq->answer;
    $this->category = $faq->category ?? '';
    $this->sort_order = $faq->sort_order;
    $this->is_active = (bool) $faq->is_active;
    $this->showModal = true;
};

$save = function () {
    $this->validate([
        'question' => 'required|string|max:255',
        'answer' => 'required|string',
        'category' => 'nullable|string|max:100',
        'sort_order' => 'required|integer|min:1',
        'is_active' => 'boolean',
    ]);

    $payload = [
        'question' => $this->question,
        'answer' => $this->answer,
        'category' => $this->category ?: null,
        'sort_order' => $this->sort_order,
        'is_active' => $this->is_active,
    ];

    if ($this->editing) {
        Faq::findOrFail($this->editing)->update($payload);
        session()->flash('message', 'FAQ berjaya dikemaskini!');
    } else {
        Faq::create($payload);
        session()->flash('message', 'FAQ berjaya disimpan!');
    }

    $this->reset(['editing', 'question', 'answer', 'category', 'sort_order', 'is_active']);
    $this->showModal = false;
};

$delete = function (Faq $faq) {
    $faq->delete();
    session()->flash('message', 'FAQ berjaya dipadam!');
};

$toggleStatus = function (Faq $faq) {
    $faq->update(['is_active' => !$faq->is_active]);
};

$moveUp = function (Faq $faq) {
    $previous = Faq::where('sort_order', '<', $faq->sort_order)
        ->orderBy('sort_order', 'desc')
        ->first();

    if ($previous) {
        $temp = $faq->sort_order;
        $faq->update(['sort_order' => $previous->sort_order]);
        $previous->update(['sort_order' => $temp]);
    }
};

$moveDown = function (Faq $faq) {
    $next = Faq::where('sort_order', '>', $faq->sort_order)
        ->orderBy('sort_order', 'asc')
        ->first();

    if ($next) {
        $temp = $faq->sort_order;
        $faq->update(['sort_order' => $next->sort_order]);
        $next->update(['sort_order' => $temp]);
    }
};
?>

<div class="p-6">
    <div class="flex justify-between items-center mb-8">
        <div>
            <h2 class="text-2xl font-black text-gray-900">Senarai FAQ</h2>
            <p class="text-sm text-gray-500">Urus soalan lazim (FAQ) dan paparan di laman web.</p>
        </div>
        <button wire:click="openCreateModal" class="flex items-center px-5 py-2.5 bg-blue-600 text-white rounded-xl font-bold hover:bg-blue-700 transition shadow-lg shadow-blue-100">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
            </svg>
            Tambah FAQ
        </button>
    </div>

    @if (session()->has('message'))
        <div class="mb-4 p-4 bg-green-50 text-green-700 rounded-xl border border-green-100 font-bold">
            {{ session('message') }}
        </div>
    @endif

    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <table class="w-full text-left">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr>
                    <th class="px-6 py-4 text-xs font-black text-gray-400 uppercase tracking-widest">Susunan</th>
                    <th class="px-6 py-4 text-xs font-black text-gray-400 uppercase tracking-widest">Soalan</th>
                    <th class="px-6 py-4 text-xs font-black text-gray-400 uppercase tracking-widest">Kategori</th>
                    <th class="px-6 py-4 text-xs font-black text-gray-400 uppercase tracking-widest">Status</th>
                    <th class="px-6 py-4 text-xs font-black text-gray-400 uppercase tracking-widest text-right">Tindakan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse($faqs as $faq)
                    <tr class="hover:bg-gray-50/50 transition">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center gap-2">
                                <span class="text-sm font-bold text-gray-500 w-6">#{{ $faq->sort_order }}</span>
                                <div class="flex flex-col">
                                    <button
                                        wire:click="moveUp({{ $faq->id }})"
                                        class="text-gray-400 hover:text-blue-600 disabled:opacity-20 transition-colors"
                                        title="Naik ke atas"
                                        @disabled($loop->first)
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7" />
                                        </svg>
                                    </button>
                                    <button
                                        wire:click="moveDown({{ $faq->id }})"
                                        class="text-gray-400 hover:text-blue-600 disabled:opacity-20 transition-colors"
                                        title="Turun ke bawah"
                                        @disabled($loop->last)
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="font-bold text-gray-900">{{ $faq->question }}</div>
                            <div class="text-xs text-gray-500 line-clamp-1 mt-0.5">{{ $faq->answer }}</div>
                        </td>
                        <td class="px-6 py-4">
                            @if($faq->category)
                                <span class="px-3 py-1 bg-blue-50 text-blue-600 rounded-full text-xs font-bold">
                                    {{ $faq->category }}
                                </span>
                            @else
                                <span class="text-xs text-gray-400 italic">Umum</span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <button
                                wire:click="toggleStatus({{ $faq->id }})"
                                class="px-3 py-1 rounded-full text-xs font-bold transition {{ $faq->is_active ? 'bg-green-50 text-green-700 hover:bg-green-100' : 'bg-gray-100 text-gray-500 hover:bg-gray-200' }}"
                            >
                                {{ $faq->is_active ? 'Aktif' : 'Tidak Aktif' }}
                            </button>
                        </td>
                        <td class="px-6 py-4 text-right whitespace-nowrap">
                            <div class="flex justify-end gap-3">
                                <button wire:click="edit({{ $faq->id }})"
                                    class="p-2 text-gray-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-colors"
                                    title="Edit FAQ">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                    </svg>
                                </button>

                                <button wire:click="delete({{ $faq->id }})"
                                    wire:confirm="Adakah anda pasti mahu memadam FAQ ini?"
                                    class="p-2 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors"
                                    title="Padam FAQ">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                    </svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center text-gray-400 italic">Tiada FAQ ditemui. Sila tambah FAQ baru.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($showModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" wire:click="$set('showModal', false)"></div>

                <div class="inline-block align-bottom bg-white rounded-[2.5rem] text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full border-4 border-white">
                    <h3 class="text-xl font-black text-gray-900 mb-6 my-8 mx-8">
                        {{ $editing ? 'Kemaskini FAQ' : 'Tambah FAQ Baru' }}
                    </h3>

                    <form wire:submit.prevent="save" class="space-y-6 max-h-[80vh] overflow-y-auto px-8 pb-10">
                        <section class="space-y-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-500 mb-1">Soalan</label>
                                <input type="text" wire:model="question" class="w-full rounded-xl border-gray-200 focus:border-blue-500 focus:ring-blue-500" placeholder="Contoh: Bagaimana cara untuk mendaftar?">
                                @error('question') <span class="text-xs text-red-500 mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-500 mb-1">Jawapan</label>
                                <textarea wire:model="answer" rows="5" class="w-full rounded-xl border-gray-200 focus:border-blue-500 focus:ring-blue-500" placeholder="Masukkan jawapan lengkap di sini..."></textarea>
                                <p class="text-[11px] text-gray-400 mt-1">
                                    Tip pautan: Gunakan format <code class="bg-gray-100 px-1 rounded">[Teks Pautan](/pitch)</code> atau <code class="bg-gray-100 px-1 rounded">[Teks Pautan](route:pitch)</code>.
                                </p>
                                @error('answer') <span class="text-xs text-red-500 mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-gray-500 mb-1">Kategori (Pilihan)</label>
                                    <input type="text" wire:model="category" class="w-full rounded-xl border-gray-200 focus:border-blue-500 focus:ring-blue-500" placeholder="Contoh: Pendaftaran, Hadiah">
                                    @error('category') <span class="text-xs text-red-500 mt-1 block">{{ $message }}</span> @enderror
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-gray-500 mb-1">Turutan Paparan</label>
                                    <input type="number" wire:model="sort_order" min="1" class="w-full rounded-xl border-gray-200 focus:border-blue-500 focus:ring-blue-500">
                                    @error('sort_order') <span class="text-xs text-red-500 mt-1 block">{{ $message }}</span> @enderror
                                </div>
                            </div>

                            <div class="pt-2">
                                <label class="inline-flex items-center cursor-pointer">
                                    <input type="checkbox" wire:model="is_active" class="rounded border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500">
                                    <span class="ml-2 text-sm font-bold text-gray-700">Aktifkan paparan FAQ ini</span>
                                </label>
                            </div>
                        </section>

                        <div class="pt-6 border-t flex gap-3 sticky bottom-0 bg-white">
                            <button type="submit" class="flex-1 bg-blue-600 text-white py-4 rounded-2xl font-black uppercase tracking-widest hover:bg-blue-700 transition shadow-xl shadow-blue-200">
                                {{ $editing ? 'Simpan Perubahan' : 'Tambah FAQ Baru' }}
                            </button>
                            <button type="button" wire:click="$set('showModal', false)" class="px-8 bg-gray-100 text-gray-500 py-4 rounded-2xl font-bold hover:bg-gray-200 transition">
                                Batal
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
