{{-- Widget « popups » du tableau de bord (Widgets\Popups). Le CP compile ce HTML comme un
     gabarit Vue : v-pre empêche qu'un titre de pop-up contenant {{ … }} soit interprété. --}}
<ui-widget title="{{ $title }}">
    <div class="px-4 py-3" v-pre>
        {!! $table !!}
        <p style="margin:0.75rem 0 0;font-size:0.875rem"><a href="{{ $url }}" style="color:inherit;text-decoration:underline">{{ $all }}</a></p>
    </div>
</ui-widget>
