import { useState } from "react";
import { useTranslation } from "react-i18next";
import { usePermissions } from "@/core/hooks/usePermissions";
import { useAuth } from "@/dashboard/auth/context/AuthProvider";
import { useGetAllSites } from "@/dashboard/sites/hooks/sitesQueries";

/**
 * The one site an import is for (A8). It comes first: the template is made for it, and the server
 * refuses a file made for another. `given` is the site the page is already about or filtered by.
 */
export function useImportSite(given?: string | number | null) {
  const { i18n } = useTranslation();
  const { checkPermission } = usePermissions();
  const { user } = useAuth();
  const canList = !!checkPermission("sites.view_list");
  const { data, isLoading } = useGetAllSites({}, { enabled: canList });
  const [picked, setPicked] = useState<string | null>(null);

  // Someone who may not see the list of sites imports for the site they work on.
  const own = user?.data?.current_site;
  const sites = canList ? (data?.data?.data ?? []) : own ? [own] : [];
  const options = sites.map((site) => ({
    label: site.name[i18n.language as "en" | "ar"] || (site.name.en as string),
    value: String(site.id),
  }));

  return { siteId: picked ?? (given ? String(given) : null), options, loading: canList && isLoading, pick: setPicked };
}
