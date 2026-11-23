<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Reverb Test</title>
  @vite('resources/js/app.js')
</head>
<body style="font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial; padding: 24px;">
  <h2>Reverb Test Page</h2>
  <p>Make sure <code>php artisan reverb:start</code> is running, then:</p>
  <ol>
    <li>Open DevTools → Console and subscribe:</li>
  </ol>
  <pre>window.Echo.channel('test-reverb')
  .listen('TestReverbEvent', console.log);</pre>
  <p><strong>2.</strong> Trigger the event (local only):</p>
  <ul>
    <li>Open in a new tab or click: <a href="{{ url('/reverb-test/dispatch') }}" target="_blank" rel="noopener"><code>/reverb-test/dispatch</code></a></li>
    <li>Or run: <code>php artisan tinker</code> then <code>event(new \App\Events\TestReverbEvent(0, 'hi'));</code></li>
  </ul>
  <p>You should see a log line in the console from <code>TestReverbEvent</code>. The old <code>/api/v1/test-reverb</code> route was removed on purpose.</p>
</body>
</html>
