import { Ban, BarChart3, Check, CodeXml, Copy, FileCode, FileText, Globe, Image, Palette, PenTool, Plus, Braces, Target, Trash2 } from "lucide-react";
import { useEffect, useRef, useState, type ReactNode } from "react";
import { Link, useBlocker, useNavigate, useParams } from "react-router-dom";
import { TrendChart } from "@/components/charts";
import { Conditions, unfinished } from "@/components/conditions";
import { ButtonSample, Preview } from "@/components/preview";
import { Bar, Caption, Page, Section } from "@/components/shell";
import { Presets, StyleFields } from "@/components/style-fields";
import { Button } from "@/components/ui/button";
import { Card, Chip, Empty, Problem, Skeleton } from "@/components/ui/card";
import { Confirm, useToast } from "@/components/ui/feedback";
import { Field, Input, Segmented, Select, Switch, SwitchField } from "@/components/ui/fields";
import { useBulkRules, useReport, useRules, useSaveRule } from "@/lib/api";
import { COPY_AS, COPY_AS_HELP, COPY_AS_SHORT, find, ICONS, POSITIONS, VISUAL_STYLES } from "@/lib/labels";
import { __, boot, sprintf, type Rule, type SavedRule, type StyleValues, type VisualStyle } from "@/lib/types";
import { cn, errorText, number } from "@/lib/utils";

const COPY_ICONS: Record<string, ReactNode> = { text: <FileText />, text_and_html: <Copy />, html: <CodeXml />, image: <Image />, json: <Braces />, svg: <PenTool /> };

const EXAMPLES: [string, string][] = [
    ["pre", __("Code", "copy-to-clipboard")],
    ["blockquote", __("Quote", "copy-to-clipboard")],
    [".entry-content table td", __("Table cell", "copy-to-clipboard")],
    [".coupon-code", __("Coupon", "copy-to-clipboard")],
    [".sku", __("Woo SKU", "copy-to-clipboard")],
];

function validSelector(selector: string) {
    try {
        document.createDocumentFragment().querySelector(selector);
        return true;
    } catch {
        return false;
    }
}

const defaultStyle = (visual: VisualStyle): StyleValues =>
    Object.fromEntries(Object.entries(boot.styleFields[visual]).map(([key, field]) => [key, Array.isArray(field) ? field[0] : field]));

const look = (visual_style: VisualStyle) => ({ visual_style, style: defaultStyle(visual_style), icon_key: ICONS[visual_style][0] });
const LOOKS = { button: look("button"), icon: look("icon"), cover: look("cover") };

export function RuleEditor() {
    const { id = "new" } = useParams();
    const { data, error } = useRules();
    const isNew = id === "new";
    const [deleting, setDeleting] = useState<SavedRule | null>(null);
    const remove = useBulkRules();
    const toast = useToast();
    const navigate = useNavigate();
    const deletesOpen = !!deleting && String(deleting.id) === id;
    const rule = isNew ? { ...boot.defaults, selector: "" } : data?.find((item) => String(item.id) === id);

    // Kept out of the form, which goes away together with its rule.
    const confirmDelete = (
        <Confirm
            open={!!deleting}
            title={sprintf(__("Delete “%s”?", "copy-to-clipboard"), deleting?.title ?? "")}
            message={__("Its buttons disappear from the site. This cannot be undone.", "copy-to-clipboard")}
            confirm={__("Delete", "copy-to-clipboard")}
            busy={remove.isPending}
            onConfirm={() =>
                deleting &&
                remove.mutate(
                    { action: "delete", ids: [deleting.id] },
                    {
                        onSuccess: () => {
                            toast(__("Rule deleted", "copy-to-clipboard"));
                            if (deletesOpen) {
                                navigate("/rules", { replace: true });
                            }
                        },
                        onError: (problem) => toast(errorText(problem), true),
                        onSettled: () => setDeleting(null),
                    }
                )
            }
            onClose={() => setDeleting(null)}
        />
    );

    if (rule) {
        // A new key per rule, so nothing typed for one ends up in another.
        return (
            <>
                <Form key={id} saved={rule} rules={data ?? []} deleted={deletesOpen} onDelete={setDeleting} />
                {confirmDelete}
            </>
        );
    }
    return (
        <>
            <Bar title={__("Copy Rule", "copy-to-clipboard")} back="/rules" />
            <Page>{error ? <Problem message={errorText(error)} /> : data && !deletesOpen ? <Missing /> : <Skeleton className="h-96 rounded-card" />}</Page>
            {confirmDelete}
        </>
    );
}

