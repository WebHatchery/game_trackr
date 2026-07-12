import { useEffect, useState } from "react";
import { Link } from "react-router-dom";
import {
  CalendarClock,
  CalendarDays,
  CheckCircle2,
  Gamepad2,
  Tag,
  TriangleAlert,
} from "lucide-react";
import { fetchDashboard } from "../api/releases";
import { DashboardSkeleton } from "../components/Skeleton";
import { EmptyState } from "../components/EmptyState";
import { GameCard } from "../components/GameCard";
import { StatCard } from "../components/StatCard";
import { useAuthStore } from "../stores/useAuthStore";
import type { DashboardData } from "../types";

function Section({
  title,
  children,
}: {
  title: string;
  children: React.ReactNode;
}) {
  return (
    <section className="mt-8">
      <h2 className="mb-3 text-lg font-bold text-slate-100">{title}</h2>
      {children}
    </section>
  );
}

function CardStrip({ games }: { games: DashboardData["coming_week"] }) {
  if (games.length === 0) {
    return <EmptyState icon={Gamepad2} title="Nothing here yet" />;
  }
  return (
    <div className="flex gap-4 overflow-x-auto pb-2">
      {games.map((game) => (
        <GameCard key={game.id} game={game} />
      ))}
    </div>
  );
}

export function DashboardPage() {
  const token = useAuthStore((state) => state.token);
  const [data, setData] = useState<DashboardData | null>(null);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    fetchDashboard()
      .then(setData)
      .catch(() =>
        setError("Could not load the dashboard. Is the API reachable?"),
      );
  }, [token]);

  if (error) {
    return (
      <p className="rounded-lg border border-rose-900 bg-rose-950/40 p-4 text-rose-300">
        {error}
      </p>
    );
  }

  if (!data) {
    return <DashboardSkeleton />;
  }

  return (
    <div>
      <h1 className="text-2xl font-bold text-white">Dashboard</h1>
      <p className="text-sm text-slate-500">
        Your personal game release &amp; price tracker
        {data.scope === "wishlist" ? " — showing your wishlist" : ""}
      </p>

      <div className="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard
          icon={CalendarDays}
          label="Coming This Week"
          value={data.counts.coming_week}
          sublabel="games releasing"
          accent="bg-violet-950 text-violet-400"
        />
        <StatCard
          icon={CalendarClock}
          label="This Month"
          value={data.counts.coming_month}
          sublabel="upcoming releases"
          accent="bg-sky-950 text-sky-400"
        />
        <StatCard
          icon={CheckCircle2}
          label="Just Released"
          value={data.counts.just_released}
          sublabel="newly available"
          accent="bg-emerald-950 text-emerald-400"
        />
        <StatCard
          icon={TriangleAlert}
          label="Date Changed"
          value={data.counts.date_changed}
          sublabel="delays &amp; updates"
          accent="bg-amber-950 text-amber-400"
        />
      </div>

      <Section title="Coming This Week">
        <CardStrip games={data.coming_week} />
      </Section>

      <Section title="This Month">
        <CardStrip games={data.coming_month} />
      </Section>

      <Section title="Just Released">
        <CardStrip games={data.just_released} />
      </Section>

      <Section title="Price Drops">
        {data.deals.length === 0 ? (
          <EmptyState icon={Tag} title="No current deals" />
        ) : (
          <ul className="flex flex-col gap-2">
            {data.deals.map((deal) => (
              <li key={deal.game.id}>
                <Link
                  to={`/games/${deal.game.id}`}
                  className="flex items-center justify-between rounded-xl border border-slate-800 bg-slate-900/60 px-4 py-3 hover:border-slate-600"
                >
                  <span className="font-medium text-slate-200">
                    {deal.game.title}
                  </span>
                  <span className="flex items-center gap-2 text-sm">
                    <span className="rounded bg-rose-950 px-1.5 py-0.5 text-xs font-bold text-rose-400">
                      -{deal.cut_percent}%
                    </span>
                    <span className="text-slate-500 line-through">
                      {deal.regular_price_formatted}
                    </span>
                    <span className="font-bold text-emerald-400">
                      {deal.price_formatted}
                    </span>
                  </span>
                </Link>
              </li>
            ))}
          </ul>
        )}
      </Section>

      <Section title="Date Changed">
        {data.date_changed.length === 0 ? (
          <EmptyState icon={TriangleAlert} title="No recent date changes" />
        ) : (
          <ul className="flex flex-col gap-2">
            {data.date_changed.map((change) => (
              <li key={`${change.game.id}-${change.detected_at}`}>
                <Link
                  to={`/games/${change.game.id}`}
                  className="flex items-center justify-between rounded-xl border border-slate-800 bg-slate-900/60 px-4 py-3 hover:border-slate-600"
                >
                  <span className="font-medium text-slate-200">
                    {change.game.title}
                  </span>
                  <span className="text-sm text-slate-400">
                    <span className="text-slate-500 line-through">
                      {change.old_date_display}
                    </span>
                    {" → "}
                    <span className="font-semibold text-amber-300">
                      {change.new_date_display}
                    </span>
                  </span>
                </Link>
              </li>
            ))}
          </ul>
        )}
      </Section>
    </div>
  );
}
