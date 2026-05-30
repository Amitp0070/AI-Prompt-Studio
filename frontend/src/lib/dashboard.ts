import { useQuery } from "@tanstack/react-query";
import { api } from "@/lib/api";
import type { Prompt, PostLog } from "@/lib/prompts";

export type DashboardSummary = {
  stats: {
    prompts: number;
    social_accounts: number;
    schedules: number;
    // Phase 4 additions
    published_posts: number;
    scheduled_posts: number;
    ai_refinements: number;
  };
  status_breakdown: {
    draft: number;
    scheduled: number;
    published: number;
  };
  recent_prompts: Prompt[];
  recent_logs: PostLog[];
};

export function useDashboard() {
  return useQuery({
    queryKey: ["dashboard"],
    queryFn: async () => {
      const res = await api.get<{ data: DashboardSummary }>(
        "/dashboard/summary"
      );
      return res.data.data;
    },
  });
}
