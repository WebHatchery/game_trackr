import { useEffect, useState } from "react";
import { useSearchParams } from "react-router-dom";
import { SearchX } from "lucide-react";
import { fetchGames } from "../api/games";
import { CardStripSkeleton } from "../components/Skeleton";
import { EmptyState } from "../components/EmptyState";
import { GameCard } from "../components/GameCard";
import { useSettingsStore } from "../stores/useSettingsStore";
import type { GamesPage } from "../types";

const ALL_PLATFORMS = [
  { slug: "pc", label: "PC" },
  { slug: "ps5", label: "PS5" },
  { slug: "xbox-series", label: "Xbox Series X|S" },
  { slug: "switch", label: "Switch" },
  { slug: "switch-2", label: "Switch 2" },
  { slug: "steam-deck", label: "Steam Deck" },
];

const STATUS_TABS = [
  { value: "", label: "All" },
  { value: "upcoming", label: "Upcoming" },
  { value: "released", label: "Released" },
] as const;

export function BrowsePage() {
  const [params, setParams] = useSearchParams();
  const ownedPlatforms = useSettingsStore((state) => state.ownedPlatforms);
  const [page, setPage] = useState<GamesPage | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const search = params.get("search") ?? "";
  const platform = params.get("platform") ?? "";
  const status = params.get("status") ?? "";
  const pageNum = Number.parseInt(params.get("page") ?? "1", 10);

  useEffect(() => {
    setLoading(true);
    fetchGames({
      search: search || undefined,
      platform: platform || undefined,
      status:
        status === "upcoming" || status === "released" ? status : undefined,
      page: pageNum,
    })
      .then((result) => {
        setError(null);
        setPage(result);
      })
      .catch(() => setError("Could not load games. Is the API reachable?"))
      .finally(() => setLoading(false));
  }, [search, platform, status, pageNum]);

  const setParam = (key: string, value: string) => {
    const next = new URLSearchParams(params);
    if (value === "") {
      next.delete(key);
    } else {
      next.set(key, value);
    }
    next.delete("page");
    setParams(next);
  };

  const platformChips = ownedPlatforms.length
    ? ALL_PLATFORMS.filter((entry) => ownedPlatforms.includes(entry.slug))
    : ALL_PLATFORMS;
  const totalPages = page
    ? Math.max(1, Math.ceil(page.total / page.per_page))
    : 1;

  return (
    <div>
      <h1 className="text-2xl font-bold text-white">Browse</h1>
      <p className="text-sm text-slate-500">
        {search ? `Results for “${search}”` : "Explore tracked games"}
      </p>

      <div className="mt-4 flex flex-wrap items-center gap-2">
        {STATUS_TABS.map((tab) => (
          <button
            key={tab.value}
            type="button"
            onClick={() => setParam("status", tab.value)}
            className={`rounded-lg px-3 py-1.5 text-sm font-medium ${
              status === tab.value
                ? "bg-violet-600 text-white"
                : "bg-slate-900 text-slate-400 hover:text-slate-200"
            }`}
          >
            {tab.label}
          </button>
        ))}
        <span className="mx-2 h-5 w-px bg-slate-800" />
        {platformChips.map((entry) => (
          <button
            key={entry.slug}
            type="button"
            onClick={() =>
              setParam("platform", platform === entry.slug ? "" : entry.slug)
            }
            className={`rounded-lg border px-3 py-1.5 text-sm ${
              platform === entry.slug
                ? "border-violet-500 bg-violet-600/20 text-violet-300"
                : "border-slate-800 bg-slate-900 text-slate-400 hover:text-slate-200"
            }`}
          >
            {entry.label}
          </button>
        ))}
      </div>

      {loading ? (
        <div className="mt-8">
          <CardStripSkeleton />
        </div>
      ) : error ? (
        <p className="mt-8 rounded-lg border border-rose-900 bg-rose-950/40 p-4 text-rose-300">
          {error}
        </p>
      ) : !page || page.items.length === 0 ? (
        <div className="mt-8">
          <EmptyState
            icon={SearchX}
            title="No games match"
            hint="Try a different search or filter."
          />
        </div>
      ) : (
        <>
          <div className="mt-6 flex flex-wrap gap-4">
            {page.items.map((game) => (
              <GameCard key={game.id} game={game} />
            ))}
          </div>
          {totalPages > 1 ? (
            <div className="mt-6 flex items-center gap-3 text-sm">
              <button
                type="button"
                disabled={pageNum <= 1}
                onClick={() => setParam("page", String(pageNum - 1))}
                className="rounded-lg bg-slate-900 px-3 py-1.5 text-slate-300 disabled:opacity-40"
              >
                Previous
              </button>
              <span className="text-slate-500">
                Page {pageNum} of {totalPages}
              </span>
              <button
                type="button"
                disabled={pageNum >= totalPages}
                onClick={() => setParam("page", String(pageNum + 1))}
                className="rounded-lg bg-slate-900 px-3 py-1.5 text-slate-300 disabled:opacity-40"
              >
                Next
              </button>
            </div>
          ) : null}
        </>
      )}
    </div>
  );
}
