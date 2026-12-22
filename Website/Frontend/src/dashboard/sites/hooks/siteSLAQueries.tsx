import type { GeneralResponseType, MetaType } from "@/core/types/types";
import { useQuery } from "@tanstack/react-query";
import type { AxiosRequestConfig } from "axios";
import type { SLAType } from "../types/slas.types";
import sitesSLAapi from "../api/sitesSLA.api";

export const useGetSiteSLA = (
  params?: AxiosRequestConfig["params"],
  options?: { enabled?: boolean },
) => {
  return useQuery<GeneralResponseType<{ data: SLAType[]; meta: MetaType }>>({
    queryKey: ["site-sla", params],
    queryFn: () => sitesSLAapi.get("", params),
    enabled: options?.enabled ?? true,
  });
};
