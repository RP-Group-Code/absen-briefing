@extends('layouts.hut')

@section('title', 'Registrasi HUT ke-131 BRI')
@section('description', 'Registrasi peserta HUT ke-131 BRI Branch Office Palembang Sriwijaya.')

@php
    $colorHexMap = [
        'Ungu' => '#8b5cf6',
        'Hitam' => '#172033',
        'Biru Tua' => '#1649a4',
        'Biru Muda' => '#55c7ed',
        'Putih' => '#ffffff',
        'Kuning' => '#f3c94b',
        'Merah' => '#ef6b63',
        'Hijau' => '#5bbf91',
        'Orange' => '#f19a55',
    ];
@endphp

@push('styles')
    <style>
        :root {
            --bcf-blue: var(--bri);
            --bcf-blue-deep: #064497;
            --bcf-cyan: #69c9eb;
            --bcf-ink: #14233b;
            --bcf-muted: #6e7b91;
            --bcf-soft: #f3f7fc;
        }

        html { scroll-behavior: smooth; }
        body {
            background: var(--bcf-soft) !important;
            color: var(--bcf-ink);
            padding-bottom: 0 !important;
        }
        body::before, body::after { display: none !important; }
        .bcf-page { overflow: hidden; background: var(--bcf-soft); }

        .bcf-content { width: min(980px, calc(100% - 32px)); margin: 0 auto; padding: 24px 0 60px; }
        .bcf-section { scroll-margin-top: 24px; margin-bottom: 34px; }
        .bcf-card { background: #fff; border: 1px solid #e1e9f3; border-radius: 18px; box-shadow: 0 12px 35px rgba(18, 59, 108, .07); overflow: hidden; }
        .bcf-card.is-loading { opacity: .55; transition: opacity .2s ease; pointer-events: none; }
        .bcf-card-head { border-top: 5px solid var(--bcf-blue); padding: 26px 28px 20px; }
        .bcf-card-head-with-action { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; }
        .bcf-admin-link { display: inline-flex; align-items: center; gap: 7px; border: 1px solid #b9cfe8; border-radius: 9px; background: #fff; color: var(--bcf-blue-deep); font-size: .76rem; font-weight: 800; padding: 9px 12px; text-decoration: none; white-space: nowrap; }
        .bcf-admin-link:hover { background: #f2f7ff; border-color: var(--bcf-cyan); color: var(--bcf-blue-deep); }
        .bcf-card-head h2 { margin: 0 0 7px; font-size: 1.45rem; font-weight: 800; }
        .bcf-card-head p { margin: 0; color: var(--bcf-muted); }
        .bcf-form-body { padding: 0 28px 28px; }
        .bcf-label { font-weight: 700; font-size: .86rem; margin-bottom: 8px; }
        .bcf-required { color: #dc5c55; }
        .bcf-input, .bcf-select { min-height: 48px; border-radius: 10px; border: 1px solid #d8e2ee; padding: 10px 13px; color: var(--bcf-ink); box-shadow: none !important; }
        .bcf-input:focus, .bcf-select:focus { border-color: var(--bcf-cyan); outline: 3px solid rgba(105, 201, 235, .18); }
        .bcf-picker .select2-container { width: 100% !important; }
        .bcf-picker .select2-container .select2-selection--single { height: 48px !important; background: #fff !important; border: 1px solid #d8e2ee !important; border-radius: 10px !important; padding: 9px 13px !important; }
        .bcf-picker .select2-container .select2-selection__rendered { color: var(--bcf-ink) !important; line-height: 28px !important; padding-left: 0 !important; }
        .bcf-picker .select2-container .select2-selection__placeholder { color: #71819a !important; }
        .bcf-picker .select2-container .select2-selection__arrow { height: 46px !important; right: 10px !important; }
        .bcf-picker .select2-container .select2-selection__arrow b { border-color: #71819a transparent transparent !important; }
        .bcf-picker .select2-container--open .select2-selection--single { border-color: var(--bcf-cyan) !important; }
        .bcf-picker .select2-dropdown { border-color: #d8e2ee !important; box-shadow: 0 12px 24px rgba(18, 59, 108, .12) !important; }
        .bcf-picker .select2-search--dropdown::before { content: 'Ketik nama atau PN peserta'; display: block; color: #71819a; font-size: .76rem; font-weight: 700; margin: 0 0 6px 2px; }
        .bcf-picker .select2-search--dropdown .select2-search__field { background: #fff !important; color: var(--bcf-ink) !important; border: 1px solid #cdd9e8 !important; }
        .bcf-picker .select2-search--dropdown .select2-search__field::placeholder { color: #8a98ab !important; }
        .bcf-picker .select2-results__option { padding: 10px 13px; }
        .bcf-picker-mode { display: flex; justify-content: flex-end; margin-top: 10px; }
        .bcf-manual-toggle { display: inline-flex; align-items: center; border: 1px solid #8dd5ed; border-radius: 8px; background: #fff; color: var(--bcf-blue-deep); font-size: .76rem; font-weight: 800; line-height: 1; padding: 8px 11px; transition: background .2s ease, border-color .2s ease, transform .2s ease; }
        .bcf-manual-toggle:hover { border-color: var(--bcf-blue); background: #f2f7ff; transform: translateY(-1px); }
        .bcf-selection-feedback { display: flex; align-items: center; gap: 10px; background: #fff; border: 1px solid #b9e4f1; border-radius: 10px; padding: 11px 13px; margin-top: 13px; color: var(--bcf-blue-deep); font-size: .83rem; }
        .bcf-selection-feedback[hidden] { display: none; }
        .bcf-selection-feedback i { color: #28a879; font-size: 1.1rem; }
        .bcf-picker { background: #f2f7ff; border: 1px solid var(--line); border-radius: 12px; padding: 15px; margin-bottom: 22px; }
        .bcf-picker label { color: var(--bcf-blue-deep); }
        .bcf-help { color: var(--bcf-muted); font-size: .78rem; }
        .bcf-submit { background: var(--bcf-blue); color: #fff; border: 0; border-radius: 10px; padding: 13px 22px; font-weight: 800; }
        .bcf-submit:hover { background: var(--bcf-blue-deep); }
        .bcf-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-bottom: 34px; }
        .bcf-stat { background: #fff; border: 1px solid #e1e9f3; border-radius: 14px; padding: 18px; }
        .bcf-stat strong { display: block; font-size: 1.55rem; color: var(--bcf-blue); }
        .bcf-stat span { color: var(--bcf-muted); font-size: .82rem; }
        .bcf-list { display: grid; gap: 12px; padding: 0 28px 28px; }
        .bcf-row { display: flex; align-items: center; justify-content: space-between; gap: 18px; border: 1px solid #e3ebf4; border-radius: 13px; padding: 16px; }
        .bcf-person { min-width: 0; }
        .bcf-person strong { display: block; font-size: 1rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .bcf-person small { color: var(--bcf-muted); }
        .bcf-meta { display: flex; align-items: center; gap: 16px; color: var(--bcf-muted); font-size: .82rem; }
        .bcf-number { display: inline-grid; place-items: center; width: 34px; height: 34px; border-radius: 10px; background: #eaf3ff; color: var(--bcf-blue-deep); font-weight: 800; }
        .bcf-color { display: inline-flex; align-items: center; gap: 7px; }
        .bcf-dot { width: 13px; height: 13px; border-radius: 50%; display: inline-block; border: 1px solid #d1d9e4; }
        .bcf-actions { display: flex; gap: 6px; flex-shrink: 0; }
        .bcf-action { width: 36px; height: 36px; border-radius: 9px; border: 1px solid #dce6f0; background: #fff; color: var(--bcf-blue); }
        .bcf-action.delete { color: #d85c59; }
        .bcf-empty { color: var(--bcf-muted); text-align: center; padding: 30px 20px; }
        .bcf-table-wrap { padding: 0 28px 28px; overflow-x: auto; }
        .bcf-table { width: 100%; border-collapse: separate; border-spacing: 0; color: var(--bcf-ink); font-size: .82rem; }
        .bcf-table th { background: #f4f8fc; color: var(--bcf-muted); font-size: .72rem; font-weight: 800; letter-spacing: .06em; padding: 12px 14px; text-transform: uppercase; white-space: nowrap; }
        .bcf-table th:first-child { border-radius: 10px 0 0 10px; }
        .bcf-table th:last-child { border-radius: 0 10px 10px 0; }
        .bcf-table td { border-bottom: 1px solid #e7eef6; padding: 11px 12px; vertical-align: middle; }
        .bcf-table tbody tr:last-child td { border-bottom: 0; }
        .bcf-table tbody tr:hover { background: #f8fbfe; }
        .bcf-table .bcf-table-name { font-weight: 800; }
        .bcf-table .bcf-table-uker { color: var(--bcf-muted); max-width: 280px; }
        .bcf-table .bcf-table-name, .bcf-table .bcf-table-uker { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .bcf-table-team { font-weight: 700; color: var(--bcf-blue-deep); }
        .bcf-table-color { display: inline-flex; align-items: center; gap: 7px; white-space: nowrap; }
        .bcf-table-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 14px; }
        .bcf-table-meta { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 12px; color: var(--bcf-muted); font-size: .8rem; }
        .bcf-per-page { display: inline-flex; align-items: center; gap: 8px; }
        .bcf-per-page select { min-width: 84px; height: 38px; border: 1px solid #d8e2ee; border-radius: 9px; padding: 6px 10px; color: var(--bcf-ink); background: #fff; }
        .bcf-searchbar { display: flex; align-items: center; gap: 10px; width: 100%; }
        .bcf-table-search { position: relative; flex: 1; min-width: 0; }
        .bcf-table-search i { position: absolute; top: 50%; left: 13px; color: var(--bcf-muted); transform: translateY(-50%); pointer-events: none; }
        .bcf-table-search input { width: 100%; height: 42px; border: 1px solid #d8e2ee; border-radius: 10px; padding: 8px 13px 8px 38px; color: var(--bcf-ink); outline: none; }
        .bcf-table-search input:focus { border-color: var(--bcf-cyan); box-shadow: 0 0 0 3px rgba(105, 201, 235, .18); }
        .bcf-table-search input::placeholder { color: #8996a8; }
        .bcf-search-submit, .bcf-search-reset { display: inline-flex; align-items: center; justify-content: center; height: 42px; border-radius: 10px; font-size: .78rem; font-weight: 800; text-decoration: none; padding: 0 18px; white-space: nowrap; }
        .bcf-search-submit { border: 0; background: var(--bcf-blue); color: #fff; }
        .bcf-search-reset { border: 1px solid #d8e2ee; color: var(--bcf-muted); background: #fff; }
        .bcf-pagination { display: flex; justify-content: flex-end; padding-top: 18px; }
        .bcf-pagination nav { margin: 0; }
        .bcf-pagination .pagination { margin: 0; gap: 4px; }
        .bcf-pagination .page-link { border: 1px solid #d8e2ee; border-radius: 7px; color: var(--bcf-blue-deep); font-size: .76rem; }
        .bcf-pagination .page-item.active .page-link { border-color: var(--bcf-blue); background: var(--bcf-blue); color: #fff; }
        .bcf-pagination .page-item.disabled .page-link { color: #9aa8ba; }
        .bcf-modal .modal-content { border: 0; border-radius: 18px; }
        .bcf-modal .modal-header { background: var(--bcf-blue); color: #fff; border: 0; }
        .bcf-modal .btn-close { filter: brightness(0) invert(1); }
        .bcf-assignment-modal .modal-content { border: 0; border-radius: 20px; overflow: hidden; box-shadow: 0 24px 70px rgba(8, 45, 103, .25); }
        .bcf-assignment-modal .modal-header { background: var(--bcf-blue); color: #fff; border: 0; padding: 24px 26px; }
        .bcf-assignment-modal .modal-body { padding: 26px; }
        .bcf-assignment-modal .modal-footer { border: 0; padding: 0 26px 26px; }
        .bcf-assignment-modal .assignment-lead { color: var(--bcf-muted); margin-bottom: 20px; }
        .bcf-assignment-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
        .bcf-assignment-item { background: var(--bcf-soft); border: 1px solid #e0e9f4; border-radius: 13px; padding: 15px; }
        .bcf-assignment-item small { display: block; color: var(--bcf-muted); font-size: .73rem; text-transform: uppercase; letter-spacing: .08em; margin-bottom: 5px; }
        .bcf-assignment-item strong { color: var(--bcf-blue-deep); font-size: 1.05rem; }
        .bcf-assignment-note { background: #f2f7ff; color: var(--bcf-blue-deep); border-radius: 10px; padding: 12px 14px; font-size: .82rem; margin-top: 15px; }
        @media (max-width: 700px) {
            .bcf-stats { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0; padding: 8px 4px; background: #fff; border: 1px solid #e1e9f3; border-radius: 14px; box-shadow: 0 8px 22px rgba(18, 59, 108, .06); }
            .bcf-stat { min-width: 0; border: 0; border-right: 1px solid #e6edf5; border-radius: 0; box-shadow: none; padding: 10px 6px; text-align: center; }
            .bcf-stat:last-child { border-right: 0; }
            .bcf-stat strong { font-size: 1.25rem; }
            .bcf-stat span { display: block; font-size: .68rem; line-height: 1.2; }
            .bcf-row { align-items: flex-start; flex-wrap: wrap; }
            .bcf-meta { width: 100%; flex-wrap: wrap; gap: 9px 14px; }
            .bcf-actions { margin-left: auto; }
            .bcf-card-head, .bcf-form-body { padding-left: 18px; padding-right: 18px; }
            .bcf-card-head-with-action { align-items: flex-start; gap: 10px; }
            .bcf-card-head-with-action .bcf-admin-link { font-size: .62rem; padding: 6px 7px; }
            .bcf-section#peserta .bcf-card-head { padding-top: 18px; padding-bottom: 16px; }
            .bcf-section#peserta .bcf-card-head h2 { font-size: 1.2rem; margin-bottom: 4px; }
            .bcf-section#peserta .bcf-card-head p { font-size: .74rem; }
            .bcf-table-wrap { padding: 0 6px 10px; }
            .bcf-table-toolbar { margin-bottom: 8px; }
            .bcf-table-toolbar { align-items: stretch; flex-direction: column; }
            .bcf-searchbar { flex-wrap: wrap; }
            .bcf-table-meta { align-items: flex-start; flex-direction: column; gap: 6px; font-size: .68rem; margin-bottom: 8px; }
            .bcf-per-page { width: 100%; justify-content: space-between; gap: 6px; }
            .bcf-per-page label { font-size: .68rem; }
            .bcf-per-page select { min-width: 72px; height: 34px; padding: 4px 8px; font-size: .72rem; }
            .bcf-table-search input { height: 34px; font-size: .7rem; padding-left: 32px; }
            .bcf-table-search i { left: 11px; }
            .bcf-search-submit, .bcf-search-reset { height: 34px; font-size: .66rem; padding: 0 12px; }
            .bcf-table { min-width: 0; table-layout: fixed; font-size: .64rem; }
            .bcf-table th { font-size: .5rem; padding: 7px 6px; }
            .bcf-table td { padding: 8px 6px; }
            .bcf-table th:nth-child(1), .bcf-table td:nth-child(1) { width: 31%; }
            .bcf-table th:nth-child(2), .bcf-table td:nth-child(2) { width: 28%; }
            .bcf-table th:nth-child(3), .bcf-table td:nth-child(3) { width: 18%; }
            .bcf-table th:nth-child(4), .bcf-table td:nth-child(4) { width: 23%; }
            .bcf-table .bcf-table-name { font-size: .66rem; }
            .bcf-table-team { font-size: .63rem; }
            .bcf-table-color { gap: 4px; font-size: .63rem; }
            .bcf-table .bcf-table-uker { max-width: 0; font-size: .62rem; }
            .bcf-table .bcf-dot { width: 9px; height: 9px; }
            .bcf-assignment-grid { grid-template-columns: 1fr; }
            .bcf-pagination { justify-content: center; }
        }
    </style>
@endpush

@section('content')
    <main class="bcf-page">
        <div class="bcf-content">
            @include('bcf.header', ['heading' => 'Registrasi HUT ke-131 BRI'])
            @if (session('success'))
                <div class="alert alert-success border-0 shadow-sm mb-4">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger border-0 shadow-sm mb-4">
                    <strong>Data belum dapat disimpan.</strong>
                    <ul class="mb-0 mt-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            <div class="bcf-stats">
                <div class="bcf-stat"><strong>{{ $totalRegistrasi }}</strong><span>Total peserta terdaftar</span></div>
                <div class="bcf-stat"><strong>{{ $totalUnitKerja }}</strong><span>Unit kerja terwakili</span></div>
                <div class="bcf-stat"><strong>{{ $latestNoUrut }}</strong><span>Nomor registrasi terakhir</span></div>
            </div>

            <section id="registrasi" class="bcf-section">
                <div class="bcf-card">
                    <div class="bcf-card-head">
                        <h2>Form Registrasi Peserta</h2>
                        <p>Isi data peserta dengan benar. Kolom bertanda <span class="bcf-required">*</span> wajib diisi.</p>
                    </div>
                    <form id="createBcfForm" action="{{ route('bcf.registrasi.store') }}" method="POST" class="bcf-form-body">
                        @csrf
                        <input type="hidden" name="assignment_token" value="{{ $assignmentToken }}">
                        <div class="bcf-picker">
                            <div id="dropdownEntryWrap">
                                <label for="select_pekerja_create" class="bcf-label"><i class="fa-solid fa-magnifying-glass me-2"></i>Cari Nama / PN Peserta <span class="bcf-required">*</span></label>
                                <select id="select_pekerja_create" name="nama" class="form-select bcf-select mt-1" required>
                                    <option value="">-- Pilih Nama Anda --</option>
                                    @foreach ($bcfWorkers as $worker)
                                        @php $isRegistered = in_array($worker['nama'], $registeredNames, true); @endphp
                                        <option value="{{ $worker['nama'] }}" data-pn="{{ $worker['pn'] ?: 'Non PN' }}" data-jabatan="{{ $worker['jabatan'] }}" data-uker="{{ $worker['uker'] }}" data-ukuran="{{ $worker['ukuran'] }}" @disabled($isRegistered)>{{ $worker['nama'] }} — PN: {{ $worker['pn'] ?: 'Non PN' }} — {{ $worker['uker'] }}{{ $isRegistered ? ' (sudah terdaftar)' : '' }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div id="manualEntryWrap" hidden>
                                <label for="create_nama_manual" class="bcf-label"><i class="fa-solid fa-keyboard me-2"></i>Nama lengkap Peserta Manual <span class="bcf-required">*</span></label>
                                <input id="create_nama_manual" class="form-control bcf-input mt-1" placeholder="Ketik nama lengkap Anda" disabled>
                            </div>
                            <div class="bcf-picker-mode"><button type="button" id="manualEntryToggle" class="bcf-manual-toggle">Isi nama manual</button></div>
                            <div class="bcf-help mt-2">Ketik nama atau PN pada kolom pencarian, lalu klik hasil peserta yang sesuai.</div>
                            <div id="selectedWorkerFeedback" class="bcf-selection-feedback" hidden><i class="fa-solid fa-circle-check"></i><span>Peserta terpilih: <strong id="selectedWorkerName">-</strong><br><span id="selectedWorkerSummary">PN - Jabatan - Unit Kerja</span></span></div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6"><label for="create_jabatan" class="bcf-label">Jabatan</label><input id="create_jabatan" class="form-control bcf-input" readonly placeholder="Terisi setelah nama dipilih"></div>
                            <div class="col-md-6"><label for="create_unit_kerja" class="bcf-label">Unit Kerja</label><input id="create_unit_kerja" class="form-control bcf-input" readonly placeholder="Terisi setelah nama dipilih"></div>
                            <div class="col-md-6"><label for="create_pn" class="bcf-label">PN</label><input id="create_pn" class="form-control bcf-input" readonly placeholder="Terisi setelah nama dipilih"></div>
                            <div class="col-md-6"><label for="create_ukuran" class="bcf-label">Ukuran Baju</label><input id="create_ukuran" class="form-control bcf-input" readonly placeholder="Terisi setelah nama dipilih"></div>
                        </div>
                        <div class="d-flex justify-content-end mt-4"><button type="submit" class="bcf-submit"><i class="fa-solid fa-check me-2"></i>Simpan Registrasi</button></div>
                    </form>
                </div>
            </section>

            <section id="peserta" class="bcf-section">
                <div id="publicParticipantSection" class="bcf-card p-0 m-0">
                    <div class="bcf-card-head bcf-card-head-with-action"><div><h2>Data Peserta</h2><p>Daftar peserta yang sudah melakukan registrasi.</p></div>@auth<a href="{{ route('bcf.registrasi.admin') }}" class="bcf-admin-link"><i class="fa-solid fa-shield-halved"></i> Portal Admin</a>@endauth</div>
                    <div class="bcf-table-wrap">
                        <div class="bcf-table-meta">
                            <span>Menampilkan {{ $registrasi->firstItem() ?? 0 }}-{{ $registrasi->lastItem() ?? 0 }} dari {{ $registrasi->total() }} peserta</span>
                            <form method="GET" action="{{ route('bcf.registrasi.index') }}" class="bcf-per-page">
                                @if ($search !== '')
                                    <input type="hidden" name="search" value="{{ $search }}">
                                @endif
                                <label for="publicPerPage">Baris per halaman</label>
                                <select id="publicPerPage" name="per_page">
                                    @foreach ($perPageOptions as $option)
                                        <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }}</option>
                                    @endforeach
                                </select>
                            </form>
                        </div>
                        <div class="bcf-table-toolbar">
                            <form method="GET" action="{{ route('bcf.registrasi.index') }}" class="bcf-searchbar">
                                <label class="bcf-table-search" for="participantSearch">
                                    <i class="fa-solid fa-magnifying-glass"></i>
                                    <input type="search" id="participantSearch" name="search" value="{{ $search }}" placeholder="Cari nama, PN, team, warna, no urut, atau uker..." autocomplete="off">
                                </label>
                                <input type="hidden" name="per_page" value="{{ $perPage }}">
                                <button type="submit" class="bcf-search-submit"><i class="fa-solid fa-magnifying-glass me-2"></i>Cari</button>
                                @if ($search !== '')
                                    <a href="{{ route('bcf.registrasi.index', ['per_page' => $perPage]) }}#peserta" class="bcf-search-reset">Reset</a>
                                @endif
                            </form>
                        </div>
                        @forelse ($registrasi as $row)
                            @php $hexColor = $colorHexMap[$row->warna] ?? '#55c7ed'; @endphp
                            @if ($loop->first)
                                <table class="bcf-table">
                                    <thead><tr><th>Nama</th><th>Warna (NoUrut)</th><th>Team</th><th>Uker</th></tr></thead>
                                    <tbody id="participantTableBody">
                            @endif
                                        <tr>
                                            <td class="bcf-table-name" title="{{ $row->nama }}">{{ $row->nama }}</td>
                                            <td><span class="bcf-table-color"><i class="bcf-dot" style="background: {{ $hexColor }}"></i>{{ $row->warna }} ({{ $row->nourut ?: '-' }})</span></td>
                                            <td class="bcf-table-team">{{ $row->team ?: '-' }}</td>
                                            <td class="bcf-table-uker" title="{{ $row->unit_kerja }}">{{ $row->unit_kerja }}</td>
                                        </tr>
                            @if ($loop->last)
                                    </tbody>
                                </table>
                            @endif
                        @empty
                            <div class="bcf-empty"><i class="fa-regular fa-folder-open fa-2x mb-2"></i><br>Belum ada peserta yang terdaftar.</div>
                        @endforelse
                        @if ($registrasi->hasPages())
                            <div class="bcf-pagination">
                                {{ $registrasi->fragment('peserta')->onEachSide(1)->links('pagination::bootstrap-5') }}
                            </div>
                        @endif
                    </div>
                </div>
            </section>
        </div>
    </main>

    <div class="modal fade bcf-assignment-modal" id="assignmentBcfModal" tabindex="-1" aria-labelledby="assignmentBcfModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h5 class="modal-title" id="assignmentBcfModalLabel"><i class="fa-solid fa-circle-check me-2"></i>Konfirmasi Registrasi</h5></div><div class="modal-body"><p class="assignment-lead mb-0">Data team peserta akan disimpan sebagai berikut:</p><div class="bcf-assignment-grid"><div class="bcf-assignment-item"><small>No Urut</small><strong id="assignment_nourut">{{ $nextNoUrut }}</strong></div><div class="bcf-assignment-item"><small>Warna</small><strong id="assignment_warna">{{ $nextTeam['warna'] ?? '-' }}</strong></div><div class="bcf-assignment-item"><small>Team</small><strong id="assignment_team">{{ $nextTeam['team'] ?? 'Kuota penuh' }}</strong></div></div><div class="bcf-assignment-note"><i class="fa-solid fa-user-tie me-2"></i>Penanggung jawab: <strong id="assignment_pic">{{ $nextTeam['penanggung_jawab'] ?? '-' }}</strong></div></div><div class="modal-footer"><button type="button" id="confirmAssignmentButton" class="bcf-submit"><i class="fa-solid fa-check me-2"></i>Konfirmasi &amp; Simpan</button></div></div></div>
    </div>

    @if (session('bcf_assignment'))
        @php
            $savedAssignment = session('bcf_assignment');
        @endphp
        <div class="modal fade bcf-assignment-modal" id="registrationResultModal" tabindex="-1" aria-labelledby="registrationResultModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
            <div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h5 class="modal-title" id="registrationResultModalLabel"><i class="fa-solid fa-star me-2"></i>Registrasi Berhasil</h5></div><div class="modal-body"><p class="assignment-lead mb-1">{{ $savedAssignment['nama'] }}</p><p class="assignment-lead mb-3">Team random yang Anda dapatkan:</p><div class="bcf-assignment-grid"><div class="bcf-assignment-item"><small>No Urut</small><strong>{{ $savedAssignment['nourut'] }}</strong></div><div class="bcf-assignment-item"><small>Warna</small><strong>{{ $savedAssignment['warna'] }}</strong></div><div class="bcf-assignment-item"><small>Team</small><strong>{{ $savedAssignment['team'] }}</strong></div></div><div class="bcf-assignment-note"><i class="fa-solid fa-user-tie me-2"></i>Penanggung jawab: <strong>{{ $savedAssignment['penanggung_jawab'] }}</strong></div></div><div class="modal-footer"><button type="button" class="bcf-submit" data-bs-dismiss="modal"><i class="fa-solid fa-check me-2"></i>Tutup</button></div></div></div>
        </div>
    @endif

    <div class="modal fade bcf-modal" id="editBcfModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form id="editBcfForm" method="POST">@csrf @method('PUT')<div class="modal-header"><h5 class="modal-title">Edit Data Peserta</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="row g-3"><div class="col-md-6"><label class="bcf-label">Nama Lengkap</label><input id="edit_nama" name="nama" class="form-control bcf-input" required></div><div class="col-md-6"><label class="bcf-label">PN</label><input id="edit_pn" name="pn" class="form-control bcf-input" required></div><div class="col-12"><label class="bcf-label">Unit Kerja</label><select id="edit_unit_kerja" name="unit_kerja" class="form-select bcf-select" required><option value="">-- Pilih Unit Kerja --</option>@foreach ($ukers as $uk) @php $ukerFormatted = $uk->kode_uker ? '( ' . $uk->kode_uker . ' ) - ' . $uk->nama : $uk->nama; @endphp<option value="{{ $ukerFormatted }}">{{ $ukerFormatted }}</option>@endforeach</select></div><div class="col-md-4"><label class="bcf-label">No Urut</label><input id="edit_nourut" type="number" min="1" name="nourut" class="form-control bcf-input"></div><div class="col-md-4"><label class="bcf-label">Team</label><input id="edit_team" name="team" class="form-control bcf-input"></div><div class="col-md-4"><label class="bcf-label">Warna</label><select id="edit_warna" name="warna" class="form-select bcf-select" required>@foreach ($warnaOptions as $w)<option value="{{ $w }}">{{ $w }}</option>@endforeach</select></div></div></div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" class="bcf-submit">Update Data</button></div></form></div></div>
    </div>
@endsection

@push('scripts')
    <script>
        if ('scrollRestoration' in history) {
            history.scrollRestoration = 'manual';
        }

        const resetBcfScroll = function () {
            if (window.location.hash) {
                return;
            }

            window.scrollTo({ top: 0, left: 0, behavior: 'auto' });
        };

        resetBcfScroll();
        window.addEventListener('load', resetBcfScroll, { once: true });
        window.addEventListener('pageshow', resetBcfScroll);

        document.addEventListener('DOMContentLoaded', function () {
            const registrationResultModal = document.getElementById('registrationResultModal');
            if (registrationResultModal) {
                window.setTimeout(() => bootstrap.Modal.getOrCreateInstance(registrationResultModal).show(), 250);
            }

            const picker = document.getElementById('select_pekerja_create');
            if (window.jQuery && jQuery.fn.select2) {
                jQuery(picker).select2({
                    placeholder: '-- Cari nama atau PN peserta --',
                    allowClear: true,
                    width: '100%'
                });
            }

            const syncWorkerDetails = function () {
                const option = picker.options[picker.selectedIndex];
                const feedback = document.getElementById('selectedWorkerFeedback');
                if (!option?.value) {
                    feedback.hidden = true;
                    document.getElementById('create_pn').value = '';
                    document.getElementById('create_jabatan').value = '';
                    document.getElementById('create_unit_kerja').value = '';
                    document.getElementById('create_ukuran').value = '';
                    return;
                }
                document.getElementById('create_pn').value = option.dataset.pn || 'Non PN';
                document.getElementById('create_jabatan').value = option.dataset.jabatan || '-';
                document.getElementById('create_unit_kerja').value = option.dataset.uker || '-';
                document.getElementById('create_ukuran').value = option.dataset.ukuran || '-';
                document.getElementById('selectedWorkerName').textContent = option.textContent.split(' — ')[0];
                document.getElementById('selectedWorkerSummary').textContent = `${option.dataset.pn || 'Non PN'} · ${option.dataset.jabatan || 'Jabatan belum tersedia'} · ${option.dataset.uker || 'Unit kerja belum tersedia'}`;
                feedback.hidden = false;
            };

            if (window.jQuery && jQuery.fn.select2) {
                jQuery(picker).on('change', syncWorkerDetails);
            } else {
                picker?.addEventListener('change', syncWorkerDetails);
            }

            const dropdownEntryWrap = document.getElementById('dropdownEntryWrap');
            const manualEntryWrap = document.getElementById('manualEntryWrap');
            const manualEntryToggle = document.getElementById('manualEntryToggle');
            const manualNameInput = document.getElementById('create_nama_manual');
            let manualMode = false;

            const showManualDetails = function () {
                const value = manualNameInput.value.trim();
                const feedback = document.getElementById('selectedWorkerFeedback');
                document.getElementById('create_pn').value = value ? 'Non PN' : '';
                document.getElementById('create_jabatan').value = value ? 'Input Manual' : '';
                document.getElementById('create_unit_kerja').value = value ? 'Input Manual' : '';
                document.getElementById('create_ukuran').value = value ? '-' : '';
                document.getElementById('selectedWorkerName').textContent = value || '-';
                document.getElementById('selectedWorkerSummary').textContent = 'Non PN · Input Manual';
                feedback.hidden = !value;
            };

            manualEntryToggle?.addEventListener('click', function () {
                manualMode = !manualMode;
                dropdownEntryWrap.hidden = manualMode;
                manualEntryWrap.hidden = !manualMode;
                manualNameInput.disabled = !manualMode;
                manualNameInput.required = manualMode;
                picker.disabled = manualMode;
                picker.required = !manualMode;

                if (manualMode) {
                    picker.removeAttribute('name');
                    manualNameInput.name = 'nama';
                    manualEntryToggle.textContent = 'Kembali ke daftar peserta';
                    if (window.jQuery && jQuery.fn.select2) {
                        jQuery(picker).val(null).trigger('change.select2');
                    } else {
                        picker.value = '';
                    }
                    manualNameInput.focus();
                    showManualDetails();
                } else {
                    manualNameInput.removeAttribute('name');
                    picker.name = 'nama';
                    manualNameInput.value = '';
                    manualEntryToggle.textContent = 'Isi nama manual';
                    document.getElementById('selectedWorkerFeedback').hidden = true;
                    showManualDetails();
                }
            });

            manualNameInput?.addEventListener('input', showManualDetails);

            const createForm = document.getElementById('createBcfForm');
            const assignmentModal = document.getElementById('assignmentBcfModal');
            const confirmAssignmentButton = document.getElementById('confirmAssignmentButton');
            const publicParticipantSectionSelector = '#publicParticipantSection';
            let formReadyToSubmit = false;

            const updateBrowserUrl = function (url) {
                if (window.history?.pushState) {
                    window.history.pushState({}, '', url);
                }
            };

            const replaceSectionFromHtml = function (html, selector) {
                const parser = new DOMParser();
                const documentFromHtml = parser.parseFromString(html, 'text/html');
                const nextSection = documentFromHtml.querySelector(selector);
                const currentSection = document.querySelector(selector);

                if (!nextSection || !currentSection) {
                    window.location.assign(window.location.href);
                    return false;
                }

                currentSection.replaceWith(nextSection);
                return true;
            };

            const fetchSection = function (url, selector, onDone) {
                const section = document.querySelector(selector);
                if (!section || !window.jQuery) {
                    window.location.assign(url);
                    return;
                }

                section.classList.add('is-loading');
                jQuery.get(url)
                    .done(function (html) {
                        if (!replaceSectionFromHtml(html, selector)) {
                            return;
                        }

                        updateBrowserUrl(url);
                        onDone?.();
                    })
                    .fail(function () {
                        window.location.assign(url);
                    });
            };

            const bindPublicPagination = function () {
                const publicPerPageSelect = document.getElementById('publicPerPage');
                const publicSearchForm = document.querySelector(`${publicParticipantSectionSelector} .bcf-searchbar`);

                publicPerPageSelect?.addEventListener('change', function () {
                    const url = `${this.form.action}?${new URLSearchParams(new FormData(this.form)).toString()}#peserta`;
                    fetchSection(url, publicParticipantSectionSelector, function () {
                        bindPublicPagination();
                    });
                });

                publicSearchForm?.addEventListener('submit', function (event) {
                    event.preventDefault();
                    const url = `${this.action}?${new URLSearchParams(new FormData(this)).toString()}#peserta`;
                    fetchSection(url, publicParticipantSectionSelector, function () {
                        bindPublicPagination();
                    });
                });

                document.querySelectorAll(`${publicParticipantSectionSelector} .bcf-search-reset`).forEach(link => link.addEventListener('click', function (event) {
                    event.preventDefault();
                    fetchSection(this.href, publicParticipantSectionSelector, function () {
                        bindPublicPagination();
                    });
                }));

                document.querySelectorAll(`${publicParticipantSectionSelector} .bcf-pagination a`).forEach(link => link.addEventListener('click', function (event) {
                    event.preventDefault();
                    fetchSection(this.href, publicParticipantSectionSelector, function () {
                        bindPublicPagination();
                    });
                }));
            };

            createForm?.addEventListener('submit', function (event) {
                if (formReadyToSubmit) return;
                event.preventDefault();
                if (!this.checkValidity()) {
                    this.reportValidity();
                    return;
                }
                bootstrap.Modal.getOrCreateInstance(assignmentModal).show();
            });

            confirmAssignmentButton?.addEventListener('click', function () {
                formReadyToSubmit = true;
                createForm.submit();
            });

            bindPublicPagination();

            document.querySelectorAll('.btn-edit-bcf').forEach(button => button.addEventListener('click', function () {
                const data = this.dataset;
                document.getElementById('editBcfForm').action = `{{ url('/bcf-registrasi') }}/${data.id}`;
                document.getElementById('edit_nama').value = data.nama || '';
                document.getElementById('edit_pn').value = data.pn || '';
                document.getElementById('edit_unit_kerja').value = data.unit || '';
                document.getElementById('edit_warna').value = data.warna || 'Biru Muda';
                document.getElementById('edit_nourut').value = data.nourut || '';
                document.getElementById('edit_team').value = data.team || '';
                bootstrap.Modal.getOrCreateInstance(document.getElementById('editBcfModal')).show();
            }));

            document.querySelectorAll('.form-delete-bcf').forEach(form => form.addEventListener('submit', function (event) {
                event.preventDefault();
                const submit = () => form.submit();
                if (typeof Swal === 'undefined') return confirm(`Hapus registrasi ${form.dataset.nama}?`) && submit();
                Swal.fire({ title: 'Hapus data peserta?', text: `Registrasi ${form.dataset.nama} akan dihapus.`, icon: 'warning', showCancelButton: true, confirmButtonColor: '#d85c59', confirmButtonText: 'Ya, hapus', cancelButtonText: 'Batal' }).then(result => result.isConfirmed && submit());
            }));
        });
    </script>
@endpush
