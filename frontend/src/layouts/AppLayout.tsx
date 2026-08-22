import { useState } from "react";
import { NavLink, Outlet, useNavigate } from "react-router-dom";
import {
  Bookmark,
  Gamepad2,
  LayoutDashboard,
  LogIn,
  Search,
  Settings,
} from "lucide-react";
import { Toaster } from "react-hot-toast";
import { AlertsBell } from "../components/AlertsBell";
import { useAuthStore } from "../stores/useAuthStore";
import { loginUrl } from "../utils/format";

const NAV_ITEMS = [
  { to: "/", label: "Dashboard", icon: LayoutDashboard, end: true },
  { to: "/browse", label: "Browse", icon: Search, end: false },
  { to: "/wishlist", label: "Wishlist", icon: Bookmark, end: false },
  { to: "/settings", label: "Settings", icon: Settings, end: false },
];

export function AppLayout() {
  const navigate = useNavigate();
  const user = useAuthStore((state) => state.user);
  const token = useAuthStore((state) => state.token);
  const isGuest = useAuthStore((state) => state.isGuest);
  const [search, setSearch] = useState("");

  const submitSearch = (event: React.FormEvent) => {
    event.preventDefault();
    void navigate(`/browse?search=${encodeURIComponent(search)}`);
  };

  return (
    <div className="flex min-h-screen">
      <Toaster
        position="bottom-right"
        toastOptions={{
          style: { background: "#1e293b", color: "#e2e8f0" },
        }}
      />
      <aside className="flex w-56 shrink-0 flex-col border-r border-slate-800 bg-slate-950 p-4">
        <NavLink to="/" className="mb-6 flex items-center gap-2 px-2">
          <span className="rounded-lg bg-violet-600 p-1.5">
            <Gamepad2 size={18} className="text-white" />
          </span>
          <span className="text-lg font-bold text-white">GameTrackr</span>
        </NavLink>
        <nav className="flex flex-col gap-1">
          {NAV_ITEMS.map((item) => (
            <NavLink
              key={item.to}
              to={item.to}
              end={item.end}
              className={({ isActive }) =>
                `flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors ${
                  isActive
                    ? "bg-violet-600/20 text-violet-300"
                    : "text-slate-400 hover:bg-slate-900 hover:text-slate-200"
                }`
              }
            >
              <item.icon size={16} />
              {item.label}
            </NavLink>
          ))}
        </nav>
        <p className="mt-auto px-3 text-xs text-slate-600">
          Currency: AUD (A$)
        </p>
      </aside>

      <div className="flex min-w-0 flex-1 flex-col">
        <header className="flex items-center gap-4 border-b border-slate-800 bg-slate-950/80 px-6 py-3">
          <form onSubmit={submitSearch} className="max-w-md flex-1">
            <div className="flex items-center gap-2 rounded-lg border border-slate-800 bg-slate-900 px-3 py-1.5">
              <Search size={14} className="text-slate-500" />
              <input
                value={search}
                onChange={(event) => setSearch(event.target.value)}
                placeholder="Search games, developers, publishers…"
                className="w-full bg-transparent text-sm text-slate-200 outline-none placeholder:text-slate-600"
              />
            </div>
          </form>
          <div className="ml-auto flex items-center gap-2">
            <AlertsBell />
            {token ? (
              <span className="rounded-lg bg-slate-900 px-3 py-1.5 text-sm text-slate-300">
                {user?.email ?? "Signed in"}
              </span>
            ) : (
              <span className="flex items-center gap-2">
                {isGuest ? <span className="text-sm text-slate-400">Browsing as guest</span> : null}
                <a
                  href={loginUrl()}
                  className="flex items-center gap-1.5 rounded-lg bg-violet-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-violet-500"
                >
                  <LogIn size={14} />
                  Sign in
                </a>
              </span>
            )}
          </div>
        </header>
        <main className="flex-1 overflow-x-hidden p-6">
          <Outlet />
        </main>
      </div>
    </div>
  );
}
