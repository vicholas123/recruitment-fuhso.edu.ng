@php($slides = config('recruitment.hero_slides'))
<section class="hero-carousel" data-carousel aria-roledescription="carousel" aria-label="Recruitment highlights">
    <div class="hero-carousel__slides">
        @foreach ($slides as $index => $slide)
            <div class="hero-carousel__slide {{ $index === 0 ? 'is-active' : '' }}" data-slide role="group" aria-roledescription="slide" aria-label="{{ $index + 1 }} of {{ count($slides) }}" @if ($index > 0) aria-hidden="true" @endif>
                <div class="hero-carousel__media">
                    @if ($slide['video'])
                        <video muted loop playsinline preload="{{ $index === 0 ? 'auto' : 'none' }}" poster="{{ asset($slide['image']) }}">
                            <source src="{{ asset($slide['video']) }}" type="video/mp4">
                        </video>
                    @else
                        <img src="{{ asset($slide['image']) }}" alt="" @if ($index > 0) loading="lazy" @endif>
                    @endif
                </div>
                <div class="grid-container hero-carousel__content">
                    <div class="hero-carousel__text">
                        <p class="hero-carousel__eyebrow">{{ $slide['eyebrow'] }}</p>
                        @if ($index === 0)
                            <h1 class="hero-carousel__heading">{{ $slide['heading'] }}</h1>
                        @else
                            <h2 class="hero-carousel__heading">{{ $slide['heading'] }}</h2>
                        @endif
                        <p class="hero-carousel__lead">{{ $slide['text'] }}</p>
                        <a href="{{ str_starts_with($slide['link'], '#') ? $slide['link'] : url($slide['link']) }}" class="usa-button usa-button--big hero-carousel__button" @if ($index > 0) tabindex="-1" @endif>{{ $slide['button'] }}</a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if (count($slides) > 1)
        <div class="grid-container hero-carousel__controls">
            <div class="hero-carousel__dots" role="tablist" aria-label="Choose slide">
                @foreach ($slides as $index => $slide)
                    <button type="button" class="hero-carousel__dot {{ $index === 0 ? 'is-active' : '' }}" data-goto-slide="{{ $index }}" role="tab" aria-selected="{{ $index === 0 ? 'true' : 'false' }}" aria-label="Slide {{ $index + 1 }}: {{ $slide['heading'] }}"><span></span></button>
                @endforeach
            </div>
            <div class="hero-carousel__arrows">
                <button type="button" class="hero-carousel__arrow" data-carousel-prev aria-label="Previous slide"><x-icon name="navigate_before" /></button>
                <button type="button" class="hero-carousel__arrow" data-carousel-pause aria-label="Pause slideshow"><span class="hero-carousel__pause-icon" aria-hidden="true"></span></button>
                <button type="button" class="hero-carousel__arrow" data-carousel-next aria-label="Next slide"><x-icon name="navigate_next" /></button>
            </div>
        </div>
    @endif
</section>
