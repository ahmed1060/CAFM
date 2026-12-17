import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { act, renderHook, waitFor } from "@testing-library/react";
import type { ReactNode } from "react";
import { describe, expect, it, vi } from "vitest";

// FE-11: marking one notification read is a PATCH /notifications/{id}/read, not a GET.
const api = vi.hoisted(() => ({
  get: vi.fn(),
  patch: vi.fn(),
  put: vi.fn(),
}));
vi.mock("../api/notifications.api", () => ({ default: api }));

const { useMarkAsRead } = await import("./notificationMutation");

function wrapper(client: QueryClient) {
  return ({ children }: { children: ReactNode }) => (
    <QueryClientProvider client={client}>{children}</QueryClientProvider>
  );
}

describe("useMarkAsRead", () => {
  it("sends a PATCH to /{id}/read and shows the notification as read at once", async () => {
    api.patch.mockResolvedValue({ data: { data: [] } });
    const client = new QueryClient({ defaultOptions: { queries: { retry: false } } });
    client.setQueryData(["notifications", 1, 10, undefined], {
      data: { data: [{ id: 7, read_at: null }, { id: 8, read_at: null }] },
    });

    const { result } = renderHook(() => useMarkAsRead(), { wrapper: wrapper(client) });
    act(() => result.current.mutate("7"));
    await waitFor(() => expect(api.patch).toHaveBeenCalledWith("/7/read"));

    const page = client.getQueryData<{ data: { data: { id: number; read_at: string | null }[] } }>([
      "notifications",
      1,
      10,
      undefined,
    ]);
    expect(api.get).not.toHaveBeenCalled();
    expect(page?.data.data.find((n) => n.id === 7)?.read_at).not.toBeNull();
    expect(page?.data.data.find((n) => n.id === 8)?.read_at).toBeNull();
  });
});
