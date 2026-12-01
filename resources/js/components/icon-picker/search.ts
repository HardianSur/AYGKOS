const SEPARATOR = /[\s-]+/;

/**
 * Menyaring nama ikon dengan pencocokan awalan kata.
 *
 * Setiap token pada `query` harus menjadi awalan salah satu kata pada slug,
 * sehingga "paw print", "paw-print", dan "PAW" sama-sama menemukan `paw-print`.
 */
export function searchIcons(
    names: readonly string[],
    query: string,
    limit = 20,
): string[] {
    const tokens = query
        .toLowerCase()
        .split(SEPARATOR)
        .filter((token) => token !== '');

    if (tokens.length === 0) {
        return names.slice(0, limit);
    }

    return names
        .filter((name) => {
            const words = name.split('-');

            return tokens.every((token) =>
                words.some((word) => word.startsWith(token)),
            );
        })
        .slice(0, limit);
}
