"use client";

import { useParams } from "next/navigation";
import Link from "next/link";
import { useState } from "react";
import {
  ArrowLeft,
  Check,
  Copy,
  Pencil,
  Send,
  CalendarClock,
  Sparkles,
  CalendarPlus,
  PencilLine,
  CheckCircle2,
  XCircle,
} from "lucide-react";
import { toast } from "sonner";
import { Button } from "@/components/ui/button";
import { Badge } from "@/components/ui/badge";
import { Card } from "@/components/ui/card";
import { Skeleton } from "@/components/ui/skeleton";
import { Input } from "@/components/ui/input";
import { Textarea } from "@/components/ui/textarea";
import { AiEditor } from "@/components/app/ai-editor";
import { apiErrorMessage } from "@/lib/api";
import { useContentItem, useUpdateContent } from "@/lib/content";
import type { PostLog } from "@/lib/prompts";
import type { Schedule } from "@/lib/scheduling";

function formatDateTime(iso: string | null): string {
  if (!iso) return "";
  return new Date(iso).toLocaleString(undefined, {
    month: "short",
    day: "numeric",
    year: "numeric",
    hour: "numeric",
    minute: "2-digit",
  });
}

function StatusBadge({ status }: { status?: string }) {
  const map: Record<string, string> = {
    published: "bg-success/10 text-success",
    scheduled: "bg-primary/10 text-primary",
    draft: "bg-warning/10 text-warning",
  };
  const label = status ? status[0].toUpperCase() + status.slice(1) : "Draft";
  return (
    <Badge variant="secondary" className={map[status ?? "draft"] ?? ""}>
      {label}
    </Badge>
  );
}

type TimelineEvent = {
  at: string;
  icon: "created" | "edited" | "scheduled" | "success" | "failed";
  title: string;
  detail?: string;
};

function buildTimeline(
  createdAt: string | null,
  updatedAt: string | null,
  logs: PostLog[],
  schedules: Schedule[]
): TimelineEvent[] {
  const events: TimelineEvent[] = [];
  if (createdAt) events.push({ at: createdAt, icon: "created", title: "Content created" });
  if (updatedAt && updatedAt !== createdAt)
    events.push({ at: updatedAt, icon: "edited", title: "Last edited" });
  for (const s of schedules) {
    if (s.created_at)
      events.push({
        at: s.created_at,
        icon: "scheduled",
        title: `Scheduled daily at ${s.post_time}`,
        detail: s.is_active ? "Active" : "Paused",
      });
  }
  for (const l of logs) {
    if (l.created_at)
      events.push({
        at: l.created_at,
        icon: l.status === "success" ? "success" : "failed",
        title: `${l.status === "success" ? "Published to" : "Failed on"} ${l.platform}`,
        detail: l.response ?? undefined,
      });
  }
  return events.sort((a, b) => new Date(b.at).getTime() - new Date(a.at).getTime());
}

function TimelineIcon({ icon }: { icon: TimelineEvent["icon"] }) {
  const common = "flex size-7 shrink-0 items-center justify-center rounded-full";
  switch (icon) {
    case "success":
      return <span className={`${common} bg-success/10 text-success`}><CheckCircle2 className="size-4" /></span>;
    case "failed":
      return <span className={`${common} bg-destructive/10 text-destructive`}><XCircle className="size-4" /></span>;
    case "scheduled":
      return <span className={`${common} bg-primary/10 text-primary`}><CalendarPlus className="size-4" /></span>;
    case "edited":
      return <span className={`${common} bg-secondary text-muted-foreground`}><PencilLine className="size-4" /></span>;
    default:
      return <span className={`${common} bg-accent-soft text-primary`}><Sparkles className="size-4" /></span>;
  }
}

