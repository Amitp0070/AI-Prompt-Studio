"use client";

import Link from "next/link";
import { Wand2, Sparkles, TrendingUp } from "lucide-react";
import { Card } from "@/components/ui/card";
import { Button } from "@/components/ui/button";
import { Skeleton } from "@/components/ui/skeleton";
import { AnalyticsNav } from "@/components/app/analytics-nav";
import { useAiUsage, AI_ACTIONS, aiActionLabel } from "@/lib/analytics";

export default function AiUsagePage() {
  const { data, isLoading, isError } = useAiUsage();

  const total = data?.total ?? 0;
  const byAction = data?.by_action ?? {};
  const max = Math.max(1, ...AI_ACTIONS.map((a) => byAction[a.key] ?? 0));

  return (
    <div className="mx-auto max-w-4xl">
      <div className="mb-2">
        <h1 className="text-xl font-semibold tracking-tight">Analytics</h1>
        <p className="text-sm text-muted-foreground">
          Insights from your content, AI usage, and scheduling.
        </p>
      </div>
      <AnalyticsNav />

      {isLoading ? (
        <div className="space-y-4">
          <div className="grid gap-4 sm:grid-cols-2">
            <Skeleton className="h-24 rounded-xl" />
            <Skeleton className="h-24 rounded-xl" />
          </div>
          <Skeleton className="h-64 w-full rounded-xl" />
        </div>
      ) : isError ? (
        <Card className="p-8 text-center text-sm text-muted-foreground">
          Couldn&apos;t load AI usage. Please refresh.
        </Card>
      ) : total === 0 ? (
        <Card className="flex flex-col items-center gap-4 p-12 text-center">
          <span className="flex size-12 items-center justify-center rounded-full bg-accent-soft text-primary">
            <Wand2 className="size-6" />
          </span>
          <div className="space-y-1">
            <p className="font-medium">No AI edits yet</p>
            <p className="text-sm text-muted-foreground">
              Use the AI edit actions (Rewrite, Make shorter, Improve…) on any
              content and your usage breakdown will build up here.
            </p>
          </div>
          <Button asChild className="gap-2">
            <Link href="/studio">
              <Sparkles className="size-4" /> Open AI Studio
            </Link>
          </Button>
        </Card>
      ) : (
        <div className="space-y-6">
          <div className="grid gap-4 sm:grid-cols-2">
            <Card className="flex items-center gap-4 p-5">
              <span className="flex size-11 items-center justify-center rounded-lg bg-accent-soft text-primary">
                <Wand2 className="size-5" />
              </span>
              <div>
                <p className="text-2xl font-semibold tabular-nums">{total}</p>
                <p className="text-sm text-muted-foreground">Total refinements</p>
              </div>
            </Card>
            <Card className="flex items-center gap-4 p-5">
              <span className="flex size-11 items-center justify-center rounded-lg bg-success/10 text-success">
                <TrendingUp className="size-5" />
              </span>
              <div>
                <p className="text-2xl font-semibold">{aiActionLabel(data?.most_used ?? null)}</p>
                <p className="text-sm text-muted-foreground">Most used action</p>
              </div>
            </Card>
          </div>

          <Card className="gap-4 p-5">
            <h2 className="text-sm font-semibold">Refinements by action</h2>
            <div className="space-y-3">
              {AI_ACTIONS.map((a) => {
                const count = byAction[a.key] ?? 0;
                return (
                  <div key={a.key} className="flex items-center gap-3">
                    <span className="w-28 shrink-0 text-sm text-muted-foreground">
                      {a.label}
                    </span>
                    <div className="flex h-2.5 flex-1 items-center overflow-hidden rounded-full bg-muted">
                      <div
                        className="h-full rounded-full bg-primary"
                        style={{ width: `${(count / max) * 100}%` }}
                      />
                    </div>
                    <span className="w-8 shrink-0 text-right text-sm font-semibold tabular-nums">
                      {count}
                    </span>
                  </div>
                );
              })}
            </div>
          </Card>
        </div>
      )}
    </div>
  );
}
