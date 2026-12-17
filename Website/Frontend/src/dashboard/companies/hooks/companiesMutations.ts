import { useMutation, useQueryClient } from "@tanstack/react-query";
import companiesApi from "../api/companies.api";
import type { CompanyType } from "../types/companies.types";
import { useListExport } from "@/core/hooks/useListExport";

export function useAddCompany() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (data: CompanyType) => companiesApi.post("", data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["companies"] });
      queryClient.invalidateQueries({ queryKey: ["companies-stats"] });
    },
  });
}

export function useEditCompany() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (data: Partial<CompanyType>) => {
      return companiesApi.put("/" + data.id, data);
    },
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["companies"] });
      queryClient.invalidateQueries({ queryKey: ["companies-stats"] });
      
    },
  });
}

export function useDeleteCompany() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (id: number) => companiesApi.delete("/" + id),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["companies"] });
      queryClient.invalidateQueries({ queryKey: ["companies-stats"] });
    },
  });
}

// P1-39 (PERF-09): built on the exports queue, then downloaded when ready.
export function useExportCompanies() {
  return useListExport((params) => companiesApi.exportCompanies(params), "companies");
}

export function useGetCompaniesTemplateMutation() {
  return useMutation({
    mutationFn: (params: any) => companiesApi.getTemplate(params),
  });
}

export function useImportCompanies() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (data: FormData) => companiesApi.importCompanies(data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["companies"] });
      queryClient.invalidateQueries({ queryKey: ["companies-stats"] });
    },
  });
}
