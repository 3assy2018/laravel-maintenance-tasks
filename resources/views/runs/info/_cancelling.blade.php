<p class="is-size-7 has-text-danger mt-1">
    Cancelling &mdash; waiting for the current item to finish processing.
    @if($run->isStuck())
        <strong class="has-text-danger">Stuck!</strong>
    @endif
</p>
