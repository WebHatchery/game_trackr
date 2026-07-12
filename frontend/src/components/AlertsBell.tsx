import { useEffect, useRef, useState } from "react";
import { Bell } from "lucide-react";
import { fetchAlerts, markAlertSeen } from "../api/alerts";
import { useAuthStore } from "../stores/useAuthStore";
import type { AlertItem } from "../types";

const TYPE_LABELS: Record<AlertItem["type"], string> = {
  price_target: "Price target hit",
  released: "Now available",
  date_changed: "Release date changed",
};

export function AlertsBell() {
  const token = useAuthStore((state) => state.token);
  const [alerts, setAlerts] = useState<AlertItem[]>([]);
  const [unseen, setUnseen] = useState(0);
  const [open, setOpen] = useState(false);
  const containerRef = useRef<HTMLDivElement>(null);

  useEffect(() => {
    if (!token) {
      setAlerts([]);
      setUnseen(0);
      return;
    }
    fetchAlerts()
      .then((data) => {
        setAlerts(data.items);
        setUnseen(data.unseen);
      })
      .catch(() => {
        // Alerts are non-critical; a 401 here must not disturb the session.
      });
  }, [token]);

  useEffect(() => {
    const onClickOutside = (event: MouseEvent) => {
      if (
        containerRef.current &&
        !containerRef.current.contains(event.target as Node)
      ) {
        setOpen(false);
      }
    };
    document.addEventListener("mousedown", onClickOutside);
    return () => document.removeEventListener("mousedown", onClickOutside);
  }, []);

  const onAlertClick = (alert: AlertItem) => {
    if (alert.seen_at === null) {
      void markAlertSeen(alert.id).then(() => {
        setAlerts((current) =>
          current.map((item) =>
            item.id === alert.id
              ? { ...item, seen_at: new Date().toISOString() }
              : item,
          ),
        );
        setUnseen((count) => Math.max(0, count - 1));
      });
    }
  };

  if (!token) {
    return null;
  }

  return (
    <div ref={containerRef} className="relative">
      <button
        type="button"
        onClick={() => setOpen((value) => !value)}
        className="relative rounded-lg p-2 text-slate-400 hover:bg-slate-800 hover:text-slate-200"
        title="Alerts"
      >
        <Bell size={18} />
        {unseen > 0 ? (
          <span className="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-violet-500 px-1 text-[10px] font-bold text-white">
            {unseen}
          </span>
        ) : null}
      </button>
      {open ? (
        <div className="absolute right-0 z-20 mt-2 w-80 rounded-xl border border-slate-700 bg-slate-900 shadow-xl">
          <p className="border-b border-slate-800 px-4 py-2.5 text-xs font-semibold uppercase tracking-wide text-slate-500">
            Alerts
          </p>
          {alerts.length === 0 ? (
            <p className="px-4 py-6 text-center text-sm text-slate-500">
              No alerts yet.
            </p>
          ) : (
            <ul className="max-h-80 overflow-y-auto">
              {alerts.map((alert) => (
                <li key={alert.id}>
                  <button
                    type="button"
                    onClick={() => onAlertClick(alert)}
                    className={`w-full px-4 py-2.5 text-left hover:bg-slate-800/60 ${
                      alert.seen_at === null ? "bg-slate-800/40" : ""
                    }`}
                  >
                    <p className="text-sm font-medium text-slate-200">
                      {alert.game_title}
                    </p>
                    <p className="text-xs text-slate-400">
                      {TYPE_LABELS[alert.type]} ·{" "}
                      {new Date(alert.triggered_at).toLocaleDateString()}
                    </p>
                  </button>
                </li>
              ))}
            </ul>
          )}
        </div>
      ) : null}
    </div>
  );
}
