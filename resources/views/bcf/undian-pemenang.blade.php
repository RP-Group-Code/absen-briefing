<section id="pemenang" class="undi-card undi-section mb-3">
    <div class="undi-card-head">
        <h2>Daftar Pemenang <span class="undi-count">{{ $pemenang->total() }}</span></h2>
        <p>Untuk mengundi ulang hadiah, batalkan kemenangan dengan kata sandi akun Anda.</p>
    </div>
    <form class="undi-filter" method="GET" action="{{ route('bcf.undian.index') }}#pemenang">
        @foreach (request()->only('peserta_page', 'peserta_per_page', 'peserta_search', 'hadiah_page') as $key => $value)
            <input type="hidden" name="{{ $key }}" value="{{ request()->string($key) }}">
        @endforeach
        <input type="search" class="undi-input" name="pemenang_search" maxlength="150"
            value="{{ request()->string('pemenang_search') }}" aria-label="Cari pemenang"
            placeholder="Cari nama, PN, unit kerja, hadiah, kategori, atau nomor undian">
        <label class="d-flex align-items-center gap-2 text-nowrap small">
            Baris per halaman
            <select name="pemenang_per_page" class="undi-select" onchange="this.form.requestSubmit()">
                @foreach ([10, 25, 50, 100] as $size)
                    <option @selected($pemenang->perPage() === $size)>{{ $size }}</option>
                @endforeach
            </select>
        </label>
        <button class="undi-btn undi-btn-light" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Cari</button>
        @if (request()->filled('pemenang_search'))
            <a class="undi-btn" href="{{ request()->fullUrlWithoutQuery(['pemenang_search', 'pemenang_page']) }}#pemenang">Reset</a>
        @endif
    </form>
    <div class="undi-table-wrap">
        <table class="undi-table" aria-label="Daftar pemenang undian">
            <thead>
                <tr><th>Undian</th><th>Pemenang</th><th>PN</th><th>Unit kerja</th><th>Hadiah</th><th>Waktu</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                @forelse ($pemenang as $row)
                    <tr>
                        <td class="participant-no">#{{ $row->undian_ke }}</td>
                        <td class="participant-name"><strong>{{ $row->peserta?->nama }}</strong></td>
                        <td data-label="PN">{{ $row->peserta?->pn ?: '-' }}</td>
                        <td data-label="Unit kerja">{{ $row->peserta?->unit_kerja ?: '-' }}</td>
                        <td data-label="Hadiah"><strong>{{ $row->hadiah?->nama_hadiah }}</strong>
                            <small class="text-secondary">{{ $row->hadiah?->kategori }}</small></td>
                        <td data-label="Waktu">{{ $row->won_at?->format('d M Y H:i') }}</td>
                        <td>
                            <button type="button" class="undi-reset-btn text-nowrap" data-winner-id="{{ $row->id }}"
                                data-detail="Undian #{{ $row->undian_ke }} — {{ $row->peserta?->nama }} (PN {{ $row->peserta?->pn ?: '-' }}) • {{ $row->hadiah?->nama_hadiah }}"
                                aria-label="Batalkan kemenangan {{ $row->peserta?->nama }}">
                                <i class="fa-solid fa-rotate-left me-1"></i> Batalkan kemenangan
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">{{ request()->filled('pemenang_search') ? 'Tidak ada pemenang yang cocok dengan pencarian.' : 'Belum ada pemenang.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($pemenang->hasPages())
        <div class="undi-pagination">{{ $pemenang->fragment('pemenang')->onEachSide(1)->links('pagination::bootstrap-5') }}</div>
    @endif
</section>

@push('scripts')
    @include('bcf.undian-reject')
    <script>
        document.querySelectorAll('[data-winner-id]').forEach(button => {
            button.addEventListener('click', () => confirmWinnerRemoval([Number(button.dataset.winnerId)], button.dataset.detail));
        });
    </script>
@endpush
