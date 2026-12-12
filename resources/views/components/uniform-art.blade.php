@props(['product' => null, 'compact' => false])

@php
    $photo = $product?->imageUrl();
    $colors = \App\Support\UniformArt::palette($product);
    $colorKey = \App\Support\UniformArt::colorFor($product);
    $levelLabel = \App\Support\UniformArt::levelLabel($product);
    $isSchoolLevel = \App\Support\UniformArt::isSchoolLevel($product);
@endphp

<div
    {{ $attributes->class([
        'uniform-art',
        'uniform-art-photo' => $photo !== null,
        'uniform-art-compact' => $compact,
        'uniform-' . $colorKey,
    ]) }}
    @if($photo === null)
        role="img"
        aria-label="Ilustrasi {{ $product->name ?? 'seragam sekolah' }}"
    @endif
>
    @if($photo !== null)
        {{-- Foto hasil unggahan admin selalu diutamakan. --}}
        <img class="uniform-photo" src="{{ $photo }}" alt="{{ $product->name ?? 'Foto produk' }}" loading="lazy" decoding="async">
    @else
        <span class="art-halo"></span>

        <svg viewBox="0 0 240 220" aria-hidden="true" focusable="false" class="uniform-svg">
            <ellipse cx="120" cy="198" rx="68" ry="9" fill="#263a33" opacity=".09" />
            <path d="M78 52 52 65 31 119l30 11 12-29-3 76h101l-4-76 14 29 29-13-23-52-27-13-18-9H96Z" fill="{{ $colors['shirt'] }}" stroke="#e5ded0" stroke-width="2" stroke-linejoin="round" />
            <path d="m96 43 24 15 24-15 14 7-15 26-23-13-23 13-15-26Z" fill="#fffdf8" stroke="#e5ded0" stroke-width="1.5" />
            <path d="m113 56 7 9 7-9 5 34-12 13-12-13Z" fill="{{ $colors['accent'] }}" />
            <path d="M120 103v69" stroke="#ddd5c8" stroke-width="2" />
            <circle cx="125" cy="119" r="2" fill="#c5bba9" />
            <circle cx="125" cy="135" r="2" fill="#c5bba9" />
            <circle cx="125" cy="151" r="2" fill="#c5bba9" />
            <path d="M72 170h96l-10 27H83Z" fill="{{ $colors['bottom'] }}" stroke="#243752" stroke-width="2" stroke-linejoin="round" />
            <path d="M82 175h75M91 180v15M108 179v17M128 179v17M147 178v17" stroke="#ffffff" stroke-opacity=".18" stroke-width="2" />
            <path d="M74 171h93" stroke="{{ $colors['accent'] }}" stroke-width="5" stroke-linecap="round" />
            <path d="M31 118 15 140l18 9 15-25M209 119l15 21-18 10-15-26" fill="{{ $colors['shirt'] }}" stroke="#e5ded0" stroke-width="2" />
            <path d="M95 77v14M145 77v14" stroke="#b7a988" stroke-width="2" stroke-linecap="round" />
            @if($isSchoolLevel)
                <path d="M83 105h14v12H83Z" fill="{{ $colors['accent'] }}" opacity=".85" />
            @endif
        </svg>

        <span class="art-level">{{ $levelLabel }}</span>
    @endif
</div>
