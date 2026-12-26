@props(['size' => 'md'])

<p {{ $attributes->class(['text-muted text-pretty', 'text-sm' => $size === 'sm']) }}>{{ $slot }}</p>
