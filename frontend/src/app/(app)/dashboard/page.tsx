"use client";

import Link from "next/link";
import {
  CalendarClock,
  CheckCircle2,
  Circle,
  FileText,
  Send,
  Share2,
  Sparkles,
  Wand2,
} from "lucide-react";
import type { LucideIcon } from "lucide-react";
import { Card } from "@/components/ui/card";
import { Button } from "@/components/ui/button";
import { Skeleton } from "@/components/ui/skeleton";
import { useAuth } from "@/lib/auth";
import { useDashboard, type DashboardSummary } from "@/lib/dashboard";

const ONBOARDING_STEPS = [
  { key: "prompts", label: "Generate your first content", href: "/studio", cta: "Open AI Studio" },
  { key: "social_accounts", label: "Connect a social account", href: "/accounts", cta: "Connect account" },
  { key: "published_posts", label: "Publish a post", href: "/publish", cta: "Publish" },
  { key: "scheduled_posts", label: "Schedule a recurring post", href: "/schedule", cta: "Schedule" },
] as const;

function GettingStarted({ stats }: { stats: DashboardSummary["stats"] }) {
  const steps = ONBOARDING_STEPS.map((s) => ({ ...s, done: (stats[s.key] ?? 0) > 0 }));
  const done = steps.filter((s) => s.done).length;
  if (done === steps.length) return null; // fully set up — hide onboarding
  const next = steps.find((s) => !s.done);

  return (
    <Card className="gap-4 p-5">
      <div className="flex flex-wrap items-center justify-between gap-2">
        <div>
          <h2 className="text-sm font-semibold">Getting started</h2>
          <p className="text-xs text-muted-foreground">
            {done} of {steps.length} complete — finish setting up your workspace.
          </p>
        </div>
        {next && (
          <Button asChild size="sm" className="gap-1.5">
            <Link href={next.href}>{next.cta}</Link>
          </Button>
        )}
      </div>
      <ol className="space-y-2">
        {steps.map((s) => (
          <li key={s.key} className="flex items-center gap-2.5">
            {s.done ? (
              <CheckCircle2 className="size-4 shrink-0 text-success" />
            ) : (
              <Circle className="size-4 shrink-0 text-muted-foreground" />
            )}
            {s.done ? (
              <span className="text-sm text-muted-foreground line-through">{s.label}</span>
            ) : (
              <Link href={s.href} className="text-sm font-medium hover:text-primary">
                {s.label}
              </Link>
            )}
          </li>
        ))}
      </ol>
    </Card>
  );
}

function StatCard({
  icon: Icon,
  label,
  value,
}: {
  icon: LucideIcon;
  label: string;
  value: number;
}) {
  return (
    <Card className="flex items-center gap-4 p-5">
      <span className="flex size-11 items-center justify-center rounded-lg bg-accent-soft text-primary">
        <Icon className="size-5" />
      </span>
      <div>
        <p className="text-2xl font-semibold tabular-nums">{value}</p>
        <p className="text-sm text-muted-foreground">{label}</p>
      </div>
    </Card>
  );
}

const BREAKDOWN = [
  { key: "draft", label: "Draft", bar: "bg-warning", dot: "bg-warning" },
  { key: "scheduled", label: "Scheduled", bar: "bg-primary", dot: "bg-primary" },
  { key: "published", label: "Published", bar: "bg-success", dot: "bg-success" },
] as const;

function StatusBreakdown({
  breakdown,
}: {
  breakdown: { draft: number; scheduled: number; published: number };
}) {
  const total = breakdown.draft + breakdown.scheduled + breakdown.published;

  return (
    <Card className="gap-4 p-5">
      <div className="flex items-center justify-between">
        <h2 className="text-sm font-semibold">Content status breakdown</h2>
        <Link href="/analytics/content" className="text-sm text-primary hover:underline">
          Details
        </Link>
      </div>

      {total === 0 ? (
        <p className="text-sm text-muted-foreground">
          No content yet. Generate your first piece in the AI Studio and it&apos;ll
          appear here as a draft.
        </p>
      ) : (
        <>
          <div className="flex h-2.5 w-full overflow-hidden rounded-full bg-muted">
            {BREAKDOWN.map((b) => {
              const v = breakdown[b.key];
              if (v === 0) return null;
              return (
                <div
                  key={b.key}
                  className={b.bar}
                  style={{ width: `${(v / total) * 100}%` }}
                  title={`${b.label}: ${v}`}
                />
              );
            })}
          </div>
          <div className="flex flex-wrap gap-x-6 gap-y-2">
            {BREAKDOWN.map((b) => (
              <div key={b.key} className="flex items-center gap-2">
                <span className={`size-2.5 rounded-full ${b.dot}`} />
                <span className="text-sm text-muted-foreground">{b.label}</span>
                <span className="text-sm font-semibold tabular-nums">
                  {breakdown[b.key]}
                </span>
              </div>
            ))}
          </div>
        </>
      )}
    </Card>
  );
}

