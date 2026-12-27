import { ChakraProvider, defaultSystem } from "@chakra-ui/react";
import { cleanup, render, screen } from "@testing-library/react";
import { afterEach, describe, expect, it } from "vitest";
import type { SiteType } from "../../types/sites.types";
import SiteLimits from "./SiteLimits";

afterEach(cleanup);

const show = (max_users: number | null, max_assets: number | null) =>
  render(
    <ChakraProvider value={defaultSystem}>
      <SiteLimits
        site={
          {
            users_count: 15,
            assets_count: 7,
            active_assets_count: 6,
            company: { max_users, max_assets },
          } as unknown as SiteType
        }
      />
    </ChakraProvider>
  );

describe("SiteLimits", () => {
  it("shows only the count when the company has no limit", () => {
    show(null, 0);
    expect(screen.getByText("15")).toBeTruthy();
    expect(screen.getByText("7")).toBeTruthy();
    expect(screen.queryByRole("progressbar")).toBeNull();
  });

  it("shows the share of the limit, and never more than all of it", () => {
    show(30, 5);
    expect(screen.getByText("15/30")).toBeTruthy();
    expect(screen.getByText("7/5")).toBeTruthy();
    expect(
      screen.getAllByRole("progressbar").map((bar) => bar.getAttribute("aria-valuenow"))
    ).toEqual(["50", "100"]);
  });
});
