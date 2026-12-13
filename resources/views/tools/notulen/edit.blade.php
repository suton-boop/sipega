<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-amber-500 text-white">07. TOOLS DIGITAL &bull; EDIT NOTULEN</span>
                <h2 class="font-black text-2xl text-sipega-navy mt-1 tracking-tight">Edit Notulen: {{ $note->title }}</h2>
            </div>
            <a href="{{ route('tools.notulen.show', $note) }}" class="px-4 py-2 bg-white border border-gray-200 rounded-xl text-xs font-black text-sipega-navy hover:bg-gray-50 transition">
                &larr; Kembali ke Detail
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('tools.notulen.update', $note) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                @include('tools.notulen.partials.form')
            </form>
        </div>
    </div>
</x-app-layout>
