"use client";

import { useEffect, useState } from "react";
import { Sparkles } from "lucide-react";

// Mirrors the design reference's "Generating · 1.4s" state: a cyan AI
// label, shimmer bars, and a blinking cursor. The AI gradient is allowed
// here (thinking loader is one of its three sanctioned uses).
export function Thinking() {
  const [elapsed, setElapsed] = useState(0);

  useEffect(() => {
    const start = Date.now();
    const id = setInterval(() => setElapsed((Date.now() - start) / 1000), 100);
    return () => clearInterval(id);
  }, []);

  return (
    <div className="space-y-3">
      <div className="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider">
        <Sparkles className="size-3.5 text-[#22d3ee]" />
        <span className="ai-gradient-text">Generating · {elapsed.toFixed(1)}s</span>
      </div>
      <div className="space-y-2.5">
        <Shimmer className="w-[90%]" />
        <Shimmer className="w-full" />
        <Shimmer className="w-[75%]" />
        <span className="inline-block h-3.5 w-0.5 animate-pulse bg-[#22d3ee] align-middle" />
      </div>
    </div>
  );
}

function Shimmer({ className }: { className?: string }) {
  return (
    <span
      className={`block h-3.5 rounded bg-[linear-gradient(90deg,var(--secondary),var(--muted),var(--secondary))] bg-[length:200%_100%] [animation:shimmer_1.4s_linear_infinite] ${className ?? ""}`}
    />
  );
}
