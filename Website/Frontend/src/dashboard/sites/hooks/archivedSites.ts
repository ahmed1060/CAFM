import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import sitesApi from "../api/sites.api";
import type { GeneralResponseType } from "@/core/types/types";
import { useUserQuery } from "@/dashboard/auth/hooks/auth.hooks";

// Deleting a site archives it (Track A P1-27). The super admin lists archived sites, restores
// one, or deletes it for good (work orders stay). Anyone else gets 403 from these routes.

export interface ArchivedSite {
  id: number;
  site_code?: string;
  name: { en?: string; ar?: string } | string;
  archived_at?: string | null;
  archived_by?: { id: number; name?: string; full_name?: string } | null;
}

type ArchivedPage = GeneralResponseType<{ data: ArchivedSite[]; meta?: { total: number } }>;

/** True for the super admin, the only role the archive routes allow. */
export function useIsSuperAdmin(): boolean {
  const { data } = useUserQuery();
  const role = (data as { data?: { role?: string } } | undefined)?.data?.role;
  return role === "super_admin";
}

export function useArchivedSites(params: { page: number; per_page: number; search?: string }, enabled = true) {
  return useQuery({
    queryKey: ["sites-archived", params],
    queryFn: () => sitesApi.get<ArchivedPage>("/archived", params),
    enabled,
  });
}

function useArchiveAction(run: (id: number) => Promise<unknown>) {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: run,
    onSettled: () => {
      queryClient.invalidateQueries({ queryKey: ["sites-archived"] });
      queryClient.invalidateQueries({ queryKey: ["sites"] });
    },
  });
}

export const useRestoreSite = () => useArchiveAction((id) => sitesApi.post(`/archived/${id}/restore`, {}));

export const useDeleteArchivedSite = () => useArchiveAction((id) => sitesApi.delete(`/archived/${id}`));
