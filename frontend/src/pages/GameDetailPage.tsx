import { useEffect, useState } from "react";
import { Link, useParams } from "react-router-dom";
import { ArrowLeft, CalendarDays } from "lucide-react";
import { fetchGameDetail } from "../api/games";
import { PlatformBadges } from "../components/PlatformBadges";
import { PriceTable } from "../components/PriceTable";
import { WishlistButton } from "../components/WishlistButton";
import { selectEntries, useWishlistStore } from "../stores/useWishlistStore";
import { WISHLIST_STATUS_LABELS } from "../components/StatusPill";
import { parsePriceInput } from "../utils/format";
import type { GameDetail, WishlistStatus } from "../types";

export function GameDetailPage() {
  const { id } = useParams();
  const [game, setGame] = useState<GameDetail | null>(null);
  const [error, setError] = useState<string | null>(null);

  const entries = useWishlistStore(selectEntries);
  const update = useWishlistStore((state) => state.update);
  const entry = game
    ? entries.find((item) => item.game.id === game.id)
    : undefined;

  useEffect(() => {
    const gameId = Number.parseInt(id ?? "", 10);
    if (Number.isNaN(gameId)) {
      setError("Invalid game id.");
      return;
    }
    fetchGameDetail(gameId)
      .then(setGame)
      .catch(() => setError("Game not found."));
  }, [id]);

  if (error) {
    return (
      <div>
        <p className="text-rose-300">{error}</p>
        <Link
          to="/browse"
          className="mt-2 inline-block text-sm text-violet-400 hover:underline"
        >
          Back to Browse
        </Link>
      </div>
    );
  }

  if (!game) {
    return <p className="text-slate-500">Loading game…</p>;
  }

  return (
    <div className="max-w-4xl">
      <Link
        to="/browse"
        className="flex items-center gap-1 text-sm text-slate-500 hover:text-slate-300"
      >
        <ArrowLeft size={14} /> Browse
      </Link>

      <div className="mt-4 flex flex-col gap-6 sm:flex-row">
        <div className="flex h-64 w-44 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-slate-800 bg-slate-800/80">
          {game.cover_url ? (
            <img
              src={game.cover_url}
              alt={game.title}
              className="h-full w-full object-cover"
            />
          ) : (
            <span className="px-3 text-center text-sm font-semibold text-slate-500">
              {game.title}
            </span>
          )}
        </div>
        <div className="min-w-0">
          <div className="flex items-start gap-2">
            <h1 className="text-2xl font-bold text-white">{game.title}</h1>
            <WishlistButton game={game} />
          </div>
          <p className="mt-1 text-sm text-slate-400">
            {[game.developer, game.publisher].filter(Boolean).join(" · ")}
          </p>
          <p className="mt-2 flex items-center gap-1.5 text-sm text-slate-300">
            <CalendarDays size={14} className="text-slate-500" />
            {game.release_date_display}
            <span
              className={`ml-2 rounded-full px-2 py-0.5 text-xs font-medium ${
                game.status === "released"
                  ? "bg-emerald-950 text-emerald-300"
                  : "bg-sky-950 text-sky-300"
              }`}
            >
              {game.status === "released" ? "Released" : "Upcoming"}
            </span>
          </p>
          <div className="mt-3">
            <PlatformBadges platforms={game.platforms} />
          </div>
          {game.genres.length > 0 ? (
            <p className="mt-2 text-xs text-slate-500">
              {game.genres.map((genre) => genre.name).join(" · ")}
            </p>
          ) : null}
          {game.summary ? (
            <p className="mt-3 text-sm text-slate-400">{game.summary}</p>
          ) : null}
        </div>
      </div>

      {entry ? (
        <div className="mt-6 flex flex-wrap items-center gap-3 rounded-xl border border-violet-900/60 bg-violet-950/20 px-4 py-3">
          <span className="text-sm font-medium text-violet-300">
            On your wishlist
          </span>
          <select
            value={entry.status}
            onChange={(event) =>
              void update(game.id, {
                status: event.target.value as WishlistStatus,
              })
            }
            className="rounded-lg border border-slate-700 bg-slate-900 px-2 py-1 text-xs text-slate-200"
          >
            {Object.entries(WISHLIST_STATUS_LABELS).map(([value, label]) => (
              <option key={value} value={value}>
                {label}
              </option>
            ))}
          </select>
          <label className="flex items-center gap-2 text-xs text-slate-400">
            Target price
            <input
              defaultValue={
                entry.targetPriceCents
                  ? (entry.targetPriceCents / 100).toFixed(2)
                  : ""
              }
              placeholder="e.g. 60"
              onBlur={(event) =>
                void update(game.id, {
                  targetPriceCents: parsePriceInput(event.target.value),
                })
              }
              className="w-24 rounded-lg border border-slate-700 bg-slate-900 px-2 py-1 text-xs text-slate-200"
            />
          </label>
          {entry.targetPriceCents &&
          game.best_price &&
          game.best_price.price_cents <= entry.targetPriceCents ? (
            <span className="rounded bg-emerald-950 px-2 py-0.5 text-xs font-semibold text-emerald-400">
              Target hit!
            </span>
          ) : null}
        </div>
      ) : null}

      <h2 className="mb-3 mt-8 text-lg font-bold text-slate-100">Prices</h2>
      <PriceTable game={game} />

      {game.date_changes.length > 0 ? (
        <>
          <h2 className="mb-3 mt-8 text-lg font-bold text-slate-100">
            Release Date History
          </h2>
          <ul className="flex flex-col gap-2">
            {game.date_changes.map((change) => (
              <li
                key={change.detected_at}
                className="rounded-xl border border-slate-800 bg-slate-900/60 px-4 py-3 text-sm text-slate-400"
              >
                Moved from{" "}
                <span className="text-slate-300">
                  {change.old_date ?? "TBA"}
                </span>{" "}
                to{" "}
                <span className="font-semibold text-amber-300">
                  {change.new_date ?? "TBA"}
                </span>
                <span className="ml-2 text-xs text-slate-600">
                  detected {new Date(change.detected_at).toLocaleDateString()}
                </span>
              </li>
            ))}
          </ul>
        </>
      ) : null}
    </div>
  );
}
