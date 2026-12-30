import { QueryClient, QueryClientProvider, useMutation } from "@tanstack/react-query";
import { act, renderHook } from "@testing-library/react";
import type { ReactNode } from "react";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";

// An import's end arrives over Reverb. When that server is down, the page asks for it instead.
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
  return { handlers, callbacks, echo: { private: vi.fn(() => channel), leave: vi.fn() } };
});
vi.mock("../websocket/echoClient", () => ({ getEcho: () => socket.echo }));

const api = vi.hoisted(() => ({ get: vi.fn() }));
vi.mock("../api/importBatches.api", () => ({ default: api }));
const toaster = vi.hoisted(() => ({ create: vi.fn() }));
vi.mock("../components/ui/toaster", () => ({ toaster }));
vi.mock("@/dashboard/auth/context/AuthProvider", () => ({
  useAuth: () => ({ isAuthenticated: true, user: { data: { id: 7 } } }),
}));
const t = (key: string) => key;
vi.mock("react-i18next", () => ({ useTranslation: () => ({ t }) }));

const { useImportStatus } = await import("./useImportStatus");

const batch = (status: string, extra = {}) => ({ uuid: "u1", type: "work_permits", status, ...extra });
const types = () => toaster.create.mock.calls.map(([toast]) => toast.type);

function setup(answer: unknown = { data: { import_batch: { uuid: "u1" } } }) {
  const client = new QueryClient();
  const invalidate = vi.spyOn(client, "invalidateQueries");
  const wrapper = ({ children }: { children: ReactNode }) => (
    <QueryClientProvider client={client}>{children}</QueryClientProvider>
  );
  const { result, unmount } = renderHook(
    () => {
      useImportStatus();
      return useMutation({ mutationFn: async () => answer });
    },
    { wrapper },
  );
  const upload = () => act(async () => void (await result.current.mutateAsync()));
  return { upload, invalidate, unmount };
}
const pass = (ms: number) => act(() => vi.advanceTimersByTimeAsync(ms));

describe("useImportStatus", () => {
  beforeEach(() => {
    vi.useFakeTimers();
    vi.clearAllMocks();
    api.get.mockReset();
  });
  afterEach(() => vi.useRealTimers());

  it("asks for the result when no live message comes, and refreshes the list", async () => {
    api.get
      .mockResolvedValueOnce(batch("pending"))
      .mockResolvedValueOnce(batch("processing"))
      .mockResolvedValueOnce(batch("completed", { result: { created_count: 3, error_count: 0 } }));
    const { upload, invalidate } = setup();
    await upload();

    await pass(9_000);
    expect(api.get).toHaveBeenCalledTimes(3);
    expect(types()).toEqual(["loading", "success"]);
    expect(invalidate).toHaveBeenCalledWith({ queryKey: ["work-permits"] });

    // Finished: nothing more is asked.
    await pass(60_000);
    expect(api.get).toHaveBeenCalledTimes(3);
  });

  it("shows the result once when the live message and the check both bring it", async () => {
    api.get.mockResolvedValue(batch("completed", { result: { created_count: 3, error_count: 0 } }));
    const { upload } = setup();
    act(() => socket.callbacks.subscribed?.());
    await upload();

    // With live messages it is asked about rarely.
    await pass(9_000);
    expect(api.get).not.toHaveBeenCalled();
    act(() =>
      socket.handlers[".ImportBatchUpdated"]({
        import_batch: batch("completed", { result: { created_count: 3, error_count: 0 } }),
      }),
    );
    await pass(60_000);
    expect(types()).toEqual(["success"]);
  });

  it("keeps asking after a failed check, and stops when the import is not found", async () => {
    api.get
      .mockRejectedValueOnce(new Error("network"))
      .mockRejectedValueOnce(Object.assign(new Error("gone"), { isAxiosError: true, response: { status: 404 } }));
    const { upload } = setup();
    await upload();

    await pass(60_000);
    expect(api.get).toHaveBeenCalledTimes(2);
    expect(toaster.create).not.toHaveBeenCalled();
  });

  it("does nothing for an answer that is not an import, and stops when the page closes", async () => {
    const other = setup({ data: { message: "Saved" } });
    await other.upload();
    await pass(30_000);
    expect(api.get).not.toHaveBeenCalled();
    other.unmount();

    const { upload, unmount } = setup();
    await upload();
    unmount();
    await pass(30_000);
    expect(api.get).not.toHaveBeenCalled();
  });
});
