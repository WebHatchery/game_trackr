export interface User {
  id: string | number;
  email?: string | null;
  username?: string | null;
  display_name?: string | null;
  role?: string | null;
  is_guest?: boolean;
  auth_type?: string;
}

export interface Platform {
  slug: string;
  label: string;
  name: string;
}

export interface Genre {
  slug: string;
  name: string;
}

export interface PriceTag {
  price_cents: number;
  formatted: string;
}

export interface BestPrice extends PriceTag {
  store: string;
  on_sale: boolean;
}

export interface StorePrice extends PriceTag {
  store: string;
  regular_price_cents: number | null;
  on_sale: boolean;
  checked_at: string;
}

export type ReleasePrecision = "day" | "month" | "quarter" | "year" | "tba";
export type GameStatus = "released" | "upcoming";

export interface GameSummary {
  id: number;
  title: string;
  release_date: string | null;
  release_date_precision: ReleasePrecision;
  release_date_display: string;
  status: GameStatus;
  developer: string | null;
  publisher: string | null;
  cover_url: string | null;
  summary: string | null;
  platforms: Platform[];
  best_price: BestPrice | null;
}

export interface GameStoreLink {
  store: string;
  external_id: string;
  url: string | null;
}

export interface DateChange {
  old_date: string | null;
  old_precision: ReleasePrecision;
  new_date: string | null;
  new_precision: ReleasePrecision;
  detected_at: string;
}

export interface GameDetail extends GameSummary {
  genres: Genre[];
  stores: GameStoreLink[];
  prices: StorePrice[];
  historical_low: PriceTag | null;
  date_changes: DateChange[];
}

export interface DashboardDateChange {
  game: GameSummary;
  old_date: string | null;
  old_date_display: string;
  new_date: string | null;
  new_date_display: string;
  detected_at: string;
}

export interface DashboardData {
  scope: "global" | "wishlist";
  coming_week: GameSummary[];
  coming_month: GameSummary[];
  just_released: GameSummary[];
  date_changed: DashboardDateChange[];
  deals: DashboardDeal[];
  counts: {
    coming_week: number;
    coming_month: number;
    just_released: number;
    date_changed: number;
  };
}

export interface DashboardDeal {
  game: GameSummary;
  price_cents: number;
  price_formatted: string;
  regular_price_cents: number;
  regular_price_formatted: string;
  cut_percent: number;
}

export type WishlistStatus = "interested" | "day_one" | "waiting_for_sale";

export interface ServerWishlistItem {
  game: GameSummary;
  wishlist_status: WishlistStatus;
  target_price: PriceTag | null;
  notes: string | null;
  added_at: string;
}

export type AlertType = "price_target" | "released" | "date_changed";

export interface AlertItem {
  id: number;
  game_id: number;
  game_title: string;
  type: AlertType;
  payload: Record<string, unknown> | null;
  triggered_at: string;
  seen_at: string | null;
}

export interface GamesPage {
  items: GameSummary[];
  total: number;
  page: number;
  per_page: number;
}

export interface HealthResponse {
  status: string;
  timestamp: string;
  service: string;
  version: string;
}
