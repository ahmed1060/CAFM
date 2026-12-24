import { useQuery } from "@tanstack/react-query";
import sitesApi from "../api/sites.api";
import type { SiteCategoryOffering } from "../utils/categoryTree";

/** The whole asset category tree, each row marked used or not at this site (CC-27). */
export function useGetSiteAssetCategories(siteId?: string | number) {
  return useQuery<SiteCategoryOffering[]>({
    queryKey: ["site-asset-categories", String(siteId)],
    queryFn: async () => {
      const res = await sitesApi.get<{ data: { data: SiteCategoryOffering[] } }>(`/${siteId}/asset-categories`);
      return res.data.data;
    },
    enabled: !!siteId,
  });
}
