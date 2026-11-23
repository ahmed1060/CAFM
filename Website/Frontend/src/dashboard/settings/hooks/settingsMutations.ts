import { useMutation, useQueryClient } from "@tanstack/react-query";
import sitesApi from "@/dashboard/sites/api/sites.api";
import departmentApi from "@/dashboard/users/api/departments.api";
import categoriesApi from "../api/settings.api";
import { useAsyncExport } from "@/core/hooks/useAsyncExport";

export function useAddDepartment() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (payload: { name: { en: string; ar: string } }) =>
      departmentApi.post("", payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["departments"] });
    },
  });
}

export function useUpdateDepartment(id: string | number) {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (payload: { name: { en: string; ar: string } }) =>
      departmentApi.put(`/${id}`, payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["departments"] });
    },
  });
}
export function useDeleteDepartment(id: string | number) {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: () => departmentApi.delete(`/${id}`),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["departments"] });
    },
  });
}

export function useAddCategory(level: number) {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (payload: {
      name: { en: string; ar: string };
      parent_id?: number;
    }) =>
      categoriesApi.post(
        `?level=${level}${
          payload.parent_id ? `&parent_id=${payload.parent_id}` : ""
        }`,
        payload,
      ),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["asset-categories"] });
    },
  });
}
export function useDeleteCategory(id: number) {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: () => categoriesApi.delete(`/${id}`),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["asset-categories"] });
    },
  });
}
export function useUpdateCategory(id: number) {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (payload: { name: { en: string; ar: string } }) =>
      categoriesApi.put(`/${id}`, payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["asset-categories"] });
    },
  });
}

// export bulk data
export function useExportFullData() {
  return useMutation({
    mutationFn: (params?: any) => sitesApi.exportFull(params),
  });
}

// async export full bulk data with polling & auto download
export function useExportFullDataAsync(options?: {
  defaultFileName?: string;
  maxPollDurationMs?: number;
  estimatedTime?: string;
  onSuccess?: (filename: string) => void;
  onError?: (error: unknown) => void;
}) {
  const formattedDate = new Date().toISOString().split("T")[0];
  return useAsyncExport({
    exportFn: (params?: any) => sitesApi.exportFull(params),
    defaultFileName:
      options?.defaultFileName || `sites_export_full_${formattedDate}.xlsx`,
    maxPollDurationMs: options?.maxPollDurationMs || 30 * 60 * 1000, // 30 minutes
    estimatedTime: options?.estimatedTime || "30 min",
    onSuccess: options?.onSuccess,
    onError: options?.onError,
  });
}
