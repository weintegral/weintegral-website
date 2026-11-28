import { useEffect, useState } from "react";
import { BrainCircuit, Check, FolderCheck, Mail, ReceiptText, UserRoundCheck } from "lucide-react";
import { cn } from "@/lib/utils";

type OutState = "idle" | "working" | "done" | "waiting";

const steps: {
    log: string;
    agent: string;
    outs: [OutState, OutState, OutState];
    trigger: boolean;
}[] = [
    {
        log: 'New email from Acme Supply: "Invoice #4471 attached"',
        agent: "Waiting for work",
        outs: ["idle", "idle", "idle"],
        trigger: true,
    },
    {
        log: "Reading the invoice PDF: 6 line items found",
        agent: "Reading the invoice",
        outs: ["idle", "idle", "idle"],
        trigger: false,
    },
    {
        log: "Matching every line against purchase order PO-2291",
        agent: "Checking it against the PO",
        outs: ["idle", "idle", "idle"],
        trigger: false,
    },
    {
        log: "5 of 6 lines match. Entering them in accounting",
        agent: "Updating your systems",
        outs: ["working", "idle", "idle"],
        trigger: false,
    },
    {
        log: "Line 3 price is above the PO. Asking a person to approve",
        agent: "Escalating one exception",
        outs: ["done", "waiting", "idle"],
        trigger: false,
    },
    {
        log: "Filing the PDF to Shared Drive / Invoices / 2026",
        agent: "Tidying up",
        outs: ["done", "waiting", "working"],
        trigger: false,
    },
    {
        log: "Done. One item is waiting for your approval.",
        agent: "Finished, back to listening",
        outs: ["done", "waiting", "done"],
        trigger: false,
    },
];

const outputs = [
    { icon: ReceiptText, label: "Entered in accounting" },
    { icon: UserRoundCheck, label: "Price change sent to you to approve" },
    { icon: FolderCheck, label: "PDF filed to the shared drive" },
];

function usePrefersReducedMotion() {
    const [reduced, setReduced] = useState(false);
    useEffect(() => {
        const mq = window.matchMedia("(prefers-reduced-motion: reduce)");
        setReduced(mq.matches);
        const on = () => setReduced(mq.matches);
        mq.addEventListener("change", on);
        return () => mq.removeEventListener("change", on);
    }, []);
    return reduced;
}

function Status({ state }: { state: OutState }) {
    if (state === "done")
        return (
            <span className="grid size-5 place-items-center rounded-full bg-sage text-white">
                <Check className="size-3" strokeWidth={3} />
            </span>
        );
    if (state === "waiting")
        return (
            <span className="rounded-xl bg-lime px-2 py-0.5 text-[11px] font-semibold text-olive">
                Needs you
            </span>
        );
    if (state === "working")
        return (
            <span className="size-2 rounded-full bg-sage [animation:pipe-pulse_1.1s_ease-in-out_infinite]" />
        );
    return <span className="size-2 rounded-full bg-warm-border/60" />;
}

function Connector({ active }: { active: boolean }) {
    return (
        <svg aria-hidden className="ml-[27px] block h-7 w-2 overflow-visible" viewBox="0 0 2 28">
            <line
                x1="1"
                y1="0"
                x2="1"
                y2="28"
                stroke="var(--da-warm-border)"
                strokeWidth="1.5"
                strokeDasharray="3 5"
            />
            <line
                x1="1"
                y1="0"
                x2="1"
                y2="28"
                stroke="var(--da-sage)"
                strokeWidth="1.5"
                strokeDasharray="3 5"
                className={cn(
                    "transition-opacity duration-300",
                    active ? "opacity-100" : "opacity-0",
                )}
                style={{ animation: "pipe-flow 0.6s linear infinite" }}
            />
        </svg>
    );
}

