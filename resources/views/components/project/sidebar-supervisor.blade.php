@props(['project'])

@php
    $supervisors = $project->all_supervisors;
@endphp

<section class="bg-surface border border-outline-variant rounded-xl p-6 flex flex-col gap-4">
    <span class="font-headline text-xs font-semibold tracking-wider text-on-surface-variant uppercase">
        Dosen Pembimbing
    </span>

    @if(!empty($supervisors))
        <div class="flex flex-col gap-4">
            @foreach($supervisors as $supervisor)
                <div class="flex items-center gap-3.5 {{ !$loop->last ? 'pb-3.5 border-b border-outline-variant/60' : '' }}">
                    @if(!empty($supervisor['photo_url']))
                        <img src="{{ $supervisor['photo_url'] }}"
                             alt="{{ $supervisor['name'] }}"
                             class="w-14 h-14 rounded-full object-cover border border-outline-variant shrink-0 ring-2 ring-primary/10">
                    @else
                        <div class="w-14 h-14 rounded-full bg-primary-container text-on-primary-container font-bold text-lg flex items-center justify-center shrink-0">
                            {{ strtoupper(substr($supervisor['name'] ?? 'D', 0, 1)) }}
                        </div>
                    @endif
                    <div class="flex flex-col gap-0.5 min-w-0">
                        <h3 class="font-headline font-semibold text-base text-primary truncate">
                            {{ $supervisor['name'] }}
                        </h3>
                        <p class="font-body text-xs text-on-surface-variant leading-tight">
                            {{ $supervisor['title'] ?? 'Dosen Pembina & Penanggung Jawab Proyek' }}
                        </p>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="flex items-center gap-3.5">
            <div class="w-14 h-14 rounded-full bg-primary-container text-on-primary-container font-bold text-lg flex items-center justify-center shrink-0">
                D
            </div>
            <div class="flex flex-col gap-0.5 min-w-0">
                <h3 class="font-headline font-semibold text-base text-primary truncate">
                    Belum Ditentukan
                </h3>
                <p class="font-body text-xs text-on-surface-variant leading-tight">
                    Dosen Pembina &amp; Penanggung Jawab Program
                </p>
            </div>
        </div>
    @endif
</section>
