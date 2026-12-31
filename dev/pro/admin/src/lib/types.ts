export type VisualStyle = "button" | "icon" | "cover";
export type StyleValues = Record<string, string | number>;
export type StyleField = string | [initial: number, min: number, max: number];

export interface Condition {
    param: string;
    op: string;
    value: string;
}

export interface ConditionGroup {
    id: string;
    rules: Condition[];
}

export interface Rule {
    id?: number;
    modified?: string;
    copies_30d?: number;
    /** Percent, from the 30 days before; null when there were no copies then. */
    change_30d?: number | null;
    title: string;
    selector: string;
    exclude_selector: string;
    visual_style: VisualStyle;
    button_text: string;
    success_text: string;
    tooltip_text: string;
    button_position: string;
    copy_as: string;
    image_format: string;
    icon_enabled: boolean;
    icon_position: "left" | "right";
    icon_key: string;
    custom_css_class: string;
    is_active: boolean;
    analytics_enabled: boolean;
    display_conditions: ConditionGroup[];
    style: StyleValues;
}

export type SavedRule = Rule & { id: number };

export interface Preset {
    id: number;
    name: string;
    visual_style: VisualStyle;
    style: StyleValues;
}

export interface Count {
    name: string;
    count: number;
    post_id?: string;
}

export interface Report {
    total: number;
    previous: number;
    change_percent: number;
    failures: number;
    active_rules: number;
    trend: { date: string; count: number }[];
    peak_hours: number[];
    top_rules: { id: number; name: string; count: number }[];
    sources: Count[];
    devices: Count[];
    browsers: Count[];
    post_types: Count[];
    failure_reasons: Count[];
    top_pages: Count[];
    shortcode_pages: Count[];
    block_pages: Count[];
}

export interface Range {
    days?: number;
    from?: string;
    to?: string;
}

/** The copy buttons that are added to content without a rule. */
export interface Settings {
    code: 0 | 1;
    quotes: 0 | 1;
    selectors: string[];
    post_types: string[];
}

interface Boot {
    version: string;
    siteUrl: string;
    builderUrl: string;
    previewCss: string;
    icons: Record<string, string>;
    defaults: Rule;
    styleFields: Record<VisualStyle, Record<string, StyleField>>;
    postTypes: Record<string, string>;
    roles: Record<string, string>;
}

type ApiFetch = <T>(options: { path: string; method?: string; data?: unknown }) => Promise<T>;

declare global {
    interface Window {
        pxlabsc2c_admin: Boot;
        wp: {
            apiFetch: ApiFetch;
            i18n: {
                __: (text: string, domain: string) => string;
                _n: (one: string, many: string, count: number, domain: string) => string;
                sprintf: (format: string, ...args: (string | number)[]) => string;
            };
        };
    }
}

export const boot = window.pxlabsc2c_admin;
export const { __, _n, sprintf } = window.wp.i18n;
