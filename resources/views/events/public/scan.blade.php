<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>Pindai QR · {{ $event->nama_event }} · {{ $platformSettings?->platform_name ?? config('app.name', 'Qreven') }}</title>
    <x-theme-init />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.event-style')
</head>
<body class="min-h-screen bg-canvas text-ink">

<header class="border-b border-line bg-surface">
    <div class="mx-auto flex h-16 max-w-md items-center justify-between px-5">
        <div class="flex items-center gap-2.5">
            <span class="grid size-8 place-items-center rounded border border-ink bg-accent text-ink">
                <x-icon name="qr" class="size-4" />
            </span>
            <span class="font-display text-base font-bold tracking-tight text-ink">{{ $platformSettings?->platform_name ?? config('app.name', 'Qreven') }}</span>
        </div>
        <x-theme-toggle />
    </div>
</header>

<main class="mx-auto max-w-md px-5 py-10">
    <div class="card card-pad">
        <p class="font-mono text-xs uppercase tracking-widest text-muted">Check-in mandiri</p>
        <h1 class="font-display mt-2 text-2xl font-bold leading-tight tracking-tight text-ink">{{ $event->nama_event }}</h1>
        <p class="mt-1 text-sm text-muted">Pindai QR yang ditampilkan panitia di pintu masuk.</p>

        <div class="mt-6 border-y border-line">
            <div class="flex items-center justify-between gap-4 py-3">
                <span class="font-mono text-xs text-muted">Kode tiket</span>
                <span class="font-mono text-xs font-semibold text-ink">{{ $ticket->kode_tiket }}</span>
            </div>
        </div>

        <form id="scan-form" method="POST" action="{{ route('event.eticket.checkin', ['event_subdomain' => $event->subdomain, 'token' => $token]) }}">
            @csrf
            <input type="hidden" name="qr" id="qr-payload">

            <video id="scanner" playsinline muted class="mt-8 hidden w-full rounded border border-line bg-canvas" aria-label="Pratinjau kamera"></video>
            <canvas id="frame" class="hidden"></canvas>

            <button type="button" id="camera-button" class="btn btn-primary mt-8 flex w-full items-center justify-center gap-2 py-3 text-base">
                <x-icon name="qr" class="size-5" />
                Gunakan kamera
            </button>
            <p id="camera-hint" class="mt-3 text-sm text-muted">Arahkan kamera ke QR yang ditampilkan panitia.</p>

            <div id="manual-fallback" class="mt-6 hidden">
                <label for="qr-manual" class="font-mono text-xs uppercase tracking-widest text-muted">Tempel kode QR</label>
                <input id="qr-manual" type="text" autocomplete="off" placeholder="event_id|expires_at|signature"
                    class="mt-2 w-full rounded border border-line bg-surface px-3 py-2 font-mono text-xs text-ink">
                <button type="submit" class="btn btn-secondary mt-3 w-full">Kirim kode QR</button>
            </div>
        </form>

        <div id="result" role="status" aria-live="polite" class="mt-6 hidden px-4 py-3 text-sm"></div>

        <a href="{{ route('event.eticket', ['event_subdomain' => $event->subdomain, 'token' => $token]) }}" class="btn btn-secondary mt-8 flex w-full items-center justify-center gap-2">
            <x-icon name="back" class="size-3.5" /> Kembali ke tiket
        </a>
    </div>
</main>

<script>
    const form = document.getElementById('scan-form');
    const cameraButton = document.getElementById('camera-button');
    const cameraHint = document.getElementById('camera-hint');
    const video = document.getElementById('scanner');
    const canvas = document.getElementById('frame');
    const fallback = document.getElementById('manual-fallback');
    const manual = document.getElementById('qr-manual');
    const payload = document.getElementById('qr-payload');
    const result = document.getElementById('result');

    function showResult(message, success) {
        result.textContent = message;
        result.className = 'mt-6 badge ' + (success ? 'badge-green' : 'badge-red');
        result.classList.remove('hidden');
    }

    function submitPayload(value) {
        payload.value = value;

        fetch(form.action, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value,
            },
            body: JSON.stringify({ qr: value }),
        })
            .then(async (response) => {
                const data = await response.json();
                if (response.ok) {
                    form.hidden = true;
                }
                showResult(data.message || 'Check-in gagal.', response.ok);
            })
            .catch(() => showResult('Tidak dapat menghubungi server.', false));
    }

    function showFallback() {
        fallback.classList.add('hidden');
        cameraHint.textContent =
            'Kamera tidak dapat digunakan. Tunjukkan kode tiket di atas kepada petugas.';
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        submitPayload(manual.value.trim());
    });

    cameraButton.addEventListener('click', async () => {
        if (!('BarcodeDetector' in window) || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            showFallback('Kamera tidak tersedia di perangkat ini. Tempel kode QR di bawah.');

            return;
        }

        try {
            const stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
            video.srcObject = stream;
            video.classList.remove('hidden');
            await video.play();
            cameraHint.textContent = 'Arahkan kamera ke QR panitia.';

            const detector = new BarcodeDetector({ formats: ['qr_code'] });
            const detect = async () => {
                if (video.readyState >= 2) {
                    canvas.width = video.videoWidth;
                    canvas.height = video.videoHeight;
                    canvas.getContext('2d').drawImage(video, 0, 0);
                    const codes = await detector.detect(canvas);

                    if (codes.length > 0) {
                        stream.getTracks().forEach((track) => track.stop());
                        video.classList.add('hidden');
                        submitPayload(codes[0].rawValue);

                        return;
                    }
                }

                requestAnimationFrame(detect);
            };

            requestAnimationFrame(detect);
        } catch (error) {
            showFallback('Kamera tidak dapat dibuka. Tempel kode QR di bawah.');
        }
    });
</script>
</body>
</html>
