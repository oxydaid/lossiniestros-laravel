import { ref } from 'vue';

export interface ToastItem {
    id: number;
    type: 'success' | 'error' | 'info';
    message: string;
}

const items = ref<ToastItem[]>([]);
let counter = 1;

export function useToast() {
    function dismiss(id: number) {
        items.value = items.value.filter((item) => item.id !== id);
    }

    function show(
        message: string,
        type: ToastItem['type'] = 'info',
        durationMs = 3800,
    ) {
        const id = counter++;
        items.value.push({ id, type, message });
        setTimeout(() => dismiss(id), durationMs);
    }

    function success(message: string) {
        show(message, 'success');
    }

    function error(message: string) {
        show(message, 'error', 5000);
    }

    return { items, show, success, error, dismiss };
}