export default function Pipeline() {
    const reduced = usePrefersReducedMotion();
    const [i, setI] = useState(0);
    const [paused, setPaused] = useState(false);

    useEffect(() => {
        if (reduced) {
            setI(steps.length - 1);
            return;
        }
        if (paused) return;
        const t = window.setInterval(() => setI((n) => (n + 1) % steps.length), 2400);
        return () => window.clearInterval(t);
    }, [reduced, paused]);

    const step = steps[i];
    const agentBusy = i > 0 && i < steps.length - 1;

    return (
        <figure
            className="relative overflow-hidden rounded-2xl border border-border bg-surface shadow-lift"
            aria-label="Illustrative example of an AI agent processing an invoice"
            onMouseEnter={() => setPaused(true)}
            onMouseLeave={() => setPaused(false)}
        >
            <figcaption className="flex items-center justify-between gap-3 border-b border-border px-5 py-3.5">
                <span className="flex items-center gap-2 text-[13px] font-medium text-foreground">
                    <span className="relative flex size-2">
                        <span className="absolute inset-0 rounded-full bg-sage/40 [animation:pipe-pulse_2s_ease-in-out_infinite]" />
                        <span className="relative size-2 rounded-full bg-sage" />
                    </span>
                    Invoice intake agent
                </span>
                <span className="rounded-sm border border-border px-1.5 py-0.5 text-[11px] font-medium text-muted-foreground">
                    Illustrative example
                </span>
            </figcaption>

            <div className="px-5 pt-5 pb-4">
                {/* Trigger */}
                <div
                    className={cn(
                        "flex items-center gap-3 rounded-lg border bg-soft px-3 py-2.5 transition-colors duration-300",
                        step.trigger ? "border-sage/50" : "border-border",
                    )}
                >
                    <span className="grid size-8 shrink-0 place-items-center rounded-md bg-surface text-ink ring-1 ring-border">
                        <Mail className="size-4" />
                    </span>
                    <span className="min-w-0">
                        <span className="block text-[11px] font-semibold tracking-[0.04em] text-muted-foreground uppercase">
                            Trigger
                        </span>
                        <span className="block truncate text-[14px] text-foreground">
                            Invoice arrives by email
                        </span>
                    </span>
                </div>

                <Connector active={i <= 2 && i > 0} />

                {/* Agent */}
                <div
                    className={cn(
                        "flex items-center gap-3 rounded-lg border px-3 py-3 transition-[border-color,background-color,box-shadow] duration-300",
                        agentBusy
                            ? "border-sage bg-sage-tint shadow-[inset_0_0_0_1px_var(--da-sage)]"
                            : "border-border bg-surface",
                    )}
                >
                    <span className="grid size-8 shrink-0 place-items-center rounded-md bg-sage text-white">
                        <BrainCircuit className="size-4" />
                    </span>
                    <span className="min-w-0 flex-1">
                        <span className="block text-[11px] font-semibold tracking-[0.04em] text-sage uppercase">
                            AI agent
                        </span>
                        <span
                            key={step.agent}
                            className="block truncate text-[14px] text-foreground [animation:log-in_0.35s_var(--ease-out-expo)]"
                        >
                            {step.agent}
                        </span>
                    </span>
                    {agentBusy && (
                        <span aria-hidden className="flex gap-1">
                            {[0, 1, 2].map((d) => (
                                <span
                                    key={d}
                                    className="size-1.5 rounded-full bg-sage"
                                    style={{
                                        animation: `pipe-pulse 1.2s ease-in-out ${d * 0.18}s infinite`,
                                    }}
                                />
                            ))}
                        </span>
                    )}
                </div>

                <Connector active={i >= 3 && i < steps.length - 1} />

                {/* Outputs */}
                <ul className="divide-y divide-border overflow-hidden rounded-lg border border-border">
                    {outputs.map(({ icon: Icon, label }, n) => (
                        <li
                            key={label}
                            className={cn(
                                "flex items-center gap-3 px-3 py-2.5 transition-colors duration-300",
                                step.outs[n] === "waiting" ? "bg-[#f6f9ef]" : "bg-surface",
                            )}
                        >
                            <Icon
                                className={cn(
                                    "size-4 shrink-0",
                                    step.outs[n] === "idle" ? "text-warm-border" : "text-sage",
                                )}
                            />
                            <span
                                className={cn(
                                    "min-w-0 flex-1 truncate text-[13.5px]",
                                    step.outs[n] === "idle"
                                        ? "text-muted-foreground"
                                        : "text-foreground",
                                )}
                            >
                                {label}
                            </span>
                            <Status state={step.outs[n]} />
                        </li>
                    ))}
                </ul>
            </div>

            <div className="flex items-start gap-2 border-t border-border bg-code px-5 py-3 font-mono text-[12px] leading-relaxed">
                <span aria-hidden className="text-brand">
                    &rsaquo;
                </span>
                <span
                    key={i}
                    className="min-h-[2lh] text-[#c9d1d9] [animation:log-in_0.35s_var(--ease-out-expo)] sm:min-h-[1lh]"
                >
                    {step.log}
                </span>
            </div>
        </figure>
    );
}
