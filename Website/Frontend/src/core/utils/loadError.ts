import { isAxiosError } from "axios";

/** Why a page's main record didn't load (P1-32). */
export type LoadErrorKind = "forbidden" | "not_found" | "failed";

/**
 * A 403 means the user can't see this record (for example a work order or PPM
 * plan in a department or site they don't work in); a 404 means it's gone.
 * Anything else is a failure worth retrying.
 */
export function loadErrorKind(error: unknown): LoadErrorKind {
  const status = isAxiosError(error) ? error.response?.status : undefined;
  if (status === 403) return "forbidden";
  if (status === 404) return "not_found";
  return "failed";
}