const Missing = () => (
        <Card>
            <Empty
                title={__("This rule no longer exists", "copy-to-clipboard")}
                action={
                    <Button asChild variant="outline">
                        <Link to="/rules">{__("All rules", "copy-to-clipboard")}</Link>
                    </Button>
                }
            />
        </Card>
);

/** An on/off setting in the header. */
const HeaderSwitch = ({ on, off, checked, onChange, label, tone }: { on: string; off: string; label: string; checked: boolean; onChange: (checked: boolean) => void; tone: "accent" | "ok" }) => (
    <label
        className={cn(
            "flex cursor-pointer items-center gap-2 rounded-full border px-3 py-1 text-[11.5px] font-bold uppercase tracking-[0.04em]",
            !checked ? "border-line-strong bg-card text-mute" : tone === "ok" ? "border-[#bbf7d0] bg-ok-soft text-ok-strong" : "border-accent-line bg-accent-soft text-accent-ink"
        )}
    >
        <Switch aria-label={label} checked={checked} onCheckedChange={onChange} className={cn(tone === "accent" && "data-[state=checked]:bg-accent")} />
        <span aria-hidden>{checked ? on : off}</span>
    </label>
);

/** Where the button goes, as a drawing of the element with the eight places around and in it. */
function PositionPicker({ value, onChange }: { value: string; onChange: (value: string) => void }) {
    const spot = (key: string) => {
        const chosen = value === key;
        return (
            <button
                key={key}
                type="button"
                aria-pressed={chosen}
                onClick={() => onChange(key)}
                className={cn(
                    "group flex cursor-pointer items-center gap-2 rounded-tag bg-transparent text-[12px] font-medium",
                    key.endsWith("right") && "flex-row-reverse",
                    chosen ? "text-accent-ink" : "text-ink-3 hover:text-ink"
                )}
            >
                <span className={cn("grid size-6 shrink-0 place-items-center rounded-tag border", chosen ? "border-accent bg-accent text-white" : "border-line-strong bg-card group-hover:border-accent group-hover:bg-accent-soft")}>
                    {chosen && <Check className="size-3.5" strokeWidth={3} />}
                </span>
                {find(POSITIONS, key)}
            </button>
        );
    };
    const row = (keys: [string, string], middle?: string) => (
        <div className="grid grid-cols-[1fr_auto_1fr] items-center gap-2">
            <div className="flex">{spot(keys[0])}</div>
            <span aria-hidden className="text-[11px] font-semibold uppercase tracking-[0.05em] text-mute">{middle}</span>
            <div className="flex justify-end">{spot(keys[1])}</div>
        </div>
    );
    return (
        <div role="group" aria-label={__("Button position", "copy-to-clipboard")} className="flex flex-col gap-3 rounded-box border border-line bg-page p-4">
            {row(["outside_before_left", "outside_before_right"], __("Outside", "copy-to-clipboard"))}
            <div className="flex flex-col gap-3 rounded-ctl border border-line bg-card p-3">
                {row(["inside_top_left", "inside_top_right"])}
                <span aria-hidden className="text-center text-[11px] font-semibold uppercase tracking-[0.05em] text-mute">{__("Inside", "copy-to-clipboard")}</span>
                {row(["inside_bottom_left", "inside_bottom_right"])}
            </div>
            {row(["outside_after_left", "outside_after_right"], __("Outside", "copy-to-clipboard"))}
        </div>
    );
}

