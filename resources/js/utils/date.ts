/** 'YYYY-MM-DD' to "5 Desember 2026"; '' stays ''. */
export function formatDate(value: string): string {
    if (!value) return '';
    return new Date(`${value}T00:00:00`).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

/** A local date as 'YYYY-MM-DD', the form date inputs and the server use. */
export function toDateInput(date: Date): string {
    const pad = (n: number) => String(n).padStart(2, '0');
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}
