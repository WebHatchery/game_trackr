import type { WishlistStatus } from "../types";

const LABELS: Record<WishlistStatus, string> = {
  interested: "Interested",
  day_one: "Buying Day One",
  waiting_for_sale: "Waiting for Sale",
};

const STYLES: Record<WishlistStatus, string> = {
  interested: "bg-sky-950 text-sky-300 border-sky-800",
  day_one: "bg-violet-950 text-violet-300 border-violet-800",
  waiting_for_sale: "bg-amber-950 text-amber-300 border-amber-800",
};

export function StatusPill({ status }: { status: WishlistStatus }) {
  return (
    <span
      className={`rounded-full border px-2.5 py-0.5 text-xs font-medium ${STYLES[status]}`}
    >
      {LABELS[status]}
    </span>
  );
}

export const WISHLIST_STATUS_LABELS = LABELS;
