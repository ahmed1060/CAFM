import { useMutation, useQueryClient } from "@tanstack/react-query";
import companiesApi from "../api/companies.api";
import type { CompanyType } from "../types/companies.types";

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

export function useExportCompanies() {
  return useMutation({
    mutationFn: (params: any) => companiesApi.exportCompanies(params),
  });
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
