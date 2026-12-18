@extends('layouts.hut')

@section('title', 'Undian HUT ke-131 BRI')
@section('description', 'Portal undian HUT ke-131 BRI BO Sriwijaya.')

@push('styles')
    <style>{!! file_get_contents(resource_path('css/undian.css')) !!}</style>
@endpush

@section('content')
    <main class="undi-shell">
        @include('bcf.header', ['heading' => 'Undian HUT ke-131 BRI'])
        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif
        <section id="dashboard" class="undi-grid" aria-label="Ringkasan undian">
            @foreach ([
                ['total_peserta', 'Total peserta', 'users'],
                ['peserta_aktif', 'Belum menang', 'ticket'],
                ['total_hadiah', 'Total hadiah', 'gift'],
                ['sisa_hadiah', 'Sisa hadiah', 'box-open'],
                ['total_pemenang', 'Pemenang', 'trophy'],
            ] as [$key, $label, $icon])
                <article class="undi-stat">
                    <i class="fa-solid fa-{{ $icon }}" aria-hidden="true"></i>
                    <small>{{ $label }}</small>
                    <strong>{{ $dashboard[$key] }}</strong>
                </article>
            @endforeach
        </section>
        <nav class="undi-nav" aria-label="Bagian dashboard">
            <a href="#hadiah">Hadiah</a>
            <a href="#peserta">Peserta</a>
            <a href="#pemenang">Pemenang</a>
            <a href="#rekap">Rekap</a>
            <a href="#manual-undian">Undian manual</a>
        </nav>
        <div class="undi-content">
            <div class="undi-stack">
                <section id="hadiah" class="undi-card undi-section">
                    <div class="undi-card-head">
                        <h2>Hadiah</h2>
                        <p>Tambahkan hadiah atau impor stok dari Excel atau CSV.</p>
                    </div>
                    <div class="undi-card-body">
                        <div class="undi-form-grid">
                            <form class="full" method="POST" action="{{ route('bcf.undian.hadiah.store') }}">
                                @csrf
                                <div class="undi-form-grid">
                                    <div>
                                        <label class="undi-label">No Urut</label>
                                        <input class="undi-input" type="number" min="1" name="no_urut">
                                    </div>
                                    <div>
                                        <label class="undi-label">Nama Hadiah</label>
                                        <input class="undi-input" name="nama_hadiah" required>
                                    </div>
                                    <div>
                                        <label class="undi-label">Kategori</label>
                                        <input class="undi-input" name="kategori">
                                    </div>
                                    <div>
                                        <label class="undi-label">Jumlah</label>
                                        <input class="undi-input" type="number" min="1" name="stock_total" value="1" required>
                                    </div>
                                    <div class="full">
                                        <label class="undi-label">Deskripsi</label>
                                        <textarea class="undi-textarea" name="deskripsi"></textarea>
                                    </div>
                                </div>
                                <div class="undi-actions">
                                    <button class="undi-btn undi-btn-primary" type="submit"><i class="fa-solid fa-plus"></i> Simpan Hadiah</button>
                                </div>
                            </form>

                            <form class="full" method="POST" action="{{ route('bcf.undian.hadiah.import') }}" enctype="multipart/form-data">
                                @csrf
                                <label class="undi-label">Import Hadiah dari Excel</label>
                                <input class="undi-input" type="file" name="file" accept=".xlsx,.xls,.csv" required>
                                <p class="undi-help">Header yang didukung: <code>no_urut/no urut</code>, <code>nama_hadiah/hadiah</code>, <code>kategori</code>, <code>qty/jumlah</code>, <code>deskripsi</code>, <code>harga</code>.</p>
                                <div class="undi-actions">
                                    <button class="undi-btn undi-btn-light" type="submit"><i class="fa-solid fa-file-arrow-up"></i> Import Hadiah</button>
                                </div>
                            </form>
                        </div>

                        <div class="undi-table-wrap" style="margin-top:18px;">
                            <table class="undi-table">
                                <thead>
                                    <tr><th>No Urut</th><th>Hadiah</th><th>Kategori</th><th>Stok</th><th>Status</th></tr>
                                </thead>
                                <tbody>
                                    @forelse ($hadiah as $row)
                                        <tr>
                                            <td>{{ $row->no_urut ?: '-' }}</td>
                                            <td><strong>{{ $row->nama_hadiah }}</strong><br><span style="color:var(--undi-muted)">{{ $row->deskripsi ?: '-' }}</span></td>
                                            <td>{{ $row->kategori ?: '-' }}</td>
                                            <td>{{ $row->stock_sisa }}/{{ $row->stock_total }}</td>
                                            <td>{{ $row->status ? 'Aktif' : 'Nonaktif' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5">Belum ada hadiah.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        @if ($hadiah->hasPages())
                            <div class="undi-pagination">{{ $hadiah->fragment('hadiah')->links('pagination::bootstrap-5') }}</div>
                        @endif
                    </div>
                </section>

                <section id="peserta" class="undi-card undi-section">
                    <div class="undi-card-head">
                        <h2>Peserta</h2>
                        <p>Tambahkan peserta atau impor daftar dari Excel atau CSV.</p>
                    </div>
                    <div class="undi-card-body">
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
                                    <input class="undi-input" name="jabatan">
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

                        <form method="POST" action="{{ route('bcf.undian.peserta.import') }}" enctype="multipart/form-data" style="margin-top:18px;">
                            @csrf
                            <label class="undi-label">Import Peserta dari Excel</label>
                            <input class="undi-input" type="file" name="file" accept=".xlsx,.xls,.csv" required>
                            <p class="undi-help">Header yang didukung: <code>nama</code>, <code>pn</code>, <code>unit_kerja/uker</code>, <code>jabatan</code>, <code>status</code>.</p>
                            <div class="undi-actions">
                                <button class="undi-btn undi-btn-light" type="submit"><i class="fa-solid fa-file-arrow-up"></i> Import Peserta</button>
                            </div>
                        </form>

                        <div class="undi-table-wrap" style="margin-top:18px;">
                            <table class="undi-table">
                                <thead>
                                    <tr><th>Nama</th><th>PN</th><th>Unit Kerja</th><th>Jabatan</th><th>Status</th></tr>
                                </thead>
                                <tbody>
                                    @forelse ($peserta as $row)
                                        <tr>
                                            <td><strong>{{ $row->nama }}</strong></td>
                                            <td>{{ $row->pn ?: '-' }}</td>
                                            <td>{{ $row->unit_kerja ?: '-' }}</td>
                                            <td>{{ $row->jabatan ?: '-' }}</td>
                                            <td>{{ $row->status ?: '-' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5">Belum ada peserta.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        @if ($peserta->hasPages())
                            <div class="undi-pagination">{{ $peserta->fragment('peserta')->links('pagination::bootstrap-5') }}</div>
                        @endif
                    </div>
                </section>
            </div>

            <div class="undi-stack">
                <section id="undian" class="undi-winner-stage">
                    @php $winner = session('undian_winner'); @endphp
                    <small style="display:block;color:rgba(255,255,255,.72);font-weight:800;letter-spacing:.08em;text-transform:uppercase;">Pemenang terakhir</small>
                    <div class="undi-winner-name">{{ $winner['peserta'] ?? $recentWinner?->peserta?->nama ?? 'Belum ada pemenang' }}</div>
                    <p style="margin-bottom:12px;">{{ $winner['hadiah'] ?? $recentWinner?->hadiah?->nama_hadiah ?? 'Silakan mulai undian pertama.' }}</p>
                    @if ($round = $winner['undian_ke'] ?? $recentWinner?->undian_ke)
                        <div class="undi-badge"><i class="fa-solid fa-ticket"></i> Undian ke-{{ $round }}</div>
                    @endif
                </section>

                <section id="pemenang" class="undi-card undi-section">
                    <div class="undi-card-head">
                        <h2>Pemenang</h2>
                        <p>Rekap data pemenang beserta hadiah yang didapatkan.</p>
                    </div>
                    <div class="undi-card-body">
                        <div class="undi-table-wrap">
                            <table class="undi-table">
                                <thead>
                                    <tr><th>Undian</th><th>Peserta</th><th>Hadiah</th><th>Waktu</th></tr>
                                </thead>
                                <tbody>
                                    @forelse ($pemenang as $row)
                                        <tr>
                                            <td>#{{ $row->undian_ke }}</td>
                                            <td><strong>{{ $row->peserta?->nama }}</strong><br><span style="color:var(--undi-muted)">{{ $row->peserta?->pn ?: '-' }}</span></td>
                                            <td><strong>{{ $row->hadiah?->nama_hadiah }}</strong><br><span style="color:var(--undi-muted)">{{ $row->hadiah?->kategori ?: '-' }}</span></td>
                                            <td>{{ optional($row->won_at)->format('d M Y H:i') }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4">Belum ada data pemenang.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        @if ($pemenang->hasPages())
                            <div class="undi-pagination">{{ $pemenang->fragment('pemenang')->links('pagination::bootstrap-5') }}</div>
                        @endif
                    </div>
                </section>

                <section id="rekap" class="undi-card undi-section">
                    <div class="undi-card-head">
                        <h2>Rekap</h2>
                        <p>Unduh daftar pemenang dan hadiah.</p>
                    </div>
                    <div class="undi-card-body">
                        <div class="undi-actions">
                            <a href="{{ route('bcf.undian.rekap.export') }}" class="undi-btn undi-btn-primary"><i class="fa-solid fa-file-excel"></i> Export Rekap Excel</a>
                        </div>
                        <p class="undi-help">Export berisi data undian ke-, nama peserta, PN, unit kerja, hadiah, kategori hadiah, waktu menang, dan catatan.</p>
                    </div>
                </section>

                <section id="manual-undian" class="undi-card undi-section">
                    <div class="undi-card-head">
                        <h2>Manual Undian (Preset)</h2>
                        <p>Tentukan pemenang secara manual untuk Hadiah Besar dan Grand Prize.</p>
                    </div>
                    <div class="undi-card-body">
                        <form method="POST" action="{{ route('bcf.undian.manual.store') }}">
                            @csrf
                            <div class="undi-form-grid">
                                <div class="full">
                                    <label class="undi-label">Pilih Peserta</label>
                                    <select class="undi-select select2-manual" name="peserta_undi_id" required>
                                        <option value="">-- Pilih Peserta --</option>
                                        @foreach ($pesertaEligible as $row)
                                            <option value="{{ $row->id }}">
                                                {{ $row->nama }} (PN: {{ $row->pn ?: '-' }} | {{ $row->jabatan ?: '-' }} | {{ $row->unit_kerja ?: '-' }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="full">
                                    <label class="undi-label">Pilih Hadiah (Hadiah Besar & Grand Prize)</label>
                                    <select class="undi-select select2-manual" name="hadiah_undi_id" required>
                                        <option value="">-- Pilih Hadiah --</option>
                                        @foreach ($hadiahEligible as $row)
                                            @php
                                                $presetCount = $manualUndianList->where('hadiah_undi_id', $row->id)->count();
                                                $isDisabled = $presetCount >= $row->stock_sisa;
                                            @endphp
                                            <option value="{{ $row->id }}" {{ $isDisabled ? 'disabled' : '' }}>
                                                {{ $row->nama_hadiah }} [{{ $row->kategori }}] (Stok: {{ $row->stock_sisa }}/{{ $row->stock_total }}){{ $isDisabled ? ' — [Sudah Di-preset]' : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="undi-actions">
                                <button class="undi-btn undi-btn-primary" type="submit">
                                    <i class="fa-solid fa-user-gear"></i> Simpan Preset Pemenang
                                </button>
                            </div>
                        </form>

                        <div class="undi-table-wrap" style="margin-top:22px;">
                            <table class="undi-table">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Nama Peserta</th>
                                        <th>Preset Hadiah</th>
                                        <th>Kategori</th>
                                        <th style="width:100px; text-align:center;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($manualUndianList as $index => $row)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td>
                                                <strong>{{ $row->peserta?->nama ?? 'Peserta Terhapus' }}</strong>
                                                <br>
                                                <span style="color:var(--undi-muted)">PN: {{ $row->peserta?->pn ?: '-' }} | Uker: {{ $row->peserta?->unit_kerja ?: '-' }}</span>
                                            </td>
                                            <td><strong>{{ $row->hadiah?->nama_hadiah ?? 'Hadiah Terhapus' }}</strong></td>
                                            <td>
                                                <span class="undi-badge" style="background:rgba(93, 201, 234, .12); color:var(--undi-navy); border: 1px solid rgba(93, 201, 234, .25); padding: 4px 10px;">
                                                    {{ $row->hadiah?->kategori ?? '-' }}
                                                </span>
                                            </td>
                                            <td style="text-align:center; vertical-align:middle;">
                                                <form action="{{ route('bcf.undian.manual.destroy', $row->id) }}" method="POST" class="d-inline manual-delete-form">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn-rem-row" title="Batalkan Preset" style="border:none; outline:none; display:inline-flex; align-items:center; justify-content:center; margin:0 auto; padding: 0; cursor: pointer;">
                                                        <i class="fa-solid fa-trash-can"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" style="text-align:center; color:var(--undi-muted);">Belum ada preset manual undian.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>
            </div>
        </div>
        <details class="undi-reset-panel">
            <summary>Reset data undian</summary>
            <p>Setiap reset memerlukan konfirmasi dan kata sandi akun.</p>
            <div class="undi-reset-actions">
                <button type="button" class="undi-reset-btn is-hard" data-reset-scope="all"><i class="fa-solid fa-triangle-exclamation"></i> Reset semua</button>
                <button type="button" class="undi-reset-btn" data-reset-scope="peserta"><i class="fa-solid fa-users"></i> Reset Peserta</button>
                <button type="button" class="undi-reset-btn" data-reset-scope="pemenang"><i class="fa-solid fa-trophy"></i> Reset Pemenang</button>
                <button type="button" class="undi-reset-btn" data-reset-scope="hadiah"><i class="fa-solid fa-gift"></i> Reset Hadiah</button>
            </div>
        </details>
    </main>
@endsection

@push('scripts')
    <script>
        (() => {
            const resetRoute = @json(route('bcf.undian.reset'));
            const csrfToken = @json(csrf_token());

            const requestPasswordAndReset = async (scope, action, label, description) => {
                const passwordResult = await Swal.fire({
                    title: `Verifikasi ${label}`,
                    text: 'Masukkan password login untuk melanjutkan proses reset.',
                    input: 'password',
                    inputLabel: 'Password login',
                    inputPlaceholder: 'Masukkan password',
                    inputAttributes: {
                        autocapitalize: 'off',
                        autocomplete: 'current-password',
                    },
                    showCancelButton: true,
                    confirmButtonText: 'Proses Reset',
                    cancelButtonText: 'Cancel',
                    confirmButtonColor: '#bd2945',
                    reverseButtons: true,
                    preConfirm: (password) => {
                        if (!password) {
                            Swal.showValidationMessage('Password login wajib diisi.');
                        }

                        return password;
                    },
                });

                if (!passwordResult.isConfirmed) {
                    return;
                }

                Swal.fire({
                    title: 'Memproses reset...',
                    text: description,
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    didOpen: () => Swal.showLoading(),
                });

                try {
                    const response = await fetch(resetRoute, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({
                            scope,
                            action,
                            password: passwordResult.value,
                        }),
                    });
                    const data = await response.json().catch(() => ({}));

                    if (!response.ok) {
                        throw new Error(data.message || 'Reset data gagal diproses.');
                    }

                    await Swal.fire({
                        icon: 'success',
                        title: 'Reset Berhasil',
                        text: data.message || 'Data berhasil diproses.',
                        confirmButtonColor: '#0a4ead',
                    });
                    window.location.reload();
                } catch (error) {
                    await Swal.fire({
                        icon: 'error',
                        title: 'Reset Gagal',
                        text: error.message || 'Terjadi kesalahan saat memproses reset.',
                        confirmButtonColor: '#bd2945',
                    });
                }
            };

            const confirmHardReset = async () => {
                const result = await Swal.fire({
                    icon: 'warning',
                    title: 'Apakah Anda yakin reset all data?',
                    text: 'Peserta undian, hadiah undian, dan data pemenang akan dihapus permanen.',
                    showCancelButton: true,
                    confirmButtonText: 'Reset',
                    cancelButtonText: 'Cancel',
                    confirmButtonColor: '#bd2945',
                    reverseButtons: true,
                });

                if (result.isConfirmed) {
                    await requestPasswordAndReset('all', 'wipe', 'Reset semua', 'Menghapus seluruh data undian.');
                }
            };

            const chooseResetType = async (scope) => {
                const config = {
                    peserta: {
                        title: 'Pilih Tipe Reset Peserta',
                        wipe: 'Menghapus seluruh peserta serta pemenang terkait.',
                        status: 'Mengubah status seluruh peserta menjadi Belum Menang.',
                    },
                    hadiah: {
                        title: 'Pilih Tipe Reset Hadiah',
                        wipe: 'Menghapus seluruh hadiah serta pemenang terkait.',
                        status: 'Mengembalikan stok sisa seluruh hadiah ke stok awal.',
                    },
                }[scope];

                const result = await Swal.fire({
                    icon: 'warning',
                    title: config.title,
                    text: 'Pilih tindakan yang ingin dijalankan.',
                    showCancelButton: true,
                    showDenyButton: true,
                    confirmButtonText: 'Wipe Data',
                    denyButtonText: 'Reset Status',
                    cancelButtonText: 'Cancel',
                    confirmButtonColor: '#bd2945',
                    denyButtonColor: '#0a4ead',
                    reverseButtons: true,
                });

                if (result.isConfirmed) {
                    await requestPasswordAndReset(scope, 'wipe', `Wipe Data ${scope}`, config.wipe);
                } else if (result.isDenied) {
                    await requestPasswordAndReset(scope, 'status', `Reset Status ${scope}`, config.status);
                }
            };

            const confirmWinnerReset = async () => {
                const result = await Swal.fire({
                    icon: 'warning',
                    title: 'Pilih Tipe Reset Pemenang',
                    text: 'Wipe Data akan menghapus seluruh isi tabel pemenang.',
                    showCancelButton: true,
                    confirmButtonText: 'Wipe Data',
                    cancelButtonText: 'Cancel',
                    confirmButtonColor: '#bd2945',
                    reverseButtons: true,
                });

                if (result.isConfirmed) {
                    await requestPasswordAndReset('pemenang', 'wipe', 'Wipe Data Pemenang', 'Menghapus seluruh data pemenang.');
                }
            };

            document.querySelectorAll('[data-reset-scope]').forEach((button) => {
                button.addEventListener('click', async () => {
                    const scope = button.dataset.resetScope;

                    if (scope === 'all') {
                        await confirmHardReset();
                    } else if (scope === 'pemenang') {
                        await confirmWinnerReset();
                    } else {
                        await chooseResetType(scope);
                    }
                });
            });

            // Initialize Select2 for manual undian fields
            if (typeof jQuery !== 'undefined' && typeof jQuery.fn.select2 !== 'undefined') {
                jQuery('.select2-manual').select2({
                    dropdownParent: jQuery('#manual-undian'),
                    width: '100%'
                });
            }

            // Confirm delete preset
            document.querySelectorAll('.manual-delete-form').forEach(form => {
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    Swal.fire({
                        title: 'Batalkan Preset?',
                        text: 'Preset pemenang ini akan dibatalkan.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#bd2945',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: 'Ya, Batalkan',
                        cancelButtonText: 'Kembali'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                });
            });
        })();
    </script>
@endpush
