"use client";

import { useState } from "react";
import Link from "next/link";
import { Check, Copy, RotateCcw, Sparkles } from "lucide-react";
import { toast } from "sonner";
import { Button } from "@/components/ui/button";
import { Textarea } from "@/components/ui/textarea";
import { Badge } from "@/components/ui/badge";
import { Card } from "@/components/ui/card";
import { Thinking } from "@/components/app/thinking";
import { AiEditor } from "@/components/app/ai-editor";
import { useGeneratePrompt } from "@/lib/prompts";
import { apiErrorMessage } from "@/lib/api";

const MAX = 200;

// Lightweight helper chips. They append guidance to the topic the user
// types — honest affordances, since the backend only accepts `topic`.
const TONE_CHIPS = [
  "professional tone",
  "casual & friendly",
  "bold & punchy",
  "for LinkedIn",
  "with a clear CTA",
];

export default function StudioPage() {
  const [topic, setTopic] = useState("");
  const [draft, setDraft] = useState("");
  const [generatedId, setGeneratedId] = useState<number | null>(null);
  const [copied, setCopied] = useState(false);

  const generate = useGeneratePrompt();

  const tooShort = topic.trim().length < 3;

  function appendChip(chip: string) {
    setTopic((t) => {
      const base = t.trim();
      const next = base ? `${base}, ${chip}` : chip;
      return next.slice(0, MAX);
    });
  }

  async function handleGenerate() {
    if (tooShort || generate.isPending) return;
    try {
      const prompt = await generate.mutateAsync(topic.trim());
      setDraft(prompt.content);
      setGeneratedId(prompt.id);
    } catch (err) {
      toast.error(apiErrorMessage(err, "Generation failed. Try again."));
    }
  }

  async function copyDraft() {
    await navigator.clipboard.writeText(draft);
    setCopied(true);
    toast.success("Copied to clipboard");
    setTimeout(() => setCopied(false), 1500);
  }

  function reset() {
    setTopic("");
    setDraft("");
    setGeneratedId(null);
  }

  return (
    <div className="mx-auto max-w-6xl">
      <div className="mb-6 flex items-center gap-3">
        <span className="ai-gradient flex size-9 items-center justify-center rounded-lg text-white shadow-sm">
          <Sparkles className="size-5" />
        </span>
        <div>
          <h1 className="text-xl font-semibold tracking-tight">AI Studio</h1>
          <p className="text-sm text-muted-foreground">
            Describe what you want, and let AI draft it for you.
          </p>
        </div>
      </div>

      <div className="grid gap-5 lg:grid-cols-2">
        {/* Input pane */}
        <Card className="flex flex-col gap-4 p-5">
          <div className="flex items-center justify-between">
            <label htmlFor="topic" className="text-sm font-medium">
              What should we write about?
            </label>
            <span
              className={`text-xs tabular-nums ${
                topic.length > MAX - 20
                  ? "text-warning"
                  : "text-muted-foreground"
              }`}
            >
              {topic.length}/{MAX}
            </span>
          </div>

          <Textarea
            id="topic"
            value={topic}
            maxLength={MAX}
            onChange={(e) => setTopic(e.target.value)}
            onKeyDown={(e) => {
              if ((e.metaKey || e.ctrlKey) && e.key === "Enter") handleGenerate();
            }}
            placeholder="e.g. Announce our spring launch — confident, not hype. Waitlist closes Friday."
            className="min-h-36 resize-none font-mono text-[13px] leading-relaxed"
          />

          <div className="flex flex-wrap gap-2">
            {TONE_CHIPS.map((chip) => (
              <button
                key={chip}
                type="button"
                onClick={() => appendChip(chip)}
                className="rounded-full border border-border bg-secondary px-3 py-1 text-xs font-medium text-secondary-foreground transition-colors hover:bg-accent hover:text-accent-foreground"
              >
                + {chip}
              </button>
            ))}
          </div>

          <div className="mt-auto flex items-center gap-3 pt-2">
            <Button
              onClick={handleGenerate}
              disabled={tooShort || generate.isPending}
              className="ai-gradient gap-2 border-0 text-white hover:opacity-90 disabled:opacity-50"
            >
              <Sparkles className="size-4" />
              {generate.isPending ? "Generating…" : "Generate"}
            </Button>
            <span className="text-xs text-muted-foreground">
              or press{" "}
              <kbd className="rounded border bg-muted px-1.5 py-0.5 font-mono text-[10px]">
                ⌘ Enter
              </kbd>
            </span>
          </div>
        </Card>

        {/* Output pane */}
        <Card className="flex min-h-[22rem] flex-col gap-4 p-5">
          <div className="flex items-center justify-between">
            <span className="text-sm font-medium">Generated content</span>
            {generatedId && (
              <Badge variant="secondary" className="gap-1">
                <Check className="size-3" /> Saved to history
              </Badge>
            )}
          </div>

          {generate.isPending ? (
            <Thinking />
          ) : draft ? (
            <>
              <Textarea
                value={draft}
                onChange={(e) => setDraft(e.target.value)}
                className="min-h-48 flex-1 resize-none text-sm leading-relaxed"
              />
              <div className="flex flex-wrap items-center gap-2">
                <Button variant="secondary" size="sm" onClick={copyDraft} className="gap-2">
                  {copied ? <Check className="size-4" /> : <Copy className="size-4" />}
                  {copied ? "Copied" : "Copy"}
                </Button>
                {generatedId && (
                  <Button variant="ghost" size="sm" asChild>
                    <Link href={`/prompts/${generatedId}`}>Open in Prompts</Link>
                  </Button>
                )}
                <Button
                  variant="ghost"
                  size="sm"
                  onClick={reset}
                  className="ml-auto gap-2 text-muted-foreground"
                >
                  <RotateCcw className="size-4" /> New
                </Button>
              </div>
              {generatedId && (
                <AiEditor
                  promptId={generatedId}
                  content={draft}
                  onReplace={(revised) => setDraft(revised)}
                />
              )}
            </>
          ) : (
            <div className="flex flex-1 flex-col items-center justify-center gap-3 text-center">
              <span className="flex size-12 items-center justify-center rounded-full bg-accent-soft text-primary">
                <Sparkles className="size-6" />
              </span>
              <p className="max-w-xs text-sm text-muted-foreground">
                Your generated content will appear here. Edit it inline, then
                copy or head to Publish.
              </p>
            </div>
          )}
        </Card>
      </div>
    </div>
  );
}
