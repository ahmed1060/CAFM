import { useMutation, useQueryClient } from "@tanstack/react-query";
import {
  buildingsApi,
  floorsApi,
  unitsApi,
} from "../../requests/api/requests.api";
import sitesApi from "../api/sites.api";
import sitesSLAapi from "../api/sitesSLA.api";
import { useExportFiles } from "@/core/hooks/useImportFiles";
import { useListExport } from "@/core/hooks/useListExport";

// ****  Sites mutations ****

export const useAddSite = () => {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (data: any) => sitesApi.post("", data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["sites"] });
    },
  });
};

export const useAddSiteSLA = () => {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (data: any) => sitesSLAapi.post("", data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["site-sla"] });
    },
  });
};

export const useUpdateSiteSLA = (id: string | number) => {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (data: any) => sitesSLAapi.patch("/" + id.toString(), data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["site-sla"] });
    },
  });
};

export const useDeleteSiteSLA = () => {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (id: string | number) =>
      sitesSLAapi.delete("/" + id.toString()),
    onSuccess: (_, id) => {
      queryClient.invalidateQueries({ queryKey: ["site-sla"] });
      queryClient.removeQueries({ queryKey: ["site-sla", id.toString()] });
    },
    onError: (_, id) => {
      queryClient.invalidateQueries({ queryKey: ["site-sla"] });
      queryClient.removeQueries({ queryKey: ["site-sla", id.toString()] });
    },
  });
};

export const useUpdateSite = (id: string | number) => {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (data: any) => sitesApi.patch("/" + id.toString(), data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["sites"] });
      queryClient.invalidateQueries({
        queryKey: ["site-details", id.toString()],
      });
    },
  });
};

export const useDeleteSite = () => {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (id: string | number) => sitesApi.delete("/" + id.toString()),
    onSuccess: (_, id) => {
      queryClient.invalidateQueries({ queryKey: ["sites"] });
      queryClient.removeQueries({
        queryKey: ["site-details", id.toString()],
      });
    },
    onError: (_, id) => {
      queryClient.invalidateQueries({ queryKey: ["sites"] });
      queryClient.removeQueries({
        queryKey: ["site-details", id.toString()],
      });
    },
  });
};

export const useDeactivateSite = (id: string | number) => {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: () => sitesApi.patch("/" + id.toString() + "/deactivate"),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["sites"] });
      queryClient.invalidateQueries({
        queryKey: ["site-details", id.toString()],
      });
    },
  });
};

// P1-39 (PERF-09): built on the exports queue, then downloaded when ready.
export function useExportSites() {
  return useListExport((params) => sitesApi.exportSites(params), "sites");
}

export function useGetSitesTemplateMutation() {
  return useMutation({
    mutationFn: (params: any) => sitesApi.getTemplate(params),
  });
}

export function useImportSites() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (data: FormData) => sitesApi.importSites(data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["sites"] });
    },
  });
}

//  ****  Buildings and floors and units  mutations ****

const invalidateBuildingFamily = (
  queryClient: ReturnType<typeof useQueryClient>,
) => {
  queryClient.invalidateQueries({ queryKey: ["buildings"] });
  queryClient.invalidateQueries({ queryKey: ["floors"] });
  queryClient.invalidateQueries({ queryKey: ["units"] });
};

//  Buildings
export const useAddBuilding = () => {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (data: any) => buildingsApi.post("", data),
    onSuccess: () => {
      invalidateBuildingFamily(queryClient);
    },
  });
};

export const useUpdateBuilding = (id: string | number) => {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (data: any) => buildingsApi.patch("/" + id.toString(), data),
    onSuccess: () => {
      invalidateBuildingFamily(queryClient);
      queryClient.invalidateQueries({
        queryKey: ["building-details", id.toString()],
      });
    },
  });
};

