import { useId } from "react";
import { Area, AreaChart, Bar, BarChart, CartesianGrid, LabelList, XAxis, YAxis } from "recharts";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import {
    ChartContainer,
    ChartTooltip,
    ChartTooltipContent,
    type ChartConfig,
} from "@/components/ui/chart";

/**
 * The Platform Admin Dashboard's charts: Page views per day, Visitor
 * requests per week and by status, and Users by state. Every chart is
 * one series in the brand sage, with a hover tooltip and a table view.
 * The server renders the same tables as the fallback before this mounts.
 */

type Point = { label: string; value: number };

type Props = {
    pageViewsDaily?: Point[];
    visitorRequestsWeekly?: Point[];
    visitorRequestsByStatus?: Point[];
    usersByState?: Point[];
};

const SAGE = "var(--da-sage)";

const number = new Intl.NumberFormat("en-US");
const compact = new Intl.NumberFormat("en-US", { notation: "compact" });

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
        <details className="mt-4 text-[13px] text-muted-foreground">
            <summary className="cursor-pointer select-none hover:text-foreground">
                Show as table
            </summary>
            <div className="mt-2 max-h-56 overflow-auto rounded-lg border border-border">
                <table className="w-full text-left">
                    <caption className="sr-only">{caption}</caption>
                    <thead className="bg-soft">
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
    total,
    children,
    className = "",
}: {
    title: string;
    description: string;
    total?: string;
    children: React.ReactNode;
    className?: string;
}) {
    return (
        <Card className={`gap-4 rounded-2xl py-5 shadow-none ${className}`}>
            <CardHeader className="px-5">
                <div className="flex items-start justify-between gap-4">
                    <div>
                        <CardTitle className="font-sans text-[15px] font-semibold">
                            {title}
                        </CardTitle>
                        <CardDescription className="mt-1 text-[13px]">
                            {description}
                        </CardDescription>
                    </div>
                    {total !== undefined && (
                        <p className="text-[26px] leading-none font-semibold tabular-nums text-foreground">
                            {total}
                        </p>
                    )}
                </div>
            </CardHeader>
            <CardContent className="px-5">{children}</CardContent>
        </Card>
    );
}

const axisTick = { fill: "var(--muted-foreground)", fontSize: 12 };

function PageViewsChart({ data }: { data: Point[] }) {
    const gradient = useId().replace(/:/g, "");
    const total = data.reduce((sum, p) => sum + p.value, 0);

    return (
        <ChartCard
            title="Page views"
            description="Visits to public pages per day, last 30 days"
            total={number.format(total)}
            className="lg:col-span-3"
        >
            <ChartContainer config={config("Page views")} className="aspect-auto h-56 w-full">
                <AreaChart data={data} margin={{ left: 0, right: 8, top: 8 }} accessibilityLayer>
                    <defs>
                        <linearGradient id={gradient} x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stopColor={SAGE} stopOpacity={0.18} />
                            <stop offset="100%" stopColor={SAGE} stopOpacity={0.02} />
                        </linearGradient>
                    </defs>
                    <CartesianGrid vertical={false} stroke="var(--border)" />
                    <XAxis
                        dataKey="label"
                        tickLine={false}
                        axisLine={false}
                        tickMargin={8}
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
                        fill={`url(#${gradient})`}
                        activeDot={{ r: 4, stroke: "var(--card)", strokeWidth: 2 }}
                    />
                </AreaChart>
            </ChartContainer>
            <TableView caption="Page views per day" rows={data} labelHeading="Day" />
        </ChartCard>
    );
}

function WeeklyRequestsChart({ data }: { data: Point[] }) {
    const total = data.reduce((sum, p) => sum + p.value, 0);

    return (
        <ChartCard
            title="Visitor requests"
            description="Contact-form messages per week, last 12 weeks"
            total={number.format(total)}
        >
            <ChartContainer config={config("Visitor requests")} className="aspect-auto h-56 w-full">
                <BarChart data={data} margin={{ left: 0, right: 8, top: 8 }} barCategoryGap="25%" accessibilityLayer>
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
                        width={36}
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

function BreakdownChart({
    title,
    description,
    label,
    data,
}: {
    title: string;
    description: string;
    label: string;
    data: Point[];
}) {
    return (
        <ChartCard title={title} description={description}>
            <ChartContainer
                config={config(label)}
                className="aspect-auto w-full"
                style={{ height: data.length * 40 + 16 }}
            >
                <BarChart
                    data={data}
                    layout="vertical"
                    margin={{ left: 0, right: 40, top: 4, bottom: 4 }}
                    accessibilityLayer
                >
                    <XAxis type="number" hide allowDecimals={false} />
                    <YAxis
                        type="category"
                        dataKey="label"
                        width={96}
                        tickLine={false}
                        axisLine={false}
                        tick={{ ...axisTick, fill: "var(--foreground)" }}
                    />
                    <ChartTooltip
                        cursor={{ fill: "var(--muted)" }}
                        content={<ChartTooltipContent hideIndicator />}
                    />
                    <Bar
                        dataKey="value"
                        fill={SAGE}
                        radius={[0, 4, 4, 0]}
                        barSize={20}
                        minPointSize={2}
                    >
                        <LabelList
                            dataKey="value"
                            position="right"
                            offset={8}
                            className="fill-foreground"
                            fontSize={12}
                            formatter={(v) => number.format(Number(v))}
                        />
                    </Bar>
                </BarChart>
            </ChartContainer>
            <TableView
                caption={title}
                rows={data}
                labelHeading={label === "Users" ? "State" : "Status"}
            />
        </ChartCard>
    );
}

export default function DashboardCharts({
    pageViewsDaily = [],
    visitorRequestsWeekly = [],
    visitorRequestsByStatus = [],
    usersByState = [],
}: Props) {
    return (
        <div className="grid gap-4 lg:grid-cols-3">
            <PageViewsChart data={pageViewsDaily} />
            <WeeklyRequestsChart data={visitorRequestsWeekly} />
            <BreakdownChart
                title="Visitor requests by status"
                description="Every contact-form message, by where it stands"
                label="Visitor requests"
                data={visitorRequestsByStatus}
            />
            <BreakdownChart
                title="Users by state"
                description="Every account, by where it is in its lifecycle"
                label="Users"
                data={usersByState}
            />
        </div>
    );
}
