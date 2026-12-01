<x-app-layout title="Katalog Program Berdampak | Berdampak Utama">
    <div class="bg-surface-variant/50 min-h-screen py-10 lg:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col gap-10">
            <!-- Breadcrumb & Header -->
            <header class="flex flex-col gap-4 border-b border-outline-variant pb-8">
                <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs font-medium text-on-surface-variant">
                    <a href="{{ route('landing') }}" class="hover:text-primary transition-colors">Beranda</a>
                    <span class="text-outline">/</span>
                    <span class="text-primary font-semibold">Program Berdampak</span>
                </nav>

                <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                    <div class="flex flex-col gap-2 max-w-3xl">
                        <span class="font-headline text-xs font-semibold tracking-wider text-secondary uppercase">
                            Katalog KKN Tematik &amp; MBKM
                        </span>
                        <h1 class="font-headline font-bold text-3xl sm:text-4xl text-primary tracking-tight">
                            Daftar Program Berdampak
                        </h1>
                        <p class="font-body text-sm sm:text-base text-on-surface-variant leading-relaxed text-pretty">
                            Telusuri seluruh program pengabdian masyarakat, inovasi digital, dan pemberdayaan mitra hasil kolaborasi mahasiswa dan dosen Universitas Widyatama.
                        </p>
                    </div>

                    <a href="{{ route('landing') }}#portofolio" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-outline-variant bg-surface text-xs font-semibold text-on-surface-variant hover:text-primary hover:border-primary/40 transition-colors self-start lg:self-auto shadow-xs whitespace-nowrap">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                        </svg>
                        <span>Kembali ke Beranda</span>
                    </a>
                </div>

                @if($projects->isNotEmpty() || $search !== '' || $selectedProgram !== 'semua' || $selectedYear !== 'semua')
                    <form method="GET" action="{{ route('projects.index') }}" class="mt-2 flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-4 pt-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('projects.index', array_filter(['year' => $selectedYear !== 'semua' ? $selectedYear : null, 'q' => $search !== '' ? $search : null])) }}"
                               class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-semibold transition-colors {{ $selectedProgram === 'semua' ? 'bg-primary text-white shadow-xs' : 'bg-surface border border-outline-variant text-on-surface-variant hover:border-primary hover:text-primary' }}">
                                Semua Program
                            </a>
                            @foreach($programTypes as $typeKey => $typeLabel)
                                <a href="{{ route('projects.index', array_filter(['program' => $typeKey, 'year' => $selectedYear !== 'semua' ? $selectedYear : null, 'q' => $search !== '' ? $search : null])) }}"
                                   class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-semibold transition-colors {{ $selectedProgram === $typeKey ? 'bg-primary text-white shadow-xs' : 'bg-surface border border-outline-variant text-on-surface-variant hover:border-primary hover:text-primary' }}">
                                    {{ $typeLabel }}
                                </a>
                            @endforeach
                        </div>

                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                            @if($selectedProgram !== 'semua')
                                <input type="hidden" name="program" value="{{ $selectedProgram }}">
                            @endif

                            <select name="year" onchange="this.form.submit()" aria-label="Filter tahun" class="px-3.5 py-2 rounded-xl border border-outline-variant bg-surface text-on-surface text-xs font-medium focus:border-primary focus:ring-1 focus:ring-primary shadow-xs cursor-pointer">
                                <option value="semua" {{ $selectedYear === 'semua' ? 'selected' : '' }}>Semua Tahun</option>
                                @foreach($availableYears as $year)
                                    <option value="{{ $year }}" {{ (string)$selectedYear === (string)$year ? 'selected' : '' }}>Tahun {{ $year }}</option>
                                @endforeach
                            </select>

                            <div class="relative flex-1 sm:w-64">
                                <input type="text" name="q" value="{{ $search }}" placeholder="Cari program, mitra, mahasiswa..." class="w-full pl-9 pr-3.5 py-2 rounded-xl border border-outline-variant bg-surface text-on-surface text-xs placeholder:text-on-surface-variant/60 focus:border-primary focus:ring-1 focus:ring-primary shadow-xs">
                                <svg class="w-4 h-4 text-on-surface-variant absolute left-3 top-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="11" cy="11" r="8"></circle>
                                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                </svg>
                            </div>

                            <button type="submit" class="px-4 py-2 rounded-xl bg-primary text-white text-xs font-semibold hover:bg-primary-royal-indigo transition-colors shadow-xs cursor-pointer">
                                Cari
                            </button>
                        </div>
                    </form>
                @endif
            </header>

            @if($projects->isEmpty())
                @if($search !== '' || $selectedProgram !== 'semua' || $selectedYear !== 'semua')
                    <x-empty-state
                        icon="search"
                        variant="dashed"
                        title="Program Tidak Ditemukan"
                        description="Tidak ada program berdampak yang sesuai dengan filter atau kata kunci pencarian yang dipilih."
                        class="max-w-lg mx-auto w-full"
                    >
                        <a href="{{ route('projects.index') }}" class="inline-flex items-center px-4 py-2 rounded-xl bg-primary text-white text-xs font-semibold hover:bg-primary-royal-indigo transition-colors shadow-xs">
                            Tampilkan Semua Program
                        </a>
                    </x-empty-state>
                @else
                    <x-empty-state
                        icon="project"
                        variant="dashed"
                        title="Belum Ada Program yang Diterbitkan"
                        description="Program KKN Tematik dan MBKM mahasiswa serta dosen Universitas Widyatama akan segera ditampilkan di sini."
                        class="max-w-xl mx-auto w-full"
                    />
                @endif
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-8 items-stretch">
                    @foreach($projects as $project)
                        <x-project-card :project="$project" />
                    @endforeach
                </div>

                @if($projects->hasPages())
                    <div class="pt-4">
                        {{ $projects->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
</x-app-layout>
