<label for="file-{{ $jenis }}" class="undi-label">Impor {{ $jenis }} dari Excel atau CSV</label>
<input id="file-{{ $jenis }}" class="undi-input" type="file" name="file" accept=".xlsx,.xls,.csv" required>
<p class="undi-help">Isi lembar <strong>Data</strong> mulai baris 2. Lihat contoh dan petunjuk di lembar <strong>Panduan</strong>.</p>
<div class="undi-actions">
    <button class="undi-btn undi-btn-primary" type="submit">
        <i class="fa-solid fa-file-arrow-up" aria-hidden="true"></i> Impor {{ $jenis }}
    </button>
    <a class="undi-btn undi-btn-light" href="{{ route('bcf.undian.template', $jenis) }}">
        <i class="fa-solid fa-file-excel" aria-hidden="true"></i> Unduh template Excel {{ $jenis }}
    </a>
</div>
