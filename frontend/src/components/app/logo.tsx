import { Sparkles } from "lucide-react";
import { cn } from "@/lib/utils";

export function Logo({
  className,
  showWordmark = true,
}: {
  className?: string;
  showWordmark?: boolean;
}) {
  return (
    <span className={cn("flex items-center gap-2", className)}>
      <span className="ai-gradient flex size-7 items-center justify-center rounded-md text-white shadow-sm">
        <Sparkles className="size-4" strokeWidth={2.25} />
      </span>
      {showWordmark && (
        <span className="text-[15px] font-semibold tracking-tight">
          Prompt<span className="ai-gradient-text">Studio</span>
        </span>
      )}
    </span>
  );
}
