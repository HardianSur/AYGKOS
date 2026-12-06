import { MapPin, Search } from 'lucide-react';
import { useEffect, useId, useState } from 'react';
import InputError from '@/components/input-error';
import { fieldClass } from '@/components/owner/kost-form/styles';
import { useDebouncedValue } from '@/hooks/use-debounced-value';
import { kosts as kostsRoute } from '@/routes/complaints';

export type KostOption = {
    id: string;
    name: string;
    city: string;
};

/**
 * Pemilih kost dengan pencarian nama/kota. Katalog demo berisi ratusan kost,
 * jadi daftar datar tidak dipakai; hasil dibatasi sepuluh dari server.
 */
export function KostCombobox({
    value,
    onChange,
    error,
}: {
    value: KostOption | null;
    onChange: (value: KostOption | null) => void;
    error?: string;
}) {
    const inputId = useId();
    const listId = useId();
    const [query, setQuery] = useState('');
    const [results, setResults] = useState<KostOption[]>([]);
    const [loading, setLoading] = useState(false);
    const [searched, setSearched] = useState(false);
    const debounced = useDebouncedValue(query, 300);

    useEffect(() => {
        const keyword = debounced.trim();

        if (keyword.length < 2) {
            setResults([]);
            setSearched(false);
            setLoading(false);

            return;
        }

        const controller = new AbortController();
        setLoading(true);

        fetch(kostsRoute.url({ query: { q: keyword } }), {
            signal: controller.signal,
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        })
            .then((response) =>
                response.ok ? (response.json() as Promise<KostOption[]>) : [],
            )
            .then((rows) => {
                setResults(rows);
                setSearched(true);
            })
            .catch((cause: unknown) => {
                if (
                    cause instanceof DOMException &&
                    cause.name === 'AbortError'
                ) {
                    return;
                }

                setResults([]);
                setSearched(true);
            })
            .finally(() => setLoading(false));

        return () => controller.abort();
    }, [debounced]);

    function select(option: KostOption): void {
        onChange(option);
        setQuery('');
        setResults([]);
        setSearched(false);
    }

    function changeQuery(next: string): void {
        setQuery(next);

        if (value !== null) {
            onChange(null);
        }
    }

    return (
        <div className="grid gap-2">
            <label htmlFor={inputId} className="text-sm font-medium text-ink">
                Kost yang dilaporkan
            </label>

            {value === null ? (
                <div className="relative">
                    <Search
                        className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-soft"
                        aria-hidden="true"
                    />
                    <input
                        id={inputId}
                        type="search"
                        value={query}
                        onChange={(event) => changeQuery(event.target.value)}
                        placeholder="Cari nama atau kota kost"
                        autoComplete="off"
                        role="combobox"
                        aria-expanded={results.length > 0}
                        aria-controls={listId}
                        aria-invalid={Boolean(error)}
                        aria-describedby={
                            error ? `${inputId}-error` : undefined
                        }
                        className={`${fieldClass} pl-9`}
                    />
                </div>
            ) : (
                <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-hairline bg-canvas px-3 py-2">
                    <span className="min-w-0 space-y-0.5">
                        <span className="block truncate text-sm font-semibold text-ink">
                            {value.name}
                        </span>
                        <span className="flex items-center gap-1 text-xs leading-4 text-ink-soft">
                            <MapPin className="size-3.5" aria-hidden="true" />
                            {value.city}
                        </span>
                    </span>
                    <button
                        type="button"
                        onClick={() => onChange(null)}
                        className="rounded-md px-2 py-1 text-sm font-medium text-ember-ink hover:bg-ember-wash focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none"
                    >
                        Ganti
                    </button>
                </div>
            )}

            {value === null && query.trim().length >= 2 && (
                <div
                    id={listId}
                    role="listbox"
                    aria-label="Hasil pencarian kost"
                    className="max-h-64 overflow-y-auto rounded-lg border border-hairline bg-surface"
                >
                    {loading ? (
                        <p className="px-3 py-2 text-sm text-ink-soft">
                            Mencari kost…
                        </p>
                    ) : results.length === 0 && searched ? (
                        <p className="px-3 py-2 text-sm text-ink-soft">
                            Tidak ada kost yang cocok.
                        </p>
                    ) : (
                        <ul className="divide-y divide-hairline">
                            {results.map((option) => (
                                <li key={option.id}>
                                    <button
                                        type="button"
                                        role="option"
                                        aria-selected="false"
                                        onClick={() => select(option)}
                                        className="flex w-full flex-col gap-0.5 px-3 py-2 text-left hover:bg-canvas focus-visible:bg-canvas focus-visible:outline-none"
                                    >
                                        <span className="text-sm font-medium text-ink">
                                            {option.name}
                                        </span>
                                        <span className="text-xs leading-4 text-ink-soft">
                                            {option.city}
                                        </span>
                                    </button>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            )}

            <InputError id={`${inputId}-error`} message={error} />
        </div>
    );
}
