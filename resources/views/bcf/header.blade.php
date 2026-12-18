<header class="hut-header">
    <div class="hut-identity">
        <img src="@include('bcf.logo-uri')" alt="Logo HUT ke-131 BRI">
        <div>
            <span>BO Palembang Sriwijaya</span>
            <h1>{{ $heading }}</h1>
        </div>
    </div>
    <nav aria-label="Navigasi HUT BRI">
        @auth
            <a href="{{ route('home') }}"><i class="fa-solid fa-arrow-left"></i> Portal</a>
            @unless(request()->routeIs('bcf.undian.index'))
                <a href="{{ route('bcf.undian.index') }}">Dashboard</a>
            @endunless
            @unless(request()->routeIs('bcf.registrasi.admin'))
                <a href="{{ route('bcf.registrasi.admin') }}">Admin peserta</a>
            @endunless
            @unless(request()->routeIs('bcf.undian.settings'))
                <a class="hut-settings" href="{{ route('bcf.undian.settings') }}">
                    <i class="fa-solid fa-gear" aria-hidden="true"></i> Pengaturan Undian
                </a>
            @endunless
        @endauth
        @if(request()->routeIs('bcf.registrasi.index'))
            <a href="#peserta">Cek peserta</a>
            <a class="hut-primary" href="#registrasi">Daftar sekarang</a>
        @else
            <a href="{{ route('bcf.registrasi.index') }}">Registrasi</a>
            <a class="hut-primary" href="{{ route('bcf.undian.live') }}"><i class="fa-solid fa-play"></i> Undian live</a>
        @endif
    </nav>
</header>
