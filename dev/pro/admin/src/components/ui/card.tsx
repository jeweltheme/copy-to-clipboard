import type { ComponentProps, ReactNode } from "react";
import { cn } from "@/lib/utils";

export const Card = ({ className, ...props }: ComponentProps<"section">) => (
    <section className={cn("rounded-card border border-line-soft bg-card px-5 py-4 shadow-card", className)} {...props} />
);

export const CardTitle = ({ children, note, action }: { children: ReactNode; note?: ReactNode; action?: ReactNode }) => (
    <div className="mb-3 flex items-start gap-2">
        <div className="min-w-0">
            <h2 className="text-[13.5px] font-strong text-ink">{children}</h2>
            {note && <p className="text-[12px] text-mute">{note}</p>}
        </div>
        {action && <div className="ml-auto flex shrink-0 items-center gap-2">{action}</div>}
    </div>
);

export function Chip({ tone = "neutral", className, ...props }: ComponentProps<"span"> & { tone?: "accent" | "ok" | "warn" | "neutral" }) {
    const tones = { accent: "bg-accent-soft text-accent-ink", ok: "bg-ok-soft text-ok-strong", warn: "bg-warn-soft text-warn-ink", neutral: "bg-wash text-ink-3" };
    return <span className={cn("inline-flex items-center gap-1 whitespace-nowrap rounded-[20px] px-2 py-[2.5px] text-[11px] font-semibold", tones[tone], className)} {...props} />;
}

export const Skeleton = ({ className }: { className?: string }) => <div aria-hidden className={cn("animate-pulse rounded-ctl bg-rule/60", className)} />;

export const Empty = ({ title, icon, children, action }: { title: string; icon?: ReactNode; children?: ReactNode; action?: ReactNode }) => (
    <div className="flex flex-col items-center gap-1.5 px-6 py-12 text-center">
        {icon && <span aria-hidden className="mb-2 text-faint [&_svg]:size-9">{icon}</span>}
        <p className="text-[14px] font-semibold text-ink">{title}</p>
        {children && <p className="max-w-md text-[12.5px] text-mute">{children}</p>}
        {action && <div className="mt-3">{action}</div>}
    </div>
);

export const Problem = ({ message, retry, retryLabel }: { message: string; retry?: () => void; retryLabel?: string }) => (
    <div role="alert" className="flex items-center gap-3 rounded-box bg-danger-soft px-4 py-3 text-[12.5px] text-danger">
        {message}
        {retry && (
            <button type="button" onClick={retry} className="ml-auto cursor-pointer bg-transparent font-semibold text-danger underline">
                {retryLabel}
            </button>
        )}
    </div>
);
