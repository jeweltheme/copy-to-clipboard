import { clsx, type ClassValue } from "clsx";
import { twMerge } from "tailwind-merge";
import { __ } from "./types";

export const cn = (...classes: ClassValue[]) => twMerge(clsx(classes));

export const number = (value: number) => value.toLocaleString();

export const errorText = (error: unknown) =>
    (error as { message?: string } | null)?.message || __("Something went wrong. Please try again.", "copy-to-clipboard");

const cell = (value: string | number) => {
    let text = String(value);
    // A spreadsheet would run text starting with one of these as a formula.
    if (typeof value === "string" && /^[=+\-@\t\r]/.test(text)) {
        text = `'${text}`;
    }
    return `"${text.replace(/"/g, '""')}"`;
};

export function downloadCsv(name: string, rows: (string | number)[][]) {
    const csv = `\ufeff${rows.map((row) => row.map(cell).join(",")).join("\r\n")}`;
    const link = document.createElement("a");
    link.href = URL.createObjectURL(new Blob([csv], { type: "text/csv;charset=utf-8" }));
    link.download = name;
    link.click();
    setTimeout(() => URL.revokeObjectURL(link.href), 1000);
}
