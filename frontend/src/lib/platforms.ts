import { Briefcase, Camera, Users, type LucideIcon } from "lucide-react";

/**
 * The platforms the backend actually supports. Twitter/X was dropped
 * from the social_accounts platform enum, so it is intentionally absent
 * here -- validation and the posting jobs only handle these three.
 */
export type Platform = "linkedin" | "facebook" | "instagram";

export type PlatformMeta = {
  value: Platform;
  label: string;
  icon: LucideIcon;
  /** Tailwind classes for the icon chip (brand-ish accent). */
  chipClass: string;
  /** Whether the platform requires an author URN (LinkedIn) or uses page_id. */
  needsAuthorUrn: boolean;
};

export const PLATFORMS: PlatformMeta[] = [
  {
    value: "linkedin",
    label: "LinkedIn",
    // lucide-react dropped brand glyphs in this version; use a neutral icon.
    icon: Briefcase,
    chipClass: "bg-[#0A66C2]/10 text-[#0A66C2]",
    needsAuthorUrn: true,
  },
  {
    value: "facebook",
    label: "Facebook",
    icon: Users,
    chipClass: "bg-[#1877F2]/10 text-[#1877F2]",
    needsAuthorUrn: false,
  },
  {
    value: "instagram",
    label: "Instagram",
    icon: Camera,
    chipClass: "bg-[#E4405F]/10 text-[#E4405F]",
    needsAuthorUrn: false,
  },
];

const PLATFORM_MAP: Record<Platform, PlatformMeta> = PLATFORMS.reduce(
  (acc, p) => {
    acc[p.value] = p;
    return acc;
  },
  {} as Record<Platform, PlatformMeta>
);

/** Look up metadata for a platform string; falls back gracefully. */
export function platformMeta(platform: string): PlatformMeta | undefined {
  return PLATFORM_MAP[platform as Platform];
}
