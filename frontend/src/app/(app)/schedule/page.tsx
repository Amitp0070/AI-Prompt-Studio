"use client";

import { useMemo, useState } from "react";
import Link from "next/link";
import {
  CalendarClock,
  Plus,
  Pencil,
  Trash2,
  Clock,
} from "lucide-react";
import { toast } from "sonner";
import { Button } from "@/components/ui/button";
import { Badge } from "@/components/ui/badge";
import { Card } from "@/components/ui/card";
import { Skeleton } from "@/components/ui/skeleton";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from "@/components/ui/dialog";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import { apiErrorMessage } from "@/lib/api";
import { usePrompts } from "@/lib/prompts";
import {
  useSchedules,
  useCreateSchedule,
  useUpdateSchedule,
  useDeleteSchedule,
  type Schedule,
} from "@/lib/scheduling";

type StatusFilter = "all" | "active" | "paused";

/** Next occurrence (as a Date) of a daily HH:MM time from now. */
function nextRun(postTime: string): Date {
  const [h, m] = postTime.split(":").map(Number);
  const now = new Date();
  const next = new Date();
  next.setHours(h ?? 0, m ?? 0, 0, 0);
  if (next.getTime() <= now.getTime()) {
    next.setDate(next.getDate() + 1);
  }
  return next;
}

function formatNextRun(date: Date): string {
  const now = new Date();
  const isTomorrow = date.getDate() !== now.getDate();
  const time = date.toLocaleTimeString(undefined, {
    hour: "2-digit",
    minute: "2-digit",
  });
  return isTomorrow ? `Tomorrow ${time}` : `Today ${time}`;
}

function StatusBadge({ active }: { active: boolean }) {
  return (
    <Badge
      variant="secondary"
      className={
        active ? "bg-success/10 text-success" : "bg-muted text-muted-foreground"
      }
    >
      {active ? "Active" : "Paused"}
    </Badge>
  );
}

type FormState = { prompt_id: string; post_time: string; is_active: boolean };

