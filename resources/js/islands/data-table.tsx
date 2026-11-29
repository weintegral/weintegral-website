import { useMemo, useState } from "react";
import {
    flexRender,
    getCoreRowModel,
    getFilteredRowModel,
    getPaginationRowModel,
    getSortedRowModel,
    useReactTable,
    type ColumnDef,
    type SortingState,
} from "@tanstack/react-table";
import {
    ArrowDown,
    ArrowUp,
    ArrowUpDown,
    ArrowUpRight,
    BadgeCheck,
    ChevronLeft,
    ChevronRight,
    CircleAlert,
    Search,
} from "lucide-react";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from "@/components/ui/table";

type Primitive = string | number | boolean | null | undefined;
type Row = Record<string, Primitive>;
type Column = {
    key: string;
    label: string;
    type?: "text" | "strong" | "link" | "email" | "bool" | "tags" | "action";
    width?: string;
    /** Link text for an "action" column (a same-site link, such as a review page). */
    text?: string;
};

function Cell({ col, value }: { col: Column; value: Primitive }) {
    switch (col.type) {
        case "strong":
            return <span className="font-display text-[15px]">{String(value ?? "")}</span>;
        case "link":
            return value ? (
                <a
                    href={String(value)}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="inline-flex items-center gap-1 font-medium text-sage hover:text-sage-hover hover:underline"
                >
                    Visit <ArrowUpRight className="size-3.5" />
                </a>
            ) : (
                <span className="text-muted-foreground">None</span>
            );
        case "action":
            return value ? (
                <a href={String(value)} className="font-medium text-sage hover:text-sage-hover hover:underline">
                    {col.text ?? "Open"}
                </a>
            ) : null;
        case "email":
            return (
                <a href={`mailto:${String(value)}`} className="text-sage hover:underline">
                    {String(value)}
                </a>
            );
        case "bool":
            return value ? (
                <Badge>
                    <BadgeCheck className="size-3.5" /> Approved
                </Badge>
            ) : (
                <Badge variant="danger">
                    <CircleAlert className="size-3.5" /> Not approved
                </Badge>
            );
        case "tags": {
            const tags = String(value ?? "")
                .split(",")
                .map((t) => t.trim())
                .filter(Boolean);
            return (
                <span className="flex flex-wrap gap-1.5">
                    {tags.map((t) => (
                        <Badge key={t} variant="muted">
                            {t}
                        </Badge>
                    ))}
                </span>
            );
        }
        default:
            return (
                <>
                    {value === null || value === undefined || value === "" ? (
                        <span className="text-muted-foreground">—</span>
                    ) : (
                        String(value)
                    )}
                </>
            );
    }
}

