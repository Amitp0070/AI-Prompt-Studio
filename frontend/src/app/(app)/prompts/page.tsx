"use client";

import Link from "next/link";
import { FileText, Plus, Sparkles } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Badge } from "@/components/ui/badge";
import { Card } from "@/components/ui/card";
import { Skeleton } from "@/components/ui/skeleton";
import { usePrompts, type Prompt } from "@/lib/prompts";

function formatDate(iso: string | null): string {
  if (!iso) return "";
  return new Date(iso).toLocaleDateString(undefined, {
    month: "short",
    day: "numeric",
    year: "numeric",
  });
}

function StatusBadge({ status }: { status: Prompt["status"] }) {
  return (
    <Badge
      variant="secondary"
      className={
        status === "posted"
          ? "bg-success/10 text-success"
          : "bg-warning/10 text-warning"
      }
    >
      {status === "posted" ? "Posted" : "Pending"}
    </Badge>
  );
}

export default function PromptsPage() {
  const { data, isLoading, isError } = usePrompts();
  const prompts = data?.data ?? [];

  return (
    <div className="mx-auto max-w-4xl">
      <div className="mb-6 flex items-center justify-between">
        <div>
          <h1 className="text-xl font-semibold tracking-tight">Prompts</h1>
          <p className="text-sm text-muted-foreground">
            Everything you&apos;ve generated, newest first.
          </p>
        </div>
        <Button asChild className="gap-2">
          <Link href="/studio">
            <Plus className="size-4" /> New
          </Link>
        </Button>
      </div>

      {isLoading ? (
        <div className="space-y-3">
          {Array.from({ length: 4 }).map((_, i) => (
            <Skeleton key={i} className="h-24 w-full rounded-xl" />
          ))}
        </div>
      ) : isError ? (
        <Card className="p-8 text-center text-sm text-muted-foreground">
          Couldn&apos;t load your prompts. Please refresh.
        </Card>
      ) : prompts.length === 0 ? (
        <Card className="flex flex-col items-center gap-4 p-12 text-center">
          <span className="flex size-12 items-center justify-center rounded-full bg-accent-soft text-primary">
            <Sparkles className="size-6" />
          </span>
          <div className="space-y-1">
            <p className="font-medium">No prompts yet</p>
            <p className="text-sm text-muted-foreground">
              Head to the AI Studio to generate your first piece of content.
            </p>
          </div>
          <Button asChild className="gap-2">
            <Link href="/studio">
              <Sparkles className="size-4" /> Open AI Studio
            </Link>
          </Button>
        </Card>
      ) : (
        <div className="space-y-3">
          {prompts.map((p) => (
            <Link key={p.id} href={`/prompts/${p.id}`}>
              <Card className="group flex items-start gap-4 p-4 transition-colors hover:border-primary/40">
                <span className="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-md bg-secondary text-muted-foreground">
                  <FileText className="size-[18px]" />
                </span>
                <div className="min-w-0 flex-1">
                  <div className="flex items-center gap-2">
                    <p className="truncate font-medium group-hover:text-primary">
                      {p.title}
                    </p>
                    <StatusBadge status={p.status} />
                  </div>
                  <p className="mt-1 line-clamp-2 text-sm text-muted-foreground">
                    {p.content}
                  </p>
                  <p className="mt-2 text-xs text-muted-foreground">
                    {formatDate(p.created_at)}
                  </p>
                </div>
              </Card>
            </Link>
          ))}
        </div>
      )}
    </div>
  );
}