export default function DashboardPage() {
  const { user } = useAuth();
  const { data, isLoading } = useDashboard();

  const stats = data?.stats;
  const breakdown = data?.status_breakdown ?? { draft: 0, scheduled: 0, published: 0 };

  return (
    <div className="mx-auto max-w-5xl space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1 className="text-xl font-semibold tracking-tight">
            Welcome back{user ? `, ${user.name.split(" ")[0]}` : ""}
          </h1>
          <p className="text-sm text-muted-foreground">
            Here&apos;s what&apos;s happening with your content.
          </p>
        </div>
        <Button asChild className="ai-gradient gap-2 border-0 text-white hover:opacity-90">
          <Link href="/studio">
            <Sparkles className="size-4" /> New content
          </Link>
        </Button>
      </div>

      {!isLoading && stats && <GettingStarted stats={stats} />}

      {isLoading ? (
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          {Array.from({ length: 5 }).map((_, i) => (
            <Skeleton key={i} className="h-24 rounded-xl" />
          ))}
        </div>
      ) : (
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          <StatCard icon={FileText} label="Total prompts" value={stats?.prompts ?? 0} />
          <StatCard icon={Send} label="Published posts" value={stats?.published_posts ?? 0} />
          <StatCard icon={CalendarClock} label="Scheduled posts" value={stats?.scheduled_posts ?? 0} />
          <StatCard icon={Share2} label="Connected accounts" value={stats?.social_accounts ?? 0} />
          <StatCard icon={Wand2} label="AI refinements" value={stats?.ai_refinements ?? 0} />
        </div>
      )}

      {isLoading ? (
        <Skeleton className="h-28 w-full rounded-xl" />
      ) : (
        <StatusBreakdown breakdown={breakdown} />
      )}

      <div>
        <div className="mb-3 flex items-center justify-between">
          <h2 className="text-sm font-semibold">Recent prompts</h2>
          <Link href="/content" className="text-sm text-primary hover:underline">
            View all
          </Link>
        </div>

        {isLoading ? (
          <Skeleton className="h-40 w-full rounded-xl" />
        ) : (data?.recent_prompts.length ?? 0) === 0 ? (
          <Card className="flex flex-col items-center gap-3 p-10 text-center">
            <span className="flex size-11 items-center justify-center rounded-full bg-accent-soft text-primary">
              <Sparkles className="size-5" />
            </span>
            <p className="text-sm text-muted-foreground">
              No content yet — generate your first prompt in the AI Studio.
            </p>
            <Button asChild variant="secondary" size="sm">
              <Link href="/studio">Open AI Studio</Link>
            </Button>
          </Card>
        ) : (
          <Card className="divide-y p-0">
            {data?.recent_prompts.map((p) => (
              <Link
                key={p.id}
                href={`/content/${p.id}`}
                className="flex items-center gap-3 px-4 py-3 transition-colors hover:bg-accent"
              >
                <FileText className="size-4 shrink-0 text-muted-foreground" />
                <span className="min-w-0 flex-1 truncate text-sm font-medium">
                  {p.title}
                </span>
                <span className="shrink-0 text-xs text-muted-foreground">
                  {p.created_at
                    ? new Date(p.created_at).toLocaleDateString(undefined, {
                        month: "short",
                        day: "numeric",
                      })
                    : ""}
                </span>
              </Link>
            ))}
          </Card>
        )}
      </div>
    </div>
  );
}
