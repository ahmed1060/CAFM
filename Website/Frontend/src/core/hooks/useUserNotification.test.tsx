import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { renderHook } from "@testing-library/react";
import type { ReactNode } from "react";
import { describe, expect, it, vi } from "vitest";
import { useUserNotification } from "./useUserNotification";

const listeners: Record<string, (payload: unknown) => void> = {};
const channel = {
  listen: (event: string, callback: (payload: unknown) => void) => {
    listeners[event] = callback;
  },
  stopListening: vi.fn(),
};

vi.mock("../websocket/echoClient", () => ({
  getEcho: () => ({ private: () => channel, leave: vi.fn() }),
}));
vi.mock("@/dashboard/auth/context/AuthProvider", () => {
  const auth = { user: { data: { id: 34 } }, isAuthenticated: true };
  return { useAuth: () => auth };
});
vi.mock("../components/ui/toaster", () => ({ toaster: { create: vi.fn() } }));

describe("useUserNotification", () => {
  it("refreshes the list and the number on the bell when a notification arrives", () => {
    const client = new QueryClient();
    const invalidate = vi.spyOn(client, "invalidateQueries");
    renderHook(() => useUserNotification(), {
      wrapper: ({ children }: { children: ReactNode }) => (
        <QueryClientProvider client={client}>{children}</QueryClientProvider>
      ),
    });

    listeners[".UserNotificationCreated"]({ notification: { title: "New request" } });

    const keys = invalidate.mock.calls.map(([filters]) => filters?.queryKey);
    expect(keys).toContainEqual(["notifications"]);
    expect(keys).toContainEqual(["unread-notifications-count"]);
  });
});
