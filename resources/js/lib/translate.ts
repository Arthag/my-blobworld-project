// Pure translation helpers. They have no React dependency so they can be tested with `npm run test:i18n`.
// The plural syntax is Laravel's (`trans_choice`), so one catalog entry works on the server and in the browser:
//   '{1} :count coin|[2,*] :count coins'      explicit counts and ranges
//   'one thing|many things'                   two forms: count 1, then everything else

export type Replacements = Record<string, string | number>;

/** Picks the form of a pipe-separated plural entry for `count` (same rules as Laravel's trans_choice). */
export function choosePlural(text: string, count: number): string {
    const parts = text.split('|');
    const unconditional: string[] = [];

    for (const part of parts) {
        const match = /^(?:\{(\d+)\}|\[(\d+),(\d+|\*)\])\s*([\s\S]*)$/.exec(part);
        if (!match) {
            unconditional.push(part);
            continue;
        }
        const [, exact, from, to, body] = match;
        if (exact !== undefined) {
            if (count === Number(exact)) {
                return body ?? '';
            }
        } else if (count >= Number(from) && (to === '*' || count <= Number(to))) {
            return body ?? '';
        }
    }

    if (unconditional.length === 0) {
        return text;
    }
    return (count === 1 ? unconditional[0] : unconditional[1] ?? unconditional[0]) ?? text;
}

/**
 * Replaces `:name` placeholders. Numbers are formatted for the locale ("1.234,5" in German); strings are
 * inserted as they are. Longer names are replaced first, so `:count` can never clobber `:counter`.
 */
export function fill(text: string, replacements: Replacements, locale: string): string {
    const formatter = new Intl.NumberFormat(locale);
    let result = text;
    for (const name of Object.keys(replacements).sort((a, b) => b.length - a.length)) {
        const value = replacements[name] as string | number;
        result = result.replaceAll(`:${name}`, typeof value === 'number' ? formatter.format(value) : value);
    }
    return result;
}

/** Looks a key up. A missing key renders as the key itself and is reported once through `onMissing`. */
export function translate(
    translations: Record<string, string>,
    locale: string,
    key: string,
    replacements: Replacements = {},
    count?: number,
    onMissing?: (key: string) => void,
): string {
    const entry = translations[key];
    if (entry === undefined) {
        onMissing?.(key);
        return key;
    }
    const text = count === undefined ? entry : choosePlural(entry, count);
    return fill(text, count === undefined ? replacements : { count, ...replacements }, locale);
}
