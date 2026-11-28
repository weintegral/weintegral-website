import * as React from "react";
import { cn } from "@/lib/utils";

function Textarea({ className, ...props }: React.ComponentProps<"textarea">) {
    return (
        <textarea
            data-slot="textarea"
            className={cn(
                "flex min-h-32 w-full rounded-lg border border-input bg-surface px-3 py-2.5 text-[14px] text-foreground transition-[border-color,box-shadow] duration-150 outline-none hover:border-warm-border focus-visible:border-sage focus-visible:ring-3 focus-visible:ring-sage/15 aria-invalid:border-destructive aria-invalid:ring-destructive/15 disabled:cursor-not-allowed disabled:opacity-50",
                className,
            )}
            {...props}
        />
    );
}

export { Textarea };
