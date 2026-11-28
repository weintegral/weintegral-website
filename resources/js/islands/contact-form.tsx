import { useState, type FormEvent } from "react";
import { ArrowRight, CircleAlert, CircleCheck, LoaderCircle } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Textarea } from "@/components/ui/textarea";
import { cn } from "@/lib/utils";

type Fields = { name: string; email: string; subject: string; message: string };
type Errors = Partial<Record<keyof Fields, string>>;

const MAX_MESSAGE = 1000;

export default function ContactForm({
    action = "/api/visitor-request",
    topics = [],
    email,
}: {
    action?: string;
    topics?: string[];
    email?: string;
}) {
    const [fields, setFields] = useState<Fields>({
        name: "",
        email: "",
        subject: topics[0] ?? "",
        message: "",
    });
    const [errors, setErrors] = useState<Errors>({});
    const [status, setStatus] = useState<"idle" | "sending" | "sent" | "failed">("idle");

    const set = (k: keyof Fields) => (v: string) => {
        setFields((f) => ({ ...f, [k]: v }));
        if (errors[k]) setErrors((e) => ({ ...e, [k]: undefined }));
    };

    function validate(): Errors {
        const e: Errors = {};
        if (!fields.name.trim()) e.name = "Tell us your name.";
        if (!/^\S+@\S+\.\S+$/.test(fields.email))
            e.email = "Enter an email address we can reply to.";
        if (!fields.subject.trim()) e.subject = "Pick what this is about.";
        if (!fields.message.trim())
            e.message = "Describe the process or project in a sentence or two.";
        if (fields.message.length > MAX_MESSAGE)
            e.message = `Keep it under ${MAX_MESSAGE} characters; we can go deeper on a call.`;
        return e;
    }

    async function onSubmit(ev: FormEvent<HTMLFormElement>) {
        ev.preventDefault();
        const e = validate();
        setErrors(e);
        if (Object.keys(e).length) return;
        setStatus("sending");
        try {
            const res = await fetch(action, {
                method: "POST",
                headers: { "Content-Type": "application/json", Accept: "application/json" },
                body: JSON.stringify(fields),
            });
            if (res.status === 422) {
                const body = (await res.json()) as { errors?: Record<string, string[]> };
                const mapped: Errors = {};
                for (const [k, v] of Object.entries(body.errors ?? {}))
                    mapped[k as keyof Fields] = v[0];
                setErrors(mapped);
                setStatus("idle");
                return;
            }
            setStatus(res.ok ? "sent" : "failed");
        } catch {
            setStatus("failed");
        }
    }

    if (status === "sent") {
        return (
            <div role="status" className="h-full rounded-2xl border border-border bg-surface p-8">
                <CircleCheck className="size-7 text-sage" />
                <h2 className="mt-4 text-card-title">
                    Thanks, {fields.name.split(" ")[0]}. We've got it.
                </h2>
                <p className="mt-2 text-[15px] text-muted-foreground">
                    We'll reply to{" "}
                    <strong className="font-medium text-foreground">{fields.email}</strong> to set
                    up a call.
                </p>
            </div>
        );
    }

    const field = (k: keyof Fields) => ({
        id: `cf-${k}`,
        name: k,
        value: fields[k],
        "aria-invalid": errors[k] ? true : undefined,
        "aria-describedby": errors[k] ? `cf-${k}-err` : undefined,
    });

    const err = (k: keyof Fields) =>
        errors[k] ? (
            <p id={`cf-${k}-err`} className="mt-1.5 text-[13px] text-destructive">
                {errors[k]}
            </p>
        ) : null;

    return (
        <form
            noValidate
            onSubmit={onSubmit}
            className="flex h-full flex-col rounded-2xl border border-border bg-surface p-6 sm:p-8"
        >
            <fieldset className="flex flex-1 flex-col gap-6" disabled={status === "sending"}>
                <div className="grid gap-5 sm:grid-cols-2">
                    <div>
                        <Label htmlFor="cf-name">Your name</Label>
                        <Input
                            className="mt-2"
                            autoComplete="name"
                            {...field("name")}
                            onChange={(e) => set("name")(e.target.value)}
                        />
                        {err("name")}
                    </div>
                    <div>
                        <Label htmlFor="cf-email">Work email</Label>
                        <Input
                            className="mt-2"
                            type="email"
                            autoComplete="email"
                            {...field("email")}
                            onChange={(e) => set("email")(e.target.value)}
                        />
                        {err("email")}
                    </div>
                </div>

                {topics.length > 0 && (
                    <div role="radiogroup" aria-labelledby="cf-topic-label">
                        <p id="cf-topic-label" className="text-[13px] font-medium text-foreground">
                            What can we help with?
                        </p>
                        <div className="mt-2.5 flex flex-wrap gap-2">
                            {topics.map((t) => {
                                const on = fields.subject === t;
                                return (
                                    <button
                                        key={t}
                                        type="button"
                                        role="radio"
                                        aria-checked={on}
                                        onClick={() => set("subject")(t)}
                                        className={cn(
                                            "rounded-lg border px-3 py-1.5 text-[13px] font-medium transition-colors duration-150",
                                            on
                                                ? "border-sage bg-sage-tint text-sage"
                                                : "border-border bg-surface text-muted-foreground hover:border-warm-border hover:text-foreground",
                                        )}
                                    >
                                        {t}
                                    </button>
                                );
                            })}
                        </div>
                        {err("subject")}
                    </div>
                )}

                <div className="flex flex-1 flex-col">
                    <div className="flex items-baseline justify-between">
                        <Label htmlFor="cf-message">What's the process or project?</Label>
                        <span
                            className={cn(
                                "text-[12px] tabular-nums",
                                fields.message.length > MAX_MESSAGE
                                    ? "text-destructive"
                                    : "text-muted-foreground",
                            )}
                        >
                            {fields.message.length}/{MAX_MESSAGE}
                        </span>
                    </div>
                    <Textarea
                        className="mt-2 flex-1"
                        rows={6}
                        placeholder="For example: we retype about 200 supplier invoices a month into QuickBooks, and it takes two people most of Friday."
                        {...field("message")}
                        onChange={(e) => set("message")(e.target.value)}
                    />
                    {err("message")}
                </div>

                {status === "failed" && (
                    <div
                        role="alert"
                        className="flex gap-3 rounded-lg bg-destructive/8 px-4 py-3 text-[14px] text-destructive"
                    >
                        <CircleAlert className="mt-0.5 size-4 shrink-0" />
                        <span>
                            Your message didn't send. Try again
                            {email ? (
                                <>
                                    , or email us at{" "}
                                    <a className="underline" href={`mailto:${email}`}>
                                        {email}
                                    </a>
                                </>
                            ) : null}
                            .
                        </span>
                    </div>
                )}

                <div className="flex flex-col-reverse items-start gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <p className="text-[13px] text-muted-foreground">
                        We only use your details to reply to you.
                    </p>
                    <Button type="submit" size="lg">
                        {status === "sending" ? (
                            <>
                                <LoaderCircle className="animate-spin" /> Sending
                            </>
                        ) : (
                            <>
                                Send message <ArrowRight />
                            </>
                        )}
                    </Button>
                </div>
            </fieldset>
        </form>
    );
}
