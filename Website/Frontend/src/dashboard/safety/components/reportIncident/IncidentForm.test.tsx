import { ChakraProvider, defaultSystem } from "@chakra-ui/react";
import { cleanup, fireEvent, render, screen, waitFor } from "@testing-library/react";
import { afterEach, describe, expect, it, vi } from "vitest";
import type { ReactNode } from "react";
import { setEnumCatalog } from "@/core/utils/enumCatalog";
import IncidentForm from "./IncidentForm";

// CLS-05 / IC-12: the type carries the classification, and an incident can name a building, a
// floor and, on an Industrial or Both site, a machine.

const mocks = vi.hoisted(() => ({
  report: vi.fn(),
  update: vi.fn(),
  options: vi.fn(),
  siteDomain: 2,
  incident: undefined as undefined | Record<string, unknown>,
}));

afterEach(() => {
  cleanup();
  mocks.report.mockClear();
  mocks.update.mockClear();
  mocks.options.mockClear();
  mocks.siteDomain = 2;
  mocks.incident = undefined;
});

vi.mock("react-i18next", async (importOriginal) => {
  const t = (key: string) => key;
  const i18n = { language: "en" };
  return {
    ...(await importOriginal<typeof import("react-i18next")>()),
    useTranslation: () => ({ t, i18n }),
  };
});
vi.mock("@/core/hooks/usePermissions", () => ({
  usePermissions: () => ({ checkPermission: () => true }),
}));
vi.mock("@/dashboard/sites/hooks/sitesQueries", () => ({
  useGetAllSites: () => ({
    isLoading: false,
    data: { data: { data: [{ id: 3, name: { en: "Plant" } }, { id: 4, name: { en: "Mall" } }] } },
  }),
}));
vi.mock("@/dashboard/requests/hooks/requestsQueries", () => ({
  useGetBuildings: () => ({ data: { data: { data: [{ id: 7, name: { en: "Hall A" } }] } } }),
  useGetFloors: () => ({ data: { data: { data: [{ id: 9, name: { en: "Ground" } }] } } }),
}));
vi.mock("@/dashboard/assets/industrial/assetOptions.hooks", () => ({
  assetOptionLabel: (a: { serial_number: string }) => a.serial_number,
  useGetAssetOptions: (...args: unknown[]) => {
    mocks.options(...args);
    return {
      data: {
        data: { data: [{ id: 21, serial_number: "M-21" }], meta: { site_domain: mocks.siteDomain } },
      },
    };
  },
}));
vi.mock("../../hooks/safetyQueries", () => ({
  useGetIncidentDetails: () => ({ data: mocks.incident, isLoading: false }),
}));
vi.mock("../../hooks/safetyMutations", () => ({
  useReportIncident: () => ({ mutate: mocks.report, isPending: false }),
  useUpdateIncident: () => ({ mutate: mocks.update, isPending: false }),
}));
vi.mock("@/core/components/ui/form/BaseMultipleImageUpload", () => ({ default: () => null }));
// Plain controls: these tests are about the form's rules, not about the widgets.
vi.mock("@/core/components/ui/cards/BaseRadioCard", async () => {
  const { createContext, useContext } = await import("react");
  const Group = createContext<{ value?: string | null; pick: (value: string) => void }>({
    pick: () => undefined,
  });
  return {
    BaseRadioCardRoot: (props: {
      value?: string | null;
      onValueChange: (e: { value: string }) => void;
      children: ReactNode;
    }) => (
      <Group.Provider
        value={{ value: props.value, pick: (value) => props.onValueChange({ value }) }}>
        {props.children}
      </Group.Provider>
    ),
    BaseRadioCard: ({ value, label }: { value: string; label: string }) => {
      const group = useContext(Group);
      return (
        <button type="button" aria-pressed={group.value === value} onClick={() => group.pick(value)}>
          {label}
        </button>
      );
    },
  };
});
vi.mock("@/core/components/ui/form/BaseSelect", () => ({
  default: (props: {
    placeholder: string;
    options: { value: string; label: string }[];
    value: string[];
    disabled?: boolean;
    onValueChange: (e: { value: string[] }) => void;
  }) => (
    <select
      data-testid={props.placeholder}
      disabled={props.disabled}
      value={props.value[0] ?? ""}
      onChange={(e) => props.onValueChange({ value: e.target.value ? [e.target.value] : [] })}>
      <option value="" />
      {props.options.map((o) => (
        <option key={o.value} value={o.value}>
          {o.label}
        </option>
      ))}
    </select>
  ),
}));

const SITE = "report_incident.fields.site";
const MACHINE = "report_incident.placeholders.machine";
const BUILDING = "report_incident.placeholders.building";
const FLOOR = "report_incident.placeholders.floor";

const open = (id?: string) => {
  const { container } = render(
    <ChakraProvider value={defaultSystem}>
      <IncidentForm id={id} />
    </ChakraProvider>,
  );
  return {
    submit: () => fireEvent.submit(container.querySelector("form")!),
    set: (selector: string, value: string) =>
      fireEvent.change(container.querySelector(selector)!, { target: { value } }),
  };
};
const press = (name: string) => fireEvent.click(screen.getByRole("button", { name }));
const choose = (testId: string, value: string) =>
  fireEvent.change(screen.getByTestId(testId), { target: { value } });

