import {
  Sparkles,
  FileText,
  Library,
  Send,
  CalendarClock,
  LayoutDashboard,
  BarChart3,
  Activity,
  Share2,
  type LucideIcon,
} from "lucide-react";

export type NavItem = {
  label: string;
  href: string;
  icon: LucideIcon;
  /** Endpoints/pages not built yet are shown disabled. */
  enabled?: boolean;
};

export type NavSection = {
  heading: string;
  items: NavItem[];
};

// Ordered around the content journey: create first, distribute next,
// measure last. AI Studio is the centerpiece and sits at the top.
export const navSections: NavSection[] = [
  {
    heading: "Create",
    items: [
      { label: "AI Studio", href: "/studio", icon: Sparkles, enabled: true },
      { label: "Content", href: "/content", icon: Library, enabled: true },
      { label: "Prompts", href: "/prompts", icon: FileText, enabled: true },
    ],
  },
  {
    heading: "Distribute",
    items: [
      { label: "Publish", href: "/publish", icon: Send, enabled: true },
      { label: "Schedule", href: "/schedule", icon: CalendarClock, enabled: true },
      { label: "Accounts", href: "/accounts", icon: Share2, enabled: true },
    ],
  },
  {
    heading: "Measure",
    items: [
      { label: "Dashboard", href: "/dashboard", icon: LayoutDashboard, enabled: true },
      { label: "Activity", href: "/activity", icon: Activity, enabled: true },
      { label: "Analytics", href: "/analytics/content", icon: BarChart3, enabled: true },
    ],
  },
];
