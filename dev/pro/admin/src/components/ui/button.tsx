import { Slot } from "@radix-ui/react-slot";
import { cva, type VariantProps } from "class-variance-authority";
import type { ComponentProps } from "react";
import { cn } from "@/lib/utils";

const variants = cva(
    "inline-flex cursor-pointer items-center justify-center gap-1.5 whitespace-nowrap no-underline transition-colors disabled:pointer-events-none disabled:opacity-50",
    {
        variants: {
            variant: {
                primary: "bg-accent text-white hover:bg-accent-hover hover:text-white",
                soft: "bg-accent-soft text-accent-ink hover:bg-accent-pale",
                dark: "bg-ink text-white hover:bg-ink-2 hover:text-white",
                outline: "border border-line-strong bg-card text-ink-2 hover:bg-wash",
                ghost: "bg-transparent text-ink-3 hover:bg-wash hover:text-ink",
                danger: "bg-danger text-white hover:bg-[#b91c1c]",
            },
            size: {
                sm: "h-7.5 rounded-ctl px-3.25 text-[12px] font-medium [&_svg]:size-3.5",
                md: "h-8.5 rounded-ctl px-4 text-[12.5px] font-semibold [&_svg]:size-3.5",
                lg: "h-8.5 rounded-ctl px-4 text-[12.5px] font-bold [&_svg]:size-4",
                icon: "size-7.5 rounded-ctl p-0 [&_svg]:size-3.5",
            },
        },
        defaultVariants: { variant: "primary", size: "sm" },
    }
);

export function Button({ className, variant, size, asChild, ...props }: ComponentProps<"button"> & VariantProps<typeof variants> & { asChild?: boolean }) {
    const Tag = asChild ? Slot : "button";
    return <Tag type={asChild ? undefined : "button"} className={cn(variants({ variant, size }), className)} {...props} />;
}
