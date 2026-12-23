<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>Mock room · {{ $class->title }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="login">
<main>
    <div class="notice warn"><b>Mock provider.</b> This page stands in for a video vendor. It has no audio or video. It sends signed join and leave webhooks to the LMS.</div>
    <section class="card pad stack">
        <h1>{{ $class->title }}</h1>
        <p class="meta">You are {{ $ticket['name'] }}{{ $ticket['host'] ? ' (host)' : '' }}</p>
        <p id="state" role="status"><span class="badge">Not connected</span></p>
        <div class="inline">
            <button class="primary" id="join" type="button">Connect</button>
            <button id="leave" type="button" hidden>Disconnect</button>
        </div>
        <p class="meta">Disconnect and connect again to try the rejoin case. Closing the tab also sends a leave event.</p>
    </section>
</main>
<script>
    const ticket = @json(request('ticket')), url = @json(route('mock-room.event')), token = @json(csrf_token());
    const [join, leave, state] = ['join', 'leave', 'state'].map((id) => document.getElementById(id));
    let connection = null;
    const show = (tone, text) => { state.innerHTML = ''; const b = document.createElement('span'); b.className = `badge ${tone}`; b.textContent = text; state.append(b); };
    const body = (type) => { const f = new FormData(); Object.entries({ _token: token, ticket, type, connection_id: connection }).forEach(([k, v]) => f.append(k, v)); return f; };
    const uuid = () => '10000000-1000-4000-8000-100000000000'.replace(/[018]/g, (c) => (+c ^ crypto.getRandomValues(new Uint8Array(1))[0] & 15 >> +c / 4).toString(16));
    async function send(type) {
        const response = await fetch(url, { method: 'POST', body: body(type), headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error((await response.json()).message || 'The room did not answer.');
    }
    join.onclick = async () => {
        connection = uuid(); join.disabled = true; show('', 'Connecting…');
        try { await send('participant.joined'); show('good', 'Connected'); join.hidden = true; leave.hidden = false; }
        catch (e) { connection = null; show('bad', e.message); }
        join.disabled = false;
    };
    leave.onclick = async () => {
        leave.disabled = true;
        try { await send('participant.left'); connection = null; show('', 'Disconnected'); leave.hidden = true; join.hidden = false; join.textContent = 'Connect again'; }
        catch (e) { show('bad', e.message); }
        leave.disabled = false;
    };
    addEventListener('pagehide', () => { if (connection) navigator.sendBeacon(url, body('participant.left')); });
</script>
</body>
</html>
