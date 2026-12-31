import { Check } from "lucide-react";
import { useState } from "react";
import { Bar, Page } from "@/components/shell";
import { Button } from "@/components/ui/button";
import { Card, CardTitle, Problem, Skeleton } from "@/components/ui/card";
import { Field, SwitchField } from "@/components/ui/fields";
import { useToast } from "@/components/ui/feedback";
import { useSaveSettings, useSettings } from "@/lib/api";
import { __, boot, type Settings as Values } from "@/lib/types";
import { errorText } from "@/lib/utils";

const TITLE = __("Settings", "copy-to-clipboard");

export function Settings() {
    const { data, error, refetch } = useSettings();
    if (data) {
        return <Form saved={data} />;
    }
    return (
        <>
            <Bar title={TITLE} back="/" />
            <Page>{error ? <Problem message={errorText(error)} retry={() => refetch()} retryLabel={__("Try again", "copy-to-clipboard")} /> : <Skeleton className="h-96 max-w-2xl rounded-card" />}</Page>
        </>
    );
}

function Form({ saved }: { saved: Values }) {
    const save = useSaveSettings();
    const toast = useToast();
    const [values, setValues] = useState(saved);
    // As typed, so an empty line does not vanish while writing.
    const [selectors, setSelectors] = useState(saved.selectors.join("\n"));
    const next = { ...values, selectors: selectors.split("\n").map((line) => line.trim()).filter(Boolean) };
    const set = (change: Partial<Values>) => setValues((current) => ({ ...current, ...change }));
    const toggle = (type: string, on: boolean) => set({ post_types: Object.keys(boot.postTypes).filter((key) => (key === type ? on : values.post_types.includes(key))) });

    return (
        <form
            onSubmit={(event) => {
                event.preventDefault();
                save.mutate(next, {
                    onSuccess: (now) => {
                        setValues(now);
                        setSelectors(now.selectors.join("\n"));
                        toast(__("Settings saved", "copy-to-clipboard"));
                    },
                    onError: (problem) => toast(errorText(problem), true),
                });
            }}
        >
            <Bar title={TITLE} back="/">
                <Button type="submit" size="lg" disabled={save.isPending || JSON.stringify(next) === JSON.stringify(saved)}>
                    <Check />
                    {save.isPending ? __("Saving…", "copy-to-clipboard") : __("Save changes", "copy-to-clipboard")}
                </Button>
            </Bar>
            <Page>
                <Card className="max-w-2xl">
                    <CardTitle note={__("Add a copy button to existing content on the whole site, without editing any post.", "copy-to-clipboard")}>{__("Automatic copy buttons", "copy-to-clipboard")}</CardTitle>
                    <div className="flex flex-col gap-5">
                        <SwitchField label={__("Code blocks and preformatted text", "copy-to-clipboard")} checked={!!values.code} onCheckedChange={(on) => set({ code: on ? 1 : 0 })} />
                        <SwitchField label={__("Quotes", "copy-to-clipboard")} checked={!!values.quotes} onCheckedChange={(on) => set({ quotes: on ? 1 : 0 })} />
                        <Field label={__("Other elements", "copy-to-clipboard")} help={__("CSS selectors of elements that contain text, one per line.", "copy-to-clipboard")}>
                            <textarea
                                rows={4}
                                placeholder=".coupon-code"
                                value={selectors}
                                onChange={(event) => setSelectors(event.target.value)}
                                className="w-full rounded-[10px] border border-line-strong bg-card px-3 py-2 font-mono text-[12.5px] text-ink placeholder:text-faint focus:border-accent focus:outline-2 focus:outline-accent-line"
                            />
                        </Field>
                        <fieldset>
                            <legend className="text-[12px] font-medium text-ink-2">{__("Show only on", "copy-to-clipboard")}</legend>
                            <div className="mt-2 grid grid-cols-3 gap-2 max-[600px]:grid-cols-2">
                                {Object.entries(boot.postTypes).map(([type, name]) => (
                                    <label key={type} className="flex cursor-pointer items-center gap-2 text-[12.5px] text-ink-2">
                                        <input type="checkbox" className="size-4 border! border-[#8c8f94]!" checked={values.post_types.includes(type)} onChange={(event) => toggle(type, event.target.checked)} />
                                        {name}
                                    </label>
                                ))}
                            </div>
                            <p className="mt-2 text-[11.5px] text-mute">{__("Select none to show the buttons everywhere.", "copy-to-clipboard")}</p>
                        </fieldset>
                    </div>
                </Card>
            </Page>
        </form>
    );
}
