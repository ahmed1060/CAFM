import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { renderHook } from "@testing-library/react";
import type { ReactNode } from "react";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";

// PERF-FE-06: work order changes arrive on the user's own channel and reload the work order queries.
const socket = vi.hoisted(() => {
  const handlers: Record<string, (payload: unknown) => void> = {};
  const channel = {
    listen: vi.fn((event: string, cb: (payload: unknown) => void) => {
      handlers[event] = cb;
      return channel;
    }),
    stopListening: vi.fn(() => channel),
  };
  const echo = { private: vi.fn(() => channel), leave: vi.fn() };
  return { handlers, channel, echo };
});
vi.mock("@/core/websocket/echoClient", () => ({ getEcho: () => socket.echo }));
vi.mock("../websocket/echoClient", () => ({ getEcho: () => socket.echo }));
vi.mock("../components/ui/toaster", () => ({ toaster: { create: vi.fn() } }));
vi.mock("@/dashboard/auth/context/AuthProvider", () => ({
  useAuth: () => ({ user: { data: { id: 7 } }, isAuthenticated: true }),
}));
vi.mock("react-i18next", () => ({ useTranslation: () => ({ i18n: { language: "en" } }) }));

const { useUserNotification } = await import("./useUserNotification");

function wrapper(client: QueryClient) {
  return ({ children }: { children: ReactNode }) => (
    <QueryClientProvider client={client}>{children}</QueryClientProvider>
  );
}

describe("useUserNotification work order updates", () => {
  beforeEach(() => {
    vi.clearAllMocks();
    vi.useFakeTimers();
  });

  afterEach(() => {
    vi.useRealTimers();
  });

  it("reloads the work order queries once for a burst of changes", () => {
    const client = new QueryClient();
    const invalidate = vi.spyOn(client, "invalidateQueries");

    const { unmount } = renderHook(() => useUserNotification(), { wrapper: wrapper(client) });
    expect(socket.echo.private).toHaveBeenCalledWith("App.Models.User.7");

    const change = { work_order: { id: 1, work_order_type: 1, status: 2, change: "updated" } };
    socket.handlers[".WorkOrderChanged"]?.(change);
    socket.handlers[".WorkOrderChanged"]?.(change);
    socket.handlers[".WorkOrderChanged"]?.(change);
    expect(invalidate).not.toHaveBeenCalled();

    vi.advanceTimersByTime(1000);
    const keys = invalidate.mock.calls.map(([filters]) => filters?.queryKey?.[0]);
    expect(keys).toContain("corrective-requests");
    expect(keys).toContain("open-ppms");
    expect(keys.filter((key) => key === "corrective-requests")).toHaveLength(1);

    unmount();
    expect(socket.channel.stopListening).toHaveBeenCalledWith(".WorkOrderChanged");
    expect(socket.echo.leave).toHaveBeenCalledWith("App.Models.User.7");
  });

  it("reloads the list and the number on the bell when a notification arrives", () => {
    const client = new QueryClient();
    const invalidate = vi.spyOn(client, "invalidateQueries");

    renderHook(() => useUserNotification(), { wrapper: wrapper(client) });
    socket.handlers[".UserNotificationCreated"]?.({ notification: { id: 1, title: "New request" } });

    const keys = invalidate.mock.calls.map(([filters]) => filters?.queryKey?.[0]);
    expect(keys).toEqual(["notifications", "unread-notifications-count"]);
  });

  it("drops a pending reload when the page closes", () => {
    const client = new QueryClient();
    const invalidate = vi.spyOn(client, "invalidateQueries");

    const { unmount } = renderHook(() => useUserNotification(), { wrapper: wrapper(client) });
    socket.handlers[".WorkOrderChanged"]?.({ work_order: { id: 1 } });
    unmount();
    vi.advanceTimersByTime(1000);

    expect(invalidate).not.toHaveBeenCalled();
  });
});
