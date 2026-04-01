<nav class="navbar is-dark" role="navigation" aria-label="main navigation">
    <div class="container">
        <div class="navbar-brand">
            <a class="navbar-item has-text-weight-bold" href="{{ route('maintenance-tasks.index') }}">
                Maintenance Tasks
            </a>
        </div>
    </div>
</nav>

@if(session('success'))
    <div class="notification is-success is-light" style="margin: 0; border-radius: 0;">
        <div class="container">{{ session('success') }}</div>
    </div>
@endif

@if(session('alert'))
    <div class="notification is-warning is-light" style="margin: 0; border-radius: 0;">
        <div class="container">{{ session('alert') }}</div>
    </div>
@endif
