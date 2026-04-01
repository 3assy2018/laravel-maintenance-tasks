@php
    $statusColors = [
        'enqueued'   => 'is-info',
        'running'    => 'is-primary',
        'pausing'    => 'is-warning',
        'paused'     => 'is-warning',
        'cancelling' => 'is-danger',
        'cancelled'  => 'is-light',
        'interrupted'=> 'is-info',
        'succeeded'  => 'is-success',
        'errored'    => 'is-danger',
    ];
    $statusColor = $statusColors[$task->relatedRun?->status ?? ''] ?? 'is-light';
@endphp

<div class="box">
    <div class="level">
        <div class="level-left">
            <div class="level-item">
                <div>
                    <a href="{{ route('maintenance-tasks.show', $task->name) }}" class="has-text-weight-semibold is-size-5">
                        {{ $task->displayName() }}
                    </a>
                    <p class="has-text-grey is-size-7">{{ $task->name }}</p>
                </div>
            </div>
        </div>
        <div class="level-right">
            @if($task->relatedRun)
                <div class="level-item">
                    <span class="tag {{ $statusColor }} is-medium">{{ $task->relatedRun->status }}</span>
                </div>
            @else
                <div class="level-item">
                    <span class="tag is-light is-medium">new</span>
                </div>
            @endif
        </div>
    </div>
</div>
