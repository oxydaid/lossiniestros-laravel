import { ref } from 'vue';

export function useCrudModal<TForm, TDelete = unknown>(
    createEmptyForm: () => TForm,
) {
    const editorOpen = ref(false);
    const editingId = ref<number | null>(null);
    const saving = ref(false);
    const form = ref<TForm>(createEmptyForm());
    const deleteTarget = ref<TDelete | null>(null);

    function openCreate(initial?: TForm) {
        editingId.value = null;
        form.value = initial ?? createEmptyForm();
        editorOpen.value = true;
    }

    function openEdit(id: number, mappedForm: TForm) {
        editingId.value = id;
        form.value = mappedForm;
        editorOpen.value = true;
    }

    function closeEditor() {
        editorOpen.value = false;
    }

    function requestDelete(target: TDelete) {
        deleteTarget.value = target;
    }

    function clearDelete() {
        deleteTarget.value = null;
    }

    return {
        editorOpen,
        editingId,
        saving,
        form,
        deleteTarget,
        openCreate,
        openEdit,
        closeEditor,
        requestDelete,
        clearDelete,
    };
}
