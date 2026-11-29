import { useId, useMemo, useState } from "react";
import { Area, AreaChart, Bar, BarChart, CartesianGrid, XAxis, YAxis } from "recharts";
import { Eye, Inbox, UserPlus, Users } from "lucide-react";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import {
    ChartContainer,
    ChartTooltip,
    ChartTooltipContent,
    type ChartConfig,
} from "@/components/ui/chart";
import { StatCard, StatCardGroup } from "@/components/ui/stat-card";
import { cn } from "@/lib/utils";

/**
 * The Platform Admin Dashboard: stat cards with deltas and sparklines
 * (after 21st.dev "Stat Card"), then Page views per day, Visitor requests
 * per week and by status, and Users by state. Every chart is one series in
 * the brand sage, with a hover tooltip and a table view. The server renders
 * the same figures and tables as the fallback before this mounts.
 */

type Point = { label: string; value: number };

type Props = {
    pageViewsDaily?: Point[];
    visitorRequestsWeekly?: Point[];
    visitorRequestsByStatus?: Point[];
    usersByState?: Point[];
    trends?: { pageViews: number[]; visitorRequests: number[]; users: number[] };
    openVisitorRequests?: number;
    pendingSignups?: number;
};

const SAGE = "var(--da-sage)";
const number = new Intl.NumberFormat("en-US");
const compact = new Intl.NumberFormat("en-US", { notation: "compact" });
const axisTick = { fill: "var(--muted-foreground)", fontSize: 12 };

const sum = (values: number[]) => values.reduce((total, v) => total + v, 0);

/** Sums of consecutive `size`-day chunks, ending with the latest day, so sparse daily counts read as a trend. */
function bucket(values: number[], size: number) {
    const out: number[] = [];
    for (let end = values.length; end - size >= 0; end -= size)
        out.unshift(sum(values.slice(end - size, end)));
    return out;
}

/** The last `days` days against the `days` before them; delta is null when there is nothing to compare against. */
function compare(values: number[], days: number) {
    const current = sum(values.slice(-days));
    const previous = sum(values.slice(-days * 2, -days));
    return { current, delta: previous > 0 ? (current - previous) / previous : null };
}

function config(label: string): ChartConfig {
    return { value: { label, color: SAGE } };
}

