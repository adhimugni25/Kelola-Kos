import { Html5Qrcode } from 'html5-qrcode';

const scannerRoot = document.querySelector('[data-qr-scanner]');

if (scannerRoot) {
    const reader = scannerRoot.querySelector('[data-qr-reader]');
    const startButton = scannerRoot.querySelector('[data-qr-start]');
    const stopButton = scannerRoot.querySelector('[data-qr-stop]');
    const status = scannerRoot.querySelector('[data-qr-status]');
    const input = scannerRoot.querySelector('#code');
    const form = scannerRoot.querySelector('form');
    const scanner = new Html5Qrcode(reader.id);
    let isRunning = false;

    const setStatus = (message, isError = false) => {
        status.textContent = message;
        status.classList.toggle('is-error', isError);
    };

    const stopScanner = async () => {
        if (!isRunning) {
            return;
        }

        await scanner.stop();
        scanner.clear();
        isRunning = false;
        startButton.hidden = false;
        stopButton.hidden = true;
        setStatus('Kamera dihentikan. Anda tetap bisa memasukkan URL QR secara manual.');
    };

    const startScanner = async () => {
        if (isRunning) {
            return;
        }

        try {
            if (! window.isSecureContext && window.location.hostname !== 'localhost' && window.location.hostname !== '127.0.0.1') {
                throw new Error('secure-context-required');
            }

            const cameras = await Html5Qrcode.getCameras();

            if (! cameras.length) {
                throw new Error('no-camera');
            }

            const preferredCamera = cameras.find((camera) => /back|rear|environment|belakang/i.test(camera.label)) ?? cameras[0];

            await scanner.start(
                preferredCamera.id,
                { fps: 10, qrbox: { width: 250, height: 250 } },
                (decodedText) => {
                    input.value = decodedText;
                    setStatus('QR berhasil dibaca. Memeriksa bukti…');
                    stopScanner().catch(() => {});
                    form.requestSubmit();
                },
                () => {},
            );

            isRunning = true;
            startButton.hidden = true;
            stopButton.hidden = false;
            setStatus('Arahkan kamera ke QR bukti pembayaran.');
        } catch (error) {
            isRunning = false;
            startButton.hidden = false;
            stopButton.hidden = true;

            const message = error?.message === 'secure-context-required'
                ? 'Kamera membutuhkan HTTPS. Buka aplikasi melalui https:// atau localhost, lalu izinkan akses kamera.'
                : error?.message === 'no-camera'
                    ? 'Perangkat ini tidak memiliki kamera yang bisa digunakan. Masukkan URL QR secara manual.'
                    : 'Akses kamera ditolak atau kamera sedang digunakan aplikasi lain. Izinkan kamera di browser, tutup aplikasi kamera lain, lalu coba lagi.';

            setStatus(message, true);
        }
    };

    startButton.addEventListener('click', startScanner);
    stopButton.addEventListener('click', () => stopScanner().catch(() => {
        setStatus('Kamera gagal dihentikan. Silakan muat ulang halaman.', true);
    }));
    window.addEventListener('pagehide', () => {
        if (isRunning) {
            scanner.stop().catch(() => {});
        }
    });
}
