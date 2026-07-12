import { useEffect } from "react";
import { Link } from "react-router-dom";
import { Bookmark, Trash2 } from "lucide-react";
import { EmptyState } from "../components/EmptyState";
import { PlatformBadges } from "../components/PlatformBadges";
import { WISHLIST_STATUS_LABELS } from "../components/StatusPill";
import { useAuthStore } from "../stores/useAuthStore";
import { selectEntries, useWishlistStore } from "../stores/useWishlistStore";
import { formatCents, parsePriceInput } from "../utils/format";
import type { WishlistStatus } from "../types";

export function WishlistPage() {
  const token = useAuthStore((state) => state.token);
  const entries = useWishlistStore(selectEntries);
  const load = useWishlistStore((state) => state.load);
  const update = useWishlistStore((state) => state.update);
  const remove = useWishlistStore((state) => state.remove);

  useEffect(() => {
    void load();
  }, [token, load]);

  return (
    <div>
      <h1 className="text-2xl font-bold text-white">My Wishlist</h1>
      <p className="text-sm text-slate-500">
        {token
          ? `${entries.length} games tracked`
          : `${entries.length} games tracked locally — sign in to sync across devices`}
      </p>

      {entries.length === 0 ? (
        <div className="mt-8">
          <EmptyState
            icon={Bookmark}
            title="Your wishlist is empty"
            hint="Browse games and hit the bookmark icon to start tracking."
          />
        </div>
      ) : (
        <div className="mt-6 overflow-x-auto rounded-xl border border-slate-800">
          <table className="w-full min-w-[720px] text-sm">
            <thead className="bg-slate-900 text-left text-xs uppercase tracking-wide text-slate-500">
              <tr>
                <th className="px-4 py-2.5">Game</th>
                <th className="px-4 py-2.5">Release</th>
                <th className="px-4 py-2.5">Status</th>
                <th className="px-4 py-2.5">Target Price</th>
                <th className="px-4 py-2.5">Best Price</th>
                <th className="px-4 py-2.5" />
              </tr>
            </thead>
            <tbody>
              {entries.map((entry) => (
                <tr
                  key={entry.game.id}
                  className="border-t border-slate-800 bg-slate-900/40"
                >
                  <td className="px-4 py-3">
                    <Link
                      to={`/games/${entry.game.id}`}
                      className="font-medium text-slate-100 hover:text-white"
                    >
                      {entry.game.title}
                    </Link>
                    <div className="mt-1">
                      <PlatformBadges platforms={entry.game.platforms} />
                    </div>
                  </td>
                  <td className="px-4 py-3 text-slate-400">
                    {entry.game.release_date_display}
                  </td>
                  <td className="px-4 py-3">
                    <select
                      value={entry.status}
                      onChange={(event) =>
                        void update(entry.game.id, {
                          status: event.target.value as WishlistStatus,
                        })
                      }
                      className="rounded-lg border border-slate-700 bg-slate-900 px-2 py-1 text-xs text-slate-200"
                    >
                      {Object.entries(WISHLIST_STATUS_LABELS).map(
                        ([value, label]) => (
                          <option key={value} value={value}>
                            {label}
                          </option>
                        ),
                      )}
                    </select>
                  </td>
                  <td className="px-4 py-3">
                    <input
                      defaultValue={
                        entry.targetPriceCents
                          ? (entry.targetPriceCents / 100).toFixed(2)
                          : ""
                      }
                      placeholder="—"
                      onBlur={(event) =>
                        void update(entry.game.id, {
                          targetPriceCents: parsePriceInput(event.target.value),
                        })
                      }
                      className="w-24 rounded-lg border border-slate-700 bg-slate-900 px-2 py-1 text-xs text-slate-200"
                    />
                  </td>
                  <td className="px-4 py-3">
                    {entry.game.best_price ? (
                      <span className="font-semibold text-emerald-400">
                        {entry.game.best_price.formatted}
                      </span>
                    ) : (
                      <span className="text-slate-600">—</span>
                    )}
                    {entry.targetPriceCents &&
                    entry.game.best_price &&
                    entry.game.best_price.price_cents <=
                      entry.targetPriceCents ? (
                      <span className="ml-2 rounded bg-emerald-950 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-400">
                        UNDER {formatCents(entry.targetPriceCents)}
                      </span>
                    ) : null}
                  </td>
                  <td className="px-4 py-3 text-right">
                    <button
                      type="button"
                      onClick={() => void remove(entry.game.id)}
                      title="Remove from wishlist"
                      className="rounded-lg p-1.5 text-slate-500 hover:text-rose-400"
                    >
                      <Trash2 size={16} />
                    </button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </div>
  );
}
