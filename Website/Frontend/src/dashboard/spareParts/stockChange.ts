import type { PartStock } from "./spareParts.hooks";
import { numberOrNull } from "./spareParts.hooks";

/** What a stock form shows while it is being filled in. */
export interface StockDraft {
  on_hand: string;
  min: string;
  location: string;
  reason: string;
}

export interface StockPayload {
  quantity_on_hand?: number | null;
  min_stock?: number | null;
  location?: string | null;
  reason?: string | null;
}

const text = (value: number | string | null | undefined) => (value === null || value === undefined ? "" : String(value));

export const stockDraftOf = (stock: PartStock): StockDraft => ({
  on_hand: text(stock.quantity_on_hand),
  min: text(stock.min_stock),
  location: text(stock.location),
  reason: "",
});

/** A number that was known and is now another one (or unknown): the server asks why. */
export const needsReason = (stock: PartStock, onHand: string): boolean =>
  stock.quantity_on_hand !== null && numberOrNull(onHand) !== stock.quantity_on_hand;

/**
 * Only what the person changed is sent. The number on hand moves by itself when parts are issued,
 * so saving a new minimum must never send back the number this form was opened with.
 */
export function stockChange(stock: PartStock, draft: StockDraft): StockPayload {
  const payload: StockPayload = {};
  if (numberOrNull(draft.on_hand) !== stock.quantity_on_hand) {
    payload.quantity_on_hand = numberOrNull(draft.on_hand);
    payload.reason = draft.reason.trim() || null;
  }
  if (numberOrNull(draft.min) !== stock.min_stock) payload.min_stock = numberOrNull(draft.min);
  if (draft.location.trim() !== text(stock.location)) payload.location = draft.location.trim() || null;
  return payload;
}
