export const STATUS_LABELS = {
    ready: 'متصل',
    created: 'تم الإنشاء',
    starting: 'جاري التشغيل',
    initializing: 'جاري التهيئة',
    loading: 'جاري التحميل',
    qr: 'بانتظار QR',
    pairing: 'بانتظار كود الربط',
    authenticated: 'تم التحقق',
    online: 'متصل',
    disconnected: 'غير متصل',
    offline: 'غير متصل',
    failed: 'فشل',
    pending: 'بانتظار التنفيذ',
    processing: 'قيد التنفيذ',
    published: 'تم النشر',
    skipped: 'تم التخطي',
    active: 'مفعل',
    inactive: 'متوقف',
};

export const STATUS_TONES = {
    ready: 'green',
    online: 'green',
    active: 'green',
    published: 'green',
    created: 'blue',
    starting: 'blue',
    initializing: 'blue',
    loading: 'blue',
    authenticated: 'blue',
    qr: 'amber',
    pairing: 'amber',
    pending: 'amber',
    processing: 'amber',
    disconnected: 'red',
    offline: 'red',
    failed: 'red',
    skipped: 'red',
    inactive: 'grey',
};

export const TYPE_LABELS = {
    text: 'نص',
    image: 'صورة',
    video: 'فيديو',
    audio: 'صوت',
    auto: 'تلقائي',
    random: 'عشوائي',
    sequence: 'بالترتيب',
    manual: 'محدد يدويًا',
    public: 'عام',
    private: 'خاص',
    admin: 'محتوى الأدمن',
    user: 'محتواي',
    both: 'الأدمن + محتواي',
};

export const DAY_LABELS = {
    saturday: 'السبت',
    sunday: 'الأحد',
    monday: 'الاثنين',
    tuesday: 'الثلاثاء',
    wednesday: 'الأربعاء',
    thursday: 'الخميس',
    friday: 'الجمعة',
};

export const DAY_ORDER = ['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday'];

const pad = (value) => String(value).padStart(2, '0');

export function statusLabel(status) {
    return STATUS_LABELS[String(status || '').toLowerCase()] || status || 'غير معروف';
}

export function statusTone(status) {
    return STATUS_TONES[String(status || '').toLowerCase()] || 'grey';
}

export function typeLabel(type) {
    return TYPE_LABELS[String(type || '').toLowerCase()] || type || '—';
}

export function dayLabel(day) {
    return DAY_LABELS[String(day || '').toLowerCase()] || day;
}

export function formatDate(value, fallback = '—') {
    if (!value) {
        return fallback;
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return String(value);
    }

    return `${date.getDate()}/${date.getMonth() + 1}/${date.getFullYear()}`;
}

export function formatTime(value, fallback = '—') {
    if (!value) {
        return fallback;
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return String(value);
    }

    const hours = date.getHours();
    const suffix = hours >= 12 ? 'م' : 'ص';
    const hour12 = hours % 12 === 0 ? 12 : hours % 12;

    return `${hour12}:${pad(date.getMinutes())} ${suffix}`;
}

export function formatDateTime(value, fallback = '—') {
    if (!value) {
        return fallback;
    }

    return `${formatDate(value)} - ${formatTime(value)}`;
}

export function timeAgo(value) {
    if (!value) {
        return '—';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '—';
    }

    const diff = Math.round((Date.now() - date.getTime()) / 1000);

    if (Math.abs(diff) < 60) {
        return 'الآن';
    }

    const minutes = Math.round(diff / 60);
    if (Math.abs(minutes) < 60) {
        return minutes > 0 ? `قبل ${minutes} دقيقة` : `بعد ${Math.abs(minutes)} دقيقة`;
    }

    const hours = Math.round(minutes / 60);
    if (Math.abs(hours) < 24) {
        return hours > 0 ? `قبل ${hours} ساعة` : `بعد ${Math.abs(hours)} ساعة`;
    }

    const days = Math.round(hours / 24);
    return days > 0 ? `قبل ${days} يوم` : `بعد ${Math.abs(days)} يوم`;
}

export function ltr(value) {
    return `\u2066${value}\u2069`;
}

export function sessionLabel(session) {
    const number = ltr(prettyPhone(session?.whatsapp_number));

    return `(${statusLabel(session?.status)}) ${number}`;
}

export function prettyPhone(value) {
    const digits = String(value || '').replace(/\D/g, '');

    if (!digits) {
        return '—';
    }

    // Normalize international numbers (e.g. 2010916481846) to a local looking 0-led group.
    let local = digits.startsWith('20') ? `0${digits.slice(2)}` : digits;

    if (local.startsWith('0') && local.length >= 10 && local.length <= 12) {
        const chunks = [];

        for (let index = 0; index < local.length; index += 3) {
            chunks.push(local.slice(index, index + 3));
        }

        if (chunks.length > 1 && chunks[chunks.length - 1].length <= 1) {
            chunks[chunks.length - 2] += chunks.pop();
        }

        return chunks.join(' ');
    }

    return digits.replace(/(\d{3})(?=\d)/g, '$1 ').trim() || '—';
}

export function formatNumber(value) {
    const number = Number(value || 0);
    return Number.isFinite(number) ? number.toLocaleString('en-US') : '0';
}

export function greeting() {
    const hour = new Date().getHours();

    if (hour < 12) {
        return 'صباح الخير';
    }

    if (hour < 18) {
        return 'مساء الخير';
    }

    return 'مساء الخير';
}
