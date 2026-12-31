import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import type { Preset, Range, Report, Rule, SavedRule, Settings } from "./types";

// wp-api-fetch sends the REST nonce, and renews it when the page has been open for long.
function request<T>(path: string, method = "GET", data?: unknown) {
    return window.wp.apiFetch<T>({ path: `/copy-to-clipboard/v1${path}`, method, data });
}

export const useRules = () => useQuery({ queryKey: ["rules"], queryFn: () => request<SavedRule[]>("/rules") });
export const usePresets = () => useQuery({ queryKey: ["presets"], queryFn: () => request<Preset[]>("/presets") });

export const useSummary = () =>
    useQuery({ queryKey: ["analytics", "summary"], queryFn: () => request<{ total_30d: number; total_all: number }>("/analytics/summary") });

export const useReport = (range: Range, ruleId = 0, enabled = true) =>
    useQuery({
        queryKey: ["analytics", range, ruleId],
        queryFn: () => {
            const query = new URLSearchParams({ rule_id: String(ruleId) });
            Object.entries(range).forEach(([key, value]) => query.set(key, String(value)));
            return request<Report>(`/analytics/report?${query}`);
        },
        // Numbers people come back to look at again.
        staleTime: 30_000,
        enabled,
    });

function useChange<Input, Output>(key: string, change: (input: Input) => Promise<Output>) {
    const client = useQueryClient();
    return useMutation({ mutationFn: change, onSuccess: () => client.invalidateQueries({ queryKey: [key] }) });
}

export const useSaveRule = () =>
    useChange("rules", (rule: Partial<Rule>) => request<SavedRule>(rule.id ? `/rules/${rule.id}` : "/rules", "POST", rule));

export const useDuplicateRule = () => useChange("rules", (id: number) => request<SavedRule>(`/rules/${id}/duplicate`, "POST"));

export type BulkAction = "activate" | "pause" | "delete";
export const useBulkRules = () =>
    useChange("rules", (input: { action: BulkAction; ids: number[] }) => request<{ done: number }>("/rules/bulk", "POST", input));

export const useSavePreset = () => useChange("presets", (preset: Omit<Preset, "id">) => request<Preset>("/presets", "POST", preset));
export const useDeletePreset = () => useChange("presets", (id: number) => request(`/presets/${id}`, "DELETE"));

export const useSettings = () => useQuery({ queryKey: ["settings"], queryFn: () => request<Settings>("/settings") });
export const useSaveSettings = () => {
    const client = useQueryClient();
    return useMutation({ mutationFn: (settings: Settings) => request<Settings>("/settings", "POST", settings), onSuccess: (saved) => client.setQueryData(["settings"], saved) });
};
