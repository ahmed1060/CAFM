import { ChakraProvider, defaultSystem } from "@chakra-ui/react";
import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { act, render, screen } from "@testing-library/react";
import { beforeEach, describe, expect, it, vi } from "vitest";

// BE-14: the live message is cut to fit the socket, rows imported before are not errors, and an
// import that stopped says what it saved.
const socket = vi.hoisted(() => {
  const handlers: Record<string, (payload: unknown) => void> = {};
  const channel = {
    listen: (event: string, cb: (payload: unknown) => void) => {
      handlers[event] = cb;
    },
    stopListening: () => undefined,
  };
  return { handlers, echo: { private: () => channel, leave: () => undefined } };
});
const api = vi.hoisted(() => ({ get: vi.fn() }));
const toaster = vi.hoisted(() => ({ create: vi.fn() }));
vi.mock("../websocket/echoClient", () => ({ getEcho: () => socket.echo }));
vi.mock("../api/importBatches.api", () => ({ default: api }));
vi.mock("../components/ui/toaster", () => ({ toaster }));
vi.mock("@/dashboard/auth/context/AuthProvider", () => {
  const user = { data: { id: 5 } };
  return { useAuth: () => ({ user, isAuthenticated: true }) };
});
vi.mock("react-i18next", () => {
  const i18n = { language: "en" };
  const t = (key: string, values?: object) =>
    values ? `${key} ${JSON.stringify(values)}` : key;
  return { useTranslation: () => ({ t, i18n }) };
});

const { useImportStatus } = await import("./useImportStatus");

function send(batch: object) {
  const Screen = () => useImportStatus().importStatusModal;
  render(
    <ChakraProvider value={defaultSystem}>
      <QueryClientProvider client={new QueryClient()}>
        <Screen />
      </QueryClientProvider>
    </ChakraProvider>,
  );
  act(() =>
    socket.handlers[".ImportBatchUpdated"]({
      message: "Import completed.",
      import_batch: { id: 1, uuid: "u1", type: "assets", ...batch },
    }),
  );
}

describe("useImportStatus", () => {
  beforeEach(() => vi.clearAllMocks());

  it("asks the server for the whole list when the live message was cut", async () => {
    api.get.mockResolvedValue({
      result: {
        errors: [
          { row: 2, message: "First row" },
          { row: 3, message: "Second row" },
          { row: 4, message: "Old rows", kind: "already_imported", count: 5 },
        ],
      },
    });
    send({
      status: "completed",
      result: {
        created_count: 0,
        error_count: 2,
        already_imported_count: 5,
        errors: [{ row: 2, message: "First row" }],
        errors_truncated: true,
      },
    });

    expect(api.get).toHaveBeenCalledWith("u1");
    expect(await screen.findByText("Second row")).toBeTruthy();
    // Rows imported earlier are one line above the table, not an error in it.
    expect(screen.queryByText("Old rows")).toBeNull();
    expect(
      screen.getByText('import.done_with_skipped {"created":0,"skipped":5}'),
    ).toBeTruthy();
  });

  it("reports rows imported earlier as skipped, not as errors", () => {
    send({
      status: "completed",
      result: { created_count: 1, error_count: 0, already_imported_count: 3 },
    });

    expect(toaster.create).toHaveBeenCalledWith(
      expect.objectContaining({
        type: "success",
        description: 'import.done_with_skipped {"created":1,"skipped":3}',
      }),
    );
  });

  it("says what was saved when the import stopped", () => {
    send({
      status: "failed",
      result: { created_count: 40, error_count: 0 },
    });

    expect(toaster.create).toHaveBeenCalledWith(
      expect.objectContaining({
        type: "error",
        description: 'import.failed_partly {"created":40}',
      }),
    );
  });
});
