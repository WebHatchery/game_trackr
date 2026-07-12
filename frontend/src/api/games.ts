import api from "./client";
import type { GameDetail, GamesPage } from "../types";

export interface GameFilters {
  search?: string;
  platform?: string;
  status?: "upcoming" | "released";
  page?: number;
}

export const fetchGames = async (
  filters: GameFilters = {},
): Promise<GamesPage> => {
  const response = await api.get<{ data: GamesPage }>("/games", {
    params: filters,
  });
  return response.data.data;
};

export const fetchGameDetail = async (id: number): Promise<GameDetail> => {
  const response = await api.get<{ data: GameDetail }>(`/games/${id}`);
  return response.data.data;
};
