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
  withRedirectParam(requiredEnv("VITE_WEBHATCHERY_LOGIN_URL"));

function requiredEnv(name: string): string {
  const value = import.meta.env[name];
  if (typeof value !== "string" || value.trim() === "") {
    throw new Error(`${name} environment variable is required.`);
  }

  return value;
}

function withRedirectParam(baseUrl: string): string {
  try {
    const url = new URL(baseUrl, window.location.origin);
    url.searchParams.set("redirect", window.location.href);
    return url.toString();
  } catch {
    return baseUrl;
  }
}
