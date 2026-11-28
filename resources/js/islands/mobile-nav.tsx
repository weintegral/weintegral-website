import { Menu } from "lucide-react";
import { Button } from "@/components/ui/button";
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetTitle,
    SheetTrigger,
} from "@/components/ui/sheet";
import { cn } from "@/lib/utils";

type Link = { label: string; href: string; active?: boolean };

export default function MobileNav({
    links = [],
    cta,
    email,
    phone,
}: {
    links?: Link[];
    cta?: Link;
    email?: string;
    phone?: string;
}) {
    return (
        <Sheet>
            <SheetTrigger asChild>
                <Button variant="ghost" size="icon" aria-label="Open menu">
                    <Menu />
                </Button>
            </SheetTrigger>
            <SheetContent>
                <SheetTitle>WeIntegral</SheetTitle>
                <SheetDescription>Site navigation</SheetDescription>
                <nav aria-label="Mobile" className="mt-4 flex flex-col">
                    {links.map((l) => (
                        <a
                            key={l.href}
                            href={l.href}
                            aria-current={l.active ? "page" : undefined}
                            className={cn(
                                "border-b border-border py-3.5 font-display text-[1.375rem] tracking-[-0.01em] transition-colors hover:text-sage",
                                l.active ? "text-sage" : "text-foreground",
                            )}
                        >
                            {l.label}
                        </a>
                    ))}
                </nav>
                {cta && (
                    <Button asChild size="lg" className="mt-4">
                        <a href={cta.href}>{cta.label}</a>
                    </Button>
                )}
                <div className="mt-auto space-y-1 text-[13px] text-muted-foreground">
                    {email && (
                        <a className="block hover:text-sage" href={`mailto:${email}`}>
                            {email}
                        </a>
                    )}
                    {phone && (
                        <a
                            className="block hover:text-sage"
                            href={`tel:${phone.replace(/[^+\d]/g, "")}`}
                        >
                            {phone}
                        </a>
                    )}
                </div>
            </SheetContent>
        </Sheet>
    );
}