function Form({ saved, rules, deleted, onDelete }: { saved: Rule; rules: SavedRule[]; deleted: boolean; onDelete: (rule: SavedRule) => void }) {
    const [rule, setRule] = useState<Rule>(saved);
    const [start, setStart] = useState<Rule>(saved);
    const [tried, setTried] = useState(false);
    // Each look keeps what was set for it while switching between them.
    const looks = useRef<Partial<Record<VisualStyle, StyleValues>>>({});
    const save = useSaveRule();
    const toast = useToast();
    const navigate = useNavigate();
    const leaving = useRef(false);

    const set = (change: Partial<Rule>) => setRule((current) => ({ ...current, ...change }));
    const dirty = JSON.stringify(rule) !== JSON.stringify(start);
    const blocker = useBlocker(({ currentLocation, nextLocation }) => dirty && !deleted && !leaving.current && currentLocation.pathname !== nextLocation.pathname);

    useEffect(() => {
        if (dirty) {
            const warn = (event: BeforeUnloadEvent) => event.preventDefault();
            window.addEventListener("beforeunload", warn);
            return () => window.removeEventListener("beforeunload", warn);
        }
    }, [dirty]);

    const problems = {
        selector: !rule.selector.trim() ? __("Enter a selector.", "copy-to-clipboard") : !validSelector(rule.selector) ? __("This is not a valid CSS selector.", "copy-to-clipboard") : "",
        exclude: rule.exclude_selector.trim() && !validSelector(rule.exclude_selector) ? __("This is not a valid CSS selector.", "copy-to-clipboard") : "",
        conditions: unfinished(rule.display_conditions) ? __("Every condition needs a value. Choose posts and pages from the list, or enter their ID.", "copy-to-clipboard") : "",
    };

    const submit = () => {
        setTried(true);
        if (Object.values(problems).some(Boolean)) {
            toast(__("Check the marked fields.", "copy-to-clipboard"), true);
            return;
        }
        save.mutate(rule, {
            onSuccess: (result) => {
                toast(__("Rule saved", "copy-to-clipboard"));
                if (rule.id) {
                    setRule(result);
                    setStart(result);
                } else {
                    leaving.current = true;
                    navigate(`/rules/${result.id}`, { replace: true });
                }
            },
            onError: (problem) => toast(errorText(problem), true),
        });
    };

    const changeLook = (visual_style: VisualStyle) => {
        looks.current[rule.visual_style] = rule.style;
        set({
            visual_style,
            style: looks.current[visual_style] ?? (saved.visual_style === visual_style ? saved.style : defaultStyle(visual_style)),
            icon_key: ICONS[visual_style].includes(rule.icon_key) ? rule.icon_key : ICONS[visual_style][0],
        });
    };

    const addSelector = (selector: string) => {
        const all = rule.selector.split(",").map((part) => part.trim()).filter(Boolean);
        if (!all.includes(selector)) {
            set({ selector: [...all, selector].join(", ") });
        }
    };

    const problem = (text: string) => tried && text && <span role="alert" className="text-danger">{text}</span>;
    const hasLabel = rule.visual_style !== "icon";

    // Only the texts that can be seen for this look.
    const resetTexts = () =>
        set({
            success_text: boot.defaults.success_text,
            ...(hasLabel && { button_text: boot.defaults.button_text }),
            ...(rule.visual_style !== "cover" && { tooltip_text: boot.defaults.tooltip_text }),
        });

    return (
        <form
            noValidate
            onSubmit={(event) => {
                event.preventDefault();
                submit();
            }}
        >
            <Bar title={rule.id ? __("Edit Rule", "copy-to-clipboard") : __("New Rule", "copy-to-clipboard")} back="/rules">
                <HeaderSwitch
                    tone="accent"
                    label={__("Count copies", "copy-to-clipboard")}
                    on={__("Analytics on", "copy-to-clipboard")}
                    off={__("Analytics off", "copy-to-clipboard")}
                    checked={rule.analytics_enabled}
                    onChange={(analytics_enabled) => set({ analytics_enabled })}
                />
                <HeaderSwitch tone="ok" label={__("Rule is active", "copy-to-clipboard")} on={__("Active", "copy-to-clipboard")} off={__("Paused", "copy-to-clipboard")} checked={rule.is_active} onChange={(is_active) => set({ is_active })} />
                <Button variant="ghost" size="md" disabled={!dirty} onClick={() => ((looks.current = {}), setTried(false), setRule(start))}>
                    {__("Discard", "copy-to-clipboard")}
                </Button>
                <Button type="submit" size="lg" disabled={save.isPending || (!!rule.id && !dirty)}>
                    <Check />
                    {save.isPending ? __("Saving…", "copy-to-clipboard") : __("Save Changes", "copy-to-clipboard")}
                </Button>
            </Bar>

            <div className="grid grid-cols-[250px_minmax(0,1fr)_minmax(340px,31%)] items-start max-[1300px]:grid-cols-[minmax(0,1fr)_360px] max-[960px]:grid-cols-1">
                <nav aria-label={__("Rules", "copy-to-clipboard")} className="sticky top-24 h-[calc(100vh-140px)] overflow-y-auto border-r border-line bg-card max-[1300px]:hidden">
                    <div className="flex h-13 items-center justify-between border-b border-line px-4">
                        <Caption>{sprintf(__("Rules (%d)", "copy-to-clipboard"), rules.length)}</Caption>
                        <Link to="/rules/new" aria-label={__("New Rule", "copy-to-clipboard")} title={__("New Rule", "copy-to-clipboard")} className="text-accent hover:text-accent-hover">
                            <Plus className="size-4.5" />
                        </Link>
                    </div>
                    <ul className="flex flex-col gap-1 p-2">
                        {rules.map((item) => (
                            <li key={item.id} className="relative">
                                <Link
                                    to={`/rules/${item.id}`}
                                    aria-current={item.id === rule.id ? "page" : undefined}
                                    className={cn("flex items-center gap-3 rounded-ctl border py-2.5 pl-3 pr-10", item.id === rule.id ? "border-accent-line bg-accent-soft text-accent-ink hover:text-accent-ink" : "border-transparent text-ink-2 hover:bg-wash")}
                                >
                                    <span className={cn("size-2 shrink-0 rounded-full", item.is_active ? "bg-ok" : "bg-faint")} title={item.is_active ? __("Active", "copy-to-clipboard") : __("Paused", "copy-to-clipboard")} />
                                    <span className="min-w-0">
                                        <span className="block truncate font-semibold">{item.title}</span>
                                        <span className="block truncate font-mono text-[11.5px] opacity-80">{item.selector}</span>
                                    </span>
                                </Link>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    className="absolute right-1.5 top-1/2 -translate-y-1/2 text-mute hover:text-danger"
                                    aria-label={sprintf(__("Delete %s", "copy-to-clipboard"), item.title)}
                                    title={__("Delete", "copy-to-clipboard")}
                                    onClick={() => onDelete(item)}
                                >
                                    <Trash2 />
                                </Button>
                            </li>
                        ))}
                    </ul>
                </nav>

                <div className="flex min-w-0 flex-col gap-6 px-6 py-7 max-[782px]:px-4">
                    <label className="flex flex-col gap-1.5">
                        <span className="text-[11.5px] font-bold uppercase tracking-[0.05em] text-mute">{__("Rule name", "copy-to-clipboard")}</span>
                        <Input className="h-11 text-[18px] font-bold" placeholder={__("Left empty, the selector is used", "copy-to-clipboard")} value={rule.title} onChange={(event) => set({ title: event.target.value })} />
                    </label>

                    <Section tone="accent" icon={<Target />} title={__("Targeting Logic", "copy-to-clipboard")} note={__("Which elements on the page get a copy button", "copy-to-clipboard")}>
                        <div>
                            <Field label={__("Target elements (CSS selectors)", "copy-to-clipboard")} help={problem(problems.selector)}>
                                <span className="relative block">
                                    <FileCode className="pointer-events-none absolute left-3 top-3 size-4 text-accent" />
                                    <Input className="h-10 pl-9 font-mono text-[13px]" spellCheck={false} aria-invalid={tried && !!problems.selector} placeholder="pre, .coupon-code" value={rule.selector} onChange={(event) => set({ selector: event.target.value })} />
                                </span>
                            </Field>
                            <div className="mt-2.5 flex flex-wrap items-center gap-2">
                                <span className="text-[11px] font-bold uppercase text-mute">{__("Quick add:", "copy-to-clipboard")}</span>
                                {EXAMPLES.map(([selector, label]) => (
                                    <button
                                        key={selector}
                                        type="button"
                                        onClick={() => addSelector(selector)}
                                        className="flex cursor-pointer items-center gap-1 rounded-full border border-line-strong bg-card px-2.5 py-1 text-[11.5px] font-semibold text-ink-2 hover:border-accent hover:text-accent"
                                    >
                                        <Plus className="size-3" />
                                        {label}
                                    </button>
                                ))}
                            </div>
                            <p className="mt-2 text-[11.5px] text-mute">{__("Separate selectors with a comma.", "copy-to-clipboard")}</p>
                        </div>
                        <Field label={__("Exclude elements", "copy-to-clipboard")} help={problem(problems.exclude) || __("Elements matching this, or inside one that does, are left alone.", "copy-to-clipboard")}>
                            <span className="relative block">
                                <Ban className="pointer-events-none absolute left-3 top-3 size-4 text-danger" />
                                <Input className="h-10 pl-9 font-mono text-[13px]" spellCheck={false} placeholder=".no-copy" value={rule.exclude_selector} onChange={(event) => set({ exclude_selector: event.target.value })} />
                            </span>
                        </Field>
                    </Section>

                    <Section tone="ok" icon={<Copy />} title={__("Copy As", "copy-to-clipboard")} note={__("What ends up on the clipboard", "copy-to-clipboard")}>
                        <div role="group" aria-label={__("Copy As", "copy-to-clipboard")} className="grid grid-cols-2 gap-3 max-[600px]:grid-cols-1">
                            {COPY_AS.map(([key, label]) => (
                                <button
                                    key={key}
                                    type="button"
                                    aria-pressed={rule.copy_as === key}
                                    onClick={() => set({ copy_as: key })}
                                    className={cn("flex cursor-pointer items-center gap-3 rounded-box border-2 px-3.5 py-3 text-left", rule.copy_as === key ? "border-ok bg-ok-soft" : "border-transparent bg-page hover:border-rule")}
                                >
                                    <span className={cn("grid size-7 shrink-0 place-items-center rounded-chip [&_svg]:size-4", rule.copy_as === key ? "bg-[#bbf7d0] text-ok-strong" : "bg-wash text-ink-3")}>{COPY_ICONS[key]}</span>
                                    <span>
                                        <span className="flex flex-wrap items-center gap-x-2 font-semibold text-ink">
                                            {label}
                                            {boot.defaults.copy_as === key && <Chip tone="ok" className="bg-[#bbf7d0]">{__("Default", "copy-to-clipboard")}</Chip>}
                                        </span>
                                        <span className="block text-[11.5px] text-mute">{COPY_AS_SHORT[key]}</span>
                                    </span>
                                </button>
                            ))}
                        </div>
                        <p className="text-[12px] text-mute">{COPY_AS_HELP[rule.copy_as]}</p>
                        {rule.copy_as === "image" && (
                            <Field label={__("Image format", "copy-to-clipboard")} help={__("Browsers that cannot copy this format get PNG.", "copy-to-clipboard")}>
                                <Select
                                    value={rule.image_format}
                                    onChange={(event) => set({ image_format: event.target.value })}
                                    options={[
                                        ["png", "PNG"],
                                        ["jpeg", "JPEG"],
                                        ["webp", "WebP"],
                                    ]}
                                />
                            </Field>
                        )}
                    </Section>

                    <Section tone="purple" icon={<Palette />} title={__("Appearance", "copy-to-clipboard")} note={__("Look, position, texts and colors", "copy-to-clipboard")}>
                        <div>
                            <Caption>{__("Visual style", "copy-to-clipboard")}</Caption>
                            <div role="group" aria-label={__("Visual style", "copy-to-clipboard")} className="mt-1.5 grid grid-cols-3 gap-3">
                                {(VISUAL_STYLES as [VisualStyle, string][]).map(([key, label]) => (
                                    <button
                                        key={key}
                                        type="button"
                                        aria-label={label}
                                        aria-pressed={rule.visual_style === key}
                                        onClick={() => changeLook(key)}
                                        className={cn("flex min-h-24 min-w-0 cursor-pointer flex-col items-center justify-between gap-2 rounded-box border-2 px-2 py-3", rule.visual_style === key ? "border-accent bg-accent-soft" : "border-transparent bg-page hover:border-rule")}
                                    >
                                        <span className="grid flex-1 place-items-center">
                                            <ButtonSample rule={LOOKS[key]} />
                                        </span>
                                        <span className="text-[11.5px] font-bold uppercase text-ink-3">{label}</span>
                                    </button>
                                ))}
                            </div>
                        </div>
                        {rule.visual_style !== "cover" && (
                            <div>
                                <Caption action={<Chip tone="accent">{find(POSITIONS, rule.button_position)}</Chip>}>{__("Button position", "copy-to-clipboard")}</Caption>
                                <div className="mt-1.5">
                                    <PositionPicker value={rule.button_position} onChange={(button_position) => set({ button_position })} />
                                </div>
                            </div>
                        )}
                        <div>
                            <Caption
                                action={
                                    <Button variant="ghost" aria-label={__("Reset texts", "copy-to-clipboard")} onClick={resetTexts}>
                                        {__("Reset", "copy-to-clipboard")}
                                    </Button>
                                }
                            >
                                {__("Texts", "copy-to-clipboard")}
                            </Caption>
                            <div className="mt-1.5 grid grid-cols-2 gap-4 max-[600px]:grid-cols-1">
                                {hasLabel && (
                                    <Field label={__("Button label", "copy-to-clipboard")}>
                                        <Input value={rule.button_text} onChange={(event) => set({ button_text: event.target.value })} />
                                    </Field>
                                )}
                                <Field label={__("Success message", "copy-to-clipboard")}>
                                    <Input value={rule.success_text} onChange={(event) => set({ success_text: event.target.value })} />
                                </Field>
                                {rule.visual_style !== "cover" && (
                                    <Field label={__("Tooltip", "copy-to-clipboard")} help={hasLabel ? undefined : __("Also read out by screen readers.", "copy-to-clipboard")}>
                                        <Input value={rule.tooltip_text} onChange={(event) => set({ tooltip_text: event.target.value })} />
                                    </Field>
                                )}
                            </div>
                        </div>
                        <div className="flex flex-col gap-3">
                            <Caption>{__("Icon", "copy-to-clipboard")}</Caption>
                            {hasLabel && <SwitchField label={__("Show an icon", "copy-to-clipboard")} checked={rule.icon_enabled} onCheckedChange={(icon_enabled) => set({ icon_enabled })} />}
                            {(!hasLabel || rule.icon_enabled) && (
                                <div className="flex flex-wrap items-center gap-4">
                                    <div role="group" aria-label={__("Icon", "copy-to-clipboard")} className="flex gap-1.5">
                                        {ICONS[rule.visual_style].map((key) => (
                                            <button
                                                key={key}
                                                type="button"
                                                aria-label={key}
                                                aria-pressed={rule.icon_key === key}
                                                onClick={() => set({ icon_key: key })}
                                                className={cn("grid size-8.5 cursor-pointer place-items-center rounded-ctl border bg-card", rule.icon_key === key ? "border-accent bg-accent-soft text-accent" : "border-line-strong text-ink-3 hover:bg-wash")}
                                                // Our own fixed set of icons, from Pxlabsc2c_Icons.
                                                dangerouslySetInnerHTML={{ __html: boot.icons[key] }}
                                            />
                                        ))}
                                    </div>
                                    {hasLabel && (
                                        <Segmented
                                            label={__("Icon position", "copy-to-clipboard")}
                                            value={rule.icon_position}
                                            onChange={(icon_position) => set({ icon_position })}
                                            options={[
                                                ["left", __("Before text", "copy-to-clipboard")],
                                                ["right", __("After text", "copy-to-clipboard")],
                                            ]}
                                        />
                                    )}
                                </div>
                            )}
                        </div>
                        <div>
                            <Caption
                                action={
                                    <Button variant="ghost" aria-label={__("Reset colors and sizes", "copy-to-clipboard")} onClick={() => set({ style: defaultStyle(rule.visual_style) })}>
                                        {__("Reset", "copy-to-clipboard")}
                                    </Button>
                                }
                            >
                                {__("Colors and sizes", "copy-to-clipboard")}
                            </Caption>
                            <div className="mt-2">
                                <Presets visual={rule.visual_style} style={rule.style} onApply={(style) => set({ style })} />
                                <StyleFields visual={rule.visual_style} style={rule.style} onChange={(style) => set({ style })} />
                            </div>
                        </div>
                        <Field label={__("Custom CSS class", "copy-to-clipboard")}>
                            <Input className="font-mono" value={rule.custom_css_class} onChange={(event) => set({ custom_css_class: event.target.value })} />
                        </Field>
                    </Section>

                    <Section
                        tone="blue"
                        icon={<Globe />}
                        title={__("Display Conditions", "copy-to-clipboard")}
                        note={rule.display_conditions.length ? __("All conditions in a group must be true, in at least one group", "copy-to-clipboard") : __("Control when and where copy buttons appear on your site", "copy-to-clipboard")}
                    >
                        <Conditions groups={rule.display_conditions} onChange={(display_conditions) => set({ display_conditions })} />
                        {tried && problems.conditions && <p role="alert" className="text-[12px] text-danger">{problems.conditions}</p>}
                    </Section>

                    {rule.id && (
                        <Section tone="warn" icon={<BarChart3 />} title={__("Analytics", "copy-to-clipboard")} note={rule.analytics_enabled ? __("Copies in the last 30 days", "copy-to-clipboard") : __("Counting is off for this rule", "copy-to-clipboard")}>
                            <RuleReport id={rule.id} />
                        </Section>
                    )}
                </div>

                <aside
                    aria-label={__("Live preview", "copy-to-clipboard")}
                    className="sticky top-24 h-[calc(100vh-140px)] overflow-y-auto border-l border-line bg-[radial-gradient(#cbd5e1_1px,transparent_1px)] bg-[size:20px_20px] max-[960px]:static max-[960px]:order-first max-[960px]:h-auto max-[960px]:border-l-0"
                >
                    <div className="flex h-13 items-center gap-3 border-b border-line bg-card px-4">
                        <Caption>{__("Live preview", "copy-to-clipboard")}</Caption>
                        <span title={rule.selector} className="ml-auto min-w-0 truncate bg-transparent p-0 font-mono text-[11.5px] text-mute">{rule.selector}</span>
                    </div>
                    <div className="m-6 overflow-hidden rounded-box border border-line bg-card shadow-pop">
                        <div aria-hidden className="flex items-center gap-1.5 border-b border-line-soft bg-wash px-4 py-3">
                            {["bg-[#f87171]", "bg-[#fbbf24]", "bg-[#4ade80]"].map((color) => (
                                <span key={color} className={cn("size-2.5 rounded-full", color)} />
                            ))}
                            <span className="ml-2 h-5 flex-1 rounded-tag bg-card" />
                        </div>
                        <div className="p-7">
                            <p className="text-[11.5px] font-bold uppercase tracking-[0.06em] text-accent">{__("Blog post", "copy-to-clipboard")}</p>
                            <p className="mt-1 font-[Georgia,serif] text-[22px] font-bold text-ink">{__("How it looks on your site", "copy-to-clipboard")}</p>
                            <p className="mb-5 mt-2 font-[Georgia,serif] text-[14px] text-ink-3">{__("The button is added to each matching element. Click it: it really copies.", "copy-to-clipboard")}</p>
                            <Preview rule={rule} />
                            <div aria-hidden className="mt-6 flex flex-col gap-2.5">
                                {["w-full", "w-5/6", "w-2/3"].map((width) => (
                                    <span key={width} className={cn("h-2 rounded-full bg-wash", width)} />
                                ))}
                            </div>
                        </div>
                    </div>
                </aside>
            </div>

            <Confirm
                open={blocker.state === "blocked"}
                title={__("Leave without saving?", "copy-to-clipboard")}
                message={__("Your changes to this rule will be lost.", "copy-to-clipboard")}
                confirm={__("Leave", "copy-to-clipboard")}
                onConfirm={() => blocker.proceed?.()}
                onClose={() => blocker.reset?.()}
            />
        </form>
    );
}

const LAST_30 = { days: 30 };

function RuleReport({ id }: { id: number }) {
    const { data, error } = useReport(LAST_30, id);
    if (error) {
        return <Problem message={errorText(error)} />;
    }
    if (!data) {
        return <Skeleton className="h-56" />;
    }
    return (
        <div>
            <p className="mb-3 text-[24px] font-strong tabular-nums text-ink">{number(data.total)}</p>
            {data.total > 0 && <TrendChart data={data.trend} />}
            <Link to="/analytics" className="mt-3 inline-block text-[12px] font-semibold text-accent hover:text-accent-hover">
                {__("View Analytics", "copy-to-clipboard")}
            </Link>
        </div>
    );
}
