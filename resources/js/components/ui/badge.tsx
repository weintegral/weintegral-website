import * as React from "react";
import { cva, type VariantProps } from "class-variance-authority";
import { cn } from "@/lib/utils";

const badgeVariants = cva(
    "inline-flex items-center gap-1 rounded-xl px-2 py-0.5 text-[11px] font-semibold leading-[1.6] whitespace-nowrap",
    {
        variants: {
            variant: {
                default: "bg-sage-tint text-sage",
                muted: "bg-muted text-muted-foreground",
                outline: "border border-border text-muted-foreground",
                danger: "bg-destructive/10 text-destructive",
            },
        },
        defaultVariants: { variant: "default" },
    },
);

function Badge({
    className,
    variant,
    ...props
}: React.ComponentProps<"span"> & VariantProps<typeof badgeVariants>) {
    return (
        <span data-slot="badge" className={cn(badgeVariants({ variant }), className)} {...props} />
    );
}

export { Badge, badgeVariants };
