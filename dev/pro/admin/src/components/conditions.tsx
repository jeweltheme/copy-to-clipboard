import { Filter, Plus, X } from "lucide-react";
import { useEffect, useId, useState } from "react";
import { Button } from "@/components/ui/button";
import { Empty } from "@/components/ui/card";
import { Input, Select } from "@/components/ui/fields";
import { __, boot, type Condition, type ConditionGroup } from "@/lib/types";

const IS: [string, string][] = [
    ["eq", __("is", "copy-to-clipboard")],
    ["neq", __("is not", "copy-to-clipboard")],
];
const ONLY_IS: [string, string][] = [["is", __("is", "copy-to-clipboard")]];

const PARAMS: Record<string, { label: string; ops: [string, string][]; values?: [string, string][] }> = {
    post_type: { label: __("Post type", "copy-to-clipboard"), ops: IS, values: Object.entries(boot.postTypes) },
    page_id: { label: __("Page", "copy-to-clipboard"), ops: IS },
    post_id: { label: __("Post", "copy-to-clipboard"), ops: IS },
    url_contains: {
        label: __("Address", "copy-to-clipboard"),
        ops: [
            ["contains", __("contains", "copy-to-clipboard")],
            ["not_contains", __("does not contain", "copy-to-clipboard")],
        ],
    },
    user_logged_in: {
        label: __("Logged in", "copy-to-clipboard"),
        ops: ONLY_IS,
        values: [
            ["yes", __("Yes", "copy-to-clipboard")],
            ["no", __("No", "copy-to-clipboard")],
        ],
    },
    user_role: { label: __("User role", "copy-to-clipboard"), ops: IS, values: Object.entries(boot.roles) },
    device: {
        label: __("Device", "copy-to-clipboard"),
        ops: ONLY_IS,
        values: [
            ["desktop", __("Desktop", "copy-to-clipboard")],
            ["tablet", __("Tablet", "copy-to-clipboard")],
            ["mobile", __("Mobile", "copy-to-clipboard")],
        ],
    },
};

const start = (param: string): Condition => ({ param, op: PARAMS[param].ops[0][0], value: PARAMS[param].values?.[0]?.[0] ?? "" });

/** An ID, with titles offered while typing. */
function PostPicker({ value, onChange, pages }: { value: string; onChange: (value: string) => void; pages: boolean }) {
    const list = useId();
    const [found, setFound] = useState<{ id: number; title: string }[]>([]);

    useEffect(() => {
        if (/^\d*$/.test(value)) {
            return;
        }
        const timer = setTimeout(() => {
            window.wp
                .apiFetch<{ id: number; title: string }[]>({ path: `/wp/v2/search?type=post&subtype=${pages ? "page" : "any"}&per_page=10&search=${encodeURIComponent(value)}` })
                .then(setFound)
                .catch(() => setFound([]));
        }, 250);
        return () => clearTimeout(timer);
    }, [value, pages]);

    return (
        <>
            <Input list={list} aria-label={__("Value", "copy-to-clipboard")} placeholder={__("Type a title or an ID", "copy-to-clipboard")} value={value} onChange={(event) => onChange(event.target.value)} />
            <datalist id={list}>
                {found.map((post) => (
                    <option key={post.id} value={post.id}>
                        {post.title}
                    </option>
                ))}
            </datalist>
        </>
    );
}

/** A post condition that holds a title instead of a chosen ID would never match. */
export const unfinished = (groups: ConditionGroup[]) =>
    groups.some((group) => group.rules.some(({ param, value }) => !value.trim() || (/^(page|post)_id$/.test(param) && !/^\d+$/.test(value))));

export function Conditions({ groups, onChange }: { groups: ConditionGroup[]; onChange: (groups: ConditionGroup[]) => void }) {
    const setRules = (at: number, rules: Condition[]) => onChange(rules.length ? groups.map((group, i) => (i === at ? { ...group, rules } : group)) : groups.filter((_, i) => i !== at));
    const addGroup = () => onChange([...groups, { id: `g${Date.now().toString(36)}`, rules: [start("post_type")] }]);

    if (!groups.length) {
        return (
            <Empty
                icon={<Filter strokeWidth={1.5} />}
                title={__("No conditions set", "copy-to-clipboard")}
                action={
                    <Button size="lg" onClick={addGroup}>
                        <Plus />
                        {__("Add Condition", "copy-to-clipboard")}
                    </Button>
                }
            >
                {__("The copy button will appear everywhere. Add conditions to control visibility.", "copy-to-clipboard")}
            </Empty>
        );
    }

    return (
        <div className="flex flex-col gap-3">
            {groups.map((group, at) => (
                <div key={group.id}>
                    {at > 0 && <p className="mb-3 text-[11.5px] font-semibold text-mute">{__("or", "copy-to-clipboard")}</p>}
                    <div className="flex flex-col gap-2 rounded-box bg-wash p-3">
                        {group.rules.map((rule, i) => {
                            const { ops, values } = PARAMS[rule.param];
                            const set = (change: Partial<Condition>) => setRules(at, group.rules.map((other, j) => (j === i ? { ...other, ...change } : other)));
                            return (
                                <div key={i} className="grid grid-cols-[1fr_1fr_1.4fr_auto] items-center gap-2 max-[600px]:grid-cols-1">
                                    <Select
                                        aria-label={__("Condition", "copy-to-clipboard")}
                                        value={rule.param}
                                        onChange={(event) => set(start(event.target.value))}
                                        options={Object.entries(PARAMS).map(([key, { label }]) => [key, label])}
                                    />
                                    <Select aria-label={__("Comparison", "copy-to-clipboard")} value={rule.op} onChange={(event) => set({ op: event.target.value })} options={ops} />
                                    {values ? (
                                        <Select aria-label={__("Value", "copy-to-clipboard")} value={rule.value} onChange={(event) => set({ value: event.target.value })} options={values} />
                                    ) : rule.param === "url_contains" ? (
                                        <Input aria-label={__("Value", "copy-to-clipboard")} placeholder="/docs/" value={rule.value} onChange={(event) => set({ value: event.target.value })} />
                                    ) : (
                                        <PostPicker value={rule.value} pages={rule.param === "page_id"} onChange={(value) => set({ value })} />
                                    )}
                                    <Button variant="ghost" size="icon" aria-label={__("Remove condition", "copy-to-clipboard")} onClick={() => setRules(at, group.rules.filter((_, j) => j !== i))}>
                                        <X />
                                    </Button>
                                </div>
                            );
                        })}
                        <Button variant="outline" className="mt-1 self-start" onClick={() => setRules(at, [...group.rules, start("post_type")])}>
                            <Plus />
                            {__("And", "copy-to-clipboard")}
                        </Button>
                    </div>
                </div>
            ))}
            <Button variant="outline" className="self-start" onClick={addGroup}>
                <Plus />
                {__("Or", "copy-to-clipboard")}
            </Button>
        </div>
    );
}
