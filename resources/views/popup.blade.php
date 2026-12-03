@php
    $slug = $popup->slug();
    $lang = $popup->lang();
    $heading = $popup->heading();
    $description = $popup->description();
    $footnote = $popup->footnote();
    $media = $popup->media();
    $buttons = $popup->buttons();
    $form = \Foorintodev\Popups\Renderer::form($popup);
@endphp
<template data-popup-template="{{ $slug }}">
{{-- data-lenis-prevent : Lenis (défilement « doux » d'un site) laisse la pop-up défiler seule. --}}
<dialog id="pp-{{ $slug }}" class="{{ $popup->classes() }}" style="{{ $popup->style() }}" data-pp-id="{{ $slug }}" data-lenis-prevent
    @if ($heading) aria-labelledby="pp-{{ $slug }}-title" @else aria-label="{{ $text('popup.label', $lang) }}" @endif
    @if ($description) aria-describedby="pp-{{ $slug }}-text" @endif>
    <button type="button" class="pp__close" data-pp-close aria-label="{{ $text('popup.close', $lang) }}">
        <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
    </button>
    <div class="pp__inner">
        @if ($media)
        <div class="pp__media pp__media--{{ $media['type'] }}">
            @if ($media['type'] === 'image')
            <img src="{{ $media['src'] }}" @if ($media['srcset']) srcset="{{ $media['srcset'] }}" sizes="{{ $media['sizes'] }}" @endif alt="{{ $media['alt'] }}" @if ($media['width'] && $media['height']) width="{{ $media['width'] }}" height="{{ $media['height'] }}" @endif @if ($media['focus']) style="object-position:{{ $media['focus'] }}" @endif decoding="async">
            @elseif ($media['type'] === 'video')
            <video controls playsinline preload="metadata" @if ($media['poster']) poster="{{ $media['poster'] }}" @endif @if ($media['autoplay']) muted loop data-pp-autoplay @endif>
                <source src="{{ $media['src'] }}" @if ($media['mime']) type="{{ $media['mime'] }}" @endif>
            </video>
            @else
            {{-- YouTube ou Vimeo : rien n'est chargé chez eux avant le clic du visiteur. --}}
            <div class="pp__embed">
                <button type="button" class="pp__play" data-pp-embed="{{ $media['src'] }}" data-pp-embed-title="{{ $heading ?: $text('video.title', $lang) }}">
                    @if ($media['poster'])
                    <img src="{{ $media['poster'] }}" alt="" decoding="async">
                    @endif
                    <span class="pp__play-label">
                        <svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true" focusable="false"><path d="M8 5.5v13l10.5-6.5z" fill="currentColor"/></svg>
                        {{ $text('video.play', $lang) }}
                    </span>
                </button>
            </div>
            {{-- Information avant le clic (le clic vaut accord pour cette vidéo). Lien neutre : pas une « action ». --}}
            <p class="pp__notice" data-pp-neutral>{{ $text('video.notice', $lang, ['provider' => $media['provider_name']]) }}
                <a href="{{ $media['privacy_url'] }}" target="_blank" rel="noopener">{{ $text('video.privacy', $lang, ['provider' => $media['provider_name']]) }}<span class="pp-sr"> {{ $text('popup.new_tab', $lang) }}</span></a></p>
            @endif
        </div>
        @endif
        <div class="pp__body">
            @if ($heading || $description)
            <div class="pp__content">
                @if ($heading)
                <h2 class="pp__title" id="pp-{{ $slug }}-title">{{ $heading }}</h2>
                @endif
                @if ($description)
                <div class="pp__text" id="pp-{{ $slug }}-text">{!! $description !!}</div>
                @endif
            </div>
            @endif
            @if ($form)
            {{-- Formulaire Statamic, envoyé par popups.js sans quitter la page. Ses liens (politique
                 de confidentialité…) ne comptent pas comme une action : data-pp-neutral. --}}
            <div class="pp__form-wrap" data-pp-neutral>
                {!! $form !!}
                <p class="pp__status" role="status" tabindex="-1" data-pp-status
                    data-pp-success="{{ $popup->formSuccess() }}"
                    data-pp-invalid="{{ $text('form.invalid', $lang) }}"
                    data-pp-failure="{{ $text('form.failure', $lang) }}"></p>
            </div>
            @endif
            @if ($buttons)
            <div class="pp__actions">
                @foreach ($buttons as $button)
                {{-- Bouton personnalisé : ses couleurs (hexadécimal vérifié par Popup) remplacent celles des boutons principaux. --}}
                @php($colors = $button['colors'] ? ' style="'.e("--pp-btn-bg:{$button['colors']['background']};--pp-btn-text:{$button['colors']['text']}").'"' : '')
                @if ($button['close'])
                <button type="button" class="pp-btn pp-btn--{{ $button['style'] }}"{!! $colors !!} data-pp-close>{{ $button['label'] }}</button>
                @else
                <a class="pp-btn pp-btn--{{ $button['style'] }}"{!! $colors !!} href="{{ $button['url'] }}" data-pp-action @if ($button['new_tab']) target="_blank" rel="noopener" @endif>{{ $button['label'] }}@if ($button['new_tab'])<span class="pp-sr"> {{ $text('popup.new_tab', $lang) }}</span>@endif</a>
                @endif
                @endforeach
            </div>
            @endif
            @if ($footnote)
            <div class="pp__note">{!! $footnote !!}</div>
            @endif
        </div>
    </div>
</dialog>
</template>
