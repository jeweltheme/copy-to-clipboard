import { useId, useState } from "react";
import { __, _n, sprintf, type Report } from "@/lib/types";
import { number } from "@/lib/utils";

const copies = (count: number) => sprintf(_n("%s copy", "%s copies", count, "copy-to-clipboard"), number(count));

const parse = (date: string) => new Date(date.length > 10 ? date.replace(" ", "T") : `${date}T00:00`);
const dateLabel = (date: string) =>
    date.length > 10
        ? parse(date).toLocaleString(undefined, { month: "short", day: "numeric", hour: "2-digit", minute: "2-digit" })
        : parse(date).toLocaleDateString(undefined, { month: "short", day: "numeric" });

/** A round number at or above the highest value, that also halves to a whole one. */
function ceiling(max: number) {
    const step = 10 ** Math.floor(Math.log10(Math.max(max, 1)));
    return [2, 4, 6, 8, 10, 20].map((n) => n * step).find((n) => n >= max) ?? max;
}

export function TrendChart({ data }: { data: Report["trend"] }) {
    const id = useId();
    const [active, setActive] = useState<number | null>(null);
    const width = 1000;
    const height = 220;
    const top = ceiling(Math.max(...data.map((point) => point.count)));
    const x = (index: number) => (data.length > 1 ? (index / (data.length - 1)) * width : width / 2);
    const y = (count: number) => height - (count / top) * height;
    const line = data.map((point, index) => `${index ? "L" : "M"}${x(index)},${y(point.count)}`).join("");
    const labels = [...new Set([0, 1, 2, 3, 4].map((n) => Math.round((n / 4) * (data.length - 1))))];
    const point = active === null ? null : data[active];

    return (
        <figure className="m-0">
            <div className="flex gap-3">
                <div aria-hidden className="flex w-8 flex-col justify-between text-right text-[11px] tabular-nums text-mute" style={{ height: height + 16, margin: "-8px 0" }}>
                    <span>{number(top)}</span>
                    <span>{number(top / 2)}</span>
                    <span>0</span>
                </div>
                <div
                    className="relative min-w-0 flex-1"
                    style={{ height }}
                    onPointerMove={(event) => {
                        const box = event.currentTarget.getBoundingClientRect();
                        setActive(Math.max(0, Math.min(data.length - 1, Math.round(((event.clientX - box.left) / box.width) * (data.length - 1)))));
                    }}
                    onPointerLeave={() => setActive(null)}
                >
                    <svg viewBox={`0 0 ${width} ${height}`} preserveAspectRatio="none" className="block size-full overflow-visible" role="img" aria-label={__("Copies over time. The table below has every value.", "copy-to-clipboard")}>
                        <defs>
                            <linearGradient id={id} x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0" stopColor="#5754d2" stopOpacity=".18" />
                                <stop offset="1" stopColor="#5754d2" stopOpacity="0" />
                            </linearGradient>
                        </defs>
                        {[0, 0.5, 1].map((n) => (
                            <line key={n} x1="0" x2={width} y1={n * height} y2={n * height} stroke="#e4e4e7" vectorEffect="non-scaling-stroke" />
                        ))}
                        <path d={`${line}L${x(data.length - 1)},${height}L${x(0)},${height}Z`} fill={`url(#${id})`} />
                        <path d={line} fill="none" stroke="#5754d2" strokeWidth="2" strokeLinejoin="round" vectorEffect="non-scaling-stroke" />
                    </svg>
                    {point && active !== null && (
                        <>
                            <span className="pointer-events-none absolute inset-y-0 w-px bg-line-strong" style={{ left: `${(x(active) / width) * 100}%` }} />
                            <span className="pointer-events-none absolute size-2.5 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-white bg-accent" style={{ left: `${(x(active) / width) * 100}%`, top: y(point.count) }} />
                            <span
                                className="pointer-events-none absolute top-0 z-10 whitespace-nowrap rounded-chip bg-ink px-2.5 py-1.5 text-[11.5px] text-white"
                                style={{ left: `${(x(active) / width) * 100}%`, transform: `translateX(${active > data.length / 2 ? "calc(-100% - 10px)" : "10px"})` }}
                            >
                                <b className="font-semibold">{copies(point.count)}</b> · {dateLabel(point.date)}
                            </span>
                        </>
                    )}
                </div>
            </div>
            <div aria-hidden className="ml-11 mt-2 flex justify-between text-[11px] text-mute">
                {labels.map((index) => (
                    <span key={index}>{dateLabel(data[index].date)}</span>
                ))}
            </div>
            <details className="mt-3 text-[12px] text-ink-3">
                <summary className="cursor-pointer">{__("Show as table", "copy-to-clipboard")}</summary>
                <div className="mt-2 max-h-60 overflow-auto">
                    <table className="w-full max-w-sm text-left tabular-nums">
                        <tbody>
                            {data.map((row) => (
                                <tr key={row.date}>
                                    <th scope="row" className="py-1 font-normal">{dateLabel(row.date)}</th>
                                    <td className="py-1 text-right">{number(row.count)}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </details>
        </figure>
    );
}

/** Copies for each hour of the day. */
export function HourChart({ hours }: { hours: number[] }) {
    const max = Math.max(...hours, 1);
    const label = (hour: number) => new Date(2000, 0, 1, hour).toLocaleTimeString(undefined, { hour: "numeric" });
    return (
        <div>
            <div className="flex h-28 items-end gap-[2px]">
                {hours.map((count, hour) => (
                    <div key={hour} title={`${label(hour)}: ${copies(count)}`} className="flex h-full flex-1 items-end">
                        <span
                            role="img"
                            aria-label={`${label(hour)}: ${copies(count)}`}
                            className={`block w-full rounded-t-[4px] ${count && count === max ? "bg-accent" : "bg-accent-pale"}`}
                            style={{ height: count ? `max(3px, ${(count / max) * 100}%)` : 1 }}
                        />
                    </div>
                ))}
            </div>
            <div aria-hidden className="mt-1.5 flex justify-between text-[11px] text-mute">
                {[0, 6, 12, 18, 23].map((hour) => (
                    <span key={hour}>{label(hour)}</span>
                ))}
            </div>
        </div>
    );
}

/** Names with their counts, longest bar first. */
export function BarList({ rows }: { rows: { name: string; count: number; href?: string }[] }) {
    if (!rows.length) {
        return <p className="py-4 text-[12.5px] text-mute">{__("Nothing in this period.", "copy-to-clipboard")}</p>;
    }
    const max = Math.max(...rows.map((row) => row.count));
    return (
        <ul className="flex flex-col gap-2.5">
            {rows.map((row, index) => (
                <li key={index}>
                    <div className="flex items-baseline gap-3 text-[12.5px]">
                        {row.href ? (
                            <a href={row.href} className="min-w-0 truncate text-ink-2 hover:text-accent">
                                {row.name}
                            </a>
                        ) : (
                            <span className="min-w-0 truncate text-ink-2">{row.name}</span>
                        )}
                        <span className="ml-auto font-medium tabular-nums text-ink">{number(row.count)}</span>
                    </div>
                    <div className="mt-1 h-1.5 rounded-full bg-wash">
                        <div className="h-full rounded-full bg-accent" style={{ width: `${(row.count / max) * 100}%` }} />
                    </div>
                </li>
            ))}
        </ul>
    );
}
