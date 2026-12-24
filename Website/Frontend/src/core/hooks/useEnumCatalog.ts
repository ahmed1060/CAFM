import { useQuery } from "@tanstack/react-query";
import enumsApi from "../api/enums.api";
import { setEnumCatalog } from "../utils/enumCatalog";

/** Loads the server's fixed lists once for the signed-in app (CLS-12). */
export function useEnumCatalog(): void {
  useQuery({
    queryKey: ["enum-catalog"],
    queryFn: async () => {
      const response = await enumsApi.getAll();
      setEnumCatalog(response.data.data);
      return response.data.data;
    },
    staleTime: 1000 * 60 * 60,
  });
}
