import { ChevronRight, Database, Image, LayoutTemplate, Plus, Zap } from "lucide-react";
import type { ReactNode } from "react";
import { Link } from "react-router-dom";
import { AddRule, Bar, Page } from "@/components/shell";
import { Button } from "@/components/ui/button";
import { Card, CardTitle, Chip, Empty, Problem, Skeleton } from "@/components/ui/card";
import { useRules, useSummary } from "@/lib/api";
import { __, boot } from "@/lib/types";
import { errorText, number } from "@/lib/utils";

export const Stat = ({ label, value, note }: { label: string; value: ReactNode; note?: ReactNode }) => (
    <Card>
        <p className="text-[12px] text-mute">{label}</p>
        <div className="mt-1 text-[24px] font-strong leading-tight tabular-nums text-ink">{value}</div>
        {note && <div className="mt-1 text-[12px] text-mute">{note}</div>}
    </Card>
);

/** A number that opens the screen behind it. */
const StatLink = ({ to, ...stat }: { to: string; label: string; value: ReactNode }) => (
    <Link to={to} className="group relative block rounded-card">
        <Stat {...stat} />
        <ChevronRight className="absolute right-4 top-1/2 size-4 -translate-y-1/2 text-mute group-hover:text-accent" />
    </Link>
);

const Health = ({ icon, label, children }: { icon: ReactNode; label: string; children: ReactNode }) => (
    <li className="flex items-center gap-2.5 py-2 text-ink-2 [&>svg]:size-4 [&>svg]:text-mute">
        {icon}
        <span className="flex-1">{label}</span>
        {children}
    </li>
);

const UPDATES: [string, string, string][] = [
    ["/rules/new", __("Copy Rules", "copy-to-clipboard"), __("Copy buttons by CSS selector, with display conditions and a live preview.", "copy-to-clipboard")],
    ["/analytics", __("Copy analytics", "copy-to-clipboard"), __("See what gets copied, from shortcodes, blocks and Elementor widgets too.", "copy-to-clipboard")],
];

export function Dashboard() {
    const rules = useRules();
    const summary = useSummary();
    const total = rules.data?.length ?? 0;
    const active = rules.data?.filter((rule) => rule.is_active).length ?? 0;
    const recent = [...(rules.data ?? [])].sort((a, b) => (b.modified ?? "").localeCompare(a.modified ?? "")).slice(0, 5);
    const pending = <Skeleton className="h-7.5 w-14" />;
    const https = boot.siteUrl.startsWith("https:");

    return (
        <>
            <Bar title={__("Copy to Clipboard", "copy-to-clipboard")}>
                <AddRule />
            </Bar>
            <Page>
                {(rules.error || summary.error) && (
                    <div className="mb-6">
                        <Problem message={errorText(rules.error ?? summary.error)} />
                    </div>
                )}
                <div className="grid grid-cols-3 gap-6 max-[600px]:grid-cols-1 max-[600px]:gap-3">
                    <StatLink to="/rules?status=active" label={__("Active rules", "copy-to-clipboard")} value={rules.data ? number(active) : pending} />
                    <StatLink to="/rules?status=paused" label={__("Paused rules", "copy-to-clipboard")} value={rules.data ? number(total - active) : pending} />
                    <StatLink to="/analytics" label={__("Copies, last 30 days", "copy-to-clipboard")} value={summary.data ? number(summary.data.total_30d) : pending} />
                </div>

                <div className="mt-8 grid items-start grid-cols-[minmax(0,2fr)_minmax(300px,1fr)] gap-8 max-[1100px]:grid-cols-1">
                    <Card>
                        <CardTitle>{__("Recent rules", "copy-to-clipboard")}</CardTitle>
                        {!rules.data && !rules.error && <Skeleton className="h-40" />}
                        {rules.data?.length === 0 && (
                            <Empty
                                title={__("No rules yet", "copy-to-clipboard")}
                                action={
                                    <Button asChild>
                                        <Link to="/rules/new">{__("Add your first rule", "copy-to-clipboard")}</Link>
                                    </Button>
                                }
                            />
                        )}
                        <ul className="flex flex-col gap-3">
                            {recent.map((rule) => (
                                <li key={rule.id}>
                                    <Link to={`/rules/${rule.id}`} className="flex items-center gap-3 rounded-ctl border border-line-soft bg-page px-4 py-4 hover:bg-wash">
                                        <span className="min-w-0 flex-1">
                                            <span className="block truncate text-[14px] font-semibold text-ink">{rule.title}</span>
                                            <code className="mt-1 block truncate bg-transparent p-0 font-mono text-[11.5px] text-mute">{rule.selector}</code>
                                        </span>
                                        <Chip tone={rule.is_active ? "ok" : "neutral"}>{rule.is_active ? __("Active", "copy-to-clipboard") : __("Paused", "copy-to-clipboard")}</Chip>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                        {total > 0 && (
                            <Link to="/rules" className="mt-4 inline-flex items-center gap-1 text-[12px] font-semibold text-accent hover:text-accent-hover">
                                {__("View all rules", "copy-to-clipboard")}
                                <ChevronRight className="size-3.5" />
                            </Link>
                        )}
                    </Card>

                    <div className="flex flex-col gap-6">
                        <Card>
                            <CardTitle>{__("Quick actions", "copy-to-clipboard")}</CardTitle>
                            <div className="grid grid-cols-2 gap-3 text-center text-[12px] font-semibold">
                                <Link to="/rules/new" className="flex flex-col items-center gap-2 rounded-box border border-accent-line bg-accent-soft px-2 py-4 text-accent-ink hover:bg-accent-pale hover:text-accent-ink">
                                    <Plus className="size-5" />
                                    {__("New rule", "copy-to-clipboard")}
                                </Link>
                                <a href={boot.builderUrl} className="flex flex-col items-center gap-2 rounded-box border border-line bg-card px-2 py-4 text-ink-2 hover:bg-wash">
                                    <LayoutTemplate className="size-5" />
                                    {__("Shortcode builder", "copy-to-clipboard")}
                                </a>
                            </div>
                        </Card>
                        <Card>
                            <CardTitle>{__("System health", "copy-to-clipboard")}</CardTitle>
                            <ul className="divide-y divide-line-soft">
                                <Health icon={<Zap />} label={__("Copy buttons on the site", "copy-to-clipboard")}>
                                    <Chip tone={active ? "ok" : "neutral"}>{active ? __("Active", "copy-to-clipboard") : __("Off", "copy-to-clipboard")}</Chip>
                                </Health>
                                <Health icon={<Image />} label={__("Copying images (needs HTTPS)", "copy-to-clipboard")}>
                                    <Chip tone={https ? "ok" : "warn"}>{https ? __("Works", "copy-to-clipboard") : __("As text only", "copy-to-clipboard")}</Chip>
                                </Health>
                                <Health icon={<Database />} label={__("Copies in all", "copy-to-clipboard")}>
                                    <span className="font-semibold tabular-nums text-ink">{summary.data ? number(summary.data.total_all) : "…"}</span>
                                </Health>
                            </ul>
                        </Card>
                        <Card>
                            <CardTitle>{__("Latest updates", "copy-to-clipboard")}</CardTitle>
                            <ul className="divide-y divide-line-soft">
                                {UPDATES.map(([to, title, text]) => (
                                    <li key={to} className="py-3">
                                        <Link to={to} className="group block">
                                            <span className="block font-semibold text-ink group-hover:text-accent">{title}</span>
                                            <span className="text-[12px] text-mute">{text}</span>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </Card>
                    </div>
                </div>
            </Page>
        </>
    );
}
