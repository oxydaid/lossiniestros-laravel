const escapeHtml = (text: string): string =>
    text.replace(/[&<>"']/g, (char) => `&#${char.charCodeAt(0)};`);

const INLINE_STYLES = [
    ['*', 'strong'],
    ['_', 'em'],
    ['~', 's'],
] as const;

/**
 * WhatsApp formatting as safe HTML: the text is escaped, so only the tags added here survive.
 * Show it inside an element with `whitespace-pre-line`.
 */
export function renderWhatsAppText(text: string): string {
    const stash: string[] = [];
    const keep = (html: string) => `\0${stash.push(html) - 1}\0`;
    const code = (content: string) =>
        keep(
            `<code class="font-mono whitespace-pre-wrap">${escapeHtml(content)}</code>`,
        );

    // Code and links are set aside first, so a * or _ inside them stays as typed.
    const source = text
        .replaceAll('\0', '')
        .replace(/```([\s\S]+?)```/g, (_, content: string) => code(content))
        .replace(/`([^`\n]+)`/g, (_, content: string) => code(content))
        .replace(/https?:\/\/[^\s<>"\0]*[^\s<>"\0'.,;:!?)*_~]/g, (url) =>
            keep(
                `<a href="${escapeHtml(url)}" target="_blank" rel="noopener nofollow" class="text-gold underline">${escapeHtml(url)}</a>`,
            ),
        );

    let html = escapeHtml(source)
        .replace(
            /^&#62; ?(.*)\n?/gm,
            '<blockquote class="border-l-2 border-gold/50 pl-3">$1</blockquote>',
        )
        .replace(/^[*-] (?=\S)/gm, '• ');

    for (const [mark, tag] of INLINE_STYLES) {
        // Only at word edges, so 2*3*4 and nama_file_ini are left alone.
        const styled = new RegExp(
            `(?<![\\p{L}\\p{N}])[${mark}]([^\\s${mark}](?:[^\\n${mark}]*[^\\s${mark}])?)[${mark}](?![\\p{L}\\p{N}])`,
            'gu',
        );
        html = html.replace(styled, `<${tag}>$1</${tag}>`);
    }

    return html.replace(/\0(\d+)\0/g, (_, index: string) => stash[+index]);
}
