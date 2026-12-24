import { ChakraProvider, defaultSystem } from "@chakra-ui/react";
import { renderToStaticMarkup } from "react-dom/server";
import { describe, expect, it, vi } from "vitest";
import type { WorkOrderTasksType } from "../../types/ppms.types";
import PPMTaskItem from "./PPMTaskItem";

vi.mock("react-i18next", async (importOriginal) => ({
  ...(await importOriginal<typeof import("react-i18next")>()),
  useTranslation: () => ({
    t: (key: string, options?: { name?: string }) =>
      options?.name ? `${key}:${options.name}` : key,
  }),
}));

const task = {
  id: 1,
  checklist_id: 1,
  name: { en: "Check the belt", ar: "افحص السير" },
  description: "",
  required: true,
  order: 0,
  created_at: "2026-12-01 09:00:00",
  updated_at: "2026-12-01 09:00:00",
} as WorkOrderTasksType;

const html = (extra: Partial<WorkOrderTasksType>) =>
  renderToStaticMarkup(
    <ChakraProvider value={defaultSystem}>
      <PPMTaskItem task={{ ...task, ...extra }} lang="en" order={0} />
    </ChakraProvider>,
  );

describe("PPMTaskItem", () => {
  it("shows who ticked the task and when, not the checklist's own date", () => {
    const out = html({
      completed: 1,
      completed_at: "2026-12-24 00:45:00",
      completed_by_user: { first_name: "Ali", last_name: "Hassan" },
    });
    expect(out).toContain("view.completed_by:Ali Hassan");
    expect(out).toContain("2026-12-24 00:45:00");
    expect(out).not.toContain("2026-12-01");
  });

  it("names nobody when the order doesn't say who ticked it", () => {
    const out = html({ completed: 1 });
    expect(out).toContain("open_ppms_stats.completed");
    expect(out).not.toContain("2026-12-01");
  });

  it("says nothing about completion on an open task", () => {
    expect(html({})).not.toContain("completed");
  });
});
