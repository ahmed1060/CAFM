// Acting on a work order assigned to someone else needs a reason (P1-18, contract C1: the API
// answers 422 with `errors.reason`). The API client asks for it through requestOnBehalfReason()
// and sends the same request again with the reason, so every action screen gets it.
// The dialog itself is OnBehalfReasonDialog, mounted once in the main layout.

type Resolve = (reason: string | null) => void;

let pending: Resolve | null = null;
let openDialog: (() => void) | null = null;

/** Opens the reason dialog; resolves to the reason, or null when the user cancels. */
export function requestOnBehalfReason(): Promise<string | null> {
  if (!openDialog) return Promise.resolve(null);
  pending?.(null);
  return new Promise((resolve) => {
    pending = resolve;
    openDialog?.();
  });
}

/** The dialog registers how to open itself; returns the unregister function. */
export function registerOnBehalfDialog(open: () => void): () => void {
  openDialog = open;
  return () => {
    if (openDialog === open) openDialog = null;
    resolveOnBehalfReason(null);
  };
}

/** The dialog's answer: the reason, or null when cancelled. */
export function resolveOnBehalfReason(reason: string | null): void {
  const resolve = pending;
  pending = null;
  resolve?.(reason);
}

/** Does a 422 body ask for an on-behalf reason? */
export function asksForReason(body: unknown): boolean {
  const errors = (body as { errors?: Record<string, unknown> } | undefined)?.errors;
  return !!errors && typeof errors === "object" && "reason" in errors;
}

/** The request body with `reason` added, whatever form axios holds it in. */
export function bodyWithReason(data: unknown, reason: string): unknown {
  if (data instanceof FormData) {
    data.set("reason", reason);
    return data;
  }
  if (typeof data === "string") {
    try {
      return JSON.stringify({ ...JSON.parse(data), reason });
    } catch {
      return { reason };
    }
  }
  if (data && typeof data === "object") {
    return { ...(data as Record<string, unknown>), reason };
  }
  return { reason };
}
