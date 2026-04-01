@php use Melassy\LaravelMaintenanceTasks\Support\ViewHelpers; @endphp
<p class="is-size-7 has-text-warning mt-1">
    Paused
    @if($run->ended_at)
        &mdash; {!! ViewHelpers::timeAgo($run->ended_at) !!}
    @endif
    &mdash; Resume to continue from the saved cursor.
</p>
