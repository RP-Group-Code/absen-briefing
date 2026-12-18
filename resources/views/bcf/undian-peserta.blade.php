<section id="peserta" class="undi-card undi-section mt-3">
    @if (session()->has('peserta_deleted'))
        <div role="status" class="alert alert-success">{{ session('peserta_deleted') }} telah dihapus dari daftar undian.</div>
    @endif
    <div class="undi-card-head d-flex align-items-center justify-content-between gap-2 flex-wrap">
        <h2 class="mb-0">Daftar Peserta <span class="undi-count">{{ $peserta->total() }}</span></h2>
        <button type="button" class="undi-btn undi-btn-primary" data-bs-toggle="modal" data-bs-target="#pesertaForm">
            <i class="fa-solid fa-user-plus me-1"></i> Tambah atau impor peserta
        </button>
    </div>

    <form class="undi-filter" method="GET" action="{{ route('bcf.undian.index') }}#peserta">
        @foreach (['hadiah_page', 'pemenang_page'] as $page)
            @if (request()->has($page))
                <input type="hidden" name="{{ $page }}" value="{{ request()->integer($page) }}">
            @endif
        @endforeach
        <input type="search" class="undi-input" name="peserta_search" maxlength="150"
            value="{{ request()->string('peserta_search') }}" aria-label="Cari peserta"
            placeholder="Cari nama, PN, unit kerja, atau jabatan">
        <label class="d-flex align-items-center gap-2 text-nowrap small">
            Baris per halaman
            <select name="peserta_per_page" class="undi-select" onchange="this.form.requestSubmit()">
                @foreach ([10, 25, 50, 100] as $size)
                    <option @selected($peserta->perPage() === $size)>{{ $size }}</option>
                @endforeach
            </select>
        </label>
        <button class="undi-btn undi-btn-light" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Cari</button>
        @if (request()->filled('peserta_search'))
            <a class="undi-btn" href="{{ route('bcf.undian.index', request()->only('peserta_per_page', 'hadiah_page', 'pemenang_page')) }}#peserta">Reset</a>
        @endif
    </form>

    <div class="undi-table-wrap">
        <table class="undi-table" aria-label="Daftar peserta undian">
            <thead>
                <tr><th>No.</th><th>Nama</th><th>PN</th><th>Unit Kerja</th><th>Jabatan</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                @forelse ($peserta as $row)
                    <tr>
                        <td class="participant-no">{{ $peserta->firstItem() + $loop->index }}</td>
                        <td class="participant-name"><strong>{{ $row->nama }}</strong></td>
                        <td data-label="PN">{{ $row->pn ?: '-' }}</td>
                        <td data-label="Unit kerja">{{ $row->unit_kerja ?: '-' }}</td>
                        <td data-label="Jabatan">{{ $row->jabatan ?: '-' }}</td>
                        <td data-label="Status">{{ $row->status ?: '-' }}</td>
                        <td>
                            @if ($row->pemenang_exists)
                                <span class="small text-secondary">Tercatat sebagai pemenang</span>
                            @elseif ($manualUndianList->contains('peserta_undi_id', $row->id))
                                <a href="{{ route('bcf.undian.manual') }}">Lihat preset</a>
                            @else
                                <form method="POST" class="undi-delete" data-nama="{{ $row->nama }}" data-pn="{{ $row->pn }}"
                                    action="{{ route('bcf.undian.peserta.destroy', ['peserta' => $row->id] + request()->only('peserta_search', 'peserta_per_page', 'peserta_page', 'hadiah_page', 'pemenang_page')) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="undi-reset-btn text-nowrap" aria-label="Hapus {{ $row->nama }} dari undian">
                                        <i class="fa-solid fa-trash-can me-1"></i> Hapus
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">{{ request()->filled('peserta_search') ? 'Tidak ada peserta yang cocok dengan pencarian.' : 'Belum ada peserta undian.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($peserta->hasPages())
        <div class="undi-pagination">{{ $peserta->fragment('peserta')->onEachSide(1)->links('pagination::bootstrap-5') }}</div>
    @endif
</section>

<div class="modal fade" id="pesertaForm" tabindex="-1" aria-labelledby="pesertaFormTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="pesertaFormTitle">Tambah atau impor peserta</h2>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <form method="POST" action="{{ route('bcf.undian.peserta.store') }}">
                    @csrf
                    <div class="undi-form-grid">
                        <div>
                            <label class="undi-label">Nama Peserta</label>
                            <input class="undi-input" name="nama" required>
                        </div>
                        <div>
                            <label class="undi-label">PN</label>
                            <input class="undi-input" name="pn">
                        </div>
                        <div>
                            <label class="undi-label">Unit Kerja</label>
                            <input class="undi-input" name="unit_kerja">
                        </div>
                        <div>
                            <label class="undi-label">Jabatan</label>
                            <input class="undi-input" name="jabatan" required>
                        </div>
                        <div>
                            <label class="undi-label">Status</label>
                            <select class="undi-select" name="status">
                                <option value="Belum Menang" selected>Belum Menang</option>
                                <option value="Menang">Menang</option>
                            </select>
                        </div>
                    </div>
                    <div class="undi-actions">
                        <button class="undi-btn undi-btn-primary" type="submit"><i class="fa-solid fa-user-plus"></i> Simpan Peserta</button>
                    </div>
                </form>

                <form method="POST" action="{{ route('bcf.undian.peserta.import') }}" enctype="multipart/form-data">
                    @csrf
                    @include('bcf.import-fields', ['jenis' => 'peserta'])
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.querySelectorAll('.undi-delete').forEach(form => {
        form.addEventListener('submit', async event => {
            event.preventDefault();
            const { nama, pn } = form.dataset;
            const message = nama + (pn ? ' (PN ' + pn + ')' : '') + ' akan dihapus dari undian. Data registrasi tetap tersimpan.';
            const confirmed = window.Swal
                ? (await Swal.fire({
                    title: 'Hapus peserta undian?',
                    text: message,
                    icon: 'warning',
                    showCancelButton: true,
                    focusCancel: true,
                    confirmButtonColor: '#ce2027',
                    confirmButtonText: 'Ya, hapus',
                    cancelButtonText: 'Batal'
                })).isConfirmed
                : window.confirm(message);

            if (!confirmed) return;
            const confirmation = document.createElement('input');
            confirmation.type = 'hidden';
            confirmation.name = 'confirmed';
            confirmation.value = '1';
            form.append(confirmation);
            form.submit();
        });
    });
</script>
@endpush
