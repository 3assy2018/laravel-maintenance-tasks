@php use Melassy\LaravelMaintenanceTasks\Support\ViewHelpers; @endphp
<div class="message is-danger mt-2">
    <div class="message-header">
        <p>{{ $run->error_class ?? 'Error' }}</p>
    </div>
    <div class="message-body">
        <p>{{ $run->error_message }}</p>

        @if($run->backtrace)
            <details class="mt-2">
                <summary class="is-size-7" style="cursor:pointer;">Backtrace</summary>
                <div class="mt-2 is-size-7" style="font-family: monospace; overflow-x: auto;">
                    {!! ViewHelpers::formatBacktrace($run->backtrace) !!}
                </div>
            </details>
        @endif
    </div>
</div>
