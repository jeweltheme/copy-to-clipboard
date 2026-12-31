import { Trash2 } from "lucide-react";
import { useState, type CSSProperties } from "react";
import { ButtonSample } from "@/components/preview";
import { Button } from "@/components/ui/button";
import { Confirm, Modal, useToast } from "@/components/ui/feedback";
import { Field, Input } from "@/components/ui/fields";
import { useDeletePreset, usePresets, useSavePreset } from "@/lib/api";
import { STYLE_LABELS } from "@/lib/labels";
import { __, boot, sprintf, type Preset, type StyleValues, type VisualStyle } from "@/lib/types";
import { cn, errorText } from "@/lib/utils";

const HEX = /^#([0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})$/i;
const six = (hex: string) => (hex.length === 4 ? hex.replace(/[0-9a-f]/gi, "$&$&") : hex.slice(0, 7));

function ColorField({ label, value, onChange }: { label: string; value: string; onChange: (value: string) => void }) {
    const [draft, setDraft] = useState<string | null>(null);
    return (
        <div className="flex min-w-0 flex-col gap-1.5">
            <span className="text-[12px] font-medium text-ink-2">{label}</span>
            <div className="flex h-8.5 items-center gap-2 rounded-[10px] border border-line-strong bg-card pl-1.5 focus-within:border-accent">
                <input
                    type="color"
                    aria-label={label}
                    className={cn("size-6 shrink-0 cursor-pointer rounded-[6px] border border-line-strong bg-transparent p-0", !value && "opacity-30")}
                    value={value ? six(value) : "#ffffff"}
                    onChange={(event) => (setDraft(null), onChange(event.target.value))}
                />
                <input
                    aria-label={sprintf(__("%s, hex code", "copy-to-clipboard"), label)}
                    className="h-full w-full min-w-0 border-0 bg-transparent p-0 pr-2 font-mono text-[12px] text-ink focus:outline-none"
                    placeholder={__("automatic", "copy-to-clipboard")}
                    value={draft ?? value}
                    onChange={(event) => {
                        const next = event.target.value.trim();
                        setDraft(next);
                        if (next === "" || HEX.test(next)) {
                            onChange(next);
                        }
                    }}
                    onBlur={() => setDraft(null)}
                />
            </div>
        </div>
    );
}

function SizeField({ label, value, min, max, onChange }: { label: string; value: number; min: number; max: number; onChange: (value: number) => void }) {
    const set = (text: string) => text !== "" && onChange(Math.max(min, Math.min(max, Math.round(Number(text)))));
    return (
        <div className="flex min-w-0 flex-col gap-1.5">
            <span className="text-[12px] font-medium text-ink-2">{label}</span>
            <div className="flex h-8.5 items-center gap-3">
                {/* 9999 means fully round; the slider covers what can be told apart. */}
                <input type="range" aria-label={label} className="pxlabsc2c_range w-full min-w-0 cursor-pointer p-0" style={{ "--fill": `${((Math.min(value, 100) - min) / (Math.min(max, 100) - min)) * 100}%` } as CSSProperties} min={min} max={Math.min(max, 100)} value={Math.min(value, 100)} onChange={(event) => set(event.target.value)} />
                <Input type="number" aria-label={sprintf(__("%s, number", "copy-to-clipboard"), label)} className="pxlabsc2c_number w-14 shrink-0 px-1 text-center tabular-nums" min={min} max={max} value={value} onChange={(event) => set(event.target.value)} />
            </div>
        </div>
    );
}

export function StyleFields({ visual, style, onChange }: { visual: VisualStyle; style: StyleValues; onChange: (style: StyleValues) => void }) {
    return (
        <div className="grid grid-cols-2 gap-x-5 gap-y-4 max-[600px]:grid-cols-1">
            {Object.entries(boot.styleFields[visual]).map(([key, field]) =>
                Array.isArray(field) ? (
                    <SizeField key={key} label={STYLE_LABELS[key]} value={Number(style[key])} min={field[1]} max={field[2]} onChange={(value) => onChange({ ...style, [key]: value })} />
                ) : (
                    <ColorField key={key} label={STYLE_LABELS[key]} value={String(style[key] ?? "")} onChange={(value) => onChange({ ...style, [key]: value })} />
                )
            )}
        </div>
    );
}

export function Presets({ visual, style, onApply }: { visual: VisualStyle; style: StyleValues; onApply: (style: StyleValues) => void }) {
    const { data, error } = usePresets();
    const save = useSavePreset();
    const remove = useDeletePreset();
    const toast = useToast();
    const [naming, setNaming] = useState(false);
    const [name, setName] = useState("");
    const [deleting, setDeleting] = useState<Preset | null>(null);
    const presets = data?.filter((preset) => preset.visual_style === visual) ?? [];
    const fail = (problem: unknown) => toast(errorText(problem), true);

    return (
        <div className="mb-5 flex flex-wrap items-center gap-2 border-b border-line-soft pb-5">
            {error && <span className="text-[12px] text-danger">{errorText(error)}</span>}
            {presets.map((preset) => (
                <span key={preset.id} className="inline-flex items-center rounded-ctl border border-line-strong bg-card">
                    <button type="button" className="flex cursor-pointer items-center gap-2 rounded-ctl bg-transparent px-2.5 py-1.5 text-[12px] text-ink-2 hover:bg-wash" onClick={() => onApply(preset.style)}>
                        <ButtonSample rule={{ ...preset, icon_enabled: false, button_text: "Aa" }} />
                        {preset.name}
                    </button>
                    <Button variant="ghost" size="icon" className="hover:text-danger" aria-label={sprintf(__("Delete preset %s", "copy-to-clipboard"), preset.name)} onClick={() => setDeleting(preset)}>
                        <Trash2 />
                    </Button>
                </span>
            ))}
            <Button variant="soft" onClick={() => (setName(""), setNaming(true))}>
                {__("Save this look as a preset", "copy-to-clipboard")}
            </Button>
            <Modal open={naming} onClose={() => setNaming(false)} title={__("Save preset", "copy-to-clipboard")} description={__("Use the same look in other rules. Later changes to this rule do not change the preset.", "copy-to-clipboard")}>
                <form
                    className="flex flex-col gap-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        // The form is inside the page's own, through React.
                        event.stopPropagation();
                        save.mutate({ name, visual_style: visual, style }, { onSuccess: () => (setNaming(false), toast(__("Preset saved", "copy-to-clipboard"))), onError: fail });
                    }}
                >
                    <Field label={__("Name", "copy-to-clipboard")}>
                        <Input autoFocus required maxLength={60} value={name} onChange={(event) => setName(event.target.value)} />
                    </Field>
                    <Button type="submit" size="md" className="self-end" disabled={save.isPending}>
                        {__("Save preset", "copy-to-clipboard")}
                    </Button>
                </form>
            </Modal>
            <Confirm
                open={!!deleting}
                title={sprintf(__("Delete preset “%s”?", "copy-to-clipboard"), deleting?.name ?? "")}
                message={__("Rules that used it keep their look.", "copy-to-clipboard")}
                confirm={__("Delete", "copy-to-clipboard")}
                busy={remove.isPending}
                onConfirm={() => deleting && remove.mutate(deleting.id, { onError: fail, onSettled: () => setDeleting(null) })}
                onClose={() => setDeleting(null)}
            />
        </div>
    );
}
