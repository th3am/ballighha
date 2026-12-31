const WIDTH = 1080;
const HEIGHT = 1920;
const FONT = 'Tajawal, sans-serif';

function linesFor(ctx, value, maxWidth) {
    const lines = [];
    for (const paragraph of String(value).split(/\r?\n/)) {
        if (!paragraph.trim()) {
            lines.push('');
            continue;
        }

        let line = '';
        for (const word of paragraph.trim().split(/\s+/)) {
            if (ctx.measureText(word).width > maxWidth) {
                throw new Error('في النص كلمة أطول من مساحة التصميم. اختر نصًا آخر.');
            }
            const candidate = line ? `${line} ${word}` : word;
            if (ctx.measureText(candidate).width <= maxWidth) {
                line = candidate;
            } else {
                lines.push(line);
                line = word;
            }
        }
        lines.push(line);
    }
    return lines;
}

export async function renderHadithCard({ kind, text, attribution = '', source = '' }) {
    if (!text?.trim()) {
        throw new Error('أدخل النص كاملًا قبل إنشاء المعاينة.');
    }

    await document.fonts.load(`700 58px ${FONT}`);
    await document.fonts.load(`500 40px ${FONT}`);

    const canvas = document.createElement('canvas');
    canvas.width = WIDTH;
    canvas.height = HEIGHT;
    const ctx = canvas.getContext('2d');
    if (!ctx) {
        throw new Error('المتصفح لا يدعم إنشاء الصورة.');
    }

    ctx.fillStyle = '#F4F7F4';
    ctx.fillRect(0, 0, WIDTH, HEIGHT);
    ctx.fillStyle = '#183338';
    ctx.fillRect(0, 0, WIDTH, 368);
    ctx.fillStyle = '#0C7D59';
    ctx.fillRect(0, 0, 20, HEIGHT);
    ctx.fillStyle = '#D7A56A';
    ctx.fillRect(92, 208, 76, 7);
    ctx.fillRect(93, 1776, 894, 3);

    ctx.direction = 'rtl';
    ctx.textAlign = 'right';
    ctx.textBaseline = 'top';
    ctx.fillStyle = '#F8FBF8';
    ctx.font = `700 72px ${FONT}`;
    ctx.fillText('بلّغها', 986, 82);
    ctx.fillStyle = '#C9DBD3';
    ctx.font = `500 39px ${FONT}`;
    ctx.fillText(kind === 'dhikr' ? 'ذِكر' : 'حديث صحيح', 986, 220);

    const bodyTop = 468;
    const bodyBottom = 1645;
    let bodyLines;
    let fontSize;
    let lineHeight;
    for (fontSize = 64; fontSize >= 34; fontSize -= 2) {
        ctx.font = `700 ${fontSize}px ${FONT}`;
        bodyLines = linesFor(ctx, text.trim(), 860);
        lineHeight = Math.round(fontSize * 1.58);
        if (bodyLines.length * lineHeight <= bodyBottom - bodyTop) break;
    }
    if (fontSize < 34) {
        throw new Error('النص طويل على صورة واحدة. اختر حديثًا أقصر حتى لا يُقصّ أي جزء من النص.');
    }

    ctx.fillStyle = '#183338';
    const textHeight = bodyLines.length * lineHeight;
    let y = bodyTop + Math.max(0, (bodyBottom - bodyTop - textHeight) / 2);
    for (const line of bodyLines) {
        if (line) ctx.fillText(line, 986, y);
        y += lineHeight;
    }

    ctx.fillStyle = '#36585A';
    ctx.font = `500 40px ${FONT}`;
    const credit = kind === 'dhikr' ? source : attribution;
    const creditLines = linesFor(ctx, credit || (kind === 'dhikr' ? 'المصدر مُراجَع' : 'حديث صحيح'), 890);
    if (creditLines.length > 2) {
        throw new Error('نص المصدر طويل جدًا للصورة؛ اختصر اسم المصدر دون تغيير نص الذكر.');
    }
    let creditY = 1695;
    for (const line of creditLines) {
        ctx.fillText(line, 986, creditY);
        creditY += 52;
    }
    if (kind === 'hadith') {
        ctx.fillStyle = '#0C7D59';
        ctx.font = `500 34px ${FONT}`;
        ctx.fillText('المصدر: HadeethEnc.com', 986, 1810);
    }

    return canvas;
}

export const CARD_TEMPLATES = [
    { key: 'portrait', kind: 'hadith', label: 'حالة عمودية', width: 1080, height: 1920 },
    { key: 'sharit', kind: 'hadith', label: 'شريط هادئ', width: 1600, height: 900 },
    { key: 'tahriri', kind: 'hadith', label: 'تحريري', width: 1600, height: 900 },
    { key: 'quran-emerald', kind: 'quran', label: 'زمردي مربع', width: 1080, height: 1080 },
    { key: 'quran-noor', kind: 'quran', label: 'نور · أفقي فاتح', width: 1600, height: 900 },
    { key: 'quran-night', kind: 'quran', label: 'ليل · أفقي داكن', width: 1600, height: 900 },
    { key: 'quran-minimal', kind: 'quran', label: 'بسيط · أفقي', width: 1600, height: 900 },
    { key: 'quran-portrait', kind: 'quran', label: 'قرآني عمودي للآيات الطويلة', width: 1080, height: 1920 },
];

