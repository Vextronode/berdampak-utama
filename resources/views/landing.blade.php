<x-app-layout>
    <x-hero />

    <x-about />

    <section id="portofolio" class="font-widyatama relative z-10 overflow-x-clip py-20 sm:py-24 lg:py-28 bg-gradient-to-b from-[#f4f7fb] via-[#edf2f8] to-surface-variant scroll-mt-20">
        {{-- Top-left vertical hairline decor (Widyatama editorial style) --}}
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative">
            <div class="hidden sm:block absolute -top-20 sm:-top-24 lg:-top-28 left-4 sm:left-6 lg:left-8 w-px h-14 sm:h-20 bg-primary/35 pointer-events-none" aria-hidden="true"></div>

            {{-- Row 1: KKN Tematik (Text Left, Photo Right) --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-16 items-center">
                <div class="lg:col-span-6 flex flex-col gap-5">
                    <span class="text-[11px] sm:text-xs font-normal tracking-[0.2em] text-on-surface-variant uppercase">
                        Program Pengabdian
                    </span>
                    <h2 class="font-normal text-2xl sm:text-3xl lg:text-[2.15rem] text-primary tracking-[0.12em] uppercase leading-snug">
                        KKN Tematik
                    </h2>
                    <p class="font-light text-sm sm:text-[15px] text-on-surface-container leading-[1.85] max-w-xl text-pretty">
                        Kuliah Kerja Nyata (KKN) Tematik Universitas Widyatama merupakan program pengabdian mahasiswa lintas disiplin ilmu di desa dan kelurahan mitra. Mahasiswa bersama dosen pembimbing merancang solusi terapan mulai dari digitalisasi layanan warga, pendampingan UMKM, hingga pemberdayaan sosial dan lingkungan.
                    </p>
                    <div class="pt-2">
                        <a href="{{ route('projects.index', ['program' => \App\Models\Project::PROGRAM_TYPE_KKN]) }}"
                           class="inline-flex items-center gap-2.5 px-5 py-2.5 rounded-md bg-primary text-white text-xs font-medium tracking-[0.12em] uppercase whitespace-nowrap hover:bg-primary-royal-indigo transition-colors shadow-xs">
                            <span>Lihat Program KKN Tematik</span>
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                            </svg>
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-6">
                    <div class="aspect-video w-full overflow-hidden rounded-sm bg-surface shadow-sm">
                        <img src="{{ asset('images/kkn-tematik.jpg') }}"
                             alt="Kolaborasi mahasiswa KKN Tematik Universitas Widyatama bersama mitra desa"
                             loading="lazy"
                             class="w-full h-full object-cover">
                    </div>
                </div>
            </div>

            {{-- Centered Editorial Divider --}}
            <div class="my-14 sm:my-20 flex justify-center" aria-hidden="true">
                <div class="w-40 sm:w-52 h-px bg-primary/40"></div>
            </div>

            {{-- Row 2: MBKM (Logo Left, Text Right) --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-16 items-center">
                <div class="lg:col-span-5 flex items-center justify-center lg:justify-start">
                    <img src="{{ asset('images/diktisaintek-transparent.png') }}"
                         alt="Logo Diktisaintek Berdampak"
                         loading="lazy"
                         class="w-full max-w-[280px] sm:max-w-[340px] h-auto object-contain">
                </div>

                <div class="lg:col-span-7 flex flex-col gap-5">
                    <h2 class="font-normal text-2xl sm:text-3xl lg:text-[2.15rem] text-primary tracking-[0.12em] uppercase leading-snug">
                        MBKM
                    </h2>
                    <p class="font-light text-sm sm:text-[15px] text-on-surface-container leading-[1.85] max-w-xl text-pretty">
                        Merdeka Belajar Kampus Merdeka (MBKM) adalah skema pembelajaran di luar kampus bersama Kemdiktisaintek yang memberi mahasiswa ruang berkarya langsung di masyarakat, industri, dan instansi mitra. Melalui riset terapan, studi independen, serta proyek kemanusiaan, perguruan tinggi hadir sebagai pusat solusi nyata.
                    </p>
                    <div class="pt-2">
                        <a href="{{ route('projects.index', ['program' => \App\Models\Project::PROGRAM_TYPE_MBKM]) }}"
                           class="inline-flex items-center gap-2.5 px-5 py-2.5 rounded-md bg-vibrant-utama-orange text-white text-xs font-medium tracking-[0.12em] uppercase whitespace-nowrap hover:bg-secondary transition-colors shadow-xs">
                            <span>Lihat Program MBKM</span>
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <x-field-notes :posts="$fieldPosts" />
</x-app-layout>
