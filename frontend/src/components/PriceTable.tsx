import { ExternalLink } from "lucide-react";
import type { GameDetail } from "../types";

const STORE_NAMES: Record<string, string> = {
  steam: "Steam",
  gmg: "Green Man Gaming",
  fanatical: "Fanatical",
  psn: "PlayStation Store",
  xbox: "Xbox Store",
  eshop: "Nintendo eShop",
  itad: "IsThereAnyDeal",
};

export function PriceTable({ game }: { game: GameDetail }) {
  if (game.prices.length === 0) {
    return (
      <p className="rounded-lg border border-slate-800 bg-slate-900/60 p-4 text-sm text-slate-400">
        No prices tracked yet
        {game.status === "upcoming" ? " — game not released." : "."}
      </p>
    );
  }

  const bestCents = Math.min(...game.prices.map((price) => price.price_cents));
  const storeUrl = (store: string) =>
    game.stores.find((s) => s.store === store)?.url ?? null;

  return (
    <div className="overflow-hidden rounded-xl border border-slate-800">
      <table className="w-full text-sm">
        <thead className="bg-slate-900 text-left text-xs uppercase tracking-wide text-slate-500">
          <tr>
            <th className="px-4 py-2.5">Store</th>
            <th className="px-4 py-2.5">Price</th>
            <th className="px-4 py-2.5 text-right">Checked</th>
          </tr>
        </thead>
        <tbody>
          {game.prices.map((price) => {
            const isBest = price.price_cents === bestCents;
            const url = storeUrl(price.store);
            return (
              <tr
                key={price.store}
                className="border-t border-slate-800 bg-slate-900/40"
              >
                <td className="px-4 py-2.5 text-slate-200">
                  <span className="flex items-center gap-1.5">
                    {STORE_NAMES[price.store] ?? price.store}
                    {url ? (
                      <a
                        href={url}
                        target="_blank"
                        rel="noreferrer"
                        className="text-slate-500 hover:text-slate-300"
                      >
                        <ExternalLink size={12} />
                      </a>
                    ) : null}
                  </span>
                </td>
                <td className="px-4 py-2.5">
                  <span
                    className={
                      isBest ? "font-bold text-emerald-400" : "text-slate-300"
                    }
                  >
                    {price.formatted}
                  </span>
                  {isBest ? (
                    <span className="ml-2 rounded bg-emerald-950 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-400">
                      BEST
                    </span>
                  ) : null}
                  {price.on_sale ? (
                    <span className="ml-2 rounded bg-rose-950 px-1.5 py-0.5 text-[10px] font-semibold text-rose-400">
                      SALE
                    </span>
                  ) : null}
                </td>
                <td className="px-4 py-2.5 text-right text-xs text-slate-500">
                  {new Date(price.checked_at).toLocaleDateString()}
                </td>
              </tr>
            );
          })}
        </tbody>
      </table>
      {game.historical_low ? (
        <p className="border-t border-slate-800 bg-slate-900 px-4 py-2 text-xs text-slate-400">
          Historical low:{" "}
          <span className="font-semibold text-slate-200">
            {game.historical_low.formatted}
          </span>
        </p>
      ) : null}
    </div>
  );
}
