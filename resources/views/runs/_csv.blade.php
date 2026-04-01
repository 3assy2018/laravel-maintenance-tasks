@php
    $path = $run->metadata['csv_file_path'] ?? null;
    $disk = config('maintenance-tasks.storage_disk');
@endphp
@if($path)
    <div class="mt-2">
        <a href="{{ \Illuminate\Support\Facades\Storage::disk($disk)->url($path) }}" class="button is-light is-small">
            Download CSV
        </a>
    </div>
@endif
