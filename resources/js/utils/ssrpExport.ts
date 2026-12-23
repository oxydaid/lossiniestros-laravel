import type { StoryPanel } from '@/types/content';
import { CHAT_COLORS, parseChatlog, type ChatLine } from '@/utils/chatlog';

/** Same look as SsrpPanel, drawn at the screenshot's own resolution. */
const FONT_RATIO = 0.015; // 1.5cqw
const PAD_X = 0.015;
const CHAT_WIDTH = 0.5; // w-1/2
const PAD_Y = 0.012;
const LINE_HEIGHT = 1.25; // leading-tight

/** "text-[#c2a2da]" -> "#c2a2da", "text-white/40" -> 40% white. */
export function chatColor(line: ChatLine): string {
    const css = CHAT_COLORS[line.kind];
    const hex = css.match(/#[0-9a-f]{6}/i);
    if (hex) return hex[0];
    const alpha = css.match(/\/(\d+)/);
    return alpha ? `rgba(255,255,255,${Number(alpha[1]) / 100})` : '#ffffff';
}

type Word = { text: string; bold: boolean };

const letters = new Intl.Segmenter(undefined, { granularity: 'grapheme' });

function words(line: ChatLine): Word[] {
    const parts: Word[] = [];
    const push = (text: string, bold: boolean) =>
        text
            .split(/(?<=\s)/)
            .filter(Boolean)
            .forEach((w) => parts.push({ text: w, bold }));
    if (line.command) push(`${line.command} `, false);
    if (line.name) push(`${line.name}: `, true);
    push(line.body, false);
    return parts;
}

/** Splits one chat line into rows that fit the width, like break-words does on the page. */
export function wrapLine(
    line: ChatLine,
    maxWidth: number,
    measure: (word: Word) => number,
): Word[][] {
    const rows: Word[][] = [[]];
    let x = 0;
    // A word wider than the row is cut into letters, like break-words does.
    const pieces = words(line).flatMap((word) =>
        measure(word) > maxWidth
            ? [...letters.segment(word.text)].map(({ segment }) => ({
                  text: segment,
                  bold: word.bold,
              }))
            : [word],
    );
    for (const word of pieces) {
        const w = measure(word);
        if (x + w > maxWidth && rows[rows.length - 1].length) {
            rows.push([]);
            x = 0;
        }
        rows[rows.length - 1].push(word);
        x += w;
    }
    return rows;
}

function loadImage(src: string): Promise<HTMLImageElement> {
    return new Promise((resolve, reject) => {
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.onload = () => resolve(img);
        img.onerror = () =>
            reject(
                new Error(
                    'Gambar panel gagal dimuat. Gambar dari situs lain hanya bisa diekspor setelah di-upload ke sini.',
                ),
            );
        img.src = src;
    });
}

export async function exportPanelPng(panel: StoryPanel, fileName: string) {
    const img = await loadImage(panel.image_url);
    const canvas = document.createElement('canvas');
    canvas.width = img.naturalWidth;
    canvas.height = img.naturalHeight;
    const ctx = canvas.getContext('2d');
    if (!ctx) throw new Error('Browser tidak mendukung ekspor gambar.');
    ctx.drawImage(img, 0, 0);

    const W = canvas.width;
    const scale = (panel.chat_scale ?? 100) / 100;
    const size = Math.max(12 * scale, W * FONT_RATIO * scale);
    const lineHeight = size * LINE_HEIGHT;
    const padX = W * PAD_X;
    const padY = W * PAD_Y;
    const family = getComputedStyle(document.body).fontFamily || 'sans-serif';
    const font = (bold: boolean) => `${bold ? 700 : 600} ${size}px ${family}`;
    const measure = (word: Word) => {
        ctx.font = font(word.bold);
        return ctx.measureText(word.text).width;
    };

    ctx.textBaseline = 'top';
    ctx.lineJoin = 'round';
    ctx.strokeStyle = '#000';
    ctx.lineWidth = Math.max(2, size * 0.22);

    const draw = (text: string, place: 'top' | 'bottom') => {
        const rows = parseChatlog(text).flatMap((line) =>
            wrapLine(line, W * CHAT_WIDTH - padX * 2, measure).map((row) => ({
                line,
                row,
            })),
        );
        let y =
            place === 'top'
                ? padY
                : canvas.height - padY - rows.length * lineHeight;
        for (const { line, row } of rows) {
            let x = padX;
            ctx.fillStyle = chatColor(line);
            for (const word of row) {
                ctx.font = font(word.bold);
                ctx.strokeText(word.text, x, y);
                ctx.fillText(word.text, x, y);
                x += ctx.measureText(word.text).width;
            }
            y += lineHeight;
        }
    };
    if (panel.text) draw(panel.text, 'top');
    if (panel.text_bottom) draw(panel.text_bottom, 'bottom');

    const blob = await new Promise<Blob | null>((resolve) => {
        try {
            canvas.toBlob(resolve, 'image/png');
        } catch {
            // A picture from another site without CORS taints the canvas.
            resolve(null);
        }
    });
    if (!blob)
        throw new Error(
            'Gambar dari situs lain tidak bisa diekspor. Upload gambarnya ke sini dulu.',
        );

    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = `${fileName}.png`;
    link.click();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
}
