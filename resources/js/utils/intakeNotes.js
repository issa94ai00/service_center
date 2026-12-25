/**
 * The intake card's record lives inside the repair's internal notes as tagged
 * text — "[نمط القفل: 1-2-3]", "[رمز PIN: 1234]", "[فحص الاستلام: …]" — so it
 * prints, searches and survives without a schema change. This file is the one
 * place that writes those tags and reads them back, so the form, the card and
 * the details panel agree on the format.
 */

export const CHECK_ITEMS = [
    { key: 'screen', label: 'الشاشة واللمس', icon: '📱' },
    { key: 'camera', label: 'الكاميرات', icon: '📷' },
    { key: 'biometrics', label: 'بصمة/FaceID', icon: '🫆' },
    { key: 'charging', label: 'الشحن والبطارية', icon: '🔋' },
    { key: 'audio', label: 'المايك والسماعة', icon: '🎙️' },
    { key: 'network', label: 'الواي فاي والشبكة', icon: '📶' },
    { key: 'buttons', label: 'أزرار الصوت والباور', icon: '🔘' },
    { key: 'chassis', label: 'الهيكل والكسور', icon: '🧱' },
];

const TAGS = {
    pattern: /\[نمط القفل:\s*([\d-]+)\]/,
    pin: /\[رمز PIN:\s*([^\]]*)\]/,
    password: /\[كلمة المرور:\s*([^\]]*)\]/,
    check: /\[فحص الاستلام:\s*([^\]]*)\]/,
};

const ANY_TAG = /\s*\[(?:نمط القفل|رمز PIN|كلمة المرور|فحص الاستلام):[^\]]*\]/g;

/** An empty intake: nothing recorded, every check still pending. */
export function emptyIntake() {
    return {
        lockType: 'none',
        pattern: [],
        pin: '',
        password: '',
        checks: Object.fromEntries(CHECK_ITEMS.map((item) => [item.key, 'untested'])),
    };
}

/** Read an intake back out of saved notes; `rest` is the notes without the tags. */
export function parseIntake(notes = '') {
    const text = String(notes ?? '');
    const intake = emptyIntake();

    const pattern = text.match(TAGS.pattern);
    const pin = text.match(TAGS.pin);
    const password = text.match(TAGS.password);

    if (pattern) {
        intake.lockType = 'pattern';
        intake.pattern = pattern[1].split('-').map(Number).filter((n) => n >= 1 && n <= 9);
    } else if (pin) {
        intake.lockType = 'pin';
        intake.pin = pin[1].trim();
    } else if (password) {
        intake.lockType = 'password';
        intake.password = password[1].trim();
    }

    const check = text.match(TAGS.check);
    if (check) {
        for (const part of check[1].split('|')) {
            const [head, list = ''] = part.split(/:(.*)/s);
            const status = head.includes('عيوب') ? 'broken' : head.includes('سليم') ? 'ok' : null;
            if (!status) continue;
            for (const label of list.split('،').map((s) => s.trim()).filter(Boolean)) {
                const item = CHECK_ITEMS.find((i) => i.label === label);
                if (item) intake.checks[item.key] = status;
            }
        }
    }

    return { intake, rest: stripIntake(text) };
}

/** Notes with every intake tag removed, for showing or re-tagging. */
export function stripIntake(notes = '') {
    return String(notes ?? '')
        .replace(ANY_TAG, '')
        .replace(/\n{3,}/g, '\n\n')
        .trim();
}

/** The tags for one intake, in the format parseIntake reads. Empty when nothing was recorded. */
export function formatIntake(intake) {
    const parts = [];

    if (intake.lockType === 'pattern' && intake.pattern.length) {
        parts.push(`[نمط القفل: ${intake.pattern.join('-')}]`);
    } else if (intake.lockType === 'pin' && intake.pin) {
        parts.push(`[رمز PIN: ${intake.pin}]`);
    } else if (intake.lockType === 'password' && intake.password) {
        // "]" would end the tag early, and a password is the one field where it can appear.
        parts.push(`[كلمة المرور: ${intake.password.replace(/\]/g, ')')}]`);
    }

    const labelsWith = (status) => CHECK_ITEMS.filter((i) => intake.checks[i.key] === status).map((i) => i.label);
    const broken = labelsWith('broken');
    const ok = labelsWith('ok');
    const sections = [];
    if (broken.length) sections.push(`عيوب مستلمة: ${broken.join('، ')}`);
    if (ok.length) sections.push(`سليم: ${ok.join('، ')}`);
    if (sections.length) parts.push(`[فحص الاستلام: ${sections.join(' | ')}]`);

    return parts.join(' ');
}

/** Free-text notes plus the intake tags, ready to save. */
export function mergeIntake(notes, intake) {
    const rest = stripIntake(notes);
    const tags = formatIntake(intake);
    return [rest, tags].filter(Boolean).join('\n');
}

/**
 * Android fills in a dot the line passes straight over (1→3 takes 2 on the way)
 * unless it is already used; the record has to match what the phone will accept.
 */
export function bridgeDot(from, to, used) {
    const r1 = Math.floor((from - 1) / 3);
    const c1 = (from - 1) % 3;
    const r2 = Math.floor((to - 1) / 3);
    const c2 = (to - 1) % 3;
    if ((r1 + r2) % 2 || (c1 + c2) % 2) return null;
    const mid = ((r1 + r2) / 2) * 3 + (c1 + c2) / 2 + 1;
    return mid !== from && mid !== to && !used.includes(mid) ? mid : null;
}
