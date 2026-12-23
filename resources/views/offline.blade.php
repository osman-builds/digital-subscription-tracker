<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#0a0b0d">
    <title>Offline — SubShield</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=3">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100dvh;
            background: #0a0b0d;
            color: #f4f4f5;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .offline-card {
            width: 100%;
            max-width: 400px;
            background: #14171c;
            border: 1px solid #262b34;
            border-radius: 20px;
            padding: 2.25rem 1.75rem;
            text-align: center;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.65);
        }
        .offline-badge {
            display: inline-block;
            padding: 0.3rem 0.75rem;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            background: rgba(209, 169, 78, 0.12);
            color: #dfc074;
            border: 1px solid rgba(209, 169, 78, 0.35);
            margin-bottom: 1rem;
        }
        h1 {
            font-size: 1.35rem;
            margin: 0.5rem 0 0.6rem;
            font-weight: 700;
        }
        p {
            color: #9ba1ae;
            font-size: 0.92rem;
            line-height: 1.55;
            margin: 0 0 1.5rem;
        }
        .btn-retry {
            width: 100%;
            min-height: 46px;
            border: none;
            border-radius: 12px;
            background: #0d7460;
            color: #ffffff;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }
        .btn-retry:hover { background: #14967d; }
        .btn-retry:active { transform: scale(0.98); }
    </style>
</head>
<body>
    <main class="offline-card">
        <img src="/favicon.svg?v=3" width="60" height="60" alt="SubShield" style="margin-bottom: 0.75rem;">
        <div><span class="offline-badge">Offline</span></div>
        <h1>You're offline</h1>
        <p>
            Check your internet connection and try again.
        </p>
        <button type="button" id="retryBtn" class="btn-retry">Try Again</button>
    </main>
    <script nonce="{{ Vite::cspNonce() }}">
        document.getElementById('retryBtn').addEventListener('click', function () {
            window.location.reload();
        });
        window.addEventListener('online', function () {
            window.location.reload();
        });
    </script>
</body>
</html>
