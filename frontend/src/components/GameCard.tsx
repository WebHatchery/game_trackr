import { Link } from "react-router-dom";
import { CalendarDays } from "lucide-react";
import { PlatformBadges } from "./PlatformBadges";
import { WishlistButton } from "./WishlistButton";
import type { GameSummary } from "../types";

export function GameCard({ game }: { game: GameSummary }) {
  return (
    <Link
      to={`/games/${game.id}`}
      className="group flex w-44 shrink-0 flex-col overflow-hidden rounded-xl border border-slate-800 bg-slate-900/60 transition-colors hover:border-slate-600"
    >
      <div className="relative flex h-56 items-center justify-center bg-slate-800/80">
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
        <span className="absolute bottom-2 left-2 flex items-center gap-1 rounded bg-black/70 px-1.5 py-0.5 text-[10px] font-semibold text-slate-200">
          <CalendarDays size={10} />
          {game.release_date_display}
        </span>
      </div>
      <div className="flex flex-1 flex-col gap-1.5 p-2.5">
        <div className="flex items-start justify-between gap-1">
          <p className="line-clamp-2 text-sm font-semibold text-slate-100 group-hover:text-white">
            {game.title}
          </p>
          <WishlistButton game={game} />
        </div>
        <PlatformBadges platforms={game.platforms} />
        {game.best_price ? (
          <p className="mt-auto text-sm font-bold text-emerald-400">
            {game.best_price.formatted}
          </p>
        ) : null}
      </div>
    </Link>
  );
}