const saved = (extra: Record<string, unknown>) => {
  mocks.incident = {
    data: {
      data: {
        id: 5,
        title: "Old one",
        type: "Theft",
        classification: 1,
        severity: 2,
        status: 1,
        site_id: 3,
        occurred_at: "2026-12-01 10:30:00",
        ...extra,
      },
    },
  };
};

const fillNew = () => {
  const form = open();
  form.set('input[name="title"]', "Pump stopped");
  form.set('input[type="date"]', "2026-12-01");
  form.set('input[type="time"]', "10:30");
  press("incidents.severities.2");
  choose(SITE, "3");
  return form;
};

describe("the incident's type and classification", () => {
  it("offers a type that only the server knows, and asks for its classification", () => {
    setEnumCatalog({ incident_type: [{ id: "Flood", name: { en: "Flood water", ar: "فيضان" } }] });
    fillNew();
    press("Flood water");
    expect(screen.getByRole("button", { name: "incidents.classifications.6" })).toBeTruthy();
  });

  it("sends the classification the type carries, without asking for it", async () => {
    const form = fillNew();
    press("incidents.types.leak");
    expect(screen.queryByRole("button", { name: "incidents.classifications.6" })).toBeNull();
    expect(screen.getByText("incidents.classifications.2")).toBeTruthy();
    form.submit();
    await waitFor(() => expect(mocks.report).toHaveBeenCalledTimes(1));
    expect(mocks.report.mock.calls[0][0]).toMatchObject({ type: "Leak", classification: 2 });
  });

  it("asks for one only when the type is Other", async () => {
    const form = fillNew();
    press("incidents.types.leak");
    press("incidents.types.other");
    form.submit();
    await waitFor(() =>
      expect(screen.getByText("report_incident.errors.classification_required")).toBeTruthy(),
    );
    expect(mocks.report).not.toHaveBeenCalled();
    press("incidents.classifications.6");
    form.submit();
    await waitFor(() => expect(mocks.report).toHaveBeenCalledTimes(1));
    expect(mocks.report.mock.calls[0][0]).toMatchObject({ type: "Other", classification: 6 });
  });

  it("keeps an old incident's classification until someone corrects it", async () => {
    saved({});
    const form = open("5");
    await waitFor(() => expect(screen.getByText("incidents.classifications.1")).toBeTruthy());
    form.submit();
    await waitFor(() => expect(mocks.update).toHaveBeenCalledTimes(1));
    expect(mocks.update.mock.calls[0][0]).toMatchObject({ type: "Theft", classification: 1 });

    press("report_incident.actions.correct_classification");
    form.submit();
    await waitFor(() => expect(mocks.update).toHaveBeenCalledTimes(2));
    expect(mocks.update.mock.calls[1][0]).toMatchObject({ type: "Theft", classification: 6 });
  });

  it("keeps an old free-text type as a choice", async () => {
    saved({ type: "Broken tile", classification: 3 });
    const form = open("5");
    await waitFor(() =>
      expect(
        screen.getByRole("button", { name: "Broken tile" }).getAttribute("aria-pressed"),
      ).toBe("true"),
    );
    form.submit();
    await waitFor(() => expect(mocks.update).toHaveBeenCalledTimes(1));
    expect(mocks.update.mock.calls[0][0]).toMatchObject({ type: "Broken tile", classification: 3 });
  });
});

describe("the incident's machine, building and floor", () => {
  it("are optional and sent as numbers", async () => {
    const form = fillNew();
    press("incidents.types.alarm");
    choose(MACHINE, "21");
    choose(BUILDING, "7");
    choose(FLOOR, "9");
    form.submit();
    await waitFor(() => expect(mocks.report).toHaveBeenCalledTimes(1));
    expect(mocks.report.mock.calls[0][0]).toMatchObject({ asset_id: 21, building_id: 7, floor_id: 9 });
    // Only Industrial machines are asked for.
    expect(mocks.options.mock.lastCall).toEqual(["3", true, "incident"]);
  });

  it("are dropped when the site changes", async () => {
    const form = fillNew();
    press("incidents.types.alarm");
    choose(MACHINE, "21");
    choose(BUILDING, "7");
    choose(SITE, "4");
    form.submit();
    await waitFor(() => expect(mocks.report).toHaveBeenCalledTimes(1));
    expect(mocks.report.mock.calls[0][0]).toMatchObject({
      site_id: 4,
      asset_id: null,
      building_id: null,
      floor_id: null,
    });
  });

  it("leaves the machine out on a Facility site", () => {
    mocks.siteDomain = 1;
    fillNew();
    expect(screen.getByTestId(BUILDING)).toBeTruthy();
    expect(screen.queryByTestId(MACHINE)).toBeNull();
  });

  it("still names a machine that has left the site's list", async () => {
    saved({ asset_id: 88, asset: { id: 88, serial_number: "M-88", name: { en: "Mixer" } } });
    open("5");
    await waitFor(() =>
      expect((screen.getByTestId(MACHINE) as HTMLSelectElement).value).toBe("88"),
    );
    expect(screen.getByText("Mixer ⟶ M-88")).toBeTruthy();
  });
});