export default function ContentDetailPage() {
  const params = useParams<{ id: string }>();
  const id = Number(params.id);
  const { data, isLoading, isError } = useContentItem(Number.isNaN(id) ? null : id);
  const update = useUpdateContent();

  const item = data?.data;
  const logs = data?.logs ?? [];
  const schedules = data?.schedules ?? [];

  const [editing, setEditing] = useState(false);
  const [title, setTitle] = useState("");
  const [content, setContent] = useState("");
  const [copied, setCopied] = useState(false);

  function startEdit() {
    if (!item) return;
    setTitle(item.title ?? "");
    setContent(item.content ?? "");
    setEditing(true);
  }

  async function saveEdit() {
    if (!item) return;
    try {
      await update.mutateAsync({ id: item.id, title, content });
      toast.success("Saved.");
      setEditing(false);
    } catch (err) {
      toast.error(apiErrorMessage(err, "Couldn't save."));
    }
  }

  async function copyContent() {
    if (!item) return;
    await navigator.clipboard.writeText(item.content);
    setCopied(true);
    toast.success("Copied to clipboard");
    setTimeout(() => setCopied(false), 1500);
  }

  const timeline = item ? buildTimeline(item.created_at, item.updated_at, logs, schedules) : [];

  return (
    <div className="mx-auto max-w-3xl">
      <Button variant="ghost" size="sm" asChild className="mb-4 gap-2 text-muted-foreground">
        <Link href="/content">
          <ArrowLeft className="size-4" /> Back to Library
        </Link>
      </Button>

      {isLoading ? (
        <div className="space-y-4">
          <Skeleton className="h-8 w-2/3" />
          <Skeleton className="h-40 w-full rounded-xl" />
        </div>
      ) : isError || !item ? (
        <Card className="p-8 text-center text-sm text-muted-foreground">
          This content couldn&apos;t be found.
        </Card>
      ) : (
        <div className="space-y-5">
          {/* Header */}
          <div className="flex items-start justify-between gap-4">
            <div className="min-w-0 flex-1">
              {editing ? (
                <Input value={title} onChange={(e) => setTitle(e.target.value)} className="text-base" />
              ) : (
                <h1 className="text-xl font-semibold tracking-tight">{item.title || "Untitled"}</h1>
              )}
              <p className="mt-1 text-xs text-muted-foreground">
                Created {formatDateTime(item.created_at)}
              </p>
            </div>
            <StatusBadge status={item.content_status} />
          </div>

          {/* Content */}
          <Card className="p-5">
            {editing ? (
              <div className="space-y-3">
                <Textarea
                  value={content}
                  onChange={(e) => setContent(e.target.value)}
                  className="min-h-48 text-sm leading-relaxed"
                />
                <div className="flex gap-2">
                  <Button size="sm" onClick={saveEdit} disabled={update.isPending} className="gap-1.5">
                    <Check className="size-4" /> {update.isPending ? "Saving…" : "Save"}
                  </Button>
                  <Button size="sm" variant="ghost" onClick={() => setEditing(false)}>
                    Cancel
                  </Button>
                </div>
              </div>
            ) : (
              <p className="whitespace-pre-wrap text-sm leading-relaxed">{item.content}</p>
            )}
          </Card>

          {/* Actions */}
          {!editing && (
            <div className="flex flex-wrap items-center gap-2">
              <Button variant="secondary" size="sm" onClick={startEdit} className="gap-2">
                <Pencil className="size-4" /> Edit
              </Button>
              <Button variant="secondary" size="sm" onClick={copyContent} className="gap-2">
                {copied ? <Check className="size-4" /> : <Copy className="size-4" />}
                {copied ? "Copied" : "Copy"}
              </Button>
              <Button variant="secondary" size="sm" asChild className="gap-2">
                <Link href="/publish">
                  <Send className="size-4" /> Publish
                </Link>
              </Button>
              <Button variant="secondary" size="sm" asChild className="gap-2">
                <Link href="/schedule">
                  <CalendarClock className="size-4" /> Schedule
                </Link>
              </Button>
            </div>
          )}

          {/* AI editing */}
          {!editing && <AiEditor promptId={item.id} content={item.content} />}

          {/* Activity timeline */}
          <div className="space-y-2">
            <h2 className="text-sm font-semibold">Activity timeline</h2>
            <Card className="p-5">
              {timeline.length === 0 ? (
                <p className="text-sm text-muted-foreground">No activity yet.</p>
              ) : (
                <ol className="space-y-4">
                  {timeline.map((e, i) => (
                    <li key={i} className="flex gap-3">
                      <TimelineIcon icon={e.icon} />
                      <div className="min-w-0 flex-1">
                        <p className="text-sm font-medium">{e.title}</p>
                        {e.detail && (
                          <p className="truncate text-xs text-muted-foreground">{e.detail}</p>
                        )}
                        <p className="text-xs text-muted-foreground">{formatDateTime(e.at)}</p>
                      </div>
                    </li>
                  ))}
                </ol>
              )}
            </Card>
          </div>
        </div>
      )}
    </div>
  );
}
