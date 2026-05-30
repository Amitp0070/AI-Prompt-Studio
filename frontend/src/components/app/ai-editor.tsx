"use client";

import { useState } from "react";
import { Sparkles, Wand2, Check, X, Copy as CopyIcon } from "lucide-react";
import { toast } from "sonner";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Textarea } from "@/components/ui/textarea";
import { Thinking } from "@/components/app/thinking";
import { apiErrorMessage } from "@/lib/api";
import {
  AI_EDIT_PRESETS,
  useRefineContent,
  useUpdateContent,
  useDuplicateContent,
} from "@/lib/content";

/**
 * AI editing workflow panel. Given a piece of content (+ its id), lets the
 * user apply one-click AI edits or a custom instruction, preview the result,
 * then Replace (persist) / Save as copy / Discard.
 *
 * `onReplace` lets the host sync its own editor when the user replaces.
 */
export function AiEditor({
  promptId,
  content,
  onReplace,
}: {
  promptId: number;
  content: string;
  onReplace?: (revised: string) => void;
}) {
  const refine = useRefineContent();
  const update = useUpdateContent();
  const duplicate = useDuplicateContent();

  const [custom, setCustom] = useState("");
  const [result, setResult] = useState<string | null>(null);
  const [activeLabel, setActiveLabel] = useState<string>("");
  const [saving, setSaving] = useState(false);

  async function run(instruction: string, label: string, action: string) {
    if (refine.isPending) return;
    setActiveLabel(label);
    try {
      const revised = await refine.mutateAsync({ id: promptId, instruction, content, action });
      setResult(revised);
    } catch (err) {
      toast.error(apiErrorMessage(err, "AI edit failed. Try again."));
    }
  }

  async function replace() {
    if (result === null) return;
    setSaving(true);
    try {
      await update.mutateAsync({ id: promptId, content: result });
      onReplace?.(result);
      toast.success("Content updated.");
      setResult(null);
    } catch (err) {
      toast.error(apiErrorMessage(err, "Couldn't save the change."));
    } finally {
      setSaving(false);
    }
  }

  async function saveAsCopy() {
    if (result === null) return;
    setSaving(true);
    try {
      const copy = await duplicate.mutateAsync(promptId);
      await update.mutateAsync({ id: copy.id, content: result });
      toast.success("Saved as a new copy.");
      setResult(null);
    } catch (err) {
      toast.error(apiErrorMessage(err, "Couldn't save the copy."));
    } finally {
      setSaving(false);
    }
  }

  return (
    <div className="space-y-3 rounded-xl border border-border bg-muted/20 p-4">
      <div className="flex items-center gap-2">
        <span className="ai-gradient flex size-6 items-center justify-center rounded-md text-white">
          <Wand2 className="size-3.5" />
        </span>
        <span className="text-sm font-medium">AI edit</span>
      </div>

      {/* Preset actions */}
      <div className="flex flex-wrap gap-2">
        {AI_EDIT_PRESETS.map((p) => (
          <button
            key={p.key}
            type="button"
            disabled={refine.isPending}
            onClick={() => run(p.instruction, p.label, p.key)}
            className="rounded-full border border-border bg-background px-3 py-1 text-xs font-medium transition-colors hover:bg-accent hover:text-accent-foreground disabled:opacity-50"
          >
            {p.label}
          </button>
        ))}
      </div>

      {/* Custom instruction */}
      <div className="flex gap-2">
        <Input
          value={custom}
          onChange={(e) => setCustom(e.target.value)}
          placeholder="Custom instruction, e.g. add a question at the end"
          onKeyDown={(e) => {
            if (e.key === "Enter" && custom.trim().length >= 3) {
              e.preventDefault();
              run(custom.trim(), "Custom", "custom");
            }
          }}
        />
        <Button
          type="button"
          variant="secondary"
          size="sm"
          disabled={refine.isPending || custom.trim().length < 3}
          onClick={() => run(custom.trim(), "Custom", "custom")}
          className="shrink-0 gap-1.5"
        >
          <Sparkles className="size-3.5" /> Apply
        </Button>
      </div>

      {/* Result */}
      {refine.isPending ? (
        <Thinking />
      ) : result !== null ? (
        <div className="space-y-2">
          <p className="text-xs font-medium text-muted-foreground">
            {activeLabel} — preview
          </p>
          <Textarea
            value={result}
            onChange={(e) => setResult(e.target.value)}
            className="min-h-32 text-sm leading-relaxed"
          />
          <div className="flex flex-wrap gap-2">
            <Button size="sm" onClick={replace} disabled={saving} className="gap-1.5">
              <Check className="size-3.5" /> Replace
            </Button>
            <Button
              size="sm"
              variant="secondary"
              onClick={saveAsCopy}
              disabled={saving}
              className="gap-1.5"
            >
              <CopyIcon className="size-3.5" /> Save as copy
            </Button>
            <Button
              size="sm"
              variant="ghost"
              onClick={() => setResult(null)}
              disabled={saving}
              className="gap-1.5 text-muted-foreground"
            >
              <X className="size-3.5" /> Discard
            </Button>
          </div>
        </div>
      ) : null}
    </div>
  );
}
