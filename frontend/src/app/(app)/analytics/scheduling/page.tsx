"use client";

import Link from "next/link";
import { CalendarClock, CalendarCheck, PauseCircle, Clock } from "lucide-react";
import { Card } from "@/components/ui/card";
import { Button } from "@/components/ui/button";
import { Skeleton } from "@/components/ui/skeleton";
import { AnalyticsNav } from "@/components/app/analytics-nav";
import { useSchedulingInsights } from "@/lib/analytics";

/**
 * Next daily run label derived from the HH:MM post_time in the *browser's*
 * timezone — matches the /schedule page and keeps "Daily at HH:MM" and
 * "next …" consistent (the server's next_run ISO is in server time).
 */
function nextRunLabel(postTime: string | null): string {
  if (!postTime) return "—";
  const [h, m] = postTime.split(":").map(Number);
  const now = new Date();
  const next = new Date();
  next.setHours(h ?? 0, m ?? 0, 0, 0);
  if (next.getTime() <= now.getTime()) next.setDate(next.getDate() + 1);
  const isTomorrow = next.getDate() !== now.getDate();
  const time = next.toLocaleTimeString(undefined, { hour: "2-digit", minute: "2-digit" });
  return `${isTomorrow ? "Tomorrow" : "Today"} ${time}`;
}

export default function SchedulingInsightsPage() {
  const { data, isLoading, isError } = useSchedulingInsights();

  const active = data?.active ?? 0;
  const paused = data?.paused ?? 0;
  const upcoming = data?.upcoming ?? [];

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
          <Skeleton className="h-48 w-full rounded-xl" />
        </div>
      ) : isError ? (
        <Card className="p-8 text-center text-sm text-muted-foreground">
          Couldn&apos;t load scheduling insights. Please refresh.
        </Card>
      ) : active + paused === 0 ? (
        <Card className="flex flex-col items-center gap-4 p-12 text-center">
          <span className="flex size-12 items-center justify-center rounded-full bg-accent-soft text-primary">
            <CalendarClock className="size-6" />
          </span>
          <div className="space-y-1">
            <p className="font-medium">No schedules yet</p>
            <p className="text-sm text-muted-foreground">
              Create a recurring schedule and you&apos;ll see active/paused counts
              and your next execution here.
            </p>
          </div>
          <Button asChild className="gap-2">
            <Link href="/schedule">
              <CalendarClock className="size-4" /> Go to Schedules
            </Link>
          </Button>
        </Card>
      ) : (
        <div className="space-y-6">
          <div className="grid gap-4 sm:grid-cols-3">
            <Card className="flex items-center gap-4 p-5">
              <span className="flex size-11 items-center justify-center rounded-lg bg-success/10 text-success">
                <CalendarCheck className="size-5" />
              </span>
              <div>
                <p className="text-2xl font-semibold tabular-nums">{active}</p>
                <p className="text-sm text-muted-foreground">Active schedules</p>
              </div>
            </Card>
            <Card className="flex items-center gap-4 p-5">
              <span className="flex size-11 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                <PauseCircle className="size-5" />
              </span>
              <div>
                <p className="text-2xl font-semibold tabular-nums">{paused}</p>
                <p className="text-sm text-muted-foreground">Paused schedules</p>
              </div>
            </Card>
            <Card className="flex items-center gap-4 p-5">
              <span className="flex size-11 items-center justify-center rounded-lg bg-primary/10 text-primary">
                <Clock className="size-5" />
              </span>
              <div>
                <p className="text-lg font-semibold">{nextRunLabel(upcoming[0]?.post_time ?? null)}</p>
                <p className="text-sm text-muted-foreground">Next execution</p>
              </div>
            </Card>
          </div>

          <Card className="gap-3 p-5">
            <h2 className="text-sm font-semibold">Upcoming posts</h2>
            {upcoming.length === 0 ? (
              <p className="text-sm text-muted-foreground">
                No active schedules — your paused schedules won&apos;t run until resumed.
              </p>
            ) : (
              <div className="divide-y divide-border">
                {upcoming.map((u) => (
                  <div key={u.id} className="flex items-center gap-3 py-2.5">
                    <span className="flex size-8 shrink-0 items-center justify-center rounded-full bg-secondary text-muted-foreground">
                      <Clock className="size-4" />
                    </span>
                    <span className="min-w-0 flex-1 truncate text-sm font-medium">
                      {u.prompt_title}
                    </span>
                    <span className="shrink-0 text-xs text-muted-foreground">
                      Daily at {u.post_time} · next {nextRunLabel(u.post_time)}
                    </span>
                  </div>
                ))}
              </div>
            )}
          </Card>
        </div>
      )}
    </div>
  );
}
