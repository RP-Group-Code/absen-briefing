@php $dashboardUrl = request()->routeIs('bcf.undian.manual') ? route('bcf.undian.index') : ''; @endphp
<nav class="undi-nav" aria-label="Bagian dashboard">
    <a href="{{ $dashboardUrl }}#pemenang">Pemenang</a>
    <a href="{{ $dashboardUrl }}#peserta">Peserta</a>
    <a href="{{ $dashboardUrl }}#hadiah">Hadiah</a>
    <a href="{{ $dashboardUrl }}#rekap">Rekap</a>
    <a href="{{ route('bcf.undian.manual') }}">Undian manual</a>
</nav>
