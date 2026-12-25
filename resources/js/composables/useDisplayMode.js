import { computed, ref, watch } from 'vue';

const MODE_STORAGE_KEY = 'dashboard_display_mode';
const APP_MODE_KEY = 'app_display_mode';

function readStoredMode() {
    try {
        const stored = localStorage.getItem(APP_MODE_KEY) || localStorage.getItem(MODE_STORAGE_KEY);
        if (stored === 'simple' || stored === 'detailed') return stored;
    } catch {}
    return 'simple';
}

const displayMode = ref(readStoredMode());

export function useDisplayMode() {
    function setDisplayMode(mode) {
        if (displayMode.value === mode) return;
        displayMode.value = mode;
        try {
            localStorage.setItem(APP_MODE_KEY, mode);
            localStorage.setItem(MODE_STORAGE_KEY, mode);
        } catch {}
    }

    function toggleDisplayMode() {
        setDisplayMode(displayMode.value === 'simple' ? 'detailed' : 'simple');
    }

    return {
        displayMode,
        isSimple: computed(() => displayMode.value === 'simple'),
        isDetailed: computed(() => displayMode.value === 'detailed'),
        setDisplayMode,
        toggleDisplayMode,
    };
}
