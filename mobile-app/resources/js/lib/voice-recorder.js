export class VoiceRecorder {
    constructor(onAutoStop = null) {
        this.onAutoStop = onAutoStop;
        this.stream = null;
        this.recorder = null;
        this.chunks = [];
        this.timer = null;
    }

    async start() {
        if (!navigator.mediaDevices?.getUserMedia || !window.MediaRecorder) {
            throw new Error('المتصفح لا يدعم التسجيل الصوتي. استخدم متصفحًا حديثًا عبر HTTPS.');
        }

        this.stream = await navigator.mediaDevices.getUserMedia({
            audio: { channelCount: { ideal: 1 }, sampleRate: { ideal: 48000 } },
        });
        const mimeType = ['audio/ogg;codecs=opus', 'audio/webm;codecs=opus', 'audio/mp4']
            .find((value) => MediaRecorder.isTypeSupported(value));
        if (!mimeType) {
            this.release();
            throw new Error('صيغة التسجيل الصوتي غير مدعومة في هذا المتصفح.');
        }

        this.chunks = [];
        try {
            this.recorder = new MediaRecorder(this.stream, { mimeType });
            this.recorder.addEventListener('dataavailable', (event) => {
                if (event.data.size) this.chunks.push(event.data);
            });
            this.recorder.start();
        } catch (error) {
            this.release();
            throw error;
        }
        this.timer = window.setTimeout(() => {
            if (this.recorder?.state === 'recording') {
                this.stop().then((file) => this.onAutoStop?.(file));
            }
        }, 90000);
    }

    stop() {
        if (!this.recorder || this.recorder.state === 'inactive') {
            throw new Error('لا يوجد تسجيل جارٍ.');
        }

        return new Promise((resolve, reject) => {
            const recorder = this.recorder;
            recorder.addEventListener('stop', () => {
                const mimeType = recorder.mimeType;
                const extension = mimeType.includes('ogg') ? 'ogg' : mimeType.includes('mp4') ? 'm4a' : 'webm';
                const blob = new Blob(this.chunks, { type: mimeType });
                this.release();
                if (!blob.size) {
                    reject(new Error('التسجيل فارغ. حاول مرة أخرى.'));
                    return;
                }
                resolve(new File([blob], `voice-${Date.now()}.${extension}`, { type: mimeType }));
            }, { once: true });
            recorder.addEventListener('error', () => {
                this.release();
                reject(new Error('حدث خطأ أثناء التسجيل.'));
            }, { once: true });
            recorder.stop();
        });
    }

    release() {
        window.clearTimeout(this.timer);
        this.stream?.getTracks().forEach((track) => track.stop());
        this.stream = null;
        this.recorder = null;
        this.timer = null;
    }

    cancel() {
        if (this.recorder?.state === 'recording') this.recorder.stop();
        this.release();
    }
}