export default function DataTable({
    columns = [],
    rows = [],
    pageSize = 10,
    searchLabel = "Search",
    noun = "entries",
}: {
    columns?: Column[];
    rows?: Row[];
    pageSize?: number;
    searchLabel?: string;
    noun?: string;
}) {
    const [sorting, setSorting] = useState<SortingState>([]);
    const [query, setQuery] = useState("");

    const defs = useMemo<ColumnDef<Row>[]>(
        () =>
            columns.map((c) => ({
                id: c.key,
                accessorFn: (r: Row) => (c.type === "bool" ? (r[c.key] ? 1 : 0) : (r[c.key] ?? "")),
                header: c.label,
                enableSorting: c.type !== "link" && c.type !== "tags" && c.type !== "action",
                cell: (info) => <Cell col={c} value={info.row.original[c.key]} />,
                meta: { width: c.width },
            })),
        [columns],
    );

    // TanStack's stable-reference requirement: build once per rows prop.
    const data = useMemo(() => rows, [rows]);

    const table = useReactTable({
        data,
        columns: defs,
        state: { sorting, globalFilter: query },
        onSortingChange: setSorting,
        onGlobalFilterChange: setQuery,
        getCoreRowModel: getCoreRowModel(),
        getFilteredRowModel: getFilteredRowModel(),
        getSortedRowModel: getSortedRowModel(),
        getPaginationRowModel: getPaginationRowModel(),
        initialState: { pagination: { pageSize } },
    });

    const filtered = table.getFilteredRowModel().rows.length;
    const { pageIndex } = table.getState().pagination;
    const from = filtered === 0 ? 0 : pageIndex * pageSize + 1;
    const to = Math.min(filtered, (pageIndex + 1) * pageSize);

    return (
        <div className="overflow-hidden rounded-2xl border border-border bg-surface">
            <div className="flex flex-col gap-3 border-b border-border px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <label className="relative block w-full sm:max-w-xs">
                    <span className="sr-only">{searchLabel}</span>
                    <Search
                        aria-hidden
                        className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        type="search"
                        value={query}
                        onChange={(e) => {
                            setQuery(e.target.value);
                            table.setPageIndex(0);
                        }}
                        placeholder={searchLabel}
                        className="h-9 pl-9"
                    />
                </label>
                <p className="text-[13px] text-muted-foreground tabular-nums" aria-live="polite">
                    {filtered === rows.length
                        ? `${rows.length} ${noun}`
                        : `${filtered} of ${rows.length} ${noun}`}
                </p>
            </div>

            <Table>
                <TableHeader>
                    {table.getHeaderGroups().map((hg) => (
                        <TableRow key={hg.id} className="hover:bg-transparent">
                            {hg.headers.map((h) => {
                                const sort = h.column.getIsSorted();
                                const width = (
                                    h.column.columnDef.meta as { width?: string } | undefined
                                )?.width;
                                return (
                                    <TableHead
                                        key={h.id}
                                        style={width ? { width } : undefined}
                                        aria-sort={
                                            sort === "asc"
                                                ? "ascending"
                                                : sort === "desc"
                                                  ? "descending"
                                                  : undefined
                                        }
                                    >
                                        {h.column.getCanSort() ? (
                                            <button
                                                type="button"
                                                onClick={h.column.getToggleSortingHandler()}
                                                className="-ml-2 inline-flex items-center gap-1.5 rounded-md px-2 py-1 transition-colors hover:bg-warm-hover hover:text-foreground"
                                            >
                                                {flexRender(
                                                    h.column.columnDef.header,
                                                    h.getContext(),
                                                )}
                                                {sort === "asc" ? (
                                                    <ArrowUp className="size-3.5" />
                                                ) : sort === "desc" ? (
                                                    <ArrowDown className="size-3.5" />
                                                ) : (
                                                    <ArrowUpDown className="size-3.5 opacity-50" />
                                                )}
                                            </button>
                                        ) : (
                                            flexRender(h.column.columnDef.header, h.getContext())
                                        )}
                                    </TableHead>
                                );
                            })}
                        </TableRow>
                    ))}
                </TableHeader>
                <TableBody>
                    {table.getRowModel().rows.length ? (
                        table.getRowModel().rows.map((r) => (
                            <TableRow key={r.id}>
                                {r.getVisibleCells().map((c) => (
                                    <TableCell key={c.id}>
                                        {flexRender(c.column.columnDef.cell, c.getContext())}
                                    </TableCell>
                                ))}
                            </TableRow>
                        ))
                    ) : (
                        <TableRow className="hover:bg-transparent">
                            <TableCell
                                colSpan={columns.length}
                                className="py-14 text-center text-muted-foreground"
                            >
                                No {noun} match "{query}".{" "}
                                <button
                                    type="button"
                                    className="font-medium text-sage hover:underline"
                                    onClick={() => setQuery("")}
                                >
                                    Clear search
                                </button>
                            </TableCell>
                        </TableRow>
                    )}
                </TableBody>
            </Table>

            {filtered > pageSize && (
                <div className="flex items-center justify-between gap-3 border-t border-border px-5 py-3">
                    <p className="text-[13px] text-muted-foreground tabular-nums">
                        {from}–{to} of {filtered}
                    </p>
                    <div className="flex gap-2">
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() => table.previousPage()}
                            disabled={!table.getCanPreviousPage()}
                        >
                            <ChevronLeft /> Previous
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() => table.nextPage()}
                            disabled={!table.getCanNextPage()}
                        >
                            Next <ChevronRight />
                        </Button>
                    </div>
                </div>
            )}
        </div>
    );
}
