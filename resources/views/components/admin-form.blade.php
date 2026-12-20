@props(['action', 'title', 'method' => 'POST', 'backRoute' => null, 'simpanLagi' => false, 'labelSimpan' => 'Simpan'])

<div class="max-w-4xl mx-auto">
    <div class="flex items-center gap-3 mb-5">
        @if($backRoute)
            <a href="{{ $backRoute }}" class="btn-icon" title="Kembali">
                <i data-lucide="arrow-left"></i>
            </a>
        @endif
        <h2 class="page-title">{{ $title }}</h2>
    </div>

    <form action="{{ $action }}" method="POST" enctype="multipart/form-data">
        @csrf
        @if(in_array(strtoupper($method), ['PUT', 'PATCH', 'DELETE']))
            @method($method)
        @endif

        <div class="card overflow-hidden">
            <div class="p-5 sm:p-6 space-y-6">
                {{ $slot }}
            </div>

            <div class="px-5 sm:px-6 py-4 bg-slate-50 border-t border-slate-200 flex flex-wrap justify-end gap-2">
                @if($backRoute)
                    <a href="{{ $backRoute }}" class="btn-light">Batal</a>
                @endif
                @if($simpanLagi)
                    <button type="submit" name="simpan_lagi" value="1" class="btn-light">Simpan &amp; catat lagi</button>
                @endif
                <button type="submit" class="btn-primary"><i data-lucide="check"></i> {{ $labelSimpan }}</button>
            </div>
        </div>
    </form>
</div>
