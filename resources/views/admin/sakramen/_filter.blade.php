{{-- Filter daftar sakramen: pencarian + sumber data. Variabel: $route, $placeholder. --}}
<form action="{{ route($route) }}" method="GET" class="flex flex-col lg:flex-row lg:items-end gap-3">
    <div class="flex-1">
        <label class="label" for="cari">Cari</label>
        <input type="search" id="cari" name="search" value="{{ request('search') }}" placeholder="{{ $placeholder }}" class="input">
    </div>
    <div class="lg:w-56">
        <label class="label" for="sumber">Tampilkan</label>
        <select id="sumber" name="sumber" class="input" onchange="this.form.submit()">
            <option value="">Semua catatan</option>
            <option value="historis" @selected(request('sumber') === 'historis')>Data lama</option>
            <option value="lengkapi" @selected(request('sumber') === 'lengkapi')>Data lama tanpa akta</option>
        </select>
    </div>
    <button type="submit" class="btn-light"><i data-lucide="search"></i> Cari</button>
</form>
