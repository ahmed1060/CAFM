import { lazy, type ComponentType } from "react";

// After a deploy the old hashed chunks are gone, so a tab opened before it fails to load a page
// it hasn't visited yet. Reload once to get the new files; if it still fails, let the route's
// error page show it (P1-22, FE-06).
const RELOADED_KEY = "cafm:chunk-reload";

export function lazyWithReload<T extends ComponentType<any>>(load: () => Promise<{ default: T }>) {
  return lazy(async () => {
    try {
      const module = await load();
      sessionStorage.removeItem(RELOADED_KEY);
      return module;
    } catch (error) {
      if (!sessionStorage.getItem(RELOADED_KEY)) {
        sessionStorage.setItem(RELOADED_KEY, "1");
        window.location.reload();
        // Keep the page suspended until the reload replaces it.
        return new Promise<{ default: T }>(() => {});
      }
      throw error;
    }
  });
}

export function isChunkLoadError(error: unknown): boolean {
  const message = error instanceof Error ? error.message : String(error ?? "");
  return /dynamically imported module|Importing a module script failed|Loading chunk|ChunkLoadError/i.test(message);
}
