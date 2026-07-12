import { describe, expect, it } from "vitest";
import { formatCents, parsePriceInput } from "../src/utils/format";

describe("formatCents", () => {
  it("formats AUD cents", () => {
    expect(formatCents(7695)).toBe("A$76.95");
    expect(formatCents(100)).toBe("A$1.00");
  });
});

describe("parsePriceInput", () => {
  it("parses plain and decorated amounts to cents", () => {
    expect(parsePriceInput("60")).toBe(6000);
    expect(parsePriceInput("59.95")).toBe(5995);
    expect(parsePriceInput("A$76.95")).toBe(7695);
    expect(parsePriceInput(" $40 ")).toBe(4000);
  });

  it("returns null for blank or invalid input", () => {
    expect(parsePriceInput("")).toBeNull();
    expect(parsePriceInput("   ")).toBeNull();
    expect(parsePriceInput("free")).toBeNull();
    expect(parsePriceInput("0")).toBeNull();
    expect(parsePriceInput("-5")).toBeNull();
  });
});
