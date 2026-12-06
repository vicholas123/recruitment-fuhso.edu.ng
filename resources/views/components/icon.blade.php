@props(['name', 'size' => null])
<svg {{ $attributes->merge(['class' => 'usa-icon'.($size ? ' usa-icon--size-'.$size : '')]) }} aria-hidden="true" focusable="false" role="img"><use href="{{ asset('images/uswds-sprite.svg') }}#{{ $name }}"></use></svg>
