import { useMutation, useQueryClient } from "@tanstack/react-query";
import sitesApi from "@/dashboard/sites/api/sites.api";
import departmentApi from "@/dashboard/users/api/departments.api";
import categoriesApi from "../api/settings.api";
import { useAsyncExport } from "@/core/hooks/useAsyncExport";
import type { DepartmentCategoryType, DepartmentsTypes } from "@/dashboard/users/types/users.types";
import {
  categoryChanges,
  type DepartmentCategoryRow,
  type DepartmentPayload,
} from "../components/DepartmentSettings/departmentForm";

/**
 * Save a department, then its categories through their own endpoints. Only the department
 * request shows its success message; the category requests stay quiet.
 */
export function useSaveDepartment() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: async ({
      id,
      payload,
      originalCategories,
      categories,
    }: {
      id?: number;
      payload: DepartmentPayload;
      originalCategories: DepartmentCategoryType[];
      categories: DepartmentCategoryRow[];
    }) => {
      const res = id
        ? await departmentApi.put<DepartmentPayload, { data: { data: DepartmentsTypes } }>(`/${id}`, payload)
        : await departmentApi.post<DepartmentPayload, { data: { data: DepartmentsTypes } }>("", payload);
      const departmentId = id ?? res.data.data.id;

      const changes = categoryChanges(originalCategories, categories);
      for (const categoryId of changes.remove) {
        await departmentApi.delete(`/${departmentId}/categories/${categoryId}`, { quiet: true });
      }
      for (const { id: categoryId, payload: category } of changes.update) {
        await departmentApi.put(`/${departmentId}/categories/${categoryId}`, category, { quiet: true });
      }
      // New categories go after the existing ones.
      let sortOrder = Math.max(0, ...originalCategories.map((category) => category.sort_order ?? 0));
      for (const category of changes.create) {
        sortOrder += 1;
        await departmentApi.post(`/${departmentId}/categories`, { ...category, sort_order: sortOrder }, { quiet: true });
      }
      return departmentId;
    },
    onSettled: (departmentId, _error, variables) => {
      queryClient.invalidateQueries({ queryKey: ["departments"] });
      const id = departmentId ?? variables.id;
      if (id) queryClient.invalidateQueries({ queryKey: ["department-categories", id] });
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
