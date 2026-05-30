"use client";

import { useParams, useRouter } from "next/navigation";
import Link from "next/link";
import {
  ArrowLeft,
  Check,
  Copy,
  Loader2,
  Trash2,
  X,
} from "lucide-react";
import { useState } from "react";
import { toast } from "sonner";
import { Button } from "@/components/ui/button";
import { Badge } from "@/components/ui/badge";
import { Card } from "@/components/ui/card";
import { Skeleton } from "@/components/ui/skeleton";
import { usePrompt, useDeletePrompt, type PostLog } from "@/lib/prompts";
import { apiErrorMessage } from "@/lib/api";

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

export default function PromptDetailPage() {
  const params = useParams<{ id: string }>();
  const id = Number(params.id);
  const router = useRouter();
  const { data, isLoading, isError } = usePrompt(Number.isNaN(id) ? null : id);
  const del = useDeletePrompt();
  const [copied, setCopied] = useState(false);

  const prompt = data?.data;
  const logs = data?.logs ?? [];

  async function copyContent() {
    if (!prompt) return;
    await navigator.clipboard.writeText(prompt.content);
    setCopied(true);
    toast.success("Copied to clipboard");
    setTimeout(() => setCopied(false), 1500);
  }

  async function handleDelete() {
    try {
      await del.mutateAsync(id);
      toast.success("Prompt deleted");
      router.push("/prompts");
    } catch (err) {
      toast.error(apiErrorMessage(err, "Couldn't delete prompt."));
    }
  }

  return (
    <div className="mx-auto max-w-3xl">
      <Button variant="ghost" size="sm" asChild className="mb-4 gap-2 text-muted-foreground">
        <Link href="/prompts">
          <ArrowLeft className="size-4" /> Back to Prompts
        </Link>
      </Button>

      {isLoading ? (
        <div className="space-y-4">
          <Skeleton className="h-8 w-2/3" />
          <Skeleton className="h-40 w-full rounded-xl" />
        </div>
      ) : isError || !prompt ? (
        <Card className="p-8 text-center text-sm text-muted-foreground">
          This prompt couldn&apos;t be found.
        </Card>
      ) : (
        <div className="space-y-5">
          <div className="flex items-start justify-between gap-4">
            <div className="min-w-0">
              <h1 className="text-xl font-semibold tracking-tight">
                {prompt.title}
              </h1>
              <p className="mt-1 text-xs text-muted-foreground">
                {formatDateTime(prompt.created_at)}
              </p>
            </div>
            <Badge
              variant="secondary"
              className={
                prompt.status === "posted"
                  ? "bg-success/10 text-success"
                  : "bg-warning/10 text-warning"
              }
            >
              {prompt.status === "posted" ? "Posted" : "Pending"}
            </Badge>
          </div>

          <Card className="p-5">
            <p className="whitespace-pre-wrap text-sm leading-relaxed">
              {prompt.content}
            </p>
          </Card>

          <div className="flex items-center gap-2">
            <Button variant="secondary" size="sm" onClick={copyContent} className="gap-2">
              {copied ? <Check className="size-4" /> : <Copy className="size-4" />}
              {copied ? "Copied" : "Copy"}
            </Button>
            <Button
              variant="ghost"
              size="sm"
              onClick={handleDelete}
              disabled={del.isPending}
              className="ml-auto gap-2 text-destructive hover:bg-destructive/10 hover:text-destructive"
            >
              {del.isPending ? (
                <Loader2 className="size-4 animate-spin" />
              ) : (
                <Trash2 className="size-4" />
              )}
              Delete
            </Button>
          </div>

          {logs.length > 0 && (
            <div className="space-y-2">
              <h2 className="text-sm font-semibold">Publish history</h2>
              <Card className="divide-y p-0">
                {logs.map((log: PostLog) => (
                  <div key={log.id} className="flex items-center gap-3 px-4 py-3">
                    <span
                      className={`flex size-7 items-center justify-center rounded-full ${
                        log.status === "success"
                          ? "bg-success/10 text-success"
                          : "bg-destructive/10 text-destructive"
                      }`}
                    >
                      {log.status === "success" ? (
                        <Check className="size-4" />
                      ) : (
                        <X className="size-4" />
                      )}
                    </span>
                    <div className="min-w-0 flex-1">
                      <p className="text-sm font-medium capitalize">{log.platform}</p>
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
                ))}
              </Card>
            </div>
          )}
        </div>
      )}
    </div>
  );
}
