import { create } from "zustand";
import { persist } from "zustand/middleware";
import toast from "react-hot-toast";
import {
  addWishlistItem,
  fetchWishlist,
  removeWishlistItem,
  updateWishlistItem,
  type WishlistPayload,
} from "../api/wishlist";
import { useAuthStore } from "./useAuthStore";
import type { GameSummary, ServerWishlistItem, WishlistStatus } from "../types";

export interface WishlistEntry {
  game: GameSummary;
  status: WishlistStatus;
  targetPriceCents: number | null;
  notes: string | null;
  addedAt: string;
}

interface WishlistState {
  /** Guest wishlist, persisted locally; merged to the server on first authed load. */
  guestItems: WishlistEntry[];
  /** Server wishlist for the signed-in user; null until loaded. */
  serverItems: WishlistEntry[] | null;
  loading: boolean;
  load: () => Promise<void>;
  add: (
    game: GameSummary,
    opts?: Partial<Omit<WishlistEntry, "game" | "addedAt">>,
  ) => Promise<void>;
  update: (
    gameId: number,
    opts: Partial<Omit<WishlistEntry, "game" | "addedAt">>,
  ) => Promise<void>;
  remove: (gameId: number) => Promise<void>;
}

const isAuthed = (): boolean => Boolean(useAuthStore.getState().token);

const fromServer = (item: ServerWishlistItem): WishlistEntry => ({
  game: item.game,
  status: item.wishlist_status,
  targetPriceCents: item.target_price?.price_cents ?? null,
  notes: item.notes,
  addedAt: item.added_at,
});

const toPayload = (
  entry: Partial<Omit<WishlistEntry, "game" | "addedAt">>,
): WishlistPayload => ({
  ...(entry.status !== undefined ? { status: entry.status } : {}),
  ...(entry.targetPriceCents !== undefined
    ? { target_price_cents: entry.targetPriceCents }
    : {}),
  ...(entry.notes !== undefined ? { notes: entry.notes } : {}),
});

const useWishlistStore = create<WishlistState>()(
  persist(
    (set, get) => ({
      guestItems: [],
      serverItems: null,
      loading: false,

      load: async () => {
        if (!isAuthed()) {
          return;
        }
        set({ loading: true });
        try {
          // Merge any guest items into the account, then treat the server as truth.
          const guests = get().guestItems;
          for (const entry of guests) {
            try {
              await addWishlistItem(entry.game.id, {
                status: entry.status,
                target_price_cents: entry.targetPriceCents,
                notes: entry.notes,
              });
            } catch {
              // 409 (already on wishlist) and transient errors are non-fatal here.
            }
          }
          const items = await fetchWishlist();
          set({ serverItems: items.map(fromServer), guestItems: [] });
        } finally {
          set({ loading: false });
        }
      },

      add: async (game, opts = {}) => {
        const entry: WishlistEntry = {
          game,
          status: opts.status ?? "interested",
          targetPriceCents: opts.targetPriceCents ?? null,
          notes: opts.notes ?? null,
          addedAt: new Date().toISOString(),
        };
        if (!isAuthed()) {
          set((state) => ({
            guestItems: state.guestItems.some(
              (item) => item.game.id === game.id,
            )
              ? state.guestItems
              : [entry, ...state.guestItems],
          }));
          return;
        }
        try {
          await addWishlistItem(game.id, toPayload(entry));
          set({ serverItems: (await fetchWishlist()).map(fromServer) });
        } catch {
          toast.error("Could not add to your wishlist.");
        }
      },

      update: async (gameId, opts) => {
        if (!isAuthed()) {
          set((state) => ({
            guestItems: state.guestItems.map((item) =>
              item.game.id === gameId ? { ...item, ...opts } : item,
            ),
          }));
          return;
        }
        try {
          await updateWishlistItem(gameId, toPayload(opts));
          set({ serverItems: (await fetchWishlist()).map(fromServer) });
        } catch {
          toast.error("Could not update your wishlist.");
        }
      },

      remove: async (gameId) => {
        if (!isAuthed()) {
          set((state) => ({
            guestItems: state.guestItems.filter(
              (item) => item.game.id !== gameId,
            ),
          }));
          return;
        }
        try {
          await removeWishlistItem(gameId);
          set({ serverItems: (await fetchWishlist()).map(fromServer) });
        } catch {
          toast.error("Could not remove from your wishlist.");
        }
      },
    }),
    {
      name: "game-trackr-wishlist-guest",
      partialize: (state) => ({ guestItems: state.guestItems }),
    },
  ),
);

export const selectEntries = (state: WishlistState): WishlistEntry[] =>
  state.serverItems ?? state.guestItems;

export const selectHas =
  (gameId: number) =>
  (state: WishlistState): boolean =>
    selectEntries(state).some((entry) => entry.game.id === gameId);

export { useWishlistStore };
