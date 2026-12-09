export function ChartEmpty({ message }: { message: string }) {
    return (
        <div className="flex h-full items-center justify-center">
            <p className="max-w-[40ch] text-center text-sm leading-[22px] text-ink-soft">
                {message}
            </p>
        </div>
    );
}
