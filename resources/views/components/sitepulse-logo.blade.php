@props([
    'variant' => 'horizontal',
    'size' => 'md',
    'showTagline' => false,
    'label' => null,
    'decorative' => false,
])

@php
    $isSymbolOnly = $variant === 'symbol';
    $isMonochromeDark = $variant === 'monochrome-dark';
    $isMonochromeLight = $variant === 'monochrome-light';

    $markFill = match (true) {
        $isMonochromeDark => '#0F172A',
        $isMonochromeLight => '#FAFAF9',
        default => '#10B981',
    };

    $wordmarkClass = match (true) {
        $isMonochromeDark => 'text-[#0F172A]',
        $isMonochromeLight => 'text-[#FAFAF9]',
        default => 'text-[color:var(--sp-text-primary)]',
    };

    [$markClass, $wordSizeClass, $gapClass] = match ($size) {
        'sm' => ['h-7 w-[24.5px]', 'text-[1.125rem]', 'gap-2'],
        'lg' => ['h-12 w-[41.9px]', 'text-[2rem]', 'gap-3.5'],
        default => ['h-9 w-[31.47px]', 'text-[1.375rem]', 'gap-2.5'],
    };

    $accessibleLabel = $label ?? config('app.name', 'SitePulse');
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center '.$gapClass]) }}
    @if ($isSymbolOnly && $decorative) aria-hidden="true"
    @elseif ($isSymbolOnly) role="img" aria-label="{{ $accessibleLabel }}" @endif
>
    <svg
        viewBox="0 0 118 135"
        fill="none"
        xmlns="http://www.w3.org/2000/svg"
        aria-hidden="true"
        focusable="false"
        class="{{ $markClass }} shrink-0"
    >
        <path
            d="M69 1.5C65 -0.5 61 -0.5 57 1.5L7 25.5C2 27.5 0 30.5 0 35.5V58.5C0 62.5 2 64.5 6 66.5L51 86.5C55 88.5 58 88.5 60 82.5L65 61.5L69 76.5L91 87.5L51 106.5L7 85.5C3 83.5 0 84.5 0 89.5V102.5C0 110.5 3 114.5 9 117.5L42 131.5C49 134.5 55 134.5 62 131.5L111 107.5C116 105.5 118 102.5 118 97.5V77.5C118 72.5 116 69.5 111 67.5L69 47.5C65 45.5 62 47.5 61 52.5L56 73.5L51 58.5C50 55.5 48 54.5 45 53.5L29 46.5L71 27.5L113 46.5C117 48.5 118 47.5 118 43.5V31.5C118 23.5 115 18.5 108 15.5L69 1.5Z"
            fill="{{ $markFill }}"
        />
    </svg>

    @unless ($isSymbolOnly)
        <span class="inline-flex flex-col leading-none">
            <span class="font-sans font-bold tracking-[-0.03em] {{ $wordSizeClass }} {{ $wordmarkClass }}">{{ $accessibleLabel }}</span>
            @if ($showTagline)
                <span class="mt-0.5 text-xs font-normal tracking-normal {{ $wordmarkClass }}">Know when your websites go down.</span>
            @endif
        </span>
    @endunless
</span>
