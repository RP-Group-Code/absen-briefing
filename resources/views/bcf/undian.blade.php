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
        @include('bcf.undian-nav')
        @include('bcf.undian-pemenang')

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
                                @include('bcf.import-fields', ['jenis' => 'hadiah'])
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
            </div>
        </div>
        @include('bcf.undian-peserta')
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
        })();
    </script>
@endpush
