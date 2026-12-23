export type ChatKind =
    | 'say'
    | 'me'
    | 'do'
    | 'phone'
    | 'radio'
    | 'dept'
    | 'mega'
    | 'low'
    | 'ad'
    | 'ooc';

export interface ChatLine {
    kind: ChatKind;
    /** The command as typed (/me, /r ...), shown in front of the line; '' for none. */
    command: string;
    /** Speaker written as "Alex Shandy: ...", shown in bold; '' for none. */
    name: string;
    body: string;
}

export interface ChatFormat {
    kind: ChatKind;
    label: string;
    /** What is typed in front of the line; empty for regular chat. */
    command: string;
    aliases: string[];
    /** Text colour, from the SA-MP colour sheet. */
    color: string;
}

export const CHAT_FORMATS: ChatFormat[] = [
    {
        kind: 'say',
        label: 'Chat',
        command: '',
        aliases: [],
        color: 'text-white',
    },
    {
        kind: 'me',
        label: '/me',
        command: '/me',
        aliases: [],
        color: 'text-[#c2a2da]',
    },
    {
        kind: 'do',
        label: '/do',
        command: '/do',
        aliases: [],
        color: 'text-[#c2a2da]',
    },
    {
        kind: 'phone',
        label: 'Phone',
        command: '/p',
        aliases: ['/phone'],
        color: 'text-[#ffff00]',
    },
    {
        kind: 'radio',
        label: 'Radio',
        command: '/r',
        aliases: ['/radio'],
        color: 'text-[#3d7bff]',
    },
    {
        kind: 'dept',
        label: 'Dept',
        command: '/d',
        aliases: ['/dep', '/department'],
        color: 'text-[#e57373]',
    },
    {
        kind: 'mega',
        label: 'Megaphone',
        command: '/m',
        aliases: ['/megaphone'],
        color: 'text-[#ffff00]',
    },
    {
        kind: 'low',
        label: 'Low',
        command: '/low',
        aliases: ['/l'],
        color: 'text-[#9e9e9e]',
    },
    {
        kind: 'ad',
        label: 'Ads',
        command: '/ad',
        aliases: ['/advertisement'],
        color: 'text-[#43a047]',
    },
    // Written as (( text )), so it has no command.
    {
        kind: 'ooc',
        label: 'OOC',
        command: '',
        aliases: [],
        color: 'text-white/40',
    },
];

export const CHAT_COLORS = Object.fromEntries(
    CHAT_FORMATS.map((format) => [format.kind, format.color]),
) as Record<ChatKind, string>;

const BY_COMMAND = new Map(
    CHAT_FORMATS.flatMap((format) =>
        format.command
            ? [format.command, ...format.aliases].map(
                  (command) => [command, format.kind] as const,
              )
            : [],
    ),
);

const TIMESTAMP = /^\s*\[\d{1,2}:\d{2}(:\d{2})?\]\s*/;
const COMMAND = /^(\/[a-z]+)(?:\s+(.*))?$/is;
// "Alex Shandy: ...", "Carlos says : ..." or "Kimberly ( Italian Accent ) Says:...": a capitalised name, then a colon.
const NAME = /^(\p{Lu}[\p{L}\p{M}_ .'()-]{1,59}?)\s*:\s*(.*)$/su;

function splitName(text: string): { name: string; body: string } {
    const [, name = '', body = text] = text.match(NAME) ?? [];
    return { name, body };
}

// Accepts typed commands (/me, /r, /low ...), "Name: text" and pasted SA-MP chatlog lines ("* Name ..." or "*Name ..." / "* ... (( Name ))").
export function parseChatlog(raw: string): ChatLine[] {
    return raw
        .split('\n')
        .map((line) => line.replace(TIMESTAMP, '').trim())
        .filter(Boolean)
        .map((line): ChatLine => {
            const [, command = '', rest = ''] = line.match(COMMAND) ?? [];
            const kind = BY_COMMAND.get(command.toLowerCase());
            if (kind) return { kind, command, ...splitName(rest) };
            if (/^\*\s*\p{L}/u.test(line))
                return {
                    kind: /\(\(.*\)\)$/.test(line) ? 'do' : 'me',
                    command: '',
                    name: '',
                    body: line,
                };
            if (line.startsWith('(('))
                return { kind: 'ooc', command: '', name: '', body: line };
            return { kind: 'say', command: '', ...splitName(line) };
        });
}

/** Rewrites one typed line into the given format, replacing any format it already has. */
export function applyFormat(line: string, kind: ChatKind): string {
    let text = line.trim();
    const [, command = '', rest = ''] = text.match(COMMAND) ?? [];
    if (BY_COMMAND.has(command.toLowerCase())) text = rest.trim();
    else if (/^\(\(.*\)\)$/s.test(text)) text = text.slice(2, -2).trim();

    // An empty line gets just the prefix, ready to type after.
    if (kind === 'ooc') return `(( ${text} ))`;
    const { command: prefix } = CHAT_FORMATS.find((f) => f.kind === kind)!;

    return prefix ? `${prefix} ${text}` : text;
}

/** Puts "Name: " in front of the text of a line, after its command, replacing a name already there. */
export function applyName(line: string, name: string): string {
    const text = line.trim();
    if (text.startsWith('((')) return text;

    const [, command = '', rest = ''] = text.match(COMMAND) ?? [];
    const typed = BY_COMMAND.has(command.toLowerCase());
    const body = splitName(typed ? rest.trim() : text).body.trim();

    return `${typed ? `${command} ` : ''}${name}: ${body}`;
}