function displayText(source) {
    const verses = source?.details?.verses;
    if (source?.kind === 'quran' && Array.isArray(verses) && verses.length > 1) {
        return verses.map((verse) => `${verse.text.trim()} ﴿${new Intl.NumberFormat('ar-EG').format(verse.number)}﴾`).join(' ');
    }
    return source.kind === 'quran' ? source.text.replace(/\r?\n/g, ' ') : source.text;
}

async function renderQuranLandscape(source, key) {
    await document.fonts.load(`700 58px ${FONT}`);
    await document.fonts.load(`500 34px ${FONT}`);
    const canvas = document.createElement('canvas');
    canvas.width = 1600;
    canvas.height = 900;
    const ctx = canvas.getContext('2d');
    if (!ctx) throw new Error('المتصفح لا يدعم إنشاء الصورة.');
    const night = key === 'quran-night';
    ctx.fillStyle = night ? '#123C38' : '#F7F8F4';
    ctx.fillRect(0, 0, 1600, 900);
    if (night) {
        ctx.strokeStyle = '#688B80';
        ctx.lineWidth = 2;
        ctx.strokeRect(42, 42, 1516, 816);
        ctx.fillStyle = '#D8B477';
        ctx.fillRect(1120, 156, 375, 4);
        ctx.fillRect(105, 749, 1390, 3);
    } else {
        ctx.fillStyle = '#E6EFE9';
        ctx.fillRect(0, 0, 1600, 156);
        ctx.fillStyle = '#0F7568';
        ctx.fillRect(0, 156, 1600, 5);
        ctx.fillRect(0, 0, 12, 900);
        ctx.fillStyle = '#C7A06C';
        ctx.fillRect(104, 753, 1392, 3);
    }
    ctx.direction = 'rtl';
    ctx.textAlign = 'right';
    ctx.textBaseline = 'top';
    ctx.fillStyle = night ? '#F7F5EB' : '#125B52';
    ctx.font = `700 68px ${FONT}`;
    ctx.fillText('بلّغها', 1495, 42);
    ctx.fillStyle = night ? '#C6DDD2' : '#506F67';
    ctx.font = `500 33px ${FONT}`;
    ctx.fillText(source.reference || '', 1495, night ? 196 : 211);

    const bodyTop = 303;
    const bodyBottom = 695;
    const text = displayText(source).trim();
    let lines;
    let size;
    let lineHeight;
    for (size = 64; size >= 34; size -= 2) {
        ctx.font = `700 ${size}px ${FONT}`;
        lines = linesFor(ctx, text, 1385);
        lineHeight = Math.round(size * 1.55);
        if (lines.length * lineHeight <= bodyBottom - bodyTop) break;
    }
    if (size < 34) {
        throw new Error('النطاق طويل على الصورة الأفقية. اختر آيات أقل أو احفظه كنص؛ لن يُقص أي جزء من الآيات.');
    }
    ctx.fillStyle = night ? '#F8F6ED' : '#183B38';
    ctx.font = `700 ${size}px ${FONT}`;
    let y = bodyTop + (bodyBottom - bodyTop - lines.length * lineHeight) / 2;
    for (const line of lines) {
        if (line) ctx.fillText(line, 1495, y);
        y += lineHeight;
    }

    ctx.fillStyle = night ? '#B7CFC3' : '#59746B';
    ctx.font = `500 30px ${FONT}`;
    ctx.fillText('المصدر: Al Quran Cloud · quran-uthmani', 1495, 805);
    return canvas;
}

