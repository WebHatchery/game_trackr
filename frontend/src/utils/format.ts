export const formatCents = (cents: number): string =>
  `A$${(cents / 100).toFixed(2)}`;

/** "A$60" or "60" → cents; null for blank/invalid input. */
export const parsePriceInput = (raw: string): number | null => {
  if (raw.includes("-")) {
    return null;
  }
  const cleaned = raw.replace(/[^0-9.]/g, "");
  if (cleaned === "") {
    return null;
  }
  const value = Number.parseFloat(cleaned);
  if (Number.isNaN(value) || value <= 0) {
    return null;
  }
  return Math.round(value * 100);
};

export const loginUrl = (): string =>
  (import.meta.env.VITE_LOGIN_URL as string | undefined) ?? "/login";
