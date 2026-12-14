import { ref } from 'vue';

const joinModalOpen = ref(false);

export function useJoinModal() {
    function openJoinModal() {
        joinModalOpen.value = true;
    }

    function closeJoinModal() {
        joinModalOpen.value = false;
    }

    return {
        joinModalOpen,
        openJoinModal,
        closeJoinModal,
    };
}
