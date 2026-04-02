@php
    $path = $run->metadata['csv_file_path'] ?? null;
    $disk = config('maintenance-tasks.storage_disk');
@endphp
@if($path)
    <div class="mt-2">
        <a href="{{ route('maintenance-tasks.runs.csv', [$run->task_name, $run->id]) }}" class="button is-light is-small">
            Download CSV
        </a>
    </div>
@endif