function ScheduleFormDialog({
  open,
  onOpenChange,
  schedule,
}: {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  schedule: Schedule | null;
}) {
  const isEdit = schedule !== null;
  const promptsQuery = usePrompts();
  const prompts = promptsQuery.data?.data ?? [];
  const create = useCreateSchedule();
  const update = useUpdateSchedule();
  const [form, setForm] = useState<FormState>({
    prompt_id: "",
    post_time: "09:00",
    is_active: true,
  });

  const [seededFor, setSeededFor] = useState<number | "new" | null>(null);
  const key = schedule ? schedule.id : "new";
  if (open && seededFor !== key) {
    setSeededFor(key);
    setForm(
      schedule
        ? {
            prompt_id: String(schedule.prompt_id),
            post_time: schedule.post_time,
            is_active: schedule.is_active,
          }
        : { prompt_id: "", post_time: "09:00", is_active: true }
    );
  }
  if (!open && seededFor !== null) setSeededFor(null);

  const pending = create.isPending || update.isPending;

  async function handleSubmit(e: React.FormEvent) {
    e.preventDefault();
    if (!form.prompt_id) {
      toast.error("Choose a piece of content to schedule.");
      return;
    }
    if (!form.post_time) {
      toast.error("Pick a time of day.");
      return;
    }

    const payload = {
      prompt_id: Number(form.prompt_id),
      post_time: form.post_time,
      is_active: form.is_active,
    };

    try {
      if (isEdit && schedule) {
        await update.mutateAsync({ id: schedule.id, ...payload });
        toast.success("Schedule updated.");
      } else {
        await create.mutateAsync(payload);
        toast.success("Schedule created.");
      }
      onOpenChange(false);
    } catch (err) {
      toast.error(apiErrorMessage(err, "Couldn't save the schedule."));
    }
  }

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>{isEdit ? "Edit schedule" : "New schedule"}</DialogTitle>
          <DialogDescription>
            Posts the selected content to all connected accounts every day at
            the chosen time.
          </DialogDescription>
        </DialogHeader>

        <form onSubmit={handleSubmit} className="space-y-4">
          <div className="space-y-1.5">
            <Label htmlFor="content">Content</Label>
            <Select
              value={form.prompt_id}
              onValueChange={(v) => setForm((f) => ({ ...f, prompt_id: v }))}
            >
              <SelectTrigger id="content">
                <SelectValue placeholder="Select content" />
              </SelectTrigger>
              <SelectContent>
                {prompts.map((p) => (
                  <SelectItem key={p.id} value={String(p.id)}>
                    {p.title}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
            {prompts.length === 0 && (
              <p className="text-xs text-muted-foreground">
                No content yet — generate some in the AI Studio first.
              </p>
            )}
          </div>

          <div className="space-y-1.5">
            <Label htmlFor="post_time">Time of day</Label>
            <Input
              id="post_time"
              type="time"
              value={form.post_time}
              onChange={(e) =>
                setForm((f) => ({ ...f, post_time: e.target.value }))
              }
            />
          </div>

          <label className="flex items-center gap-2 text-sm">
            <input
              type="checkbox"
              checked={form.is_active}
              onChange={(e) =>
                setForm((f) => ({ ...f, is_active: e.target.checked }))
              }
              className="size-4 accent-primary"
            />
            Active (uncheck to pause this schedule)
          </label>

          <DialogFooter>
            <Button
              type="button"
              variant="outline"
              onClick={() => onOpenChange(false)}
            >
              Cancel
            </Button>
            <Button type="submit" disabled={pending}>
              {pending ? "Saving…" : isEdit ? "Save changes" : "Create schedule"}
            </Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>
  );
}

function DeleteScheduleDialog({
  schedule,
  onOpenChange,
}: {
  schedule: Schedule | null;
  onOpenChange: (open: boolean) => void;
}) {
  const del = useDeleteSchedule();

  async function handleDelete() {
    if (!schedule) return;
    try {
      await del.mutateAsync(schedule.id);
      toast.success("Schedule deleted.");
      onOpenChange(false);
    } catch (err) {
      toast.error(apiErrorMessage(err, "Couldn't delete the schedule."));
    }
  }

  return (
    <Dialog open={schedule !== null} onOpenChange={onOpenChange}>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>Delete schedule</DialogTitle>
          <DialogDescription>
            This recurring schedule will stop running. This can&apos;t be undone.
          </DialogDescription>
        </DialogHeader>
        <DialogFooter>
          <Button
            type="button"
            variant="outline"
            onClick={() => onOpenChange(false)}
          >
            Cancel
          </Button>
          <Button
            type="button"
            variant="destructive"
            onClick={handleDelete}
            disabled={del.isPending}
          >
            {del.isPending ? "Deleting…" : "Delete"}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}

function ScheduleRow({
  schedule,
  onEdit,
  onDelete,
}: {
  schedule: Schedule;
  onEdit: () => void;
  onDelete: () => void;
}) {
  return (
    <Card className="flex-row items-center gap-4 p-4" size="sm">
      <span className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-secondary text-muted-foreground">
        <Clock className="size-5" />
      </span>
      <div className="min-w-0 flex-1">
        <div className="flex items-center gap-2">
          <p className="truncate font-medium">
            {schedule.prompt?.title ?? `Prompt #${schedule.prompt_id}`}
          </p>
          <StatusBadge active={schedule.is_active} />
        </div>
        <p className="mt-0.5 text-xs text-muted-foreground">
          Every day at {schedule.post_time}
          {schedule.is_active && ` · next ${formatNextRun(nextRun(schedule.post_time))}`}
        </p>
      </div>
      <div className="flex gap-2">
        <Button variant="outline" size="sm" onClick={onEdit} className="gap-1.5">
          <Pencil className="size-3.5" /> Edit
        </Button>
        <Button
          variant="destructive"
          size="sm"
          onClick={onDelete}
          className="gap-1.5"
        >
          <Trash2 className="size-3.5" /> Delete
        </Button>
      </div>
    </Card>
  );
}

export default function SchedulePage() {
  const { data: schedules, isLoading, isError } = useSchedules();
  const [formOpen, setFormOpen] = useState(false);
  const [editing, setEditing] = useState<Schedule | null>(null);
  const [deleting, setDeleting] = useState<Schedule | null>(null);
  const [statusFilter, setStatusFilter] = useState<StatusFilter>("all");

  const all = useMemo(() => schedules ?? [], [schedules]);

  const filtered = useMemo(() => {
    const byStatus = all.filter((s) =>
      statusFilter === "all"
        ? true
        : statusFilter === "active"
          ? s.is_active
          : !s.is_active
    );
    // Calendar-style: order by time of day.
    return [...byStatus].sort((a, b) => a.post_time.localeCompare(b.post_time));
  }, [all, statusFilter]);

  const upcoming = useMemo(() => {
    return all
      .filter((s) => s.is_active)
      .map((s) => ({ s, when: nextRun(s.post_time) }))
      .sort((a, b) => a.when.getTime() - b.when.getTime())
      .slice(0, 3);
  }, [all]);

  function openAdd() {
    setEditing(null);
    setFormOpen(true);
  }
  function openEdit(s: Schedule) {
    setEditing(s);
    setFormOpen(true);
  }

  const filters: { value: StatusFilter; label: string }[] = [
    { value: "all", label: "All" },
    { value: "active", label: "Active" },
    { value: "paused", label: "Paused" },
  ];

  return (
    <div className="mx-auto max-w-4xl">
      <div className="mb-6 flex items-center justify-between">
        <div>
          <h1 className="text-xl font-semibold tracking-tight">Schedule</h1>
          <p className="text-sm text-muted-foreground">
            Recurring daily posts to your connected accounts.
          </p>
        </div>
        <Button className="gap-2" onClick={openAdd}>
          <Plus className="size-4" /> New schedule
        </Button>
      </div>

      {isLoading ? (
        <div className="space-y-3">
          {Array.from({ length: 3 }).map((_, i) => (
            <Skeleton key={i} className="h-20 w-full rounded-xl" />
          ))}
        </div>
      ) : isError ? (
        <Card className="p-8 text-center text-sm text-muted-foreground">
          Couldn&apos;t load your schedules. Please refresh.
        </Card>
      ) : all.length === 0 ? (
        <Card className="flex flex-col items-center gap-4 p-12 text-center">
          <span className="flex size-12 items-center justify-center rounded-full bg-accent-soft text-primary">
            <CalendarClock className="size-6" />
          </span>
          <div className="space-y-1">
            <p className="font-medium">No schedules yet</p>
            <p className="text-sm text-muted-foreground">
              Create a recurring schedule to post content automatically each day.
            </p>
          </div>
          <Button className="gap-2" onClick={openAdd}>
            <Plus className="size-4" /> New schedule
          </Button>
        </Card>
      ) : (
        <div className="space-y-6">
          {/* Upcoming */}
          {upcoming.length > 0 && (
            <Card className="gap-3 p-4">
              <Label>Upcoming</Label>
              <div className="space-y-2">
                {upcoming.map(({ s, when }) => (
                  <div
                    key={s.id}
                    className="flex items-center justify-between rounded-lg bg-muted/40 px-3 py-2"
                  >
                    <span className="min-w-0 flex-1 truncate text-sm">
                      {s.prompt?.title ?? `Prompt #${s.prompt_id}`}
                    </span>
                    <span className="ml-3 text-xs font-medium text-primary">
                      {formatNextRun(when)}
                    </span>
                  </div>
                ))}
              </div>
            </Card>
          )}

          {/* Filters */}
          <div className="flex gap-2">
            {filters.map((f) => (
              <Button
                key={f.value}
                variant={statusFilter === f.value ? "default" : "outline"}
                size="sm"
                onClick={() => setStatusFilter(f.value)}
              >
                {f.label}
              </Button>
            ))}
          </div>

          {/* List */}
          {filtered.length === 0 ? (
            <Card className="p-8 text-center text-sm text-muted-foreground">
              No {statusFilter} schedules.
            </Card>
          ) : (
            <div className="space-y-3">
              {filtered.map((s) => (
                <ScheduleRow
                  key={s.id}
                  schedule={s}
                  onEdit={() => openEdit(s)}
                  onDelete={() => setDeleting(s)}
                />
              ))}
            </div>
          )}
        </div>
      )}

      <ScheduleFormDialog
        open={formOpen}
        onOpenChange={setFormOpen}
        schedule={editing}
      />
      <DeleteScheduleDialog
        schedule={deleting}
        onOpenChange={(open) => {
          if (!open) setDeleting(null);
        }}
      />

      {!isLoading && !isError && all.length > 0 && (
        <p className="mt-6 text-center text-xs text-muted-foreground">
          Need content to schedule?{" "}
          <Link href="/studio" className="text-primary hover:underline">
            Open the AI Studio
          </Link>
          .
        </p>
      )}
    </div>
  );
}
