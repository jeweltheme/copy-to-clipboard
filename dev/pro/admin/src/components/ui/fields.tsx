import * as SwitchPrimitive from "@radix-ui/react-switch";
import type { ComponentProps, ReactNode } from "react";
import { cn } from "@/lib/utils";

const field =
    "h-8.5 w-full rounded-[10px] border border-line-strong bg-card px-3 text-[12.5px] text-ink placeholder:text-faint focus:border-accent focus:outline-2 focus:outline-accent-line";

export const Input = ({ className, ...props }: ComponentProps<"input">) => <input className={cn(field, className)} {...props} />;

const arrow =
    "bg-[url('data:image/svg+xml;charset=utf-8,%3Csvg%20xmlns=%22http://www.w3.org/2000/svg%22%20width=%2212%22%20height=%2212%22%20viewBox=%220%200%2024%2024%22%20fill=%22none%22%20stroke=%22%2371717a%22%20stroke-width=%222%22%3E%3Cpath%20d=%22m6%209%206%206%206-6%22/%3E%3C/svg%3E')] bg-no-repeat bg-[right_10px_center]";

export function Select({ className, options, ...props }: Omit<ComponentProps<"select">, "children"> & { options: [value: string, label: string][] }) {
    return (
        <select className={cn(field, "cursor-pointer appearance-none pr-8", arrow, className)} {...props}>
            {options.map(([value, label]) => (
                <option key={value} value={value}>
                    {label}
                </option>
            ))}
        </select>
    );
}

export const Switch = ({ className, ...props }: ComponentProps<typeof SwitchPrimitive.Root>) => (
    <SwitchPrimitive.Root
        className={cn(
            "relative inline-block align-middle h-5 w-8.5 shrink-0 cursor-pointer rounded-[10px] bg-faint p-0 transition-colors data-[state=checked]:bg-ok disabled:cursor-wait disabled:opacity-60",
            className
        )}
        {...props}
    >
        <SwitchPrimitive.Thumb className="absolute left-[2.5px] top-[2.5px] size-3.75 rounded-full bg-white transition-transform data-[state=checked]:translate-x-3.5" />
    </SwitchPrimitive.Root>
);

/** One choice of a few. */
export function Segmented<T extends string>({ value, onChange, options, label }: { value: T; onChange: (value: T) => void; options: [T, ReactNode][]; label: string }) {
    return (
        <div role="group" aria-label={label} className="inline-flex max-w-full shrink-0 self-start overflow-x-auto rounded-ctl border border-line-strong bg-card">
            {options.map(([option, text]) => (
                <button
                    key={option}
                    type="button"
                    aria-pressed={value === option}
                    onClick={() => onChange(option)}
                    className={cn(
                        "cursor-pointer whitespace-nowrap border-l border-line-strong px-3.5 py-1.5 text-[12px] transition-colors first:border-l-0 focus-visible:-outline-offset-2",
                        value === option ? "bg-accent-soft font-semibold text-accent-ink" : "bg-transparent text-ink-2 hover:bg-wash"
                    )}
                >
                    {text}
                </button>
            ))}
        </div>
    );
}

/** A label over its control. */
export function Field({ label, help, children, className }: { label: string; help?: ReactNode; children: ReactNode; className?: string }) {
    return (
        <label className={cn("flex min-w-0 flex-col gap-1.5", className)}>
            <span className="text-[12px] font-medium text-ink-2">{label}</span>
            {children}
            {help && <span className="text-[11.5px] text-mute">{help}</span>}
        </label>
    );
}

export function SwitchField({ label, help, ...props }: { label: string; help?: string } & Pick<ComponentProps<typeof Switch>, "checked" | "onCheckedChange">) {
    return (
        <label className="flex cursor-pointer items-center gap-3">
            <span className="flex-1">
                <span className="block text-[12.5px] font-medium text-ink-2">{label}</span>
                {help && <span className="text-[11.5px] text-mute">{help}</span>}
            </span>
            <Switch {...props} />
        </label>
    );
}
