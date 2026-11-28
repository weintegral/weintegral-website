import { useId, useState, type KeyboardEvent } from "react";
import { ArrowRight, Check, UserRound } from "lucide-react";
import { iconMap } from "@/lib/icons";
import { cn } from "@/lib/utils";

type UseCase = {
    id: string;
    icon: string;
    title: string;
    summary: string;
    today: string[];
    withAgent: { text: string; human?: boolean }[];
};

export default function UseCases({ items = [] }: { items?: UseCase[] }) {
    const [active, setActive] = useState(0);
    const base = useId();
    const current = items[active];
    if (!current) return null;

    const onKey = (e: KeyboardEvent<HTMLButtonElement>) => {
        const keys: Record<string, number> = {
            ArrowDown: 1,
            ArrowRight: 1,
            ArrowUp: -1,
            ArrowLeft: -1,
        };
        if (!(e.key in keys)) return;
        e.preventDefault();
        const next = (active + keys[e.key] + items.length) % items.length;
        setActive(next);
        document.getElementById(`${base}-tab-${next}`)?.focus();
    };

    return (
        <div className="grid gap-6 lg:grid-cols-[minmax(0,20rem)_minmax(0,1fr)] lg:gap-10">
            <div
                role="tablist"
                aria-orientation="vertical"
                aria-label="Example AI agents"
                className="-mx-4 flex gap-1.5 overflow-x-auto px-4 pb-1 [scrollbar-width:none] lg:mx-0 lg:flex-col lg:overflow-visible lg:px-0"
            >
                {items.map((item, n) => {
                    const Icon = iconMap[item.icon] ?? Check;
                    const selected = n === active;
                    return (
                        <button
                            key={item.id}
                            id={`${base}-tab-${n}`}
                            role="tab"
                            type="button"
                            aria-selected={selected}
                            aria-controls={`${base}-panel`}
                            tabIndex={selected ? 0 : -1}
                            onClick={() => setActive(n)}
                            onKeyDown={onKey}
                            className={cn(
                                "group flex shrink-0 items-center gap-3 rounded-lg border px-3 py-2.5 text-left text-[14px] font-medium transition-colors duration-150 lg:py-3",
                                selected
                                    ? "border-border bg-surface text-foreground shadow-[inset_0_0_0_1px_var(--da-border)]"
                                    : "border-transparent text-muted-foreground hover:bg-warm-hover hover:text-foreground",
                            )}
                        >
                            <span
                                className={cn(
                                    "grid size-8 shrink-0 place-items-center rounded-md transition-colors",
                                    selected
                                        ? "bg-sage text-white"
                                        : "bg-muted text-ink group-hover:bg-surface",
                                )}
                            >
                                <Icon className="size-4" />
                            </span>
                            <span className="whitespace-nowrap lg:whitespace-normal">
                                {item.title}
                            </span>
                            <ArrowRight
                                aria-hidden
                                className={cn(
                                    "ml-auto hidden size-4 text-sage transition-opacity lg:block",
                                    selected ? "opacity-100" : "opacity-0",
                                )}
                            />
                        </button>
                    );
                })}
            </div>

            <div
                id={`${base}-panel`}
                role="tabpanel"
                aria-labelledby={`${base}-tab-${active}`}
                className="overflow-hidden rounded-2xl border border-border bg-surface"
            >
                <div key={current.id} className="[animation:log-in_0.4s_var(--ease-out-expo)]">
                    <div className="border-b border-border px-6 pt-6 pb-5 sm:px-8 sm:pt-8">
                        <h3 className="text-card-title">{current.title}</h3>
                        <p className="mt-2 max-w-[60ch] text-[15px] text-muted-foreground">
                            {current.summary}
                        </p>
                    </div>
                    <div className="grid sm:grid-cols-2">
                        <div className="border-b border-border px-6 py-6 sm:border-r sm:border-b-0 sm:px-8">
                            <p className="text-[12px] font-semibold tracking-[0.04em] text-muted-foreground uppercase">
                                Today
                            </p>
                            <ol className="mt-4 space-y-3">
                                {current.today.map((t) => (
                                    <li
                                        key={t}
                                        className="flex gap-3 text-[14.5px] text-muted-foreground"
                                    >
                                        <span
                                            aria-hidden
                                            className="mt-2.5 h-px w-3 shrink-0 bg-warm-border"
                                        />
                                        {t}
                                    </li>
                                ))}
                            </ol>
                        </div>
                        <div className="bg-soft px-6 py-6 sm:px-8">
                            <p className="text-[12px] font-semibold tracking-[0.04em] text-sage uppercase">
                                With an agent
                            </p>
                            <ol className="mt-4 space-y-3">
                                {current.withAgent.map((s) => (
                                    <li
                                        key={s.text}
                                        className="flex gap-3 text-[14.5px] text-foreground"
                                    >
                                        <span
                                            className={cn(
                                                "mt-0.5 grid size-5 shrink-0 place-items-center rounded-full",
                                                s.human
                                                    ? "bg-lime text-olive"
                                                    : "bg-sage-tint text-sage",
                                            )}
                                        >
                                            {s.human ? (
                                                <UserRound className="size-3" />
                                            ) : (
                                                <Check className="size-3" strokeWidth={3} />
                                            )}
                                        </span>
                                        <span>
                                            {s.text}
                                            {s.human && (
                                                <span className="sr-only">
                                                    {" "}
                                                    (a person on your team)
                                                </span>
                                            )}
                                        </span>
                                    </li>
                                ))}
                            </ol>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
}
