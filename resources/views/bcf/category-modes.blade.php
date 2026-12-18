<section class="bg-white border rounded-4 mt-4 p-3 p-md-4" id="pengaturan-undian">
    <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
        <h2 class="h5 fw-bold m-0">Mode undian per kategori</h2>
        <a class="small fw-semibold" href="{{ route('bcf.undian.index') }}#hadiah">Kelola hadiah</a>
    </div>
    <p class="small mt-2 mb-3">Pilih cara mengundi setiap kategori. Mode seluruh kategori membagikan semua stok aktif yang tersisa kepada peserta berbeda dalam satu undian.</p>
    @if (session('modes_saved'))
        <div class="alert alert-success" role="status">Pengaturan tersimpan. Muat ulang layar undian live yang sudah terbuka.</div>
    @endif
    @if (!$canSaveModes)
        <div class="alert alert-warning mb-0">Pengaturan belum tersedia. Jalankan migrasi database untuk mengaktifkannya.</div>
    @elseif ($categoryModes->isEmpty())
        <p class="mb-0 text-secondary">Tambahkan hadiah dengan nama kategori di dashboard untuk mulai mengatur undian.</p>
    @else
        <form method="POST" action="{{ route('bcf.undian.categories.update') }}">
            @csrf
            @method('PUT')
            @if (request()->routeIs('bcf.undian.settings'))
                <input type="hidden" name="source" value="settings">
            @endif
            @foreach ($categoryModes as $key => $category)
                <div class="row align-items-center border-top py-2 gx-3 gy-1 mx-0">
                    <label class="col-md-6 px-0 text-break" for="mode-{{ $loop->index }}">
                        <strong>{{ $category['name'] }}</strong>
                        <span class="small text-secondary ms-2">{{ $category['stock'] }} hadiah tersedia</span>
                    </label>
                    <div class="col-md-6 px-0">
                        <input type="hidden" name="categories[{{ $loop->index }}][kategori]" value="{{ $key }}">
                        <select id="mode-{{ $loop->index }}" name="categories[{{ $loop->index }}][mode]" class="form-select admin-input">
                            @foreach (\App\Models\UndianCategoryMode::LABELS as $mode => $label)
                                <option value="{{ $mode }}" @selected($category['mode'] === $mode)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            @endforeach
            <div class="d-flex flex-wrap justify-content-between gap-2 align-items-center mt-3">
                <small class="text-secondary">Hadiah tanpa kategori diundi satu per satu.</small>
                <button class="undi-btn undi-btn-primary" type="submit">Simpan pengaturan undian</button>
            </div>
        </form>
    @endif
</section>
