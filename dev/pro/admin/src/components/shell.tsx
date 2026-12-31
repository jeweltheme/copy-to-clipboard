import { ChevronDown, ChevronLeft, Clipboard, LifeBuoy, Plus } from "lucide-react";
import { useState, type ReactNode } from "react";
import { Link, NavLink } from "react-router-dom";
import { Button } from "@/components/ui/button";
import { __, boot } from "@/lib/types";
import { cn } from "@/lib/utils";

const NAV: [string, string][] = [
    ["/", __("Dashboard", "copy-to-clipboard")],
    ["/rules", __("Rules", "copy-to-clipboard")],
    ["/analytics", __("Analytics", "copy-to-clipboard")],
    ["/settings", __("Settings", "copy-to-clipboard")],
];

export const AddRule = () => (
    <Button asChild size="lg" variant="dark">
        <Link to="/rules/new">
            <Plus className="hidden max-[600px]:block" />
            <span className="max-[600px]:sr-only">{__("Add new rule", "copy-to-clipboard")}</span>
        </Link>
    </Button>
);

/** Top of every screen: where you are, the other screens, and what can be done here. */
export function Bar({ title, back, children }: { title: string; back?: string; children?: ReactNode }) {
    return (
        <header className="sticky top-8 z-50 flex min-h-16 flex-wrap items-center gap-x-4 gap-y-2 border-b border-line bg-card px-6 py-2 min-[1280px]:grid min-[1280px]:grid-cols-[minmax(max-content,1fr)_auto_1fr] max-[782px]:static max-[782px]:px-4">
            <div className="flex min-w-0 items-center gap-3">
                {back && (
                    <Link to={back} aria-label={__("Back", "copy-to-clipboard")} className="-ml-2 text-ink-3 hover:text-ink">
                        <ChevronLeft className="size-5" />
                    </Link>
                )}
                <span className="grid size-8 shrink-0 place-items-center rounded-chip bg-accent text-white">
                    <Clipboard className="size-4" />
                </span>
                <div className="min-w-0">
                    <h1 className="truncate text-[16px] font-bold leading-tight text-ink">{title}</h1>
                    <span className="flex items-center gap-2 text-[11px] text-mute">
                        v{boot.version}
                        <span className="rounded-tag bg-accent-soft px-1.5 text-[10px] font-bold text-accent-ink">PRO</span>
                    </span>
                </div>
            </div>
            <nav aria-label={__("Copy Rules", "copy-to-clipboard")} className="flex gap-0.5">
                {NAV.map(([to, label]) => (
                    <NavLink
                        key={to}
                        to={to}
                        end={to === "/"}
                        className={({ isActive }) =>
                            cn("whitespace-nowrap rounded-ctl px-3 py-1.5 text-[12.5px] transition-colors", isActive ? "bg-wash font-semibold text-ink" : "text-ink-3 hover:text-ink")
                        }
                    >
                        {label}
                    </NavLink>
                ))}
            </nav>
            <div className="ml-auto flex flex-wrap items-center gap-3 min-[1280px]:flex-nowrap min-[1280px]:whitespace-nowrap">{children}</div>
        </header>
    );
}

export const Page = ({ children }: { children: ReactNode }) => <main className="mx-auto w-full min-w-0 max-w-7xl px-8 py-8 max-[782px]:px-4 max-[782px]:py-5">{children}</main>;

export const Footer = () => (
    <footer className="sticky bottom-0 z-40 mt-auto flex h-11 items-center gap-3 border-t border-line bg-card px-6 text-[12.5px] text-mute max-[782px]:static max-[782px]:px-4">
        <span className="font-medium text-ink-2">{__("Copy to Clipboard", "copy-to-clipboard")}</span>
        <span className="border-l border-line-strong pl-3">
            {__("by", "copy-to-clipboard")}{" "}
            <a href="https://pixarlabs.com" target="_blank" rel="noopener" className="text-accent hover:text-accent-hover">
                Pixar Labs
            </a>
        </span>
        <a href="https://pixarlabs.com/contact" target="_blank" rel="noopener" className="ml-auto flex items-center gap-1.5 hover:text-ink">
            <LifeBuoy className="size-3.5" />
            {__("Support", "copy-to-clipboard")}
        </a>
    </footer>
);

const TONES = {
    accent: "border-accent-line bg-accent-soft text-accent",
    ok: "border-[#bbf7d0] bg-ok-soft text-ok-strong",
    blue: "border-[#bfdbfe] bg-[#eff6ff] text-[#2563eb]",
    purple: "border-[#e9d5ff] bg-[#faf5ff] text-[#9333ea]",
    warn: "border-[#fde68a] bg-warn-soft text-[#b45309]",
};
type Tone = keyof typeof TONES;

const IconBox = ({ tone, children }: { tone: Tone; children: ReactNode }) => (
    <span className={cn("grid size-10 shrink-0 place-items-center rounded-ctl border [&_svg]:size-4.5", TONES[tone])}>{children}</span>
);

/** A part of a long form that can be folded away. */
export function Section({ title, note, icon, tone, children }: { title: string; note: string; icon: ReactNode; tone: Tone; children: ReactNode }) {
    const [open, setOpen] = useState(true);
    return (
        <section aria-label={title} className="rounded-box border border-line bg-card shadow-card">
            <h2>
                <button type="button" aria-expanded={open} onClick={() => setOpen(!open)} className="flex w-full cursor-pointer items-center gap-3 rounded-box bg-transparent px-5 py-4 text-left">
                    <IconBox tone={tone}>{icon}</IconBox>
                    <span className="min-w-0 flex-1">
                        <span className="block text-[14px] font-semibold text-ink">{title}</span>
                        <span className="block text-[12px] text-mute">{note}</span>
                    </span>
                    <ChevronDown className={cn("size-4 text-mute transition-transform", open && "rotate-180")} />
                </button>
            </h2>
            {open && <div className="flex flex-col gap-5 border-t border-line-soft p-5">{children}</div>}
        </section>
    );
}

export const Caption = ({ children, action }: { children: ReactNode; action?: ReactNode }) => (
    <div className="flex min-h-7 items-center justify-between gap-2">
        <h3 className="whitespace-nowrap text-[11.5px] font-bold uppercase tracking-[0.05em] text-ink-3">{children}</h3>
        {action}
    </div>
);
