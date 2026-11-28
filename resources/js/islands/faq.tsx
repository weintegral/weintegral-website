import {
    Accordion,
    AccordionContent,
    AccordionItem,
    AccordionTrigger,
} from "@/components/ui/accordion";

export default function Faq({ items = [] }: { items?: { q: string; a: string }[] }) {
    return (
        <Accordion type="single" collapsible className="border-t border-border">
            {items.map((item, n) => (
                <AccordionItem key={item.q} value={`q${n}`}>
                    <AccordionTrigger>{item.q}</AccordionTrigger>
                    <AccordionContent>{item.a}</AccordionContent>
                </AccordionItem>
            ))}
        </Accordion>
    );
}
