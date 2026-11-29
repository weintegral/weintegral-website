/**
 * Stat Card, adapted from 21st.dev "Stat Card" (chatcn, by aadixc0de) to this
 * site's tokens: a figure, a delta that turns green or red by which direction
 * is good news, and a sparkline. StatCardGroup lays cards out in one surface
 * split by hairlines instead of nested cards.
 */
import * as React from "react";
import { ArrowDownRight, ArrowUpRight, Minus } from "lucide-react";
import { cn } from "@/lib/utils";

const GOOD = "#2f7a4f";

export function StatCardGroup({ className, children, ...props }: React.ComponentProps<"div">) {
    return (
        <div
            data-slot="stat-card-group"
            role="group"
            className={cn(
                "flex min-w-0 flex-wrap overflow-hidden rounded-2xl border border-border bg-card",
                // Hairlines between cells however they wrap: each cell draws its start and top edge
                // and pulls back 1px, so the outer edges fall outside the clip.
                "[&>[data-slot=stat-card]]:-ms-px [&>[data-slot=stat-card]]:-mt-px [&>[data-slot=stat-card]]:flex-[1_1_20rem]",
                "[&>[data-slot=stat-card]]:border-s [&>[data-slot=stat-card]]:border-t [&>[data-slot=stat-card]]:border-border",
                className,
            )}
            {...props}
        >
            {children}
        </div>
    );
}

export interface StatDelta {
    /** Signed fractional change: 0.124 reads +12.4%. */
    value: number;
    /** The period it compares against: "vs previous 7 days". */
    label?: string;
}

export interface StatCardProps extends Omit<React.ComponentProps<"div">, "children"> {
    label: React.ReactNode;
    value: number;
    delta?: StatDelta | null;
    /** Which direction is good news. Picks the delta tone. */
    goodDirection?: "up" | "down" | "neutral";
    /** Recent values, oldest first; the last point is the current period. */
    trend?: number[];
    hint?: React.ReactNode;
    icon?: React.ComponentType<{ className?: string }>;
}

const number = new Intl.NumberFormat("en-US");
const percent = new Intl.NumberFormat("en-US", {
    style: "percent",
    maximumFractionDigits: 0,
    signDisplay: "exceptZero",
});

/** 1.5px line in sage with a 12% wash; the latest point gets a ringed dot. Scales without stretching strokes. */
export function Sparkline({ values, className }: { values: number[]; className?: string }) {
    const points = values.filter((v) => Number.isFinite(v));
    if (points.length < 2) return <svg aria-hidden="true" className={cn("h-8 w-24", className)} />;

    const min = Math.min(...points);
    const max = Math.max(...points);
    const span = max - min || 1;
    const xy = points.map(
        (v, i) => [(i / (points.length - 1)) * 94 + 3, 29 - ((v - min) / span) * 26] as const,
    );
    const d = xy.map(([x, y], i) => `${i === 0 ? "M" : "L"}${x},${y}`).join("");
    const [lx, ly] = xy[xy.length - 1];
    const [fx] = xy[0];

    return (
        <svg
            aria-hidden="true"
            viewBox="0 0 100 32"
            preserveAspectRatio="none"
            className={cn("h-8 w-24 overflow-visible", className)}
        >
            <path d={`${d}L${lx},32L${fx},32Z`} fill="var(--da-sage)" opacity="0.12" />
            <path
                d={d}
                fill="none"
                stroke="var(--da-sage)"
                strokeWidth="1.5"
                strokeLinecap="round"
                strokeLinejoin="round"
                vectorEffect="non-scaling-stroke"
            />
            <path
                d={`M${lx},${ly}h0`}
                stroke="var(--card)"
                strokeWidth="9"
                strokeLinecap="round"
                vectorEffect="non-scaling-stroke"
            />
            <path
                d={`M${lx},${ly}h0`}
                stroke="var(--da-sage)"
                strokeWidth="6"
                strokeLinecap="round"
                vectorEffect="non-scaling-stroke"
            />
        </svg>
    );
}

export function StatCard({
    label,
    value,
    delta,
    goodDirection = "up",
    trend,
    hint,
    icon: Icon,
    className,
    ...props
}: StatCardProps) {
    let tone = "text-muted-foreground";
    let DeltaIcon = Minus;
    let word = "No change";
    let style: React.CSSProperties | undefined;

    if (delta && delta.value !== 0) {
        const up = delta.value > 0;
        DeltaIcon = up ? ArrowUpRight : ArrowDownRight;
        word = up ? "Up" : "Down";
        if (goodDirection !== "neutral") {
            const good = (goodDirection === "up") === up;
            tone = good ? "font-medium" : "text-destructive";
            style = good ? { color: GOOD } : undefined;
        }
    }

    return (
        <div
            data-slot="stat-card"
            className={cn("flex min-w-0 flex-col gap-1.5 bg-card p-5", className)}
            {...props}
        >
            <div className="flex items-center gap-2 text-[13px] text-muted-foreground">
                {Icon && (
                    <span className="grid size-6 place-items-center rounded-md bg-sage/10 text-sage">
                        <Icon className="size-3.5" />
                    </span>
                )}
                <span className="truncate">{label}</span>
            </div>
            <div className="flex min-w-0 items-end justify-between gap-3">
                <span className="shrink-0 text-[2rem] leading-[2.5rem] font-semibold tracking-[-0.03em] whitespace-nowrap tabular-nums text-foreground">
                    {number.format(value)}
                </span>
                {trend && trend.length > 1 && (
                    <>
                        <Sparkline values={trend} className="mb-1.5 h-10 max-w-40 min-w-6 flex-1" />
                        <span className="sr-only">
                            Trend over {trend.length} periods, from {number.format(trend[0])} to{" "}
                            {number.format(trend[trend.length - 1])}.
                        </span>
                    </>
                )}
            </div>
            {delta ? (
                <span
                    className={cn(
                        "flex min-w-0 items-center gap-1 text-[12.5px] tabular-nums",
                        tone,
                    )}
                    style={style}
                >
                    <DeltaIcon aria-hidden="true" className="size-3.5 shrink-0" />
                    <span className="sr-only">{word}</span>
                    <span className="shrink-0 font-medium">{percent.format(delta.value)}</span>
                    {delta.label && (
                        <span className="truncate text-muted-foreground">{delta.label}</span>
                    )}
                </span>
            ) : hint ? (
                <p className="text-[12.5px] text-muted-foreground">{hint}</p>
            ) : null}
            {delta && hint && <p className="text-[12.5px] text-muted-foreground">{hint}</p>}
        </div>
    );
}

export default StatCard;