export const useDeleteBuilding = (id: string | number) => {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: () => buildingsApi.delete("/" + id.toString()),
    onSuccess: () => {
      queryClient.removeQueries({ queryKey: ["floors", id] });
      queryClient.removeQueries({ queryKey: ["floors", Number(id)] });
      queryClient.removeQueries({ queryKey: ["floors", id.toString()] });
      queryClient.removeQueries({ queryKey: ["units", id] });
      queryClient.removeQueries({ queryKey: ["units", Number(id)] });
      queryClient.removeQueries({ queryKey: ["units", id.toString()] });
      queryClient.removeQueries({
        queryKey: ["building-details", id.toString()],
      });
      queryClient.invalidateQueries({ queryKey: ["buildings"] });
    },
    onError: () => {
      queryClient.invalidateQueries({ queryKey: ["buildings"] });
    },
  });
};

// Floors actions
export const useAddFloor = () => {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (data: any) => floorsApi.post("", data),
    onSuccess: (_, { buildingId }) => {
      queryClient.invalidateQueries({ queryKey: ["buildings"] });
      queryClient.invalidateQueries({ queryKey: ["floors", buildingId] });
      queryClient.invalidateQueries({ queryKey: ["floors"] });
    },
  });
};

export const useUpdateFloor = (id: string | number) => {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (data: any) => floorsApi.patch("/" + id.toString(), data),
    onSuccess: () => {
      invalidateBuildingFamily(queryClient);
      queryClient.invalidateQueries({
        queryKey: ["floor-details", id.toString()],
      });
    },
  });
};

export const useDeleteFloor = (id: string | number) => {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: () => floorsApi.delete("/" + id.toString()),
    onSuccess: () => {
      queryClient.removeQueries({ queryKey: ["units", id] });
      queryClient.removeQueries({ queryKey: ["units", Number(id)] });
      queryClient.removeQueries({ queryKey: ["units", id.toString()] });
      queryClient.removeQueries({
        queryKey: ["floor-details", id.toString()],
      });
      queryClient.invalidateQueries({ queryKey: ["floors"] });
      queryClient.invalidateQueries({ queryKey: ["buildings"] });
    },
    onError: () => {
      queryClient.invalidateQueries({ queryKey: ["floors"] });
    },
  });
};

// Units actions
export const useAddUnit = () => {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (data: any) => unitsApi.post("", data),
    onSuccess: (_, { floorId }) => {
      queryClient.invalidateQueries({ queryKey: ["buildings"] });
      queryClient.invalidateQueries({ queryKey: ["floors"] });
      queryClient.removeQueries({ queryKey: ["units", floorId] });

      queryClient.invalidateQueries({ queryKey: ["units"] });
    },
  });
};

export const useUpdateUnit = (id: string | number) => {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (data: any) => unitsApi.patch("/" + id.toString(), data),
    onSuccess: () => {
      invalidateBuildingFamily(queryClient);
      queryClient.invalidateQueries({
        queryKey: ["unit-details", id.toString()],
      });
    },
  });
};

export const useDeleteUnit = (id: string | number) => {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: () => unitsApi.delete("/" + id.toString()),
    onSuccess: () => {
      queryClient.removeQueries({
        queryKey: ["unit-details", id.toString()],
      });
      queryClient.invalidateQueries({ queryKey: ["units"] });
      queryClient.invalidateQueries({ queryKey: ["floors"] });
      queryClient.invalidateQueries({ queryKey: ["buildings"] });
    },
    onError: () => {
      queryClient.invalidateQueries({ queryKey: ["units"] });
    },
  });
};

// Export files ("Buildings", "Floors", "Units")

export function useExportBuilding() {
  return useExportFiles(
    buildingsApi.baseUrl("/template"),
    "buildings_template.xlsx",
  );
}

export function useExportFloors() {
  return useExportFiles(floorsApi.baseUrl("/template"), "floors_template.xlsx");
}

export function useExportUnits() {
  return useExportFiles(unitsApi.baseUrl("/template"), "units_template.xlsx");
}

// Import files ("Buildings", "Floors", "Units")

export function useImportBuilding() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (data: FormData) => buildingsApi.post("/import", data),
    onSuccess: () => {
      invalidateBuildingFamily(queryClient);
    },
  });
}

export function useImportFloors() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (data: FormData) => floorsApi.post("/import", data),
    onSuccess: () => {
      invalidateBuildingFamily(queryClient);
    },
  });
}

export function useImportUnits() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (data: FormData) => unitsApi.post("/import", data),
    onSuccess: () => {
      invalidateBuildingFamily(queryClient);
    },
  });
}
