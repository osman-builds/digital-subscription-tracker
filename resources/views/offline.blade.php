<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#0f172a">
    <title>Offline — SubShield</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=2">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100dvh;
            background: linear-gradient(160deg, #0f172a 0%, #1e1b4b 100%);
            color: #f1f5f9;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .offline-card {
            width: 100%;
            max-width: 400px;
            background: rgba(15, 23, 42, 0.85);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 20px;
            padding: 2.25rem 1.75rem;
            text-align: center;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.5);
        }
        .offline-badge {
            display: inline-block;
            padding: 0.3rem 0.75rem;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 600;
            background: rgba(245, 158, 11, 0.16);
            color: #fbbf24;
            border: 1px solid rgba(245, 158, 11, 0.35);
            margin-bottom: 1rem;
        }
        h1 {
            font-size: 1.35rem;
            margin: 0.5rem 0 0.6rem;
            font-weight: 700;
        }
        p {
            color: #94a3b8;
            font-size: 0.92rem;
            line-height: 1.55;
            margin: 0 0 1.5rem;
        }
        .btn-retry {
            width: 100%;
            min-height: 46px;
            border: none;
            border-radius: 12px;
            background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
            color: #ffffff;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-retry:active { transform: scale(0.98); }
    </style>
</head>
<body>
    <main class="offline-card">
        <img src="/favicon.svg?v=2" width="60" height="60" alt="SubShield" style="margin-bottom: 0.75rem;">
        <div><span class="offline-badge">No Internet Connection</span></div>
        <h1>You're currently offline</h1>
        <p>
            SubShield keeps your subscription records encrypted on our server and never stores financial data unencrypted in offline browser cache. Reconnect to continue.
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
