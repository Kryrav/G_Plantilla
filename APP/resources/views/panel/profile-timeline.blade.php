<ol class="my-profile-timeline">
    @foreach($events as $event)
        <li>
            <span class="my-profile-event-dot" aria-hidden="true"></span>
            <div>
                <strong>{{ $event['label'] }}</strong>
                <time datetime="{{ $event['date']->toIso8601String() }}">{{ $event['date']->format('d/m/Y · H:i') }}</time>
            </div>
        </li>
    @endforeach
</ol>
