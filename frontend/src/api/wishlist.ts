import api from "./client";
import type { ServerWishlistItem, WishlistStatus } from "../types";

export interface WishlistPayload {
  status?: WishlistStatus;
  target_price_cents?: number | null;
  notes?: string | null;
}

export const fetchWishlist = async (): Promise<ServerWishlistItem[]> => {
  const response = await api.get<{ data: { items: ServerWishlistItem[] } }>(
    "/wishlist",
  );
  return response.data.data.items;
};

export const addWishlistItem = async (
  gameId: number,
  payload: WishlistPayload = {},
): Promise<void> => {
  await api.post("/wishlist", { game_id: gameId, ...payload });
};

export const updateWishlistItem = async (
  gameId: number,
  payload: WishlistPayload,
): Promise<void> => {
  await api.put(`/wishlist/${gameId}`, payload);
};

export const removeWishlistItem = async (gameId: number): Promise<void> => {
  await api.delete(`/wishlist/${gameId}`);
};
