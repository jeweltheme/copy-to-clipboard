import { Braces, Code, Copy, Image, Pencil, Search, Shapes, Text, Trash2 } from "lucide-react";
import { useMemo, useState } from "react";
import { Link, useSearchParams } from "react-router-dom";
import { AddRule, Bar, Page } from "@/components/shell";
import { Button } from "@/components/ui/button";
import { Card, Chip, Empty, Problem, Skeleton } from "@/components/ui/card";
import { Input, Select } from "@/components/ui/fields";
import { Confirm, useToast } from "@/components/ui/feedback";
import { useBulkRules, useDuplicateRule, useRules, useSaveRule, type BulkAction } from "@/lib/api";
import { COPY_AS, find, VISUAL_STYLES } from "@/lib/labels";
import { __, _n, sprintf } from "@/lib/types";
import { cn, errorText, number } from "@/lib/utils";

const PER_PAGE = 20;
/** How many names the question before deleting lists. */
const NAMED = 5;
const PILL = "gap-1.5 px-2.5 py-1 text-[12px] leading-4";
const COPY_ICONS: Record<string, typeof Copy> = { text: Text, text_and_html: Copy, html: Code, image: Image, json: Braces, svg: Shapes };
type Status = "all" | "active" | "paused";

/** The state of a rule, and the switch for it. */
const StatusSwitch = ({ label, checked, disabled, onChange }: { label: string; checked: boolean; disabled: boolean; onChange: (checked: boolean) => void }) => (
    <button
        type="button"
        role="switch"
        aria-checked={checked}
        aria-label={label}
        disabled={disabled}
        onClick={() => onChange(!checked)}
        className={cn(
            "inline-flex min-w-27.5 cursor-pointer items-center gap-2 rounded-full px-3 py-1 text-[12px] font-semibold disabled:cursor-wait disabled:opacity-60",
            checked ? "bg-ok-soft text-ok-strong hover:bg-[#dcfce7]" : "bg-wash text-ink-3 hover:bg-rule"
        )}
    >
        <span className={cn("size-2 rounded-full", checked ? "bg-ok" : "bg-faint")} />
        {checked ? __("Active", "copy-to-clipboard") : __("Paused", "copy-to-clipboard")}
    </button>
);

