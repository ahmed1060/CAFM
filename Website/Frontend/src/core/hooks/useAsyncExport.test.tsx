import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { act, renderHook, waitFor } from "@testing-library/react";
import type { ReactNode } from "react";
import { beforeEach, describe, expect, it, vi } from "vitest";

// PERF-FE-06: an export's progress arrives over Reverb; polling is only a slow fallback.
const socket = vi.hoisted(() => {
  const handlers: Record<string, (payload: unknown) => void> = {};
  const callbacks: { subscribed?: () => void } = {};
  const channel = {
    subscribed: vi.fn((cb: () => void) => {
      callbacks.subscribed = cb;
      return channel;
    }),
    error: vi.fn(() => channel),
    listen: vi.fn((event: string, cb: (payload: unknown) => void) => {
      handlers[event] = cb;
      return channel;
    }),
    stopListening: vi.fn(() => channel),
  };
  const echo = { private: vi.fn(() => channel), leave: vi.fn() };
  return { handlers, callbacks, channel, echo };
});
vi.mock("@/core/websocket/echoClient", () => ({ getEcho: () => socket.echo }));

const api = vi.hoisted(() => ({ getStatus: vi.fn(), downloadExport: vi.fn() }));
vi.mock("@/core/api/exports.api", () => ({ default: api }));
vi.mock("@/core/components/ui/toaster", () => ({ toaster: { create: vi.fn() } }));

const { useAsyncExport } = await import("./useAsyncExport");

function wrapper(client: QueryClient) {
  return ({ children }: { children: ReactNode }) => (
    <QueryClientProvider client={client}>{children}</QueryClientProvider>
  );
}

describe("useAsyncExport over Reverb", () => {
  beforeEach(() => {
    vi.clearAllMocks();
    api.getStatus.mockResolvedValue({ data: { export_batch: { uuid: "u1", status: "pending" } } });
    api.downloadExport.mockResolvedValue({ headers: {}, data: "file" });
    window.URL.createObjectURL = vi.fn(() => "blob:x");
    window.URL.revokeObjectURL = vi.fn();
  });

  it("listens on the export's own channel and downloads when the socket says it is done", async () => {
    const client = new QueryClient({ defaultOptions: { queries: { retry: false } } });
    const exportFn = vi.fn().mockResolvedValue({ data: { export_batch: { uuid: "u1", status: "pending" } } });

    const { result } = renderHook(() => useAsyncExport({ exportFn: exportFn as never }), {
      wrapper: wrapper(client),
    });
    act(() => result.current.startExport());

    await waitFor(() => expect(socket.echo.private).toHaveBeenCalledWith("export-batches.u1"));
    await waitFor(() => expect(api.getStatus).toHaveBeenCalled());
    act(() => socket.callbacks.subscribed?.());
    // Subscribing checks the status once, to catch an update sent before it.
    await waitFor(() => expect(api.getStatus).toHaveBeenCalledTimes(2));

    act(() =>
      socket.handlers[".ExportBatchUpdated"]({
        export_batch: {
          uuid: "u1",
          status: "completed",
          download_url: "/api/v1/exports/u1/download",
          download_filename: "companies.xlsx",
        },
      }),
    );

    await waitFor(() => expect(api.downloadExport).toHaveBeenCalledWith("/api/v1/exports/u1/download", "u1"));
    await waitFor(() => expect(socket.echo.leave).toHaveBeenCalledWith("export-batches.u1"));
  });
});
