import { useMutation, useQueryClient } from "@tanstack/react-query";
import assetsApi from "../api/assets.api";
import type { AssetFormValues } from "../components/registerNewAsset/RegisterNewAssetModal";
import Axios from "@/core/api/API";
import { useListExport } from "@/core/hooks/useListExport";

export function useAddAsset() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (data: AssetFormValues) => assetsApi.post("", data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["assets"] });
      queryClient.invalidateQueries({ queryKey: ["assets-stats"] });
    },
  });
}

export function useDeleteAsset() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (id: number) => assetsApi.delete(`/${id}`),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["assets"] });
      queryClient.invalidateQueries({ queryKey: ["assets-stats"] });
    },
  });
}
export function useUpdateAsset(id: string) {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (data: AssetFormValues) => assetsApi.put(`/${id}`, data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["assets"] });
      queryClient.invalidateQueries({ queryKey: ["assets-stats"] });
      queryClient.invalidateQueries({ queryKey: ["assets", id] });
    },
  });
}

// P1-39 (PERF-09): built on the exports queue, then downloaded when ready.
export function useExportAssets() {
  return useListExport((params) => assetsApi.exportAssets(params), "assets");
}
export function useGetAssetsTemplateMutation() {
  return useMutation({
    mutationFn: (params: any) => assetsApi.getTemplate(params),
  });
}

export function useImportAssets() {
  return useMutation({
    mutationFn: (data: FormData) => assetsApi.importAssets(data),
  });
}



export function useDownloadQR() {
  return useMutation({
    mutationFn: async (asset_id: number) => {
      const response = await Axios.get(assetsApi.baseUrl(`/${asset_id}/qr-code`), {
        responseType: "blob",
      });

      const blob = new Blob([response.data], { type: "image/png" });

      const url = URL.createObjectURL(blob);
      const link = document.createElement("a");
      link.href = url;
      link.download = `Asset-QR-${asset_id}.png`;
      document.body.appendChild(link);
      link.click();

      document.body.removeChild(link);
      URL.revokeObjectURL(url);
    },
  });
}