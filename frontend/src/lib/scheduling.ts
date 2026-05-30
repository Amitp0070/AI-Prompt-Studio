import {
  useMutation,
  useQuery,
  useQueryClient,
} from "@tanstack/react-query";
import { api } from "@/lib/api";

/**
 * A recurring daily schedule: at `post_time` (HH:MM, the user's server
 * time) each day, the active schedule's prompt is dispatched to all the
 * user's connected accounts by the post:social cron.
 */
export type Schedule = {
  id: number;
  prompt_id: number;
  prompt?: { id: number; title: string } | null;
  post_time: string; // "HH:MM"
  is_active: boolean;
  created_at: string | null;
  updated_at: string | null;
};

export type CreateScheduleInput = {
  prompt_id: number;
  post_time: string; // "HH:MM"
  is_active: boolean;
};

export type UpdateScheduleInput = CreateScheduleInput & { id: number };

export function useSchedules() {
  return useQuery({
    queryKey: ["schedules"],
    queryFn: async () => {
      const res = await api.get<{ data: Schedule[] }>("/schedules");
      return res.data.data;
    },
  });
}

export function useCreateSchedule() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async (input: CreateScheduleInput) => {
      const res = await api.post<{ data: Schedule }>("/schedules", input);
      return res.data.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["schedules"] });
      qc.invalidateQueries({ queryKey: ["dashboard"] });
    },
  });
}

export function useUpdateSchedule() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async ({ id, ...input }: UpdateScheduleInput) => {
      const res = await api.put<{ data: Schedule }>(`/schedules/${id}`, input);
      return res.data.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["schedules"] });
      qc.invalidateQueries({ queryKey: ["dashboard"] });
    },
  });
}

export function useDeleteSchedule() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async (id: number) => {
      await api.delete(`/schedules/${id}`);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["schedules"] });
      qc.invalidateQueries({ queryKey: ["dashboard"] });
    },
  });
}