export async function renderSourceCard(source, templateKey) {
    if (source?.kind === 'hadith' && templateKey === 'portrait') {
        return renderHadithCard({ kind: 'hadith', text: source.text, attribution: source.attribution || source.reference || '' });
    }

    const template = CARD_TEMPLATES.find((item) => item.key === templateKey && item.kind === source?.kind);
    if (!template || !source?.text?.trim()) {
        throw new Error('اختر أصلًا محفوظًا وتصميمًا مناسبًا أولًا.');
    }
    if (source.kind === 'quran' && ['quran-noor', 'quran-night'].includes(templateKey)) {
        return renderQuranLandscape(source, templateKey);
    }

    await document.fonts.load(`700 58px ${FONT}`);
    await document.fonts.load(`500 34px ${FONT}`);
    const canvas = document.createElement('canvas');
    canvas.width = template.width;
    canvas.height = template.height;
    const ctx = canvas.getContext('2d');
    if (!ctx) throw new Error('المتصفح لا يدعم إنشاء الصورة.');

    const isQuran = source.kind === 'quran';
    const isDark = templateKey === 'quran-emerald';
    const isEditorial = templateKey === 'tahriri';
    const isPortrait = templateKey === 'quran-portrait';
    const width = canvas.width;
    const height = canvas.height;
    ctx.fillStyle = isDark ? '#123C38' : isEditorial ? '#FBFCFA' : '#F8F7F1';
    ctx.fillRect(0, 0, width, height);

    if (templateKey === 'sharit') {
        ctx.fillStyle = '#203E3D';
        ctx.fillRect(0, 0, width, 178);
        ctx.fillStyle = '#D0AA75';
        ctx.fillRect(0, 178, width, 9);
        ctx.fillRect(100, 732, width - 200, 3);
    } else if (isEditorial) {
        ctx.fillStyle = '#0C7D73';
        ctx.fillRect(0, 0, width, 20);
        ctx.fillStyle = '#825361';
        ctx.fillRect(0, 20, 25, height - 20);
        ctx.fillRect(90, 754, 260, 9);
        ctx.fillStyle = '#E6EFEC';
        ctx.fillRect(85, 88, 250, 118);
        ctx.fillStyle = '#D9E4DF';
        ctx.fillRect(90, 250, width - 180, 3);
    } else if (isDark) {
        ctx.fillStyle = '#D9B77B';
        ctx.fillRect(92, 254, width - 184, 3);
        ctx.fillRect(92, 924, width - 184, 3);
        ctx.strokeStyle = '#56857C';
        ctx.lineWidth = 2;
        ctx.strokeRect(42, 42, width - 84, height - 84);
    } else {
        ctx.fillStyle = '#0A7668';
        ctx.fillRect(0, 0, 16, height);
        ctx.fillStyle = '#D1A872';
        ctx.fillRect(90, 246, width - 180, 3);
        ctx.fillRect(90, isPortrait ? 1740 : 733, width - 180, 3);
    }

    ctx.direction = 'rtl';
    ctx.textAlign = 'right';
    ctx.textBaseline = 'top';
    ctx.fillStyle = isDark || templateKey === 'sharit' ? '#F7F8F2' : '#116A60';
    ctx.font = `700 ${width === 1080 ? 60 : 72}px ${FONT}`;
    ctx.fillText('بلّغها', width - 95, templateKey === 'sharit' ? 43 : 62);

    ctx.fillStyle = isDark ? '#D9B77B' : isEditorial ? '#825361' : '#6A7A73';
    ctx.font = `500 35px ${FONT}`;
    const label = isQuran ? source.reference : 'حديث صحيح';
    ctx.fillText(label, width - 95, templateKey === 'sharit' ? 222 : isEditorial ? 300 : 193);

    const left = width === 1080 ? 95 : 105;
    const right = width - left;
    const bodyTop = templateKey === 'sharit' ? 305 : isEditorial ? 382 : isDark ? 338 : 321;
    const bodyBottom = templateKey === 'sharit' ? 700 : isEditorial ? 704 : isDark ? 862 : isPortrait ? 1650 : 702;
    const minFont = width === 1080 ? 36 : 38;
    let lines;
    let size;
    let lineHeight;
    for (size = width === 1080 ? 62 : 68; size >= minFont; size -= 2) {
        ctx.font = `700 ${size}px ${FONT}`;
        lines = linesFor(ctx, displayText(source).trim(), right - left);
        lineHeight = Math.round(size * (isQuran ? 1.65 : 1.5));
        if (lines.length * lineHeight <= bodyBottom - bodyTop) break;
    }
    if (size < minFont) {
        throw new Error('النص طويل على هذا التصميم. اختر تصميمًا أوسع أو آية/حديثًا أقصر؛ لن يُقص أي جزء من النص.');
    }

    ctx.fillStyle = isDark ? '#F8F6EC' : '#203D3A';
    ctx.font = `700 ${size}px ${FONT}`;
    let y = bodyTop + Math.max(0, (bodyBottom - bodyTop - lines.length * lineHeight) / 2);
    for (const line of lines) {
        if (line) ctx.fillText(line, right, y);
        y += lineHeight;
    }

    ctx.fillStyle = isDark ? '#BBD2CA' : '#55716B';
    ctx.font = `500 30px ${FONT}`;
    const footer = isQuran ? 'المصدر: Al Quran Cloud · quran-uthmani' : 'المصدر: HadeethEnc.com';
    ctx.fillText(footer, right, height - 103);
    if (!isQuran && source.attribution) {
        ctx.font = `500 33px ${FONT}`;
        const creditLines = linesFor(ctx, source.attribution, right - left);
        if (creditLines.length > 2) throw new Error('التخريج طويل على هذا التصميم. اختر التصميم العمودي.');
        creditLines.forEach((line, index) => ctx.fillText(line, right, height - 171 + index * 37));
    }

    return canvas;
}

export function canvasBlob(canvas) {
    return new Promise((resolve, reject) => {
        canvas.toBlob((blob) => blob ? resolve(blob) : reject(new Error('تعذر تصدير الصورة.')), 'image/png');
    });
}
