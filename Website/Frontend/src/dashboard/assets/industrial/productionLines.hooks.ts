// V7 / CAFM Industrial (S1): production line queries and mutations.
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import type { GeneralResponseType } from "@/core/types/types";
import productionLinesApi from "./productionLines.api";
import type { ProductionLineType, TranslatedName } from "./industrial.types";

export interface ProductionLinePayload {
  site_id?: number;
  name: TranslatedName;
  code?: string | null;
  sort_order?: number | null;
}

/** Lines of one site, or of every site the user may see when siteId is empty. */
export function useGetProductionLines(
  siteId?: string | number | null,
  enabled = true,
) {
  return useQuery<GeneralResponseType<{ data: ProductionLineType[] }>>({
    enabled,
    queryKey: ["production-lines", String(siteId ?? "")],
    queryFn: () =>
      productionLinesApi.get("", siteId ? { site_id: siteId } : undefined),
  });
}

function useInvalidateLines() {
  const queryClient = useQueryClient();
  return () => {
    queryClient.invalidateQueries({ queryKey: ["production-lines"] });
    queryClient.invalidateQueries({ queryKey: ["assets"] });
  };
}

export function useAddProductionLine() {
  const invalidate = useInvalidateLines();
  return useMutation({
    mutationFn: (data: ProductionLinePayload) => productionLinesApi.post("", data),
    onSuccess: invalidate,
  });
}

export function useUpdateProductionLine() {
  const invalidate = useInvalidateLines();
  return useMutation({
    mutationFn: ({ id, ...data }: Partial<ProductionLinePayload> & { id: number }) =>
      productionLinesApi.put(`/${id}`, data),
    onSuccess: invalidate,
  });
}

export function useDeleteProductionLine() {
  const invalidate = useInvalidateLines();
  return useMutation({
    mutationFn: (id: number) => productionLinesApi.delete(`/${id}`),
    onSuccess: invalidate,
  });
}
