import { renderHook } from "@testing-library/react";
import { describe, expect, it, vi } from "vitest";
import { ppmsRoutes } from "@/dashboard/ppms/routes/ppms_route";
import { sitesRoutes } from "@/dashboard/sites/routes/sites_routes";
import useSidebarItems from "./useSidebarItems";

const granted = vi.hoisted(() => ({ list: [] as string[] }));
vi.mock("@/dashboard/auth/context/AuthProvider", () => ({
  useAuth: () => ({ permissions: granted.list }),
}));

type Route = { path?: string; index?: boolean; permission?: string; children?: Route[] };
const indexPermission = (routes: Route[], path: string) =>
  routes.find((r) => r.path === path)?.children?.find((r) => r.index)?.permission;

// A menu item must open: the menu, the route and the server ask for the same permission.
describe("sidebar items and their pages", () => {
  it.each([
    ["open-ppms", ppmsRoutes as Route[], "ppm.view_list"],
    ["sites", sitesRoutes as Route[], "sites.view_list"],
  ])("%s shows only to people who can open it", (path, routes, permission) => {
    expect(indexPermission(routes, path)).toBe(permission);

    granted.list = [permission];
    expect(renderHook(() => useSidebarItems()).result.current.itemsList.map((i) => i.path)).toContain(path);
    granted.list = ["work_orders.view"];
    expect(renderHook(() => useSidebarItems()).result.current.itemsList.map((i) => i.path)).not.toContain(path);
  });
});
