"use client";

import { useState } from "react";
import Link from "next/link";
import {
  Send,
  FileText,
  Share2,
  CheckCircle2,
  XCircle,
  Clock,
  Sparkles,
} from "lucide-react";
import { toast } from "sonner";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { Skeleton } from "@/components/ui/skeleton";
import { Label } from "@/components/ui/label";
import { Input } from "@/components/ui/input";
import { apiErrorMessage } from "@/lib/api";
import { platformMeta } from "@/lib/platforms";
import { usePrompts, type Prompt } from "@/lib/prompts";
import { useAccounts, type SocialAccount } from "@/lib/accounts";
import { usePublish, usePostLogs, type PostLog } from "@/lib/publishing";

function formatDateTime(iso: string | null): string {
  if (!iso) return "—";
  return new Date(iso).toLocaleString(undefined, {
    month: "short",
    day: "numeric",
    hour: "2-digit",
    minute: "2-digit",
  });
}

function PromptOption({
  prompt,
  selected,
  onSelect,
}: {
  prompt: Prompt;
  selected: boolean;
  onSelect: () => void;
}) {
  return (
    <button
      type="button"
      onClick={onSelect}
      className={`flex w-full items-start gap-3 rounded-lg border p-3 text-left transition-colors ${
        selected
          ? "border-primary bg-accent-soft"
          : "border-border hover:border-primary/40"
      }`}
    >
      <span className="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-md bg-secondary text-muted-foreground">
        <FileText className="size-4" />
      </span>
      <span className="min-w-0 flex-1">
        <span className="block truncate text-sm font-medium">
          {prompt.title}
        </span>
        <span className="mt-0.5 line-clamp-1 block text-xs text-muted-foreground">
          {prompt.content}
        </span>
      </span>
      {selected && <CheckCircle2 className="size-4 shrink-0 text-primary" />}
    </button>
  );
}

function AccountOption({
  account,
  selected,
  onToggle,
}: {
  account: SocialAccount;
  selected: boolean;
  onToggle: () => void;
}) {
  const meta = platformMeta(account.platform);
  const Icon = meta?.icon ?? Share2;
  return (
    <button
      type="button"
      onClick={onToggle}
      className={`flex w-full items-center gap-3 rounded-lg border p-3 text-left transition-colors ${
        selected
          ? "border-primary bg-accent-soft"
          : "border-border hover:border-primary/40"
      }`}
    >
      <span
        className={`flex size-8 shrink-0 items-center justify-center rounded-md ${
          meta?.chipClass ?? "bg-secondary text-muted-foreground"
        }`}
      >
        <Icon className="size-4" />
      </span>
      <span className="min-w-0 flex-1">
        <span className="block text-sm font-medium">
          {meta?.label ?? account.platform}
        </span>
        <span className="block truncate text-xs text-muted-foreground">
          {account.platform === "linkedin"
            ? account.author_urn || "—"
            : account.page_id || "—"}
        </span>
      </span>
      {selected && <CheckCircle2 className="size-4 shrink-0 text-primary" />}
    </button>
  );
}

function ResultRow({ log }: { log: PostLog }) {
  const meta = platformMeta(log.platform);
  const ok = log.status === "success";
  return (
    <div className="flex items-center gap-3 py-2">
      {ok ? (
        <CheckCircle2 className="size-4 shrink-0 text-success" />
      ) : (
        <XCircle className="size-4 shrink-0 text-destructive" />
      )}
      <div className="min-w-0 flex-1">
        <p className="text-sm font-medium">{meta?.label ?? log.platform}</p>
        {log.response && (
          <p className="truncate text-xs text-muted-foreground">
            {log.response}
          </p>
        )}
      </div>
      <span className="text-xs text-muted-foreground">
        {formatDateTime(log.created_at)}
      </span>
    </div>
  );
}

