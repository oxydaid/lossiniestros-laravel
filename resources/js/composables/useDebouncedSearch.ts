import { ref, watch } from 'vue';
import type { Ref } from 'vue';

/**
 * A search box value that calls `onSearch` 300 ms after the visitor stops typing.
 * `current` is the term the server last used, so back/forward navigation resets the box.
 */
export function useDebouncedSearch(
    current: () => string,
    onSearch: (term: string) => void,
): Ref<string> {
    const search = ref(current());
    let timer: ReturnType<typeof setTimeout> | undefined;

    watch(search, (value) => {
        clearTimeout(timer);
        if (value.trim() === current()) return;
        timer = setTimeout(() => onSearch(value.trim()), 300);
    });

    watch(current, (value) => {
        if (search.value.trim() !== value) search.value = value;
    });

    return search;
}
