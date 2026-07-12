export function CardStripSkeleton() {
  return (
    <div className="flex gap-4 overflow-hidden pb-2">
      {Array.from({ length: 5 }, (_, index) => (
        <div
          key={index}
          className="h-72 w-44 shrink-0 animate-pulse rounded-xl border border-slate-800 bg-slate-900/60"
        />
      ))}
    </div>
  );
}

export function DashboardSkeleton() {
  return (
    <div>
      <div className="h-8 w-48 animate-pulse rounded bg-slate-900" />
      <div className="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        {Array.from({ length: 4 }, (_, index) => (
          <div
            key={index}
            className="h-24 animate-pulse rounded-xl border border-slate-800 bg-slate-900/60"
          />
        ))}
      </div>
      <div className="mt-10">
        <CardStripSkeleton />
      </div>
    </div>
  );
}
