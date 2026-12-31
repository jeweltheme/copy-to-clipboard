import * as Dialog from "@radix-ui/react-dialog";
import { Check, CircleAlert, X } from "lucide-react";
import { createContext, useCallback, useContext, useEffect, useState, type ReactNode } from "react";
import { createPortal } from "react-dom";
import { __ } from "@/lib/types";
import { cn } from "@/lib/utils";
import { Button } from "./button";

type Toast = { message: string; error?: boolean };
const ToastContext = createContext<(message: string, error?: boolean) => void>(() => {});
export const useToast = () => useContext(ToastContext);

export function ToastProvider({ children }: { children: ReactNode }) {
    const [toast, setToast] = useState<Toast | null>(null);
    const show = useCallback((message: string, error?: boolean) => setToast({ message, error }), []);

    useEffect(() => {
        if (toast) {
            const timer = setTimeout(() => setToast(null), toast.error ? 8000 : 4000);
            return () => clearTimeout(timer);
        }
    }, [toast]);

    return (
        <ToastContext.Provider value={show}>
            {children}
            {createPortal(
                <div className="pxlabsc2c_layer" role={toast?.error ? "alert" : "status"}>
                    {toast && (
                        <div
                            className={cn(
                                "fixed bottom-6 left-1/2 z-[160001] flex -translate-x-1/2 items-center gap-2.5 rounded-box px-3.5 py-2.25 text-[12.5px] text-white shadow-pop",
                                toast.error ? "bg-danger" : "bg-ink"
                            )}
                        >
                            {toast.error ? <CircleAlert className="size-3.5" /> : <Check className="size-3.5 text-[#4ade80]" strokeWidth={2.4} />}
                            {toast.message}
                        </div>
                    )}
                </div>,
                document.body
            )}
        </ToastContext.Provider>
    );
}

export function Modal({ open, onClose, title, description, children }: { open: boolean; onClose: () => void; title: string; description?: string; children: ReactNode }) {
    return (
        <Dialog.Root open={open} onOpenChange={(next) => !next && onClose()}>
            <Dialog.Portal>
                <div className="pxlabsc2c_layer">
                    <Dialog.Overlay className="fixed inset-0 z-[160000] bg-ink/30 backdrop-blur-[2px]" />
                    <Dialog.Content
                        {...(description ? {} : { "aria-describedby": undefined })}
                        className="fixed left-1/2 top-1/2 z-[160000] w-105 max-w-[calc(100vw-32px)] -translate-x-1/2 -translate-y-1/2 wrap-anywhere rounded-card bg-card p-6 shadow-pop focus:outline-none"
                    >
                        <Dialog.Title className="pr-8 text-[15.5px] font-semibold text-ink">{title}</Dialog.Title>
                        {description && <Dialog.Description className="mt-1 text-[12.5px] text-mute">{description}</Dialog.Description>}
                        <div className="mt-5">{children}</div>
                        <Dialog.Close asChild>
                            <Button variant="ghost" size="icon" className="absolute right-3 top-3" aria-label={__("Close", "copy-to-clipboard")}>
                                <X />
                            </Button>
                        </Dialog.Close>
                    </Dialog.Content>
                </div>
            </Dialog.Portal>
        </Dialog.Root>
    );
}

export function Confirm({ open, title, message, confirm, danger = true, busy, onConfirm, onClose }: { open: boolean; title: string; message: string; confirm: string; danger?: boolean; busy?: boolean; onConfirm: () => void; onClose: () => void }) {
    return (
        <Modal open={open} onClose={onClose} title={title} description={message}>
            <div className="flex justify-end gap-2">
                <Button variant="outline" size="md" onClick={onClose}>
                    {__("Cancel", "copy-to-clipboard")}
                </Button>
                <Button variant={danger ? "danger" : "primary"} size="md" disabled={busy} onClick={onConfirm}>
                    {confirm}
                </Button>
            </div>
        </Modal>
    );
}
