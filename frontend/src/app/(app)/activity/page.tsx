"use client";

import { useState } from "react";
import Link from "next/link";
import {
  Activity as ActivityIcon,
  Sparkles,
  PencilLine,
  Wand2,
  Send,
  XCircle,
  CalendarPlus,
  CalendarClock,
} from "lucide-react";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { Skeleton } from "@/components/ui/skeleton";
import {
  useActivity,
  type ActivityFilter,
  type ActivityEvent,
} from "@/lib/analytics";

const FILTERS: { value: ActivityFilter; label: string }[] = [
  { value: "all", label: "All" },
  { value: "content", label: "Content" },
  { value: "publishing", label: "Publishing" },
  { value: "scheduling", label: "Scheduling" },
];

function formatDateTime(iso: string | null): string {
  if (!iso) return "";
  return new Date(iso).toLocaleString(undefined, {
    month: "short",
    day: "numeric",
    hour: "numeric",
    minute: "2-digit",
  });
}

function EventIcon({ event }: { event: ActivityEvent }) {
  const base = "flex size-8 shrink-0 items-center justify-center rounded-full";
  switch (event.type) {
    case "prompt_created":
      return <span className={`${base} bg-accent-soft text-primary`}><Sparkles className="size-4" /></span>;
    case "prompt_edited":
      return <span className={`${base} bg-secondary text-muted-foreground`}><PencilLine className="size-4" /></span>;
    case "prompt_refined":
      return <span className={`${base} bg-accent-soft text-primary`}><Wand2 className="size-4" /></span>;
    case "prompt_published":
      return event.status === "failed" ? (
        <span className={`${base} bg-destructive/10 text-destructive`}><XCircle className="size-4" /></span>
      ) : (
        <span className={`${base} bg-success/10 text-success`}><Send className="size-4" /></span>
      );
    case "schedule_created":
      return <span className={`${base} bg-primary/10 text-primary`}><CalendarPlus className="size-4" /></span>;
    case "schedule_updated":
      return <span className={`${base} bg-secondary text-muted-foreground`}><CalendarClock className="size-4" /></span>;
    default:
      return <span className={`${base} bg-secondary text-muted-foreground`}><ActivityIcon className="size-4" /></span>;
  }
}

export default function ActivityPage() {
  const [filter, setFilter] = useState<ActivityFilter>("all");
  const { data, isLoading, isError } = useActivity(filter);
  const events = data ?? [];

  return (
    <div className="mx-auto max-w-3xl">
      <div className="mb-6">
        <h1 className="text-xl font-semibold tracking-tight">Activity</h1>
        <p className="text-sm text-muted-foreground">
          Everything you&apos;ve created, edited, refined, published, and scheduled — newest first.
        </p>
      </div>

      <div className="mb-4 flex flex-wrap gap-2">
        {FILTERS.map((f) => (
          <Button
            key={f.value}
            variant={filter === f.value ? "default" : "outline"}
            size="sm"
            onClick={() => setFilter(f.value)}
          >
            {f.label}
          </Button>
        ))}
      </div>

      {isLoading ? (
        <div className="space-y-3">
          {Array.from({ length: 6 }).map((_, i) => (
            <Skeleton key={i} className="h-14 w-full rounded-xl" />
          ))}
        </div>
      ) : isError ? (
        <Card className="p-8 text-center text-sm text-muted-foreground">
          Couldn&apos;t load your activity. Please refresh.
        </Card>
      ) : events.length === 0 ? (
        <Card className="flex flex-col items-center gap-4 p-12 text-center">
          <span className="flex size-12 items-center justify-center rounded-full bg-accent-soft text-primary">
            <ActivityIcon className="size-6" />
          </span>
          <div className="space-y-1">
            <p className="font-medium">
              {filter === "all" ? "No activity yet" : `No ${filter} activity yet`}
            </p>
            <p className="text-sm text-muted-foreground">
              {filter === "all"
                ? "As you create, refine, publish, and schedule content, it'll appear here. Start by generating something in the AI Studio."
                : "Switch filters or take some actions — this view fills in as you work."}
            </p>
          </div>
          {filter === "all" && (
            <Button asChild className="gap-2">
              <Link href="/studio">
                <Sparkles className="size-4" /> Open AI Studio
              </Link>
            </Button>
          )}
        </Card>
      ) : (
        <Card className="divide-y p-0">
          {events.map((e, i) => (
            <div key={i} className="flex items-center gap-3 px-4 py-3">
              <EventIcon event={e} />
              <div className="min-w-0 flex-1">
                {e.prompt_id ? (
                  <Link
                    href={`/content/${e.prompt_id}`}
                    className="truncate text-sm font-medium hover:text-primary"
                  >
                    {e.title}
                  </Link>
                ) : (
                  <p className="truncate text-sm font-medium">{e.title}</p>
                )}
              </div>
              <span className="shrink-0 text-xs text-muted-foreground">
                {formatDateTime(e.at)}
              </span>
            </div>
          ))}
        </Card>
      )}
    </div>
  );
}