function TableView({
    caption,
    rows,
    labelHeading,
}: {
    caption: string;
    rows: Point[];
    labelHeading: string;
}) {
    return (
        <details className="group mt-3 text-[12.5px] text-muted-foreground">
            <summary className="w-fit cursor-pointer list-none rounded-md px-1.5 py-0.5 select-none hover:bg-muted hover:text-foreground">
                <span className="group-open:hidden">Show as table</span>
                <span className="hidden group-open:inline">Hide table</span>
            </summary>
            <div className="mt-2 max-h-56 overflow-auto rounded-lg border border-border">
                <table className="w-full text-left">
                    <caption className="sr-only">{caption}</caption>
                    <thead className="sticky top-0 bg-soft">
                        <tr>
                            <th className="px-3 py-2 font-medium">{labelHeading}</th>
                            <th className="px-3 py-2 text-right font-medium">Count</th>
                        </tr>
                    </thead>
                    <tbody>
                        {rows.map((row) => (
                            <tr key={row.label} className="border-t border-border text-foreground">
                                <td className="px-3 py-1.5">{row.label}</td>
                                <td className="px-3 py-1.5 text-right tabular-nums">
                                    {number.format(row.value)}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </details>
    );
}

function ChartCard({
    title,
    description,
    action,
    children,
    className = "",
}: {
    title: string;
    description: string;
    action?: React.ReactNode;
    children: React.ReactNode;
    className?: string;
}) {
    return (
        <Card className={cn("gap-4 rounded-2xl py-5 shadow-none", className)}>
            <CardHeader className="px-5">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div className="min-w-0">
                        <CardTitle className="font-sans text-[15px] font-semibold">
                            {title}
                        </CardTitle>
                        <CardDescription className="mt-1 text-[13px]">
                            {description}
                        </CardDescription>
                    </div>
                    {action}
                </div>
            </CardHeader>
            <CardContent className="px-5">{children}</CardContent>
        </Card>
    );
}

/** A small segmented control in the shadcn tabs style. */
function Segmented<T extends string>({
    value,
    options,
    onChange,
    label,
}: {
    value: T;
    options: { value: T; label: string }[];
    onChange: (v: T) => void;
    label: string;
}) {
    return (
        <div
            role="radiogroup"
            aria-label={label}
            className="inline-flex rounded-lg bg-muted p-0.5 text-[12.5px]"
        >
            {options.map((option) => (
                <button
                    key={option.value}
                    type="button"
                    role="radio"
                    aria-checked={value === option.value}
                    onClick={() => onChange(option.value)}
                    className={cn(
                        "rounded-md px-2.5 py-1 font-medium transition-colors",
                        value === option.value
                            ? "bg-card text-foreground shadow-[0_1px_2px_rgba(41,44,51,0.08)]"
                            : "text-muted-foreground hover:text-foreground",
                    )}
                >
                    {option.label}
                </button>
            ))}
        </div>
    );
}

function PageViewsChart({ data }: { data: Point[] }) {
    const id = useId().replace(/:/g, "");
    const [range, setRange] = useState<"7" | "30">("30");
    const shown = useMemo(() => data.slice(-Number(range)), [data, range]);
    const total = sum(shown.map((p) => p.value));

    return (
        <ChartCard
            title="Page views"
            description={`${number.format(total)} visits to public pages in the last ${range} days`}
            action={
                <Segmented
                    label="Range"
                    value={range}
                    onChange={setRange}
                    options={[
                        { value: "7", label: "7 days" },
                        { value: "30", label: "30 days" },
                    ]}
                />
            }
            className="lg:col-span-3"
        >
            <ChartContainer config={config("Page views")} className="aspect-auto h-64 w-full">
                <AreaChart data={shown} margin={{ left: 0, right: 12, top: 12 }} accessibilityLayer>
                    <defs>
                        <linearGradient id={`fill-${id}`} x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stopColor={SAGE} stopOpacity={0.22} />
                            <stop offset="100%" stopColor={SAGE} stopOpacity={0} />
                        </linearGradient>
                        <filter id={`glow-${id}`} x="-50%" y="-50%" width="200%" height="200%">
                            <feGaussianBlur stdDeviation="3" result="blur" />
                            <feMerge>
                                <feMergeNode in="blur" />
                                <feMergeNode in="SourceGraphic" />
                            </feMerge>
                        </filter>
                    </defs>
                    <CartesianGrid vertical={false} stroke="var(--border)" />
                    <XAxis
                        dataKey="label"
                        tickLine={false}
                        axisLine={false}
                        tickMargin={10}
                        minTickGap={28}
                        tick={axisTick}
                    />
                    <YAxis
                        width={36}
                        allowDecimals={false}
                        tickLine={false}
                        axisLine={false}
                        tick={axisTick}
                        tickFormatter={(v: number) => compact.format(v)}
                    />
                    <ChartTooltip
                        cursor={{ stroke: "var(--da-warm-border)" }}
                        content={<ChartTooltipContent indicator="line" />}
                    />
                    <Area
                        dataKey="value"
                        type="monotone"
                        stroke={SAGE}
                        strokeWidth={2}
                        fill={`url(#fill-${id})`}
                        dot={
                            range === "7"
                                ? { r: 4, fill: SAGE, stroke: "var(--card)", strokeWidth: 2 }
                                : false
                        }
                        activeDot={{
                            r: 5,
                            fill: SAGE,
                            stroke: "var(--card)",
                            strokeWidth: 2,
                            filter: `url(#glow-${id})`,
                        }}
                    />
                </AreaChart>
            </ChartContainer>
            <TableView caption="Page views per day" rows={shown} labelHeading="Day" />
        </ChartCard>
    );
}

function WeeklyRequestsChart({ data }: { data: Point[] }) {
    const busiest = Math.max(0, ...data.map((p) => p.value));

    return (
        <ChartCard
            title="Visitor requests per week"
            description={`Contact-form messages, last 12 weeks · busiest week ${number.format(busiest)}`}
        >
            <ChartContainer config={config("Visitor requests")} className="aspect-auto h-56 w-full">
                <BarChart
                    data={data}
                    margin={{ left: 0, right: 8, top: 8 }}
                    barCategoryGap="25%"
                    accessibilityLayer
                >
                    <CartesianGrid vertical={false} stroke="var(--border)" />
                    <XAxis
                        dataKey="label"
                        tickLine={false}
                        axisLine={false}
                        tickMargin={8}
                        minTickGap={16}
                        tick={axisTick}
                    />
                    <YAxis
                        width={28}
                        allowDecimals={false}
                        tickLine={false}
                        axisLine={false}
                        tick={axisTick}
                    />
                    <ChartTooltip
                        cursor={{ fill: "var(--muted)" }}
                        content={<ChartTooltipContent hideIndicator />}
                    />
                    <Bar dataKey="value" fill={SAGE} radius={[4, 4, 0, 0]} maxBarSize={24} />
                </BarChart>
            </ChartContainer>
            <TableView caption="Visitor requests per week" rows={data} labelHeading="Week of" />
        </ChartCard>
    );
}

/** A meter list: one row per part with its count, share and a bar on a lighter track of the same hue. */
function BreakdownChart({
    title,
    description,
    heading,
    data,
}: {
    title: string;
    description: string;
    heading: string;
    data: Point[];
}) {
    const total = sum(data.map((p) => p.value));

    return (
        <ChartCard title={title} description={description}>
            <ul className="space-y-3.5">
                {data.map((row) => {
                    const share = total > 0 ? row.value / total : 0;
                    return (
                        <li key={row.label}>
                            <div className="mb-1.5 flex items-baseline justify-between gap-3 text-[13px]">
                                <span className="text-foreground">{row.label}</span>
                                <span className="tabular-nums text-muted-foreground">
                                    <span className="font-semibold text-foreground">
                                        {number.format(row.value)}
                                    </span>
                                    {total > 0 && (
                                        <span className="ms-1.5">{Math.round(share * 100)}%</span>
                                    )}
                                </span>
                            </div>
                            <div
                                className="h-2 overflow-hidden rounded-full bg-sage/10"
                                aria-hidden="true"
                            >
                                <div
                                    className="h-full rounded-full bg-sage transition-[width] duration-500"
                                    style={{
                                        width: `${row.value > 0 ? Math.max(share * 100, 2) : 0}%`,
                                    }}
                                />
                            </div>
                        </li>
                    );
                })}
            </ul>
            <TableView caption={title} rows={data} labelHeading={heading} />
        </ChartCard>
    );
}

export default function DashboardCharts({
    pageViewsDaily = [],
    visitorRequestsWeekly = [],
    visitorRequestsByStatus = [],
    usersByState = [],
    trends = { pageViews: [], visitorRequests: [], users: [] },
    openVisitorRequests = 0,
    pendingSignups = 0,
}: Props) {
    const views = compare(trends.pageViews, 7);
    const requests = compare(trends.visitorRequests, 30);
    const users = compare(trends.users, 30);

    return (
        <div className="space-y-4">
            <StatCardGroup>
                <StatCard
                    icon={Eye}
                    label="Page views, last 7 days"
                    value={views.current}
                    delta={
                        views.delta === null
                            ? null
                            : { value: views.delta, label: "vs previous 7 days" }
                    }
                    hint={views.delta === null ? "Public pages, not bots" : undefined}
                    trend={trends.pageViews.slice(-30)}
                />
                <StatCard
                    icon={Inbox}
                    label="Visitor requests, last 30 days"
                    value={requests.current}
                    delta={
                        requests.delta === null
                            ? null
                            : { value: requests.delta, label: "vs previous 30 days" }
                    }
                    hint={`${number.format(openVisitorRequests)} open`}
                    trend={bucket(trends.visitorRequests, 7)}
                />
                <StatCard
                    icon={UserPlus}
                    label="New Users, last 30 days"
                    value={users.current}
                    delta={
                        users.delta === null
                            ? null
                            : { value: users.delta, label: "vs previous 30 days" }
                    }
                    hint={users.delta === null ? "Accounts created" : undefined}
                    trend={bucket(trends.users, 7)}
                />
                <StatCard
                    icon={Users}
                    label="Pending Signups"
                    value={pendingSignups}
                    goodDirection="down"
                    hint={pendingSignups > 0 ? "Awaiting your approval" : "Nothing waiting"}
                />
            </StatCardGroup>

            <div className="grid gap-4 lg:grid-cols-3">
                <PageViewsChart data={pageViewsDaily} />
                <WeeklyRequestsChart data={visitorRequestsWeekly} />
                <BreakdownChart
                    title="Visitor requests by status"
                    description="Every contact-form message, by where it stands"
                    heading="Status"
                    data={visitorRequestsByStatus}
                />
                <BreakdownChart
                    title="Users by state"
                    description="Every account, by where it is in its lifecycle"
                    heading="State"
                    data={usersByState}
                />
            </div>
        </div>
    );
}
