import { useQuery } from "@tanstack/react-query";
import usersApi from "@/dashboard/users/api/users.api";
import type { GeneralResponseType, MetaType } from "@/core/types/types";
import type { UsersType } from "@/dashboard/users/types/users.types";

/** Active user status on the server (`UserStatusEnum::ACTIVE`). */
const ACTIVE_STATUS = 1;

/**
 * Query string for the site manager list of one company. The server only accepts an
 * active site manager of the site's company (P1-35), so the list asks for just those.
 */
export function companySiteManagersParams(companyId: number) {
  return {
    role: "site_manager",
    status: ACTIVE_STATUS,
    company_id: companyId,
    per_page: 100,
  };
}

/** Options for the site manager picker: empty until a company is chosen. */
export function useCompanySiteManagerOptions(
  companyId: number | string | null | undefined,
) {
  const id = Number(companyId) || 0;
  const query = useQuery<
    GeneralResponseType<{ data: UsersType[]; meta: MetaType }>
  >({
    queryKey: ["users", "company-site-managers", id],
    queryFn: () => usersApi.get("", companySiteManagersParams(id)),
    enabled: id > 0,
  });

  const options = (query.data?.data?.data || []).map((user) => ({
    label: user.full_name,
    value: String(user.id),
  }));

  return { options, isLoading: id > 0 && query.isLoading };
}
