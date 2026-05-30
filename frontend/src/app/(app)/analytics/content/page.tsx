"use client";

import Link from "next/link";
import { FileText, Send, CalendarClock, Sparkles } from "lucide-react";
import type { LucideIcon } from "lucide-react";
import { Card } from "@/components/ui/card";
import { Button } from "@/components/ui/button";
import { Skeleton } from "@/components/ui/skeleton";
import { AnalyticsNav } from "@/components/app/analytics-nav";
import { BarChart } from "@/components/app/bar-chart";
import { useContentInsights } from "@/lib/analytics";

function Metric({
  icon: Icon,
  label,
  value,
  tone,
}: {
  icon: LucideIcon;
  label: string;
  value: number;
  tone: string;
}) {
  return (
    <Card className="flex items-center gap-4 p-5">
      <span className={`flex size-11 items-center justify-center rounded-lg ${tone}`}>
        <Icon className="size-5" />
      </span>
      <div>
        <p className="text-2xl font-semibold tabular-nums">{value}</p>
        <p className="text-sm text-muted-foreground">{label}</p>
      </div>
    </Card>
  );
}

export default function ContentInsightsPage() {
  const { data, isLoading, isError } = useContentInsights();

  const counts = data?.counts ?? { draft: 0, published: 0, scheduled: 0 };
  const total = counts.draft + counts.published + counts.scheduled;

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
          <div className="grid gap-4 sm:grid-cols-3">
            {Array.from({ length: 3 }).map((_, i) => (
              <Skeleton key={i} className="h-24 rounded-xl" />
            ))}
          </div>
          <Skeleton className="h-56 w-full rounded-xl" />
        </div>
      ) : isError ? (
        <Card className="p-8 text-center text-sm text-muted-foreground">
          Couldn&apos;t load content insights. Please refresh.
        </Card>
      ) : total === 0 ? (
        <Card className="flex flex-col items-center gap-4 p-12 text-center">
          <span className="flex size-12 items-center justify-center rounded-full bg-accent-soft text-primary">
            <FileText className="size-6" />
          </span>
          <div className="space-y-1">
            <p className="font-medium">No content to analyze yet</p>
            <p className="text-sm text-muted-foreground">
              Generate a few pieces of content and your draft/published/scheduled
              breakdown and daily trends will appear here.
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
          <div className="grid gap-4 sm:grid-cols-3">
            <Metric icon={FileText} label="Draft" value={counts.draft} tone="bg-warning/10 text-warning" />
            <Metric icon={Send} label="Published" value={counts.published} tone="bg-success/10 text-success" />
            <Metric icon={CalendarClock} label="Scheduled" value={counts.scheduled} tone="bg-primary/10 text-primary" />
          </div>

          <Card className="gap-3 p-5">
            <h2 className="text-sm font-semibold">Content created per day</h2>
            <p className="text-xs text-muted-foreground">Last 30 days</p>
            <BarChart data={data!.created_per_day} color="bg-primary" />
          </Card>

          <Card className="gap-3 p-5">
            <h2 className="text-sm font-semibold">Content published per day</h2>
            <p className="text-xs text-muted-foreground">Last 30 days</p>
            <BarChart data={data!.published_per_day} color="bg-success" />
          </Card>
        </div>
      )}
    </div>
  );
}