export default function PublishPage() {
  const promptsQuery = usePrompts();
  const accountsQuery = useAccounts();
  const logsQuery = usePostLogs();
  const publish = usePublish();

  const prompts = promptsQuery.data?.data ?? [];
  const accounts = accountsQuery.data ?? [];
  const logs = logsQuery.data?.data ?? [];

  const [selectedPrompt, setSelectedPrompt] = useState<number | null>(null);
  const [selectedAccounts, setSelectedAccounts] = useState<number[]>([]);
  const [scheduleLater, setScheduleLater] = useState(false);
  const [publishAt, setPublishAt] = useState("");

  const promptObj = prompts.find((p) => p.id === selectedPrompt) ?? null;

  function toggleAccount(id: number) {
    setSelectedAccounts((curr) =>
      curr.includes(id) ? curr.filter((x) => x !== id) : [...curr, id]
    );
  }

  async function handlePublish() {
    if (selectedPrompt === null) {
      toast.error("Select a piece of content to publish.");
      return;
    }
    if (selectedAccounts.length === 0) {
      toast.error("Select at least one account.");
      return;
    }
    if (scheduleLater && !publishAt) {
      toast.error("Pick a date and time to schedule.");
      return;
    }

    try {
      const result = await publish.mutateAsync({
        prompt_id: selectedPrompt,
        account_ids: selectedAccounts,
        schedule_mode: scheduleLater ? "later" : "now",
        publish_at:
          scheduleLater && publishAt
            ? new Date(publishAt).toISOString()
            : null,
      });
      toast.success(
        result.scheduled
          ? `Scheduled ${result.dispatched} post(s) for ${formatDateTime(result.scheduled_for)}.`
          : `Published ${result.dispatched} post(s). Check results below.`
      );
      setSelectedAccounts([]);
    } catch (err) {
      toast.error(apiErrorMessage(err, "Couldn't publish. Please try again."));
    }
  }

  const loading = promptsQuery.isLoading || accountsQuery.isLoading;

  return (
    <div className="mx-auto max-w-5xl">
      <div className="mb-6">
        <h1 className="text-xl font-semibold tracking-tight">Publish Center</h1>
        <p className="text-sm text-muted-foreground">
          Send your generated content to connected accounts — now or later.
        </p>
      </div>

      {loading ? (
        <div className="grid gap-4 lg:grid-cols-2">
          <Skeleton className="h-80 w-full rounded-xl" />
          <Skeleton className="h-80 w-full rounded-xl" />
        </div>
      ) : accounts.length === 0 ? (
        <Card className="flex flex-col items-center gap-4 p-12 text-center">
          <span className="flex size-12 items-center justify-center rounded-full bg-accent-soft text-primary">
            <Share2 className="size-6" />
          </span>
          <div className="space-y-1">
            <p className="font-medium">No connected accounts</p>
            <p className="text-sm text-muted-foreground">
              Connect a social account before you can publish.
            </p>
          </div>
          <Button asChild className="gap-2">
            <Link href="/accounts">
              <Share2 className="size-4" /> Connect an account
            </Link>
          </Button>
        </Card>
      ) : prompts.length === 0 ? (
        <Card className="flex flex-col items-center gap-4 p-12 text-center">
          <span className="flex size-12 items-center justify-center rounded-full bg-accent-soft text-primary">
            <Sparkles className="size-6" />
          </span>
          <div className="space-y-1">
            <p className="font-medium">No content yet</p>
            <p className="text-sm text-muted-foreground">
              Generate some content in the AI Studio first.
            </p>
          </div>
          <Button asChild className="gap-2">
            <Link href="/studio">
              <Sparkles className="size-4" /> Open AI Studio
            </Link>
          </Button>
        </Card>
      ) : (
        <div className="grid gap-4 lg:grid-cols-2">
          {/* Left: selection */}
          <div className="space-y-4">
            <Card className="gap-3 p-4">
              <div className="flex items-center justify-between">
                <Label>1 · Choose content</Label>
                <span className="text-xs text-muted-foreground">
                  {prompts.length} available
                </span>
              </div>
              <div className="max-h-64 space-y-2 overflow-y-auto pr-1">
                {prompts.map((p) => (
                  <PromptOption
                    key={p.id}
                    prompt={p}
                    selected={selectedPrompt === p.id}
                    onSelect={() => setSelectedPrompt(p.id)}
                  />
                ))}
              </div>
            </Card>

            <Card className="gap-3 p-4">
              <div className="flex items-center justify-between">
                <Label>2 · Choose accounts</Label>
                <span className="text-xs text-muted-foreground">
                  {selectedAccounts.length} selected
                </span>
              </div>
              <div className="space-y-2">
                {accounts.map((a) => (
                  <AccountOption
                    key={a.id}
                    account={a}
                    selected={selectedAccounts.includes(a.id)}
                    onToggle={() => toggleAccount(a.id)}
                  />
                ))}
              </div>
            </Card>
          </div>

          {/* Right: preview + publish */}
          <div className="space-y-4">
            <Card className="gap-3 p-4">
              <Label>Preview</Label>
              {promptObj ? (
                <div className="rounded-lg border border-border bg-muted/30 p-4">
                  <p className="text-sm font-medium">{promptObj.title}</p>
                  <p className="mt-2 text-sm whitespace-pre-wrap text-muted-foreground">
                    {promptObj.content}
                  </p>
                </div>
              ) : (
                <div className="rounded-lg border border-dashed border-border p-8 text-center text-sm text-muted-foreground">
                  Select content to preview it here.
                </div>
              )}

              <div className="space-y-2 pt-1">
                <label className="flex items-center gap-2 text-sm">
                  <input
                    type="checkbox"
                    checked={scheduleLater}
                    onChange={(e) => setScheduleLater(e.target.checked)}
                    className="size-4 accent-primary"
                  />
                  <Clock className="size-3.5 text-muted-foreground" /> Schedule
                  for later
                </label>
                {scheduleLater && (
                  <Input
                    type="datetime-local"
                    value={publishAt}
                    onChange={(e) => setPublishAt(e.target.value)}
                  />
                )}
              </div>

              <Button
                className="w-full gap-2"
                onClick={handlePublish}
                disabled={publish.isPending}
              >
                <Send className="size-4" />
                {publish.isPending
                  ? "Publishing…"
                  : scheduleLater
                    ? "Schedule"
                    : "Publish now"}
              </Button>
            </Card>

            <Card className="gap-2 p-4">
              <div className="flex items-center justify-between">
                <Label>Recent results</Label>
                {logsQuery.isFetching && (
                  <span className="text-xs text-muted-foreground">
                    Refreshing…
                  </span>
                )}
              </div>
              {logsQuery.isLoading ? (
                <Skeleton className="h-16 w-full rounded-lg" />
              ) : logs.length === 0 ? (
                <p className="py-4 text-center text-sm text-muted-foreground">
                  No publish results yet.
                </p>
              ) : (
                <div className="divide-y divide-border">
                  {logs.slice(0, 8).map((log) => (
                    <ResultRow key={log.id} log={log} />
                  ))}
                </div>
              )}
            </Card>
          </div>
        </div>
      )}
    </div>
  );
}
