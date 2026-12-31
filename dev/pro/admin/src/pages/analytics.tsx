import { Download } from "lucide-react";
import { useState } from "react";
import { BarList, HourChart, TrendChart } from "@/components/charts";
import { Bar, Page } from "@/components/shell";
import { Button } from "@/components/ui/button";
import { Card, CardTitle, Chip, Empty, Problem, Skeleton } from "@/components/ui/card";
import { Input, Segmented, Select } from "@/components/ui/fields";
import { useReport, useRules } from "@/lib/api";
import { COUNT_LABELS } from "@/lib/labels";
import { __, boot, sprintf, type Count, type Range, type Report } from "@/lib/types";
import { downloadCsv, errorText, number } from "@/lib/utils";
import { Stat } from "./dashboard";

type Period = "1" | "7" | "30" | "90" | "custom";
const day = (offset = 0) => {
    const date = new Date(Date.now() + offset * 86_400_000);
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, "0")}-${String(date.getDate()).padStart(2, "0")}`;
};

const named = (rows: Count[]) => rows.map(({ name, count }) => ({ name: COUNT_LABELS[name] ?? boot.postTypes[name] ?? name, count }));
const paths = (rows: Count[]) => rows.map(({ name, count }) => ({ name, count, href: new URL(name, boot.siteUrl).href }));

function exportReport(report: Report) {
    const section = (title: string, rows: { name: string; count: number }[]) => rows.map((row) => [title, row.name, row.count]);
    downloadCsv(`copy-analytics-${day()}.csv`, [
        [__("Section", "copy-to-clipboard"), __("Name", "copy-to-clipboard"), __("Copies", "copy-to-clipboard")],
        ...section(__("Over time", "copy-to-clipboard"), report.trend.map(({ date, count }) => ({ name: date, count }))),
        ...section(__("Rules", "copy-to-clipboard"), report.top_rules),
        ...section(__("Sources", "copy-to-clipboard"), named(report.sources)),
        ...section(__("Devices", "copy-to-clipboard"), named(report.devices)),
        ...section(__("Browsers", "copy-to-clipboard"), named(report.browsers)),
        ...section(__("Pages", "copy-to-clipboard"), report.top_pages),
        ...section(__("Post types", "copy-to-clipboard"), named(report.post_types)),
        ...section(__("Failed copies", "copy-to-clipboard"), named(report.failure_reasons)),
    ]);
}

export function Analytics() {
    const [period, setPeriod] = useState<Period>("30");
    const [from, setFrom] = useState(day(-30));
    const [to, setTo] = useState(day());
    const [ruleId, setRuleId] = useState(0);
    const rules = useRules();

    const valid = !!from && !!to && from <= to;
    const range: Range = period === "custom" ? { from, to } : { days: Number(period) };
    const { data, error, refetch, isFetching } = useReport(range, ruleId, period !== "custom" || valid);
    const attempts = data ? data.total + data.failures : 0;
    const peak = data ? data.peak_hours.indexOf(Math.max(...data.peak_hours)) : 0;

    return (
        <>
            <Bar title={__("Analytics", "copy-to-clipboard")} back="/">
                <Button variant="outline" size="md" disabled={!data} onClick={() => data && exportReport(data)}>
                    <Download />
                    {__("Export CSV", "copy-to-clipboard")}
                </Button>
            </Bar>
            <Page>
            <p className="mb-4 text-[12.5px] text-mute">{__("Nothing about the visitor is stored but device and browser type.", "copy-to-clipboard")}</p>
            <div className="mb-4 flex flex-wrap items-center gap-2.5">
                <Segmented
                    label={__("Period", "copy-to-clipboard")}
                    value={period}
                    onChange={setPeriod}
                    options={[
                        ["1", __("24 hours", "copy-to-clipboard")],
                        ["7", __("7 days", "copy-to-clipboard")],
                        ["30", __("30 days", "copy-to-clipboard")],
                        ["90", __("90 days", "copy-to-clipboard")],
                        ["custom", __("Custom", "copy-to-clipboard")],
                    ]}
                />
                {period === "custom" && (
                    <>
                        <Input type="date" className="w-auto" aria-label={__("From", "copy-to-clipboard")} max={to} value={from} onChange={(event) => setFrom(event.target.value)} />
                        <Input type="date" className="w-auto" aria-label={__("To", "copy-to-clipboard")} min={from} max={day()} value={to} onChange={(event) => setTo(event.target.value)} />
                    </>
                )}
                <Select
                    className="ml-auto w-auto max-w-64"
                    aria-label={__("Rule", "copy-to-clipboard")}
                    value={ruleId}
                    onChange={(event) => setRuleId(Number(event.target.value))}
                    options={[["0", __("All rules", "copy-to-clipboard")], ...(rules.data ?? []).map((rule): [string, string] => [String(rule.id), rule.title])]}
                />
            </div>
            {period === "custom" && !valid && <Problem message={__("Choose a start date before the end date.", "copy-to-clipboard")} />}
            {error && <Problem message={errorText(error)} retry={() => refetch()} retryLabel={__("Try again", "copy-to-clipboard")} />}
            {!data && isFetching && <Skeleton className="h-96 rounded-card" />}
            {data && attempts === 0 && (
                <Card>
                    <Empty title={__("No copies in this period", "copy-to-clipboard")}>{__("Counts appear here once visitors use a copy button of an active rule.", "copy-to-clipboard")}</Empty>
                </Card>
            )}
            {data && attempts > 0 && (
                <div className="flex flex-col gap-4">
                    <div className="grid grid-cols-4 gap-4 max-[1000px]:grid-cols-2">
                        <Stat
                            label={__("Copies", "copy-to-clipboard")}
                            value={number(data.total)}
                            note={
                                data.previous ? (
                                    <>
                                        <Chip tone={data.change_percent >= 0 ? "ok" : "warn"}>
                                            {data.change_percent > 0 && "+"}
                                            {data.change_percent}%
                                        </Chip>{" "}
                                        {__("against the period before", "copy-to-clipboard")}
                                    </>
                                ) : (
                                    __("None in the period before", "copy-to-clipboard")
                                )
                            }
                        />
                        <Stat label={__("Rules used", "copy-to-clipboard")} value={number(data.active_rules)} note={data.top_rules[0] && sprintf(__("Most: %s", "copy-to-clipboard"), data.top_rules[0].name)} />
                        <Stat
                            label={__("Successful", "copy-to-clipboard")}
                            value={`${Math.floor((data.total / attempts) * 1000) / 10}%`}
                            note={sprintf(__("%s failed", "copy-to-clipboard"), number(data.failures))}
                        />
                        <Stat
                            label={__("Busiest hour", "copy-to-clipboard")}
                            value={data.total ? new Date(2000, 0, 1, peak).toLocaleTimeString(undefined, { hour: "numeric" }) : "–"}
                            note={__("In your site's time zone", "copy-to-clipboard")}
                        />
                    </div>
                    <Card>
                        <CardTitle>{__("Copies over time", "copy-to-clipboard")}</CardTitle>
                        <TrendChart data={data.trend} />
                    </Card>
                    <div className="grid grid-cols-2 gap-4 max-[1000px]:grid-cols-1">
                        <Card>
                            <CardTitle>{__("Top rules", "copy-to-clipboard")}</CardTitle>
                            <BarList rows={data.top_rules.map(({ id, name, count }) => ({ name, count, href: id ? `#/rules/${id}` : undefined }))} />
                        </Card>
                        <Card>
                            <CardTitle>{__("Top pages", "copy-to-clipboard")}</CardTitle>
                            <BarList rows={paths(data.top_pages)} />
                        </Card>
                    </div>
                    {!ruleId && (
                        <div className="grid grid-cols-3 gap-4 max-[1000px]:grid-cols-1">
                            <Card>
                                <CardTitle>{__("Sources", "copy-to-clipboard")}</CardTitle>
                                <BarList rows={named(data.sources)} />
                            </Card>
                            <Card>
                                <CardTitle>{__("Pages, by shortcode", "copy-to-clipboard")}</CardTitle>
                                <BarList rows={paths(data.shortcode_pages)} />
                            </Card>
                            <Card>
                                <CardTitle>{__("Pages, by block", "copy-to-clipboard")}</CardTitle>
                                <BarList rows={paths(data.block_pages)} />
                            </Card>
                        </div>
                    )}
                    <div className="grid grid-cols-3 gap-4 max-[1000px]:grid-cols-1">
                        <Card>
                            <CardTitle>{__("Devices", "copy-to-clipboard")}</CardTitle>
                            <BarList rows={named(data.devices)} />
                        </Card>
                        <Card>
                            <CardTitle>{__("Browsers", "copy-to-clipboard")}</CardTitle>
                            <BarList rows={named(data.browsers)} />
                        </Card>
                        <Card>
                            <CardTitle>{__("Post types", "copy-to-clipboard")}</CardTitle>
                            <BarList rows={named(data.post_types)} />
                        </Card>
                    </div>
                    <div className="grid grid-cols-2 gap-4 max-[1000px]:grid-cols-1">
                        <Card>
                            <CardTitle>{__("Time of day", "copy-to-clipboard")}</CardTitle>
                            <HourChart hours={data.peak_hours} />
                        </Card>
                        <Card>
                            <CardTitle>{__("Why copies failed", "copy-to-clipboard")}</CardTitle>
                            <BarList rows={named(data.failure_reasons)} />
                        </Card>
                    </div>
                </div>
            )}
            </Page>
        </>
    );
}
