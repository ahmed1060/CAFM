import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import companiesApi from "../api/companies.api";
import type { DefaultSlaApiRow } from "@/dashboard/settings/utils/defaultSla";

type DefaultSlaResponse = { data: { data: DefaultSlaApiRow[]; message?: string } };

// P1-29: GET/PUT /v1/companies/{id}/default-slas.
export function useGetCompanyDefaultSlas(companyId?: number | null) {
  return useQuery<DefaultSlaResponse>({
    queryKey: ["companies", companyId, "default-slas"],
    queryFn: () => companiesApi.get(`/${companyId}/default-slas`),
    enabled: !!companyId,
  });
}

export function useUpdateCompanyDefaultSlas(companyId?: number | null) {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (body: { slas: DefaultSlaApiRow[] }) =>
      companiesApi.put<{ slas: DefaultSlaApiRow[] }, DefaultSlaResponse>(
        `/${companyId}/default-slas`,
        body,
      ),
    onSuccess: () => {
      queryClient.invalidateQueries({
        queryKey: ["companies", companyId, "default-slas"],
      });
    },
  });
}
