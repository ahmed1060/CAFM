import { useQuery } from "@tanstack/react-query";
import categoriesApi from "../api/settings.api";
import type { GeneralResponseType } from "@/core/types/types";
import type { Category } from "../types/settings.types";

export function useGetCategories({
  level,
  parent_id,
}: {
  level?: number;
  parent_id?: number;
}) {
  return useQuery<Category[]>({
    queryKey: ["asset-categories", level, parent_id],

    queryFn: async () => {
      const params = new URLSearchParams();

      if (level !== undefined) {
        params.append("level", String(level));
      }

      if (parent_id !== undefined) {
        params.append("parent_id", String(parent_id));
      }

      const res = await categoriesApi.get<{
        data: GeneralResponseType<Category[]>;
      }>(`?${params.toString()}`);

      return res.data.data;
    },
  });
}
