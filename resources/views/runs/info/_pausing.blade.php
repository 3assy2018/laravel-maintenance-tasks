<p class="is-size-7 has-text-warning mt-1">
    Pausing &mdash; waiting for the current item to finish processing.
    @if($run->isStuck())
        <strong class="has-text-danger">Stuck!</strong>
    @endif
</p>
