{{-- Foorintodev Popups : les pop-ups de la page, ouvertes par popups.js. --}}
@if ($styles)
<link rel="stylesheet" href="{{ $css }}">
@endif
@foreach ($popups as $popup)
@include('statamic-popups::popup', ['popup' => $popup, 'text' => $text])
@endforeach
@if ($preview && $popups)
{{-- Aperçu du CP : bouton pour rouvrir la pop-up, montré par popups.js une fois fermée. --}}
<div class="pp-preview" data-pp-preview hidden>
<button type="button" class="pp-preview__reopen" data-popup="{{ $popups[0]->slug() }}">{{ $text('preview.reopen', $popups[0]->lang()) }}</button>
<p class="pp-preview__note">{{ $text('preview.note', $popups[0]->lang()) }}</p>
</div>
@endif
<script type="application/json" data-popups-config>{!! $config !!}</script>
<script src="{{ $js }}" defer></script>
