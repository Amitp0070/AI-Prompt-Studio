"use client";

import type { DayPoint } from "@/lib/analytics";

/**
 * Minimal dependency-free bar chart (CSS). Horizontally scrollable on small
 * screens. `data` is a zero-filled day series from the analytics endpoints.
 */
export function BarChart({
  data,
  color = "bg-primary",
}: {
  data: DayPoint[];
  color?: string;
}) {
  const max = Math.max(1, ...data.map((d) => d.count));
  const first = data[0]?.date;
  const last = data[data.length - 1]?.date;
  const fmt = (d?: string) =>
    d
      ? new Date(d).toLocaleDateString(undefined, { month: "short", day: "numeric" })
      : "";

  return (
    <div className="overflow-x-auto">
      <div className="min-w-[420px]">
        <div className="flex h-36 items-end gap-1">
          {data.map((d, i) => (
            <div
              key={i}
              className="group/bar flex h-full flex-1 items-end"
              title={`${fmt(d.date)}: ${d.count}`}
            >
              <div
                className={`w-full rounded-t-sm ${color} ${d.count === 0 ? "opacity-30" : ""} transition-[height]`}
                style={{ height: d.count === 0 ? "2px" : `${(d.count / max) * 100}%` }}
              />
            </div>
          ))}
        </div>
        <div className="mt-2 flex justify-between text-xs text-muted-foreground">
          <span>{fmt(first)}</span>
          <span>{fmt(last)}</span>
        </div>
      </div>
    </div>
  );
}
