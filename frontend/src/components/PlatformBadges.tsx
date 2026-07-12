import type { Platform } from "../types";

export function PlatformBadges({ platforms }: { platforms: Platform[] }) {
  if (platforms.length === 0) {
    return null;
  }

  return (
    <div className="flex flex-wrap gap-1">
      {platforms.map((platform) => (
        <span
          key={platform.slug}
          title={platform.name}
          className="rounded bg-slate-800 px-1.5 py-0.5 text-[10px] font-semibold tracking-wide text-slate-300"
        >
          {platform.label}
        </span>
      ))}
    </div>
  );
}