export function Rules() {
    const { data, error, refetch } = useRules();
    const save = useSaveRule();
    const duplicate = useDuplicateRule();
    const bulk = useBulkRules();
    const toast = useToast();

    const [search, setSearch] = useState("");
    // In the address, so the dashboard can link to one status and a reload keeps it.
    const [params, setParams] = useSearchParams();
    const asked = params.get("status");
    const status: Status = asked === "active" || asked === "paused" ? asked : "all";
    const [page, setPage] = useState(1);
    const [selected, setSelected] = useState<number[]>([]);
    const [deleting, setDeleting] = useState<number[]>([]);

    const shown = useMemo(() => {
        const words = search.trim().toLowerCase();
        return (data ?? []).filter(
            (rule) => (status === "all" || rule.is_active === (status === "active")) && (!words || `${rule.title}\n${rule.selector}`.toLowerCase().includes(words))
        );
    }, [data, search, status]);

    const pages = Math.max(1, Math.ceil(shown.length / PER_PAGE));
    const current = Math.min(page, pages);
    const rows = shown.slice((current - 1) * PER_PAGE, current * PER_PAGE);
    // Only what can be seen: a rule hidden by the search must not be changed by a bulk action.
    const chosen = selected.filter((id) => rows.some((rule) => rule.id === id));

    const names = (data ?? []).filter((rule) => deleting.includes(rule.id)).map((rule) => rule.title);
    const more = names.length - NAMED;
    const listed = names.slice(0, NAMED).join(", ") + (more > 0 ? ` ${sprintf(_n("and %d more", "and %d more", more, "copy-to-clipboard"), more)}` : "");

    const fail = (problem: unknown) => toast(errorText(problem), true);
    const run = (what: BulkAction, ids: number[]) =>
        bulk.mutate(
            { action: what, ids },
            {
                onSuccess: ({ done }) => {
                    setSelected([]);
                    setDeleting([]);
                    toast(sprintf(_n("%d rule changed", "%d rules changed", done, "copy-to-clipboard"), done));
                },
                onError: (problem) => {
                    setDeleting([]);
                    fail(problem);
                },
            }
        );

    return (
        <>
            <Bar title={__("Copy Rules", "copy-to-clipboard")} back="/">
                <AddRule />
            </Bar>
            <Page>
            {error && <Problem message={errorText(error)} retry={() => refetch()} retryLabel={__("Try again", "copy-to-clipboard")} />}
            {!data && !error && <Skeleton className="h-80 rounded-card" />}
            {data && (
                <>
                    <Card className="mb-6 flex flex-wrap items-center gap-3 rounded-box px-4 py-4">
                        <div className="relative min-w-52 flex-1">
                            <Search className="pointer-events-none absolute left-3 top-2.5 size-3.5 text-mute" />
                            <Input
                                type="search"
                                className="pl-8"
                                aria-label={__("Search rules", "copy-to-clipboard")}
                                placeholder={__("Search rules by name or selector…", "copy-to-clipboard")}
                                value={search}
                                onChange={(event) => (setSearch(event.target.value), setPage(1))}
                            />
                        </div>
                        <Select
                            className="w-36"
                            aria-label={__("Status", "copy-to-clipboard")}
                            value={status}
                            onChange={(event) => (setParams(event.target.value === "all" ? {} : { status: event.target.value }, { replace: true }), setPage(1))}
                            options={[
                                ["all", __("All Status", "copy-to-clipboard")],
                                ["active", __("Active", "copy-to-clipboard")],
                                ["paused", __("Paused", "copy-to-clipboard")],
                            ]}
                        />
                        <div role="group" aria-label={__("Bulk actions", "copy-to-clipboard")} className="flex items-center gap-2">
                            {chosen.length === 0 ? (
                                <Button variant="outline" size="md" disabled title={__("Select rules first", "copy-to-clipboard")}>
                                    {__("Bulk actions", "copy-to-clipboard")}
                                </Button>
                            ) : (
                                <>
                                    <span className="text-[12px] text-mute">{sprintf(__("%d selected", "copy-to-clipboard"), chosen.length)}</span>
                                    <Button variant="outline" size="md" disabled={bulk.isPending} onClick={() => run("activate", chosen)}>
                                        {__("Activate", "copy-to-clipboard")}
                                    </Button>
                                    <Button variant="outline" size="md" disabled={bulk.isPending} onClick={() => run("pause", chosen)}>
                                        {__("Pause", "copy-to-clipboard")}
                                    </Button>
                                    <Button variant="outline" size="md" className="text-danger" disabled={bulk.isPending} onClick={() => setDeleting(chosen)}>
                                        {__("Delete", "copy-to-clipboard")}
                                    </Button>
                                </>
                            )}
                        </div>
                    </Card>
                    <Card className="overflow-hidden rounded-box px-0 py-0">
                    {rows.length === 0 ? (
                        data.length ? (
                            <Empty title={__("No rule matches", "copy-to-clipboard")}>{__("Try another word or status.", "copy-to-clipboard")}</Empty>
                        ) : (
                            <Empty
                                title={__("No rules yet", "copy-to-clipboard")}
                                action={
                                    <Button asChild>
                                        <Link to="/rules/new">{__("Add your first rule", "copy-to-clipboard")}</Link>
                                    </Button>
                                }
                            >
                                {__("Start with code blocks, quotes or coupon codes.", "copy-to-clipboard")}
                            </Empty>
                        )
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[860px] border-collapse text-left text-[12.5px]">
                                <thead>
                                    <tr className="bg-page text-[12px] uppercase tracking-[0.05em] text-[#64748b] [&>th]:px-3 [&>th]:py-3 [&>th]:font-semibold [&>th:last-child]:pr-6">
                                        <th className="w-10 pl-4!">
                                            <input
                                                type="checkbox"
                                                aria-label={__("Select all", "copy-to-clipboard")}
                                                className="size-4 border! border-[#8c8f94]!"
                                                checked={chosen.length === rows.length}
                                                onChange={(event) => setSelected(event.target.checked ? rows.map((rule) => rule.id) : [])}
                                            />
                                        </th>
                                        <th>{__("Status", "copy-to-clipboard")}</th>
                                        <th>{__("Rule name / target", "copy-to-clipboard")}</th>
                                        <th>{__("Visual style", "copy-to-clipboard")}</th>
                                        <th>{__("Copy as", "copy-to-clipboard")}</th>
                                        <th>{__("Location", "copy-to-clipboard")}</th>
                                        <th title={__("Copies in the last 30 days", "copy-to-clipboard")}>{__("Activity", "copy-to-clipboard")}</th>
                                        <th>
                                            <span className="block text-right">{__("Actions", "copy-to-clipboard")}</span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {rows.map((rule) => {
                                        const CopyIcon = COPY_ICONS[rule.copy_as] ?? Copy;
                                        return (
                                        <tr key={rule.id} className="border-t border-line-soft hover:bg-page [&>td]:px-3 [&>td]:py-4 [&>td]:align-middle [&>td:last-child]:pr-6">
                                            <td className="pl-4!">
                                                <input
                                                    type="checkbox"
                                                    aria-label={sprintf(__("Select %s", "copy-to-clipboard"), rule.title)}
                                                    className="size-4 border! border-[#8c8f94]!"
                                                    checked={selected.includes(rule.id)}
                                                    onChange={(event) => setSelected(event.target.checked ? [...selected, rule.id] : selected.filter((id) => id !== rule.id))}
                                                />
                                            </td>
                                            <td>
                                                <StatusSwitch
                                                    label={sprintf(__("%s is active", "copy-to-clipboard"), rule.title)}
                                                    checked={rule.is_active}
                                                    disabled={save.isPending && save.variables?.id === rule.id}
                                                    onChange={(is_active) => save.mutate({ id: rule.id, is_active }, { onError: fail })}
                                                />
                                            </td>
                                            <td className="max-w-72">
                                                <Link to={`/rules/${rule.id}`} className="block truncate text-[14px] font-semibold text-ink hover:text-accent">
                                                    {rule.title}
                                                </Link>
                                                <span className="mt-1 inline-block max-w-full truncate rounded-tag bg-wash px-2 py-0.5 font-mono text-[11.5px] text-ink-2">{rule.selector}</span>
                                            </td>
                                            <td>
                                                <div className="flex items-center gap-2.5">
                                                    <Chip tone="accent" className={PILL}>{find(VISUAL_STYLES, rule.visual_style)}</Chip>
                                                    <Link to={`/rules/${rule.id}`} aria-label={sprintf(__("Preview %s", "copy-to-clipboard"), rule.title)} className="text-[12px] text-[#64748b] hover:text-accent">
                                                        {__("Preview", "copy-to-clipboard")}
                                                    </Link>
                                                </div>
                                            </td>
                                            <td>
                                                <Chip tone="ok" className={PILL}>
                                                    <CopyIcon className="size-3.5" />
                                                    {find(COPY_AS, rule.copy_as)}
                                                </Chip>
                                            </td>
                                            <td>
                                                <Chip tone={rule.display_conditions.length ? "accent" : "neutral"} className={PILL}>
                                                    {rule.display_conditions.length ? __("Conditional", "copy-to-clipboard") : __("Entire Site", "copy-to-clipboard")}
                                                </Chip>
                                            </td>
                                            <td className="whitespace-nowrap text-[13px] font-medium tabular-nums text-ink">
                                                {rule.analytics_enabled ? (
                                                    <>
                                                        {number(rule.copies_30d ?? 0)}
                                                        {rule.change_30d != null && (
                                                            <span title={__("Compared with the 30 days before", "copy-to-clipboard")} className={cn("ml-2 text-[12px] font-semibold", rule.change_30d > 0 ? "text-ok-strong" : "text-mute")}>
                                                                {rule.change_30d > 0 && "+"}
                                                                {number(rule.change_30d)}%
                                                            </span>
                                                        )}
                                                    </>
                                                ) : (
                                                    <span className="text-mute">{__("Not counted", "copy-to-clipboard")}</span>
                                                )}
                                            </td>
                                            <td>
                                                <div className="flex justify-end gap-0.5">
                                                    <Button asChild variant="ghost" size="icon">
                                                        <Link to={`/rules/${rule.id}`} aria-label={sprintf(__("Edit %s", "copy-to-clipboard"), rule.title)} title={__("Edit", "copy-to-clipboard")}>
                                                            <Pencil />
                                                        </Link>
                                                    </Button>
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        title={__("Duplicate", "copy-to-clipboard")}
                                                        aria-label={sprintf(__("Duplicate %s", "copy-to-clipboard"), rule.title)}
                                                        disabled={duplicate.isPending}
                                                        onClick={() => duplicate.mutate(rule.id, { onSuccess: () => toast(__("Duplicated. The copy is paused.", "copy-to-clipboard")), onError: fail })}
                                                    >
                                                        <Copy />
                                                    </Button>
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        className="hover:text-danger"
                                                        title={__("Delete", "copy-to-clipboard")}
                                                        aria-label={sprintf(__("Delete %s", "copy-to-clipboard"), rule.title)}
                                                        onClick={() => setDeleting([rule.id])}
                                                    >
                                                        <Trash2 />
                                                    </Button>
                                                </div>
                                            </td>
                                        </tr>
                                        );
                                    })}
                                </tbody>
                            </table>
                        </div>
                    )}
                    </Card>
                    {data.length > 0 && (
                        <div className="mt-6 flex flex-wrap items-center gap-2 text-[13px] text-mute">
                            <span className="mr-auto">{sprintf(__("Showing %1$d of %2$d results", "copy-to-clipboard"), rows.length, shown.length)}</span>
                            <Button variant="outline" disabled={current === 1} onClick={() => setPage(current - 1)}>
                                {__("Previous", "copy-to-clipboard")}
                            </Button>
                            <Button variant="outline" disabled={current === pages} onClick={() => setPage(current + 1)}>
                                {__("Next", "copy-to-clipboard")}
                            </Button>
                        </div>
                    )}
                </>
            )}
            </Page>
            <Confirm
                open={deleting.length > 0}
                title={
                    names.length === 1
                        ? sprintf(__("Delete “%s”?", "copy-to-clipboard"), names[0])
                        : sprintf(_n("Delete %d rule?", "Delete %d rules?", names.length, "copy-to-clipboard"), names.length)
                }
                message={
                    names.length === 1
                        ? __("Its buttons disappear from the site. This cannot be undone.", "copy-to-clipboard")
                        : sprintf(__("%s. Their buttons disappear from the site. This cannot be undone.", "copy-to-clipboard"), listed)
                }
                confirm={__("Delete", "copy-to-clipboard")}
                busy={bulk.isPending}
                onConfirm={() => run("delete", deleting)}
                onClose={() => setDeleting([])}
            />
        </>
    );
}
