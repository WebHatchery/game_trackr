import { LogIn } from "lucide-react";
import { useAuthStore } from "../stores/useAuthStore";
import { useSettingsStore } from "../stores/useSettingsStore";
import { loginUrl } from "../utils/format";

const PLATFORMS = [
  { slug: "pc", name: "PC" },
  { slug: "ps5", name: "PlayStation 5" },
  { slug: "xbox-series", name: "Xbox Series X|S" },
  { slug: "switch", name: "Nintendo Switch" },
  { slug: "switch-2", name: "Nintendo Switch 2" },
  { slug: "steam-deck", name: "Steam Deck" },
];

export function SettingsPage() {
  const user = useAuthStore((state) => state.user);
  const token = useAuthStore((state) => state.token);
  const isGuest = useAuthStore((state) => state.isGuest);
  const continueAsGuest = useAuthStore((state) => state.continueAsGuest);
  const ownedPlatforms = useSettingsStore((state) => state.ownedPlatforms);
  const togglePlatform = useSettingsStore((state) => state.togglePlatform);

  return (
    <div className="max-w-2xl">
      <h1 className="text-2xl font-bold text-white">Settings</h1>

      <section className="mt-6 rounded-xl border border-slate-800 bg-slate-900/60 p-5">
        <h2 className="font-semibold text-slate-100">Account</h2>
        {token ? (
          <p className="mt-2 text-sm text-slate-400">
            Signed in{user?.email ? ` as ${user.email}` : ""}. Your wishlist
            syncs to your account.
          </p>
        ) : (
          <div className="mt-2">
            <p className="text-sm text-slate-400">
              {isGuest ? "Browsing as guest — your wishlist is stored in this browser." : "Your wishlist is stored in this browser until you choose a guest session or sign in."} Sign
              in with your WebHatchery account to sync it.
            </p>
            {!isGuest ? (
              <button
                type="button"
                onClick={continueAsGuest}
                className="mt-3 mr-2 inline-flex items-center gap-1.5 rounded-lg border border-violet-500 px-3 py-1.5 text-sm font-medium text-violet-300 hover:bg-violet-600/20"
              >
                Continue as guest
              </button>
            ) : null}
            <a
              href={loginUrl()}
              className="mt-3 inline-flex items-center gap-1.5 rounded-lg bg-violet-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-violet-500"
            >
              <LogIn size={14} />
              Sign in
            </a>
          </div>
        )}
      </section>

      <section className="mt-4 rounded-xl border border-slate-800 bg-slate-900/60 p-5">
        <h2 className="font-semibold text-slate-100">Owned Platforms</h2>
        <p className="mt-1 text-sm text-slate-500">
          Browse filters default to platforms you own. Select none to see
          everything.
        </p>
        <div className="mt-3 flex flex-wrap gap-2">
          {PLATFORMS.map((platform) => {
            const owned = ownedPlatforms.includes(platform.slug);
            return (
              <button
                key={platform.slug}
                type="button"
                onClick={() => togglePlatform(platform.slug)}
                className={`rounded-lg border px-3 py-1.5 text-sm ${
                  owned
                    ? "border-violet-500 bg-violet-600/20 text-violet-300"
                    : "border-slate-800 bg-slate-900 text-slate-400 hover:text-slate-200"
                }`}
              >
                {platform.name}
              </button>
            );
          })}
        </div>
      </section>

      <section className="mt-4 rounded-xl border border-slate-800 bg-slate-900/60 p-5">
        <h2 className="font-semibold text-slate-100">Currency</h2>
        <p className="mt-2 text-sm text-slate-400">
          AUD (A$) — all prices are tracked in Australian dollars.
        </p>
      </section>
    </div>
  );
}
