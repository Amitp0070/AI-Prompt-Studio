import { useQuery } from "@tanstack/react-query";
import { api } from "@/lib/api";

/* ----------------------------- Activity ----------------------------- */

export type ActivityCategory = "content" | "publishing" | "scheduling";
export type ActivityFilter = "all" | ActivityCategory;

export type ActivityEvent = {
  type:
    | "prompt_created"
    | "prompt_edited"
    | "prompt_refined"
    | "prompt_published"
    | "schedule_created"
    | "schedule_updated";
  category: ActivityCategory;
  title: string;
  prompt_id: number | null;
  at: string | null;
  status?: "success" | "failed";
};

export function useActivity(filter: ActivityFilter = "all") {
  return useQuery({
    queryKey: ["analytics", "activity", filter],
    queryFn: async () => {
      const res = await api.get<{ data: ActivityEvent[] }>(
        "/analytics/activity",
        { params: filter === "all" ? {} : { filter } }
      );
      return res.data.data;
    },
  });
}

/* ------------------------- Content insights ------------------------- */

export type DayPoint = { date: string; count: number };

export type ContentInsights = {
  counts: { draft: number; published: number; scheduled: number };
  created_per_day: DayPoint[];
  published_per_day: DayPoint[];
};

export function useContentInsights() {
  return useQuery({
    queryKey: ["analytics", "content"],
    queryFn: async () => {
      const res = await api.get<{ data: ContentInsights }>("/analytics/content");
      return res.data.data;
    },
  });
}

/* ----------------------------- AI usage ----------------------------- */

export type AiUsage = {
  total: number;
  by_action: Record<string, number>;
  most_used: string | null;
};

export function useAiUsage() {
  return useQuery({
    queryKey: ["analytics", "ai"],
    queryFn: async () => {
      const res = await api.get<{ data: AiUsage }>("/analytics/ai");
      return res.data.data;
    },
  });
}

/** Display labels + ordering for AI actions. */
export const AI_ACTIONS: { key: string; label: string }[] = [
  { key: "rewrite", label: "Rewrite" },
  { key: "professional", label: "Professional" },
  { key: "casual", label: "Casual" },
  { key: "shorter", label: "Shorten" },
  { key: "longer", label: "Expand" },
  { key: "improve", label: "Improve" },
  { key: "grammar", label: "Fix grammar" },
  { key: "custom", label: "Custom" },
];

export function aiActionLabel(key: string | null): string {
  if (!key) return "—";
  return AI_ACTIONS.find((a) => a.key === key)?.label ?? key;
}

/* ------------------------ Scheduling insights ----------------------- */

export type UpcomingSchedule = {
  id: number;
  prompt_title: string;
  post_time: string;
  next_run: string;
};

export type SchedulingInsights = {
  active: number;
  paused: number;
  upcoming: UpcomingSchedule[];
  next_execution: string | null;
};

export function useSchedulingInsights() {
  return useQuery({
    queryKey: ["analytics", "scheduling"],
    queryFn: async () => {
      const res = await api.get<{ data: SchedulingInsights }>(
        "/analytics/scheduling"
      );
      return res.data.data;
    },
  });
}
