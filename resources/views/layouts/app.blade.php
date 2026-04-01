<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Content-Security-Policy" content="default-src 'self'; style-src 'self' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com 'unsafe-inline'; script-src 'self' https://cdnjs.cloudflare.com 'unsafe-inline'; img-src 'self' data:; frame-ancestors 'self'; connect-src 'self'; form-action 'self';">
    <title>Maintenance Tasks</title>
    {{-- Bulma CSS --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bulma@1.0.4/css/bulma.min.css">
    {{-- Highlight.js (PHP syntax highlighting) --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.10.0/styles/github.min.css" media="(prefers-color-scheme: light)">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.10.0/styles/github-dark.min.css" media="(prefers-color-scheme: dark)">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.10.0/highlight.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.10.0/languages/php.min.js"></script>
    <style>
        @media (prefers-color-scheme: dark) {
            :root { color-scheme: dark; }
            body { background-color: #1a1a2e; color: #e0e0e0; }
            .box { background-color: #16213e; }
            .navbar { background-color: #0f3460 !important; }
            .navbar-brand .navbar-item, .navbar-item { color: #e0e0e0 !important; }
        }
        .source-code pre { max-height: 400px; overflow-y: auto; }
        .progress-label { font-size: 0.85rem; }
    </style>
</head>
<body>
    @include('maintenance-tasks::layouts._navbar')

    <section class="section">
        <div class="container">
            @yield('content')
        </div>
    </section>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('pre code.language-php, pre code.hljs').forEach(function (block) {
                hljs.highlightElement(block);
            });
        });
    </script>
</body>
</html>
